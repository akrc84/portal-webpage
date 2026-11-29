<?php
/**
 * Portal RPG Society — persisted store for the Library (games/books catalog).
 *
 * Same JSON + flock() pattern as events_store.php. Each item additionally
 * tracks its own reservation/loan state: reserved_by/reserved_at is set
 * when a member reserves it, approved_by/approved_at when a GM/Admin
 * confirms the loan. Releasing an item clears all four fields.
 */

define('LIBRARY_FILE', __DIR__ . '/../data/library.json');

function load_library_items() {
    if (!file_exists(LIBRARY_FILE)) {
        return [];
    }
    $fh = fopen(LIBRARY_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data ?: [];
}

/** Allowed genre values; labels live in translations.php under 'library_genres'. */
const LIBRARY_GENRES = ['fantasy', 'scifi', 'postapo', 'horror', 'other'];

/** Allowed type values; labels live in translations.php under 'library_types'. */
const LIBRARY_TYPES = ['system', 'game', 'book'];

function normalize_library_type($type) {
    return in_array($type, LIBRARY_TYPES, true) ? $type : 'game';
}

function library_item_type($item) {
    return normalize_library_type($item['type'] ?? '');
}

/** Reservations still waiting for a GM/Admin decision (used by the navigation bell). */
function count_pending_reservations() {
    return count(array_filter(load_library_items(), fn($it) => !empty($it['reserved_by']) && empty($it['approved_by'])));
}

/** Reads the q / type / genre search filters from the query string, validated. */
function library_filters_from_request() {
    return [
        'q' => trim($_GET['q'] ?? ''),
        'type' => in_array($_GET['type'] ?? '', LIBRARY_TYPES, true) ? $_GET['type'] : '',
        'genre' => in_array($_GET['genre'] ?? '', LIBRARY_GENRES, true) ? $_GET['genre'] : '',
    ];
}

function library_filters_active($filters) {
    return $filters['q'] !== '' || $filters['type'] !== '' || $filters['genre'] !== '';
}

/** index.php URL with $base params (page, tab) plus the non-empty filters — used as form action so filters survive a POST. */
function library_filter_url($base, $filters) {
    return 'index.php?' . http_build_query(array_filter($base + $filters, fn($v) => $v !== ''));
}

/** Keys are preserved on purpose: they are the stored item indexes the action forms post back. */
function filter_library_items($items, $filters) {
    if (!library_filters_active($filters)) {
        return $items;
    }
    return array_filter($items, function ($item) use ($filters) {
        $haystack = ($item['title'] ?? '') . ' ' . ($item['description'] ?? '');
        return ($filters['q'] === '' || stripos($haystack, $filters['q']) !== false)
            && ($filters['type'] === '' || library_item_type($item) === $filters['type'])
            && ($filters['genre'] === '' || normalize_library_genre($item['genre'] ?? '') === $filters['genre']);
    });
}

/** RPG systems and board games can be played at events; books cannot. */
function is_playable_library_item($item) {
    return library_item_type($item) !== 'book';
}

function normalize_library_genre($genre) {
    return in_array($genre, LIBRARY_GENRES, true) ? $genre : 'other';
}

/*
 * Loan log — an append-only CSV (data/library_log.csv) meant for later analysis
 * (Excel, LibreOffice, pandas …). One row per event; nothing in the app reads it.
 *
 * Columns: timestamp, event, title, type, genre, member, by
 *   event:  reserved  — a member reserved the item            (by = the member)
 *           approved  — GM/Admin approved: the loan starts    (by = approver)
 *           rejected  — GM/Admin rejected the reservation     (by = GM/Admin)
 *           cancelled — a pending reservation was released, or cleared when its member was deleted
 *           returned  — a borrowed item was released: the loan ends
 *   member: whose reservation / loan it is.
 * Loan length = time between an item's "approved" row and its next "returned" row.
 */
define('LIBRARY_LOG_FILE', __DIR__ . '/../data/library_log.csv');

function library_log($event, $item, $member, $by) {
    $dir = dirname(LIBRARY_LOG_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $is_new = !file_exists(LIBRARY_LOG_FILE) || filesize(LIBRARY_LOG_FILE) === 0;
    $fh = fopen(LIBRARY_LOG_FILE, 'a');
    if (!$fh) {
        return; // logging must never break the actual library action
    }
    flock($fh, LOCK_EX);
    if ($is_new) {
        fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows č/š/ž correctly
        fputcsv($fh, ['timestamp', 'event', 'title', 'type', 'genre', 'member', 'by'], ',', '"', '');
    }
    // A leading = + - @ would make spreadsheet apps evaluate the cell as a formula.
    $safe = fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : (string)$v;
    fputcsv($fh, array_map($safe, [
        date('Y-m-d H:i:s'),
        $event,
        $item['title'] ?? '',
        library_item_type($item),
        normalize_library_genre($item['genre'] ?? ''),
        $member ?? '',
        $by ?? '',
    ]), ',', '"', '');
    flock($fh, LOCK_UN);
    fclose($fh);
}

function add_library_item($title, $type, $description, $link = '', $image = '', $genre = 'other') {
    $dir = dirname(LIBRARY_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    $items[] = [
        'title' => $title,
        'type' => $type,
        'genre' => $genre,
        'description' => $description,
        'link' => $link,
        'image' => $image,
        'reserved_by' => null,
        'reserved_at' => null,
        'approved_by' => null,
        'approved_at' => null,
    ];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $items;
}

/** $index is the item's position in the stored list (see load_library_items()). */
function update_library_item($index, $title, $type, $description, $link = '', $image = '', $genre = 'other') {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($items[$index])) {
        $items[$index]['title'] = $title;
        $items[$index]['type'] = $type;
        $items[$index]['genre'] = $genre;
        $items[$index]['description'] = $description;
        $items[$index]['link'] = $link;
        $items[$index]['image'] = $image;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $items;
}

function delete_library_item($index) {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($items[$index])) {
        array_splice($items, $index, 1);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $items;
}

/** Returns true if the reservation was placed, false if the item was already reserved. */
function reserve_library_item($index, $username) {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($items[$index]) && empty($items[$index]['reserved_by'])) {
        $items[$index]['reserved_by'] = $username;
        $items[$index]['reserved_at'] = date('Y-m-d H:i');
        $items[$index]['approved_by'] = null;
        $items[$index]['approved_at'] = null;
        $ok = true;
        library_log('reserved', $items[$index], $username, $username);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

function approve_library_item($index, $approver) {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($items[$index]) && !empty($items[$index]['reserved_by']) && empty($items[$index]['approved_by'])) {
        $items[$index]['approved_by'] = $approver;
        $items[$index]['approved_at'] = date('Y-m-d H:i');
        library_log('approved', $items[$index], $items[$index]['reserved_by'], $approver);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $items;
}

/** Clears a reservation that has not been approved yet. Returns false if there was none to reject. */
function reject_library_reservation($index, $actor = '') {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($items[$index]) && !empty($items[$index]['reserved_by']) && empty($items[$index]['approved_by'])) {
        library_log('rejected', $items[$index], $items[$index]['reserved_by'], $actor);
        $items[$index]['reserved_by'] = null;
        $items[$index]['reserved_at'] = null;
        $ok = true;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/**
 * Clears every reservation by $username that is not approved yet (used when a member is deleted).
 * Approved loans are kept on purpose: the item is physically out and still has to come back.
 */
function clear_pending_reservations_of($username, $actor = '') {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    foreach ($items as $i => $item) {
        if (($item['reserved_by'] ?? null) === $username && empty($item['approved_by'])) {
            library_log('cancelled', $item, $username, $actor);
            $items[$i]['reserved_by'] = null;
            $items[$i]['reserved_at'] = null;
        }
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/** Carries a member rename over to reservations / loans (who reserved, who approved). */
function rename_member_in_library($old, $new) {
    if (!file_exists(LIBRARY_FILE)) {
        return;
    }
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    foreach ($items as $i => $item) {
        foreach (['reserved_by', 'approved_by'] as $field) {
            if (($item[$field] ?? null) === $old) {
                $items[$i][$field] = $new;
            }
        }
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/** Clears any reservation/loan on the item, freeing it back up. */
function release_library_item($index, $actor = '') {
    $fh = fopen(LIBRARY_FILE, 'c+');
    flock($fh, LOCK_EX);
    $items = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($items[$index])) {
        if (!empty($items[$index]['reserved_by'])) {
            $event = empty($items[$index]['approved_by']) ? 'cancelled' : 'returned';
            library_log($event, $items[$index], $items[$index]['reserved_by'], $actor);
        }
        $items[$index]['reserved_by'] = null;
        $items[$index]['reserved_at'] = null;
        $items[$index]['approved_by'] = null;
        $items[$index]['approved_at'] = null;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $items;
}
