<?php
/**
 * Portal RPG Society — PHP port
 * 80s DnD / Conan the Barbarian theme
 */

session_start();

// Events feature switch — set to true to show Events in the navigation and administration again.
define('EVENTS_ENABLED', false);

// Contact details shown on the home page — PLACEHOLDERS, replace with the real ones.
define('CONTACT_EMAIL', 'Drustvo.portal@gmail.com');
define('CONTACT_DISCORD', 'https://discord.gg/66makFMj3');

require __DIR__ . '/includes/translations.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/events_store.php';
require __DIR__ . '/includes/library_store.php';
require __DIR__ . '/includes/signup_store.php';
require __DIR__ . '/includes/password_reset_store.php';
require __DIR__ . '/includes/notifications_store.php';
require __DIR__ . '/includes/rate_limit.php';
require __DIR__ . '/includes/render.php';

// ── Logout (GET action) ──────────────────────────────────────────────────────
if (($_GET['action'] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

// ── Language ─────────────────────────────────────────────────────────────────
if (isset($_GET['lang']) && isset($TXT[$_GET['lang']])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? DEFAULT_LANG;
if (!isset($TXT[$lang])) {
    $lang = DEFAULT_LANG;
}
$t = $TXT[$lang];

$default_page = 'home';
$page = $_GET['page'] ?? $default_page;
if (!in_array($page, ['home', 'login', 'manage', 'library', 'events'], true)
    || ($page === 'events' && !EVENTS_ENABLED)) {
    $page = $default_page;
}

$username = $_SESSION['username'] ?? null;
$role = $_SESSION['role'] ?? null;

// A session whose account no longer exists (renamed or deleted by an Admin) is logged out,
// so it can't keep acting under the old name. The member simply logs in again.
if ($username !== null && !isset(load_users()[$username])) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $username = null;
    $role = null;
}

$login_error = '';
$event_status = '';
$adduser_status = '';
$role_status = '';
$library_status = '';
$events_page_status = '';
$signup_error = '';
$signup_success = '';
$signup_admin_status = '';
$reset_request_message = '';
$reset_request_error = '';
$reset_admin_status = '';
$reset_temp_password = null;
$reset_temp_username = null;
$change_password_error = '';

// ── Temporary password: until the member picks a new one, only that form works ──
$must_change_password = $username && !empty($_SESSION['must_change_password']);
if ($must_change_password && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'change_password') {
    $_POST['action'] = '';
}

// ── POST: login ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (is_rate_limited($ip)) {
        $login_error = sprintf($t['login_rate_limited'], seconds_until_retry($ip));
    } else {
        $attempt_role = verify_login($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($attempt_role) {
            reset_attempts($ip);
            $_SESSION['username'] = $_POST['username'];
            $_SESSION['role'] = $attempt_role;
            $_SESSION['must_change_password'] = user_must_change_password($_POST['username']);
            header('Location: index.php?page=manage');
            exit;
        }
        record_failed_attempt($ip);
        $login_error = $t['login_error'];
    }
}

// ── POST: sign up (public — creates a pending application, not a user) ──────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'signup') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    // Seconds since this session was shown the form; null if it never was (a bot posting directly).
    $form_age = isset($_SESSION['signup_form_at']) ? time() - (int)$_SESSION['signup_form_at'] : null;
    if (is_rate_limited($ip, 'signup')) {
        $signup_error = sprintf($t['signup_rate_limited'], max(1, (int)ceil(seconds_until_retry($ip, 'signup') / 60)));
    } else {
        record_failed_attempt($ip, 'signup');
        $su_username = trim($_POST['username'] ?? '');
        $su_password = $_POST['password'] ?? '';
        if (trim($_POST['website'] ?? '') !== '') {
            // Honeypot: a hidden field people never see. Only bots fill it in. Pretend it
            // worked so the bot gets no hint, but store nothing.
            $signup_success = $t['signup_success'];
        } elseif ($form_age === null || $form_age < 3) {
            // Submitted faster than a person could fill in the form (or without opening it at all).
            $signup_error = $t['signup_error_too_fast'];
        } elseif ($su_username === '' || $su_password === '') {
            $signup_error = $t['signup_error_missing'];
        } elseif (username_format_error($su_username)) {
            $signup_error = sprintf($t['username_error_format'], USERNAME_MIN_LENGTH, USERNAME_MAX_LENGTH);
        } elseif ($policy_error = password_policy_error($su_password, $su_username)) {
            $signup_error = sprintf($t[$policy_error], PASSWORD_MIN_LENGTH);
        } elseif (signups_queue_full()) {
            $signup_error = $t['signup_error_queue_full'];
        } else {
            try {
                add_pending_signup($su_username, $su_password);
                $signup_success = $t['signup_success'];
            } catch (LengthException $e) {
                $signup_error = $t['signup_error_queue_full'];
            } catch (InvalidArgumentException $e) {
                $signup_error = $t['signup_error_exists'];
            }
        }
    }
}

