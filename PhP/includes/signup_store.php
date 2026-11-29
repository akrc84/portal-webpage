<?php
/**
 * Portal RPG Society — pending sign-up applications.
 *
 * Visitors can request an account from the login page. The request sits
 * here, password already hashed, until an Admin approves it — only then
 * does a real entry land in users.json (see auth.php). Rejecting just
 * drops the pending entry.
 */

define('SIGNUPS_FILE', __DIR__ . '/../data/signups.json');

/** At most this many applications wait for approval; further sign-ups are refused until the Admin catches up. */
const SIGNUPS_MAX_PENDING = 20;

function signups_queue_full() {
    return count(load_pending_signups()) >= SIGNUPS_MAX_PENDING;
}

function load_pending_signups() {
    if (!file_exists(SIGNUPS_FILE)) {
        return [];
    }
    $fh = fopen(SIGNUPS_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data ?: [];
}

/** Throws InvalidArgumentException if the username is taken or already has a pending application. */
function add_pending_signup($username, $password) {
    $username = trim($username ?? '');
    if ($username === '' || !$password) {
        throw new InvalidArgumentException('Username and password are required');
    }
    if (isset(load_users()[$username])) {
        throw new InvalidArgumentException('A user with that username already exists');
    }

    $dir = dirname(SIGNUPS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fh = fopen(SIGNUPS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $signups = json_decode(stream_get_contents($fh), true) ?: [];
    if (count($signups) >= SIGNUPS_MAX_PENDING) { // re-checked under the lock
        flock($fh, LOCK_UN);
        fclose($fh);
        throw new LengthException('Too many pending applications');
    }
    foreach ($signups as $s) {
        if (($s['username'] ?? null) === $username) {
            flock($fh, LOCK_UN);
            fclose($fh);
            throw new InvalidArgumentException('That username already has a pending application');
        }
    }
    $signups[] = [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'requested_at' => date('Y-m-d H:i'),
    ];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($signups, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/** Approves the pending application, creating a real Player account. Returns true on success. */
function approve_signup($index) {
    $fh = fopen(SIGNUPS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $signups = json_decode(stream_get_contents($fh), true) ?: [];
    $approved = $signups[$index] ?? null;
    if ($approved !== null) {
        array_splice($signups, $index, 1);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($signups, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);

    if ($approved === null) {
        return false;
    }
    $users = load_users();
    if (isset($users[$approved['username']])) {
        return false; // username was claimed by someone else in the meantime
    }
    $users[$approved['username']] = [
        'password_hash' => $approved['password_hash'],
        'role' => 'Player',
    ];
    save_users($users);
    return true;
}

function reject_signup($index) {
    $fh = fopen(SIGNUPS_FILE, 'c+');
    flock($fh, LOCK_EX);
    $signups = json_decode(stream_get_contents($fh), true) ?: [];
    if (isset($signups[$index])) {
        array_splice($signups, $index, 1);
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($signups, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}
