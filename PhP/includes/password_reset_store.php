<?php
/**
 * Portal RPG Society — password reset requests.
 *
 * Flow:
 *  1. A member who forgot their password asks for a reset on the login page
 *     (add_password_reset_request). Nothing changes on the account yet.
 *  2. An Admin approves it on the Members tab (approve_password_reset): the
 *     account gets a random temporary password, shown to the Admin once, who
 *     passes it on to the member (e.g. on Discord). The account is flagged
 *     'must_change_password'.
 *  3. The member logs in with the temporary password and is shown a popup that
 *     makes them pick a new one (see page_change_password.php).
 *
 * Requests are keyed by username, so a member can have at most one pending.
 */

define('PASSWORD_RESETS_FILE', __DIR__ . '/../data/password_resets.json');

function load_password_reset_requests() {
    if (!file_exists(PASSWORD_RESETS_FILE)) {
        return [];
    }
    $fh = fopen(PASSWORD_RESETS_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data ?: [];
}

/** Runs $fn on the stored request map under an exclusive lock and saves what it returns. */
function modify_password_reset_requests(callable $fn) {
    $dir = dirname(PASSWORD_RESETS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fh = fopen(PASSWORD_RESETS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $requests = json_decode(stream_get_contents($fh), true) ?: [];
    $requests = $fn($requests);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($requests, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/**
 * Records a reset request. Silently does nothing for unknown usernames or an
 * already pending request, so the login page can't be used to probe which
 * usernames exist.
 */
function add_password_reset_request($username) {
    $username = trim($username ?? '');
    if ($username === '' || !isset(load_users()[$username])) {
        return;
    }
    modify_password_reset_requests(function ($requests) use ($username) {
        if (!isset($requests[$username])) {
            $requests[$username] = ['requested_at' => date('Y-m-d H:i')];
        }
        return $requests;
    });
}

/** Approves the request: sets a temporary password and returns it, or null if there was no such request/user. */
function approve_password_reset($username) {
    $found = false;
    modify_password_reset_requests(function ($requests) use ($username, &$found) {
        $found = isset($requests[$username]);
        unset($requests[$username]);
        return $requests;
    });
    if (!$found || !isset(load_users()[$username])) {
        return null;
    }
    // 10 chars from an alphabet without look-alikes (0/O, 1/l/I) so it is easy to pass on.
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    do {
        $temp_password = '';
        for ($i = 0; $i < 10; $i++) {
            $temp_password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    } while (password_policy_error($temp_password, $username) !== null);
    set_user_password($username, $temp_password, true);
    return $temp_password;
}

/** Moves a pending reset request over to the member's new username. */
function rename_member_in_password_resets($old, $new) {
    if (!file_exists(PASSWORD_RESETS_FILE)) {
        return;
    }
    modify_password_reset_requests(function ($requests) use ($old, $new) {
        if (isset($requests[$old])) {
            $requests[$new] = $requests[$old];
            unset($requests[$old]);
        }
        return $requests;
    });
}

function reject_password_reset($username) {
    modify_password_reset_requests(function ($requests) use ($username) {
        unset($requests[$username]);
        return $requests;
    });
}
