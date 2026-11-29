<?php
/**
 * Portal RPG Society — user store, password hashing, and role permissions.
 *
 * Users are persisted as JSON on disk (data/users.json). Passwords are never
 * stored in plain text — only a salted bcrypt hash (PHP's password_hash()).
 */

define('USERS_FILE', __DIR__ . '/../data/users.json');
define('DEFAULT_ADMIN_USERNAME', 'admin');

function ensure_data_dir() {
    $dir = dirname(USERS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
}

function load_users() {
    ensure_data_dir();
    if (!file_exists(USERS_FILE)) {
        $temp_password = bin2hex(random_bytes(9));
        $users = [
            DEFAULT_ADMIN_USERNAME => [
                'password_hash' => password_hash($temp_password, PASSWORD_DEFAULT),
                'role' => 'Admin',
            ],
        ];
        save_users($users);

        $notice = __DIR__ . '/../data/INITIAL_ADMIN_PASSWORD.txt';
        file_put_contents(
            $notice,
            "Default admin account created.\n" .
            "  username: " . DEFAULT_ADMIN_USERNAME . "\n" .
            "  password: $temp_password\n\n" .
            "Log in, change this password, then delete this file.\n"
        );
        return $users;
    }
    $fh = fopen(USERS_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $data ?: [];
}

function save_users($users) {
    ensure_data_dir();
    $fh = fopen(USERS_FILE, 'c');
    flock($fh, LOCK_EX);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fh, LOCK_UN);
    fclose($fh);
}

/*
 * Password policy — applied wherever someone chooses a password (sign-up, Admin "add member",
 * new password after a reset). Kept deliberately simple so it is easy to explain:
 * at least 8 characters, at least one letter and one digit, not the same as the username.
 * Existing passwords are not re-checked; the rule applies the next time one is set.
 */
const PASSWORD_MIN_LENGTH = 8;
const PASSWORD_MAX_BYTES = 72; // bcrypt ignores anything past 72 bytes

/** Returns null if $password satisfies the policy, otherwise a translation key describing why not. */
function password_policy_error($password, $username = '') {
    if (strlen($password) > PASSWORD_MAX_BYTES) {
        return 'password_policy_too_long';
    }
    if (mb_strlen($password, 'UTF-8') < PASSWORD_MIN_LENGTH
        || !preg_match('/\p{L}/u', $password)
        || !preg_match('/\d/', $password)) {
        return 'password_policy_error';
    }
    if ($username !== '' && mb_strtolower($password, 'UTF-8') === mb_strtolower($username, 'UTF-8')) {
        return 'password_policy_same_as_username';
    }
    return null;
}

/** Sets a new password. $must_change marks it temporary: the member must pick a new one at next login. */
function set_user_password($username, $password, $must_change = false) {
    $users = load_users();
    if (!isset($users[$username])) {
        return false;
    }
    $users[$username]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    if ($must_change) {
        $users[$username]['must_change_password'] = true;
    } else {
        unset($users[$username]['must_change_password']);
    }
    save_users($users);
    return true;
}

function user_must_change_password($username) {
    return !empty(load_users()[$username]['must_change_password']);
}

/** Returns the user's role on success, null on bad username/password. */
function verify_login($username, $password) {
    if (!$username || !$password) {
        return null;
    }
    $users = load_users();
    $user = $users[$username] ?? null;
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }
    return $user['role'];
}

function list_users() {
    $users = load_users();
    $out = [];
    foreach ($users as $username => $info) {
        $out[] = ['username' => $username, 'role' => $info['role'], 'note' => $info['note'] ?? ''];
    }
    usort($out, fn($a, $b) => strcmp($a['username'], $b['username']));
    return $out;
}

/**
 * Deletes a member account. Returns null on success, otherwise a translation key:
 * you cannot delete your own account, nor the last remaining Admin (the site would
 * be left without anyone able to manage members).
 */
function delete_user($username, $acting_username) {
    $users = load_users();
    if (!isset($users[$username])) {
        return 'delete_user_error_unknown';
    }
    if ($username === $acting_username) {
        return 'delete_user_error_self';
    }
    if (($users[$username]['role'] ?? '') === 'Admin') {
        $admins = array_filter($users, fn($u) => ($u['role'] ?? '') === 'Admin');
        if (count($admins) <= 1) {
            return 'delete_user_error_last_admin';
        }
    }
    unset($users[$username]);
    save_users($users);
    return null;
}

const USER_NOTE_MAX_LENGTH = 300;

function normalize_user_note($note) {
    return mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$note) ?? ''), 0, USER_NOTE_MAX_LENGTH, 'UTF-8');
}

