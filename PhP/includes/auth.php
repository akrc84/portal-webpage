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
        $out[] = ['username' => $username, 'role' => $info['role']];
    }
    usort($out, fn($a, $b) => strcmp($a['username'], $b['username']));
    return $out;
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