// Shared by add_event/edit_event: pulls the calendar popup's fields out of
// $_POST and composes 'detail' from hour+table when both are present.
function parse_event_post($t, $lang, $MONTH_ABBR) {
    $date = trim($_POST['date'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_parts = [];
    $date_valid = preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $date, $date_parts) === 1;

    $hour = trim($_POST['hour'] ?? '');
    $hour_valid = $hour === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hour) === 1;
    $table = trim($_POST['table'] ?? '');
    $game = '';
    if (($_POST['library_item_index'] ?? '') !== '') {
        $game_items = load_library_items();
        $game_idx = (int)$_POST['library_item_index'];
        if (isset($game_items[$game_idx]) && is_playable_library_item($game_items[$game_idx])) {
            $game = $game_items[$game_idx]['title'] ?? '';
        }
    }
    if ($name === '' && $game !== '') {
        $name = $game;
    }
    if ($hour !== '' && $table !== '') {
        $detail = sprintf($t['event_table_hour_detail'], $table, $hour);
    } else {
        $detail = trim($_POST['detail'] ?? '');
    }

    $max_players_raw = trim($_POST['max_players'] ?? '');
    $max_players = ($max_players_raw !== '' && (int)$max_players_raw > 0) ? (int)$max_players_raw : null;
    $is_public = isset($_POST['is_public']);

    return [
        'valid' => $date_valid && $hour_valid && $name !== '' && $detail !== '' && $description !== '',
        'date' => $date,
        'day' => $date_valid ? $date_parts[2] : null,
        'month' => $date_valid ? ($MONTH_ABBR[$lang][$date_parts[1]] ?? $date_parts[1]) : null,
        'name' => $name, 'detail' => $detail, 'description' => $description,
        'hour' => $hour, 'table' => $table, 'game' => $game,
        'max_players' => $max_players, 'is_public' => $is_public,
    ];
}

// ── POST: create event (GM/Admin) — from the calendar popup ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_event') {
    if (can_create_events($role)) {
        $ev = parse_event_post($t, $lang, $MONTH_ABBR);
        if (!$ev['valid']) {
            $event_status = $t['event_missing_fields'];
        } else {
            $updated_events = add_dynamic_event($ev['date'], $ev['day'], $ev['month'], $ev['name'], $ev['detail'], $ev['description'], $ev['hour'], $ev['table'], $ev['game'], $ev['max_players'], $ev['is_public'], $username);
            if (isset($_POST['sign_me_up'])) {
                apply_to_event(count($updated_events) - 1, $username);
            }
            $event_status = $t['event_added'];
        }
    }
}

// ── POST: edit an event (Admin, or the GM who created it) — same popup, edit mode ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_event') {
    $index = (int)($_POST['event_index'] ?? -1);
    $target_event = load_dynamic_events()[$index] ?? null;
    if ($target_event && can_manage_own_event($target_event, $username, $role)) {
        $ev = parse_event_post($t, $lang, $MONTH_ABBR);
        if (!$ev['valid']) {
            $event_status = $t['event_missing_fields'];
        } else {
            update_dynamic_event($index, $ev['date'], $ev['day'], $ev['month'], $ev['name'], $ev['detail'], $ev['description'], $ev['hour'], $ev['table'], $ev['game'], $ev['max_players'], $ev['is_public']);
            $event_status = $t['event_updated'];
        }
    }
}

// ── POST: delete an existing event (Admin, or the GM who created it) ────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_event') {
    if (can_create_events($role)) {
        $index = (int)($_POST['event_index'] ?? -1);
        $target_event = load_dynamic_events()[$index] ?? null;
        if ($target_event && can_manage_own_event($target_event, $username, $role)) {
            delete_dynamic_event($index);
            $event_status = $t['event_deleted'];
        }
    }
}

// ── POST: apply to attend an event (any signed-in member) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'apply_to_event') {
    if ($username) {
        $index = (int)($_POST['event_index'] ?? -1);
        $events_page_status = apply_to_event($index, $username)
            ? $t['event_apply_success']
            : $t['event_apply_error'];
    }
}

// ── POST: withdraw your own application from an event ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'withdraw_from_event') {
    if ($username) {
        $index = (int)($_POST['event_index'] ?? -1);
        if (withdraw_from_event($index, $username)) {
            $events_page_status = $t['event_withdrawn'];
        }
    }
}

