<?php
/**
 * Portal RPG Society — persisted store for GM/Admin-created events.
 *
 * Kept separate from translations.php: translations.php holds the site's
 * static, bilingual copy, while this file holds mutable data created at
 * runtime through the Manage area.
 */

define('EVENTS_FILE', __DIR__ . '/../data/events.json');

function load_dynamic_events() {
    if (!file_exists(EVENTS_FILE)) {
        return [];
    }
    $fh = fopen(EVENTS_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data ?: [];
}

function add_dynamic_event($date, $day, $month, $name, $detail, $description = '', $hour = '', $table = '', $game = '', $max_players = null, $is_public = true, $created_by = null) {
    $dir = dirname(EVENTS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    $events[] = [
        'date' => $date, 'day' => $day, 'month' => $month, 'name' => $name, 'detail' => $detail,
        'description' => $description, 'hour' => $hour, 'table' => $table, 'game' => $game,
        'max_players' => $max_players, 'is_public' => $is_public, 'applicants' => [], 'created_by' => $created_by,
    ];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $events;
}

/** $index is the event's position in the stored list (see load_dynamic_events()). Leaves applicants/created_by untouched. */
function update_dynamic_event($index, $date, $day, $month, $name, $detail, $description, $hour = '', $table = '', $game = '', $max_players = null, $is_public = true) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($events[$index])) {
        $events[$index]['date'] = $date;
        $events[$index]['day'] = $day;
        $events[$index]['month'] = $month;
        $events[$index]['name'] = $name;
        $events[$index]['detail'] = $detail;
        $events[$index]['description'] = $description;
        $events[$index]['hour'] = $hour;
        $events[$index]['table'] = $table;
        $events[$index]['game'] = $game;
        $events[$index]['max_players'] = $max_players;
        $events[$index]['is_public'] = $is_public;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $events;
}

/**
 * Returns true if the application was recorded; false if already applied, the
 * event doesn't exist, or the event is already at its max_players capacity.
 * The event's own creator is auto-confirmed on apply, as long as confirmed
 * seats aren't already full.
 */
function apply_to_event($index, $username) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($events[$index])) {
        $applicants = $events[$index]['applicants'] ?? [];
        $max_players = $events[$index]['max_players'] ?? null;
        $already = false;
        $confirmed_count = 0;
        foreach ($applicants as $a) {
            if (($a['username'] ?? null) === $username) {
                $already = true;
            }
            if (!empty($a['confirmed'])) {
                $confirmed_count++;
            }
        }
        $is_full = $max_players !== null && count($applicants) >= $max_players;
        if (!$already && !$is_full) {
            $is_owner = ($events[$index]['created_by'] ?? null) === $username;
            $auto_confirm = $is_owner && ($max_players === null || $confirmed_count < $max_players);
            $now = date('Y-m-d H:i');
            $applicants[] = [
                'username' => $username,
                'applied_at' => $now,
                'confirmed' => $auto_confirm,
                'confirmed_by' => $auto_confirm ? $username : null,
                'confirmed_at' => $auto_confirm ? $now : null,
            ];
            $events[$index]['applicants'] = $applicants;
            $ok = true;
        }
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/** Returns true if the user's own application was found on the event and removed. */
function withdraw_from_event($index, $username) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($events[$index]['applicants']) && is_array($events[$index]['applicants'])) {
        $before = count($events[$index]['applicants']);
        $events[$index]['applicants'] = array_values(array_filter(
            $events[$index]['applicants'],
            fn($a) => ($a['username'] ?? null) !== $username
        ));
        $ok = count($events[$index]['applicants']) < $before;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/** Returns true if the named applicant was found on the event and confirmed. */
function confirm_event_applicant($index, $applicant_username, $confirmer) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($events[$index]['applicants']) && is_array($events[$index]['applicants'])) {
        foreach ($events[$index]['applicants'] as &$a) {
            if (($a['username'] ?? null) === $applicant_username) {
                $a['confirmed'] = true;
                $a['confirmed_by'] = $confirmer;
                $a['confirmed_at'] = date('Y-m-d H:i');
                $ok = true;
                break;
            }
        }
        unset($a);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/** Carries a member rename over to events (creator, applicants, who confirmed them). */
function rename_member_in_events($old, $new) {
    if (!file_exists(EVENTS_FILE)) {
        return;
    }
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    foreach ($events as $i => $ev) {
        if (($ev['created_by'] ?? null) === $old) {
            $events[$i]['created_by'] = $new;
        }
        foreach ($ev['applicants'] ?? [] as $j => $a) {
            foreach (['username', 'confirmed_by'] as $field) {
                if (($a[$field] ?? null) === $old) {
                    $events[$i]['applicants'][$j][$field] = $new;
                }
            }
        }
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/** Events without a stored date predate the datepicker and are kept visible. */
function is_upcoming_event($ev) {
    return empty($ev['date']) || $ev['date'] >= date('Y-m-d');
}

function delete_dynamic_event($index) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($events[$index])) {
        array_splice($events, $index, 1);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $events;
}
