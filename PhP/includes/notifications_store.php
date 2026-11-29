<?php
/**
 * Portal RPG Society — personal notifications for members.
 *
 * Currently one kind: "your reservation was approved" (type 'loan_approved'),
 * created when a GM/Admin approves a reservation. They show in the navigation
 * until the member clears them with the X — then they are gone for good.
 *
 * Stored as data/notifications.json: username => list of
 *   ['type' => 'loan_approved', 'title' => item title, 'at' => 'Y-m-d H:i'].
 * Only data is stored; the text is translated when rendered (render.php).
 */

define('NOTIFICATIONS_FILE', __DIR__ . '/../data/notifications.json');

function load_notifications($username) {
    if (!file_exists(NOTIFICATIONS_FILE)) {
        return [];
    }
    $fh = fopen(NOTIFICATIONS_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data[$username] ?? [];
}

/** Runs $fn on the whole username => notifications map under an exclusive lock and saves the result. */
function modify_notifications(callable $fn) {
    $dir = dirname(NOTIFICATIONS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fh = fopen(NOTIFICATIONS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    $data = $fn($data);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

function add_notification($username, $type, $title) {
    modify_notifications(function ($data) use ($username, $type, $title) {
        $data[$username][] = ['type' => $type, 'title' => $title, 'at' => date('Y-m-d H:i')];
        return $data;
    });
}

/** The member's X: clears all their notifications permanently. */
function clear_notifications($username) {
    if (!file_exists(NOTIFICATIONS_FILE)) {
        return;
    }
    modify_notifications(function ($data) use ($username) {
        unset($data[$username]);
        return $data;
    });
}

/** Moves notifications to a renamed member. */
function rename_member_in_notifications($old, $new) {
    if (!file_exists(NOTIFICATIONS_FILE)) {
        return;
    }
    modify_notifications(function ($data) use ($old, $new) {
        if (isset($data[$old])) {
            $data[$new] = array_merge($data[$new] ?? [], $data[$old]);
            unset($data[$old]);
        }
        return $data;
    });
}