// ── POST: confirm an event applicant (GM/Admin) ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_event_applicant') {
    if (can_create_events($role)) {
        $index = (int)($_POST['event_index'] ?? -1);
        $applicant = $_POST['applicant_username'] ?? '';
        $events_page_status = confirm_event_applicant($index, $applicant, $username)
            ? $t['event_confirm_success']
            : $t['event_confirm_error'];
    }
}

// ── POST: add a library catalog item (GM/Admin) ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_library_item') {
    if (can_manage_library($role)) {
        $title = trim($_POST['title'] ?? '');
        $type = normalize_library_type($_POST['type'] ?? '');
        $genre = normalize_library_genre($_POST['genre'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $image = trim($_POST['image'] ?? '');
        if ($title === '' || $description === '') {
            $library_status = $t['library_missing_fields'];
        } else {
            add_library_item($title, $type, $description, $link, $image, $genre);
            $library_status = $t['library_item_added'];
        }
    }
}

// ── POST: edit a library catalog item (GM/Admin) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        $title = trim($_POST['title'] ?? '');
        $type = normalize_library_type($_POST['type'] ?? '');
        $genre = normalize_library_genre($_POST['genre'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $image = trim($_POST['image'] ?? '');
        if ($title === '' || $description === '') {
            $library_status = $t['library_missing_fields'];
        } else {
            update_library_item($index, $title, $type, $description, $link, $image, $genre);
            $library_status = $t['library_item_updated'];
        }
    }
}

// ── POST: delete a library catalog item (GM/Admin) ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        delete_library_item($index);
        $library_status = $t['library_item_deleted'];
    }
}

// ── POST: reserve a library item (any signed-in member) ─────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reserve_library_item') {
    if ($username) {
        $index = (int)($_POST['item_index'] ?? -1);
        $library_status = reserve_library_item($index, $username)
            ? $t['library_reserve_success']
            : $t['library_reserve_error'];
    }
}

// ── POST: approve a library loan (GM/Admin) ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        $before = load_library_items()[$index] ?? null;
        approve_library_item($index, $username);
        $library_status = $t['library_approve_success'];
        // Tell the member — unless the approver approved their own reservation.
        if ($before && !empty($before['reserved_by']) && empty($before['approved_by']) && $before['reserved_by'] !== $username) {
            add_notification($before['reserved_by'], 'loan_approved', $before['title'] ?? '');
        }
    }
}

// ── POST: a member clears their notifications (the X in the navigation) ─────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_notifications' && $username) {
    clear_notifications($username);
}

// ── POST: reject a pending library reservation (GM/Admin) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject_library_reservation') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        $library_status = reject_library_reservation($index, $username)
            ? $t['library_reject_success']
            : $t['library_reject_error'];
    }
}

// ── POST: release a library item back to the shelves (GM/Admin) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'release_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        release_library_item($index, $username);
        $library_status = $t['library_release_success'];
    }
}

// ── POST: add user (Admin) ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_user') {
    if (can_manage_users($role)) {
        $new_username = trim($_POST['new_username'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $new_role = $_POST['new_role'] ?? 'Player';
        if ($new_username === '' || $new_password === '') {
            $adduser_status = $t['add_user_error_missing'];
        } elseif (username_format_error($new_username)) {
            $adduser_status = sprintf($t['username_error_format'], USERNAME_MIN_LENGTH, USERNAME_MAX_LENGTH);
        } elseif ($policy_error = password_policy_error($new_password, $new_username)) {
            $adduser_status = sprintf($t[$policy_error], PASSWORD_MIN_LENGTH);
        } else {
            try {
                create_user($new_username, $new_password, $new_role);
                $adduser_status = $t['add_user_success'];
            } catch (InvalidArgumentException $e) {
                $adduser_status = $t['add_user_error_exists'];
            }
        }
    }
}

// ── POST: save the Members table — roles and notes of all rows (Admin) ──────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_members') {
    if (can_manage_users($role)) {
        $members_rows = is_array($_POST['members'] ?? null) ? $_POST['members'] : [];
        $members_result = update_members($members_rows);
        if ($members_result['error']) {
            $role_status = sprintf($t[$members_result['error']], $members_result['name'], USERNAME_MAX_LENGTH);
        } else {
            foreach ($members_result['renames'] as $old_name => $new_name) {
                rename_member_in_library($old_name, $new_name);
                rename_member_in_events($old_name, $new_name);
                rename_member_in_password_resets($old_name, $new_name);
                rename_member_in_notifications($old_name, $new_name);
                if ($old_name === $username) { // an Admin renamed their own account
                    $_SESSION['username'] = $username = $new_name;
                }
            }
            $role_status = $t['role_saved'];
        }
    }
}

