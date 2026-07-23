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

function add_dynamic_event($date, $day, $month, $name, $detail, $description = '', $hour = '', $table = '', $game = '', $max_players = null, $is_public = true) {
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
        'max_players' => $max_players, 'is_public' => $is_public, 'applicants' => [],
    ];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $events;
}

/** $index is the event's position in the stored list (see load_dynamic_events()). Leaves applicants untouched. */
function update_dynamic_event($index, $date, $day, $month, $name, $detail, $description) {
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
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $events;
}

/** Returns true if the application was recorded, false if already applied or the event doesn't exist. */
function apply_to_event($index, $username) {
    $fh = fopen(EVENTS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $events = json_decode(stream_get_contents($fh), true) ?: [];
    $ok = false;
    if (isset($events[$index])) {
        $applicants = $events[$index]['applicants'] ?? [];
        $already = false;
        foreach ($applicants as $a) {
            if (($a['username'] ?? null) === $username) {
                $already = true;
                break;
            }
        }
        if (!$already) {
            $applicants[] = [
                'username' => $username,
                'applied_at' => date('Y-m-d H:i'),
                'confirmed' => false,
                'confirmed_by' => null,
                'confirmed_at' => null,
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
