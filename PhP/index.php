<?php
/**
 * Portal RPG Society — PHP port
 * 80s DnD / Conan the Barbarian theme
 */

session_start();

require __DIR__ . '/includes/translations.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/events_store.php';
require __DIR__ . '/includes/library_store.php';
require __DIR__ . '/includes/signup_store.php';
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

$page = $_GET['page'] ?? 'home';
if (!in_array($page, ['home', 'login', 'manage', 'library', 'events'], true)) {
    $page = 'home';
}

$username = $_SESSION['username'] ?? null;
$role = $_SESSION['role'] ?? null;

$login_error = '';
$event_status = '';
$adduser_status = '';
$role_status = '';
$library_status = '';
$events_page_status = '';
$signup_error = '';
$signup_success = '';
$signup_admin_status = '';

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
    if (is_rate_limited($ip, 'signup')) {
        $signup_error = sprintf($t['signup_rate_limited'], seconds_until_retry($ip, 'signup'));
    } else {
        record_failed_attempt($ip, 'signup');
        $su_username = trim($_POST['username'] ?? '');
        $su_password = $_POST['password'] ?? '';
        if ($su_username === '' || $su_password === '') {
            $signup_error = $t['signup_error_missing'];
        } else {
            try {
                add_pending_signup($su_username, $su_password);
                $signup_success = $t['signup_success'];
            } catch (InvalidArgumentException $e) {
                $signup_error = $t['signup_error_exists'];
            }
        }
    }
}

// ── POST: create event (GM/Admin) — from the Manage form or the calendar popup ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_event') {
    if (can_create_events($role)) {
        $date = trim($_POST['date'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date_parts = [];
        $date_valid = preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $date, $date_parts) === 1;

        // The calendar popup submits hour + table (composed into detail) and an
        // optional library game; the classic Manage form submits detail directly.
        $hour = trim($_POST['hour'] ?? '');
        $table = trim($_POST['table'] ?? '');
        $game = '';
        if (($_POST['library_item_index'] ?? '') !== '') {
            $game_items = load_library_items();
            $game_idx = (int)$_POST['library_item_index'];
            if (isset($game_items[$game_idx]) && ($game_items[$game_idx]['type'] ?? '') === 'game') {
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

        if (!$date_valid || $name === '' || $detail === '' || $description === '') {
            $event_status = $t['event_missing_fields'];
        } else {
            $day = $date_parts[2];
            $month = $MONTH_ABBR[$lang][$date_parts[1]] ?? $date_parts[1];
            add_dynamic_event($date, $day, $month, $name, $detail, $description, $hour, $table, $game, $max_players, $is_public);
            $event_status = $t['event_added'];
        }
    }
}

// ── POST: edit an existing event (GM/Admin) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_event') {
    if (can_create_events($role)) {
        $index = (int)($_POST['event_index'] ?? -1);
        $date = trim($_POST['date'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $detail = trim($_POST['detail'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date_parts = [];
        $date_valid = preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $date, $date_parts) === 1;
        if (!$date_valid || $name === '' || $detail === '' || $description === '') {
            $event_status = $t['event_missing_fields'];
        } else {
            $day = $date_parts[2];
            $month = $MONTH_ABBR[$lang][$date_parts[1]] ?? $date_parts[1];
            update_dynamic_event($index, $date, $day, $month, $name, $detail, $description);
            $event_status = $t['event_updated'];
        }
    }
}

// ── POST: delete an existing event (GM/Admin) ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_event') {
    if (can_create_events($role)) {
        $index = (int)($_POST['event_index'] ?? -1);
        delete_dynamic_event($index);
        $event_status = $t['event_deleted'];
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
        $type = ($_POST['type'] ?? '') === 'book' ? 'book' : 'game';
        $description = trim($_POST['description'] ?? '');
        if ($title === '' || $description === '') {
            $library_status = $t['library_missing_fields'];
        } else {
            add_library_item($title, $type, $description);
            $library_status = $t['library_item_added'];
        }
    }
}

// ── POST: edit a library catalog item (GM/Admin) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        $title = trim($_POST['title'] ?? '');
        $type = ($_POST['type'] ?? '') === 'book' ? 'book' : 'game';
        $description = trim($_POST['description'] ?? '');
        if ($title === '' || $description === '') {
            $library_status = $t['library_missing_fields'];
        } else {
            update_library_item($index, $title, $type, $description);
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
        approve_library_item($index, $username);
        $library_status = $t['library_approve_success'];
    }
}

// ── POST: release a library item back to the shelves (GM/Admin) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'release_library_item') {
    if (can_manage_library($role)) {
        $index = (int)($_POST['item_index'] ?? -1);
        release_library_item($index);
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

// ── POST: change a user's role (Admin) ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_role') {
    if (can_manage_users($role)) {
        try {
            set_user_role($_POST['target_username'] ?? '', $_POST['target_role'] ?? '');
            $role_status = $t['role_saved'];
        } catch (InvalidArgumentException $e) {
            // silently ignore — unknown user or invalid role
        }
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
            <?= main_nav($t['nav'], $username, $t, $page) ?>
        </nav>
    </header>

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