const USERNAME_MIN_LENGTH = 3;
const USERNAME_MAX_LENGTH = 40;

/**
 * Username rule for new names (sign-up, Admin "add member", rename): 3–40 characters,
 * letters (č/š/ž included), digits and _ - . only. Existing names are not re-checked.
 */
function username_format_error($name) {
    $pattern = '/^[\p{L}\p{N}_.\-]{' . USERNAME_MIN_LENGTH . ',' . USERNAME_MAX_LENGTH . '}$/u';
    return preg_match($pattern, (string)$name) ? null : 'username_error_format';
}

/** The built-in admin account keeps its name (it is the documented fallback login). */
function can_rename_user($username) {
    return $username !== DEFAULT_ADMIN_USERNAME;
}

/**
 * Checks a new username for $old. $taken: lower-cased names already in use (members,
 * pending sign-ups, names claimed earlier in the same save). Returns null or a translation key.
 */
function username_rename_error($new, $old, $taken) {
    if ($new === '') {
        return 'members_error_name_empty';
    }
    if (username_format_error($new)) {
        return 'members_error_name_invalid';
    }
    $lower = mb_strtolower($new, 'UTF-8');
    if ($lower !== mb_strtolower($old, 'UTF-8')
        && (isset($taken[$lower]) || $lower === mb_strtolower(DEFAULT_ADMIN_USERNAME, 'UTF-8'))) {
        return 'members_error_name_taken';
    }
    return null;
}

/**
 * Saves the whole Members table in one go. $rows: list of ['username', 'new_username', 'role', 'note'].
 * Unknown usernames and invalid roles are skipped. All-or-nothing: on any problem nothing is saved.
 * Returns ['error' => translation key|null, 'name' => offending name, 'renames' => [old => new]].
 * The caller must carry renames over to other stores (see rename_member_everywhere() in index.php).
 */
function update_members($rows) {
    $users = load_users();

    // Names in use, case-insensitively: existing members and pending sign-ups.
    $taken = [];
    foreach (array_keys($users) as $name) {
        $taken[mb_strtolower($name, 'UTF-8')] = true;
    }
    foreach (load_pending_signups() as $s) {
        $taken[mb_strtolower($s['username'] ?? '', 'UTF-8')] = true;
    }

    $renames = [];
    foreach ($rows as $row) {
        $name = $row['username'] ?? '';
        if (!is_string($name) || !isset($users[$name])) {
            continue;
        }
        if (in_array($row['role'] ?? '', ROLES, true)) {
            $users[$name]['role'] = $row['role'];
        }
        $note = normalize_user_note($row['note'] ?? '');
        if ($note === '') {
            unset($users[$name]['note']);
        } else {
            $users[$name]['note'] = $note;
        }

        $new = trim((string)($row['new_username'] ?? $name));
        if ($new !== $name && can_rename_user($name)) {
            if ($error = username_rename_error($new, $name, $taken)) {
                return ['error' => $error, 'name' => $new, 'renames' => []];
            }
            $taken[mb_strtolower($new, 'UTF-8')] = true;
            $renames[$name] = $new;
        }
    }
    if (!array_filter($users, fn($u) => ($u['role'] ?? '') === 'Admin')) {
        return ['error' => 'members_error_no_admin', 'name' => '', 'renames' => []];
    }

    if ($renames) {
        // Rebuild so renamed members keep their position in the file.
        $renamed = [];
        foreach ($users as $name => $info) {
            $renamed[$renames[$name] ?? $name] = $info;
        }
        $users = $renamed;
    }
    save_users($users);
    return ['error' => null, 'name' => '', 'renames' => $renames];
}

function set_user_role($username, $role) {
    if (!in_array($role, ROLES, true)) {
        throw new InvalidArgumentException('Invalid role');
    }
    $users = load_users();
    if (!isset($users[$username])) {
        throw new InvalidArgumentException('Unknown user');
    }
    $users[$username]['role'] = $role;
    save_users($users);
}

function create_user($username, $password, $role) {
    $username = trim($username ?? '');
    if ($username === '' || !$password) {
        throw new InvalidArgumentException('Username and password are required');
    }
    if (!in_array($role, ROLES, true)) {
        throw new InvalidArgumentException('Invalid role');
    }
    $users = load_users();
    if (isset($users[$username])) {
        throw new InvalidArgumentException('A user with that username already exists');
    }
    $users[$username] = [
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
    ];
    save_users($users);
}

function can_create_events($role) {
    return $role === 'GM' || $role === 'Admin';
}

function can_manage_users($role) {
    return $role === 'Admin';
}

function can_manage_library($role) {
    return $role === 'GM' || $role === 'Admin';
}
