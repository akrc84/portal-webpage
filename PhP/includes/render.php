<?php
/**
 * Portal RPG Society — shared HTML-building helpers.
 *
 * PHP doesn't auto-escape output the way Dash/React does, so every value
 * that ever came from a user (join form, GM-posted events, admin-added
 * usernames) MUST go through h() before landing in HTML.
 */

function h($s) {
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function event_item($ev) {
    $description = '';
    if (!empty($ev['description'])) {
        $description = '<p class="event-description">' . h($ev['description']) . '</p>';
    }
    return '<li class="event-item">'
        . '<div class="event-date">'
        . '<span class="event-day">' . h($ev['day']) . '</span>'
        . '<span class="event-month">' . h($ev['month']) . '</span>'
        . '</div>'
        . '<div class="event-info">'
        . '<p class="event-name">' . h($ev['name']) . '</p>'
        . '<p class="event-detail">📍 ' . h($ev['detail']) . '</p>'
        . $description
        . '</div>'
        . '</li>';
}

/** Whether $username/$role may edit or delete this dynamic event (Admin, or the GM who created it). */
function can_manage_own_event($ev, $username, $role) {
    return $role === 'Admin' || ($ev['created_by'] ?? null) === $username;
}

/** data-* attributes carrying an event's editable fields, read by script.js to populate the edit popup. */
function event_edit_data_attrs($ev, $i) {
    $is_public = array_key_exists('is_public', $ev) ? (bool)$ev['is_public'] : true;
    return ' data-event-index="' . h($i) . '"'
        . ' data-event-date="' . h($ev['date'] ?? '') . '"'
        . ' data-event-name="' . h($ev['name'] ?? '') . '"'
        . ' data-event-hour="' . h($ev['hour'] ?? '') . '"'
        . ' data-event-table="' . h($ev['table'] ?? '') . '"'
        . ' data-event-description="' . h($ev['description'] ?? '') . '"'
        . ' data-event-max-players="' . h($ev['max_players'] ?? '') . '"'
        . ' data-event-is-public="' . ($is_public ? '1' : '0') . '"'
        . ' data-event-game="' . h($ev['game'] ?? '') . '"';
}

/** $events_by_day maps day-number => [original event index => event array]. */
function calendar_grid($year, $month, $events_by_day, $weekday_labels, $today_str, $username, $role) {
    $first_ts = mktime(0, 0, 0, $month, 1, $year);
    $days_in_month = (int)date('t', $first_ts);
    $leading_blanks = (int)date('N', $first_ts) - 1; // Monday = 1

    $html = '<div class="cal-grid">';
    foreach ($weekday_labels as $wd) {
        $html .= '<div class="cal-weekday">' . h($wd) . '</div>';
    }
    for ($i = 0; $i < $leading_blanks; $i++) {
        $html .= '<div class="cal-cell cal-empty"></div>';
    }
    for ($day = 1; $day <= $days_in_month; $day++) {
        $date_str = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $html .= '<div class="cal-cell' . ($date_str === $today_str ? ' cal-today' : '') . '" data-date="' . h($date_str) . '">'
            . '<span class="cal-day-num">' . $day . '</span>';
        if (!empty($events_by_day[$day])) {
            foreach ($events_by_day[$day] as $ev_index => $ev) {
                $can_edit = can_manage_own_event($ev, $username, $role);
                $html .= '<a href="#event-' . h($ev_index) . '" class="cal-event-pill' . ($can_edit ? ' cal-event-pill-editable' : '') . '"'
                    . ($can_edit ? event_edit_data_attrs($ev, $ev_index) : '')
                    . '>' . h($ev['name']) . '</a>';
            }
        }
        $html .= '</div>';
    }
    $trailing_blanks = (7 - (($leading_blanks + $days_in_month) % 7)) % 7;
    for ($i = 0; $i < $trailing_blanks; $i++) {
        $html .= '<div class="cal-cell cal-empty"></div>';
    }
    return $html . '</div>';
}

/**
 * Full event card for the Events/calendar page: apply button for members,
 * and — like the Library — applicant identities/timestamps are only ever
 * shown to GM/Admin. Everyone else just sees an aggregate applied/confirmed count.
 */
function event_detail_card($ev, $i, $t, $username, $role) {
    $applicants = $ev['applicants'] ?? [];
    $applied_count = count($applicants);
    $confirmed_count = 0;
    $my_application = null;
    foreach ($applicants as $a) {
        if (!empty($a['confirmed'])) {
            $confirmed_count++;
        }
        if (($a['username'] ?? null) === $username) {
            $my_application = $a;
        }
    }

    $max_players = $ev['max_players'] ?? null;
    // Events created before this field existed are treated as public, matching prior behavior.
    $is_public = array_key_exists('is_public', $ev) ? (bool)$ev['is_public'] : true;
    $is_full = $max_players !== null && $applied_count >= $max_players;
    $can_manage = can_manage_own_event($ev, $username, $role);

    $html = '<article class="feature-card event-detail-card' . ($can_manage ? ' event-detail-card-editable' : '') . '" id="event-' . h($i) . '"'
        . ($can_manage ? event_edit_data_attrs($ev, $i) : '') . '>'
        . '<h3 class="card-title">' . h($ev['name'] ?? '') . '</h3>'
        . '<p class="library-type">' . h($ev['day'] ?? '') . ' ' . h($ev['month'] ?? '') . '</p>'
        . '<p class="card-text">📍 ' . h($ev['detail'] ?? '') . '</p>';
    if (!empty($ev['description'])) {
        $html .= '<p class="card-text">' . h($ev['description']) . '</p>';
    }
    if (!empty($ev['game'])) {
        $html .= '<p class="card-text">🎲 ' . h($ev['game']) . '</p>';
    }
    if ($max_players !== null) {
        $html .= '<p class="library-type">' . h(sprintf($t['event_capacity'], $confirmed_count, $max_players)) . '</p>';
    }

    if ($username) {
        if ($my_application) {
            $confirmed = !empty($my_application['confirmed']);
            $html .= '<p class="library-status ' . ($confirmed ? 'library-status-available' : 'library-status-pending') . '">'
                . h($confirmed ? $t['event_confirmed_note'] : $t['event_applied_note'])
                . '</p>'
                . '<form method="post" action="index.php?page=events">'
                . '<input type="hidden" name="action" value="withdraw_from_event">'
                . '<input type="hidden" name="event_index" value="' . h($i) . '">'
                . '<button type="submit" class="btn-secondary">' . h($t['event_btn_withdraw']) . '</button>'
                . '</form>';
        } elseif (!$is_public) {
            $html .= '<p class="library-login-note">' . h($t['event_private_note']) . '</p>';
        } elseif ($is_full) {
            $html .= '<p class="library-login-note">' . h($t['event_full_note']) . '</p>';
        } else {
            $html .= '<form method="post" action="index.php?page=events">'
                . '<input type="hidden" name="action" value="apply_to_event">'
                . '<input type="hidden" name="event_index" value="' . h($i) . '">'
                . '<button type="submit" class="btn-secondary">' . h($t['event_btn_apply']) . '</button>'
                . '</form>';
        }
    } else {
        $html .= '<p class="library-login-note">' . h($t['event_login_to_apply']) . '</p>';
    }

    if (can_create_events($role)) {
        $html .= '<h4 class="card-title" style="margin-top:1.2rem;font-size:.8rem;">' . h($t['event_applicants_title']) . '</h4>';
        if (empty($applicants)) {
            $html .= '<p class="library-login-note">' . h($t['event_no_applicants']) . '</p>';
        } else {
            $html .= '<div class="event-applicants-list">';
            foreach ($applicants as $a) {
                $html .= '<div class="event-applicant-row">'
                    . '<span class="library-admin-info">' . h(sprintf($t['event_applicant_row'], $a['username'] ?? '', $a['applied_at'] ?? '')) . '</span>';
                if (!empty($a['confirmed'])) {
                    $html .= '<span class="library-admin-info">' . h(sprintf($t['event_applicant_confirmed'], $a['confirmed_by'] ?? '', $a['confirmed_at'] ?? '')) . '</span>';
                } else {
                    $html .= '<form method="post" action="index.php?page=events">'
                        . '<input type="hidden" name="action" value="confirm_event_applicant">'
                        . '<input type="hidden" name="event_index" value="' . h($i) . '">'
                        . '<input type="hidden" name="applicant_username" value="' . h($a['username'] ?? '') . '">'
                        . '<button type="submit" class="btn-secondary">' . h($t['event_btn_confirm']) . '</button>'
                        . '</form>';
                }
                $html .= '</div>';
            }
            $html .= '</div>';
        }
    } elseif ($applied_count > 0) {
        if ($max_players !== null) {
            $html .= '<p class="library-admin-info">' . h(sprintf($t['event_applicants_count_capped'], $applied_count, $confirmed_count, $max_players)) . '</p>';
        } else {
            $html .= '<p class="library-admin-info">' . h(sprintf($t['event_applicants_count'], $applied_count, $confirmed_count)) . '</p>';
        }
    }

    if ($can_manage) {
        $delete_form_id = 'event-card-delete-form-' . $i;
        $html .= '<form method="post" action="index.php?page=events" id="' . h($delete_form_id) . '" class="js-confirm" data-confirm="' . h($t['event_delete_confirm']) . '">'
            . '<input type="hidden" name="action" value="delete_event">'
            . '<input type="hidden" name="event_index" value="' . h($i) . '">'
            . '</form>'
            . '<button type="submit" form="' . h($delete_form_id) . '" class="btn-secondary event-delete-btn" style="margin-top:.6rem;">' . h($t['event_delete_button']) . '</button>';
    }

    return $html . '</article>';
}

function render_events_detail_list($events, $t, $username, $role, $empty_label) {
    if (empty($events)) {
        return $empty_label === '' ? '' : '<p style="opacity:.7;font-style:italic">' . h($empty_label) . '</p>';
    }
    $html = '<div class="card-grid">';
    foreach ($events as $i => $ev) {
        $html .= event_detail_card($ev, $i, $t, $username, $role);
    }
    return $html . '</div>';
}

/** Pending sign-up applications for Admin review — approve creates the account, reject drops it. */
function render_pending_signups_list($signups, $t) {
    if (empty($signups)) {
        return '<p style="opacity:.7;font-style:italic">' . h($t['pending_signups_empty']) . '</p>';
    }
    $html = '<div class="event-manage-list">';
    foreach ($signups as $i => $s) {
        $html .= '<div class="event-applicant-row">'
            . '<span class="library-admin-info">' . h(sprintf($t['signup_requested_row'], $s['username'] ?? '', $s['requested_at'] ?? '')) . '</span>'
            . '<div class="library-admin-actions">'
            . '<form method="post" action="index.php?page=manage">'
            . '<input type="hidden" name="action" value="approve_signup">'
            . '<input type="hidden" name="tab" value="users">'
            . '<input type="hidden" name="signup_index" value="' . h($i) . '">'
            . '<button type="submit" class="btn-secondary">' . h($t['signup_approve_button']) . '</button>'
            . '</form>'
            . '<form method="post" action="index.php?page=manage" class="js-confirm" data-confirm="' . h($t['signup_reject_confirm']) . '">'
            . '<input type="hidden" name="action" value="reject_signup">'
            . '<input type="hidden" name="tab" value="users">'
            . '<input type="hidden" name="signup_index" value="' . h($i) . '">'
            . '<button type="submit" class="btn-secondary event-delete-btn">' . h($t['signup_reject_button']) . '</button>'
            . '</form>'
            . '</div>'
            . '</div>';
    }
    return $html . '</div>';
}

/** Editable list of dynamic events for GM/Admin — each row can be saved or deleted in place. */
function render_dynamic_events_manage_list($events, $t, $empty_label, $username, $role) {
    if (empty($events)) {
        return '<p style="opacity:.7;font-style:italic">' . h($empty_label) . '</p>';
    }
    $html = '<div class="event-manage-list">';
    foreach ($events as $i => $ev) {
        $can_delete = $role === 'Admin' || ($ev['created_by'] ?? null) === $username;
        $delete_form_id = 'event-delete-form-' . $i;
        $html .= '<div class="event-manage-row">'
            . '<p class="event-manage-title"><strong>' . h($ev['date'] ?? '') . '</strong> — ' . h($ev['name'] ?? '') . '</p>'
            . '<div class="event-manage-detail-row">'
            . '<p class="event-manage-detail">' . h($ev['detail'] ?? '') . '</p>';
        if ($can_delete) {
            $html .= '<form method="post" action="index.php?page=manage" id="' . h($delete_form_id) . '" class="js-confirm" data-confirm="' . h($t['event_delete_confirm']) . '">'
                . '<input type="hidden" name="action" value="delete_event">'
                . '<input type="hidden" name="tab" value="events">'
                . '<input type="hidden" name="event_index" value="' . h($i) . '">'
                . '</form>'
                . '<button type="submit" form="' . h($delete_form_id) . '" class="btn-secondary event-delete-btn">' . h($t['event_delete_button']) . '</button>';
        }
        $html .= '</div>'
            . '<p class="event-manage-desc">' . h($ev['description'] ?? '') . '</p>'
            . '</div>';
    }
    return $html . '</div>';
}

/**
 * Public library item card. Reservation/loan details (who, when) are only
 * ever shown to GM/Admin — everyone else sees just the availability status.
 */
function library_item_card($item, $i, $t, $username, $role) {
    $reserved_by = $item['reserved_by'] ?? null;
    $approved_by = $item['approved_by'] ?? null;

    if (!$reserved_by) {
        $status_label = $t['library_status_available'];
        $status_class = 'library-status-available';
    } elseif (!$approved_by) {
        $status_label = $t['library_status_pending'];
        $status_class = 'library-status-pending';
    } else {
        $status_label = $t['library_status_borrowed'];
        $status_class = 'library-status-borrowed';
    }

    $is_book = ($item['type'] ?? '') === 'book';
    $type_label = $is_book ? $t['library_type_book'] : $t['library_type_game'];
    $icon = $is_book ? '📖' : '🎲';

    $thumb_src = !empty($item['image'])
        ? $item['image']
        : ($is_book ? 'assets/img/library-placeholder-book.svg' : 'assets/img/library-placeholder-game.svg');

    $html = '<article class="feature-card library-card">'
        . '<span class="card-icon" role="img" aria-label="' . h($type_label) . '">' . $icon . '</span>';
    $thumb = '<img class="library-thumb" src="' . h($thumb_src) . '" alt="' . h($item['title'] ?? '') . '" width="100" height="100">';
    $html .= !empty($item['link'])
        ? '<a class="library-thumb-link" href="' . h($item['link']) . '" target="_blank" rel="noopener noreferrer">' . $thumb . '</a>'
        : $thumb;
    $html .= '<h3 class="card-title">' . h($item['title'] ?? '') . '</h3>'
        . '<p class="library-type">' . h($type_label) . '</p>'
        . '<p class="card-text">' . h($item['description'] ?? '') . '</p>'
        . '<p class="library-status ' . $status_class . '">' . h($status_label) . '</p>';

    if (!$reserved_by) {
        if ($username) {
            $html .= '<form method="post" action="index.php?page=library">'
                . '<input type="hidden" name="action" value="reserve_library_item">'
                . '<input type="hidden" name="item_index" value="' . h($i) . '">'
                . '<button type="submit" class="btn-secondary">' . h($t['library_btn_reserve']) . '</button>'
                . '</form>';
        } else {
            $html .= '<p class="library-login-note">' . h($t['library_login_to_reserve']) . '</p>';
        }
    }

    if (can_manage_library($role)) {
        if ($reserved_by) {
            $html .= '<p class="library-admin-info">' . h(sprintf($t['library_reserved_by'], $reserved_by, $item['reserved_at'] ?? '')) . '</p>';
        }
        if ($approved_by) {
            $html .= '<p class="library-admin-info">' . h(sprintf($t['library_approved_by'], $approved_by, $item['approved_at'] ?? '')) . '</p>';
        }
        if ($reserved_by) {
            $html .= '<div class="library-admin-actions">';
            if (!$approved_by) {
                $html .= '<form method="post" action="index.php?page=library">'
                    . '<input type="hidden" name="action" value="approve_library_item">'
                    . '<input type="hidden" name="item_index" value="' . h($i) . '">'
                    . '<button type="submit" class="btn-secondary">' . h($t['library_btn_approve']) . '</button>'
                    . '</form>';
            }
            $html .= '<form method="post" action="index.php?page=library" class="js-confirm" data-confirm="' . h($t['library_release_confirm']) . '">'
                . '<input type="hidden" name="action" value="release_library_item">'
                . '<input type="hidden" name="item_index" value="' . h($i) . '">'
                . '<button type="submit" class="btn-secondary event-delete-btn">' . h($t['library_btn_release']) . '</button>'
                . '</form>'
                . '</div>';
        }
    }

    return $html . '</article>';
}

function render_library_list($items, $t, $username, $role, $empty_label) {
    if (empty($items)) {
        return '<p style="opacity:.7;font-style:italic">' . h($empty_label) . '</p>';
    }
    $html = '<div class="card-grid">';
    foreach ($items as $i => $item) {
        $html .= library_item_card($item, $i, $t, $username, $role);
    }
    return $html . '</div>';
}

/** Editable catalog list for GM/Admin — title/type/description only, no reservation state. */
function render_library_manage_list($items, $t, $empty_label) {
    if (empty($items)) {
        return '<p style="opacity:.7;font-style:italic">' . h($empty_label) . '</p>';
    }
    $html = '<div class="event-manage-list">';
    foreach ($items as $i => $item) {
        $edit_form_id = 'library-edit-form-' . $i;
        $delete_form_id = 'library-delete-form-' . $i;
        $type = ($item['type'] ?? '') === 'book' ? 'book' : 'game';
        $type_options = '';
        foreach (['game' => $t['library_type_game'], 'book' => $t['library_type_book']] as $value => $label) {
            $selected = $type === $value ? ' selected' : '';
            $type_options .= '<option value="' . h($value) . '"' . $selected . '>' . h($label) . '</option>';
        }
        $html .= '<div class="event-manage-row">'
            . '<form method="post" action="index.php?page=manage" id="' . h($edit_form_id) . '" class="library-edit-fields">'
            . '<input type="hidden" name="action" value="edit_library_item">'
            . '<input type="hidden" name="tab" value="library">'
            . '<input type="hidden" name="item_index" value="' . h($i) . '">'
            . '<select class="rune-select" name="type" style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">' . $type_options . '</select>'
            . '<input class="rune-input" type="text" name="title" value="' . h($item['title'] ?? '') . '">'
            . '<textarea class="rune-textarea" name="description">' . h($item['description'] ?? '') . '</textarea>'
            . '<input class="rune-input library-edit-link" type="url" name="link" placeholder="' . h($t['library_item_link_label']) . '" value="' . h($item['link'] ?? '') . '">'
            . '<input class="rune-input library-edit-link" type="url" name="image" placeholder="' . h($t['library_item_image_label']) . '" value="' . h($item['image'] ?? '') . '">'
            . '</form>'
            . '<form method="post" action="index.php?page=manage" id="' . h($delete_form_id) . '" class="js-confirm" data-confirm="' . h($t['library_delete_confirm']) . '">'
            . '<input type="hidden" name="action" value="delete_library_item">'
            . '<input type="hidden" name="tab" value="library">'
            . '<input type="hidden" name="item_index" value="' . h($i) . '">'
            . '</form>'
            . '<div class="event-manage-actions">'
            . '<button type="submit" form="' . h($delete_form_id) . '" class="btn-secondary event-delete-btn">' . h($t['library_delete_button']) . '</button>'
            . '<button type="submit" form="' . h($edit_form_id) . '" class="btn-secondary event-save-btn">' . h($t['library_save_button']) . '</button>'
            . '</div>'
            . '</div>';
    }
    return $html . '</div>';
}

function main_nav($nav_items, $username, $t, $page) {
    $html = '<ul>';
    foreach ($nav_items as [$label, $href]) {
        $item_page = preg_match('/[?&]page=([a-z]+)/', $href, $m) ? $m[1] : null;
        $attrs = ($item_page !== null && $item_page === $page) ? ' class="active" aria-current="page"' : '';
        $html .= '<li><a href="' . h($href) . '"' . $attrs . '>' . h($label) . '</a></li>';
    }
    if ($username) {
        $manage_attrs = $page === 'manage' ? ' class="active" aria-current="page"' : '';
        $html .= '<li><a href="index.php?page=manage"' . $manage_attrs . '>' . h($t['nav_manage']) . '</a></li>';
        $html .= '<li><a href="index.php?action=logout" class="nav-logout-btn">' . h($t['nav_logout']) . '</a></li>';
    } else {
        $login_attrs = $page === 'login' ? ' class="active" aria-current="page"' : '';
        $html .= '<li><a href="index.php?page=login"' . $login_attrs . '>' . h($t['nav_login']) . '</a></li>';
    }
    return $html . '</ul>';
}