// ── POST: delete a member (Admin) ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_user') {
    if (can_manage_users($role)) {
        $target = $_POST['target_username'] ?? '';
        $delete_error = delete_user($target, $username);
        if ($delete_error) {
            $role_status = $t[$delete_error];
        } else {
            reject_password_reset($target);        // drop a pending reset request, if any
            clear_notifications($target);
            clear_pending_reservations_of($target, $username); // unapproved reservations go back on the shelf
            $role_status = sprintf($t['delete_user_success'], $target);
        }
    }
}

// ── POST: request a password reset (public — an Admin must approve it) ──────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_password_reset') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (is_rate_limited($ip, 'reset')) {
        $reset_request_error = sprintf($t['reset_request_rate_limited'], seconds_until_retry($ip, 'reset'));
    } else {
        record_failed_attempt($ip, 'reset');
        if (trim($_POST['username'] ?? '') === '') {
            $reset_request_error = $t['reset_request_error_missing'];
        } else {
            // Same message whether or not the username exists — see add_password_reset_request().
            add_password_reset_request($_POST['username']);
            $reset_request_message = $t['reset_request_success'];
        }
    }
}

// ── POST: choose a new password after logging in with a temporary one ───────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password' && $username) {
    $new_password = $_POST['new_password'] ?? '';
    if ($policy_error = password_policy_error($new_password, $username)) {
        $change_password_error = sprintf($t[$policy_error], PASSWORD_MIN_LENGTH);
    } elseif ($new_password !== ($_POST['new_password_confirm'] ?? '')) {
        $change_password_error = $t['change_password_error_mismatch'];
    } else {
        set_user_password($username, $new_password, false);
        $_SESSION['must_change_password'] = false;
        $must_change_password = false;
    }
}

// ── POST: approve / reject a password reset request (Admin) ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve_password_reset') {
    if (can_manage_users($role)) {
        $reset_temp_username = $_POST['reset_username'] ?? '';
        $reset_temp_password = approve_password_reset($reset_temp_username);
        if ($reset_temp_password === null) {
            $reset_admin_status = $t['reset_approve_error'];
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject_password_reset') {
    if (can_manage_users($role)) {
        reject_password_reset($_POST['reset_username'] ?? '');
        $reset_admin_status = $t['reset_rejected_status'];
    }
}

// ── POST: approve a pending sign-up (Admin) ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve_signup') {
    if (can_manage_users($role)) {
        $index = (int)($_POST['signup_index'] ?? -1);
        $signup_admin_status = approve_signup($index)
            ? $t['signup_approved_status']
            : $t['signup_approve_error'];
    }
}

// ── POST: reject a pending sign-up (Admin) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject_signup') {
    if (can_manage_users($role)) {
        $index = (int)($_POST['signup_index'] ?? -1);
        reject_signup($index);
        $signup_admin_status = $t['signup_rejected_status'];
    }
}

?>
<!DOCTYPE html>
<html lang="<?= h($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= h($TXT['en']['meta_description']) ?>">
    <title>Portal RPG Society</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div id="bg-scene" aria-hidden="true">
    <div id="embers" class="embers" aria-hidden="true"></div>
</div>

<div id="page">
    <header id="site-header" role="banner">
        <a href="index.php" class="site-brand" aria-label="Portal RPG Society">
            <img src="assets/img/drustvo-portal-logo-majca2.webp" alt="Portal RPG Society" class="site-logo-img">
        </a>
        <nav id="main-nav" role="navigation" aria-label="Main navigation">
            <?= main_nav($t['nav'], $username, $t, $page, $role, 'index.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>
        </nav>
    </header>

<?php if ($must_change_password): ?>
    <?php include __DIR__ . '/includes/page_change_password.php'; ?>
<?php endif; ?>

<?php if ($page === 'login'): ?>
    <?php if ($username): ?>
        <?php include __DIR__ . '/includes/page_manage.php'; ?>
    <?php else: ?>
        <?php include __DIR__ . '/includes/page_login.php'; ?>
    <?php endif; ?>
<?php elseif ($page === 'manage'): ?>
    <?php if ($username): ?>
        <?php include __DIR__ . '/includes/page_manage.php'; ?>
    <?php else: ?>
        <?php include __DIR__ . '/includes/page_login.php'; ?>
    <?php endif; ?>
<?php elseif ($page === 'library'): ?>
    <?php include __DIR__ . '/includes/page_library.php'; ?>
<?php elseif ($page === 'events'): ?>
    <?php include __DIR__ . '/includes/page_events.php'; ?>
<?php else: ?>
    <?php include __DIR__ . '/includes/page_home.php'; ?>
<?php endif; ?>
</div>

<script src="assets/script.js"></script>
</body>
</html>
