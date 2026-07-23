<?php
/** Events page — public quest calendar. Members apply, GM/Admin confirm. */

$all_stored_events = load_dynamic_events();

$month_param = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month_param)) {
    $month_param = date('Y-m');
}
$cal_year = (int)substr($month_param, 0, 4);
$cal_month = (int)substr($month_param, 5, 2);
$cal_ts = mktime(0, 0, 0, $cal_month, 1, $cal_year);
$prev_month = date('Y-m', strtotime('-1 month', $cal_ts));
$next_month = date('Y-m', strtotime('+1 month', $cal_ts));
$month_label = ($MONTH_NAMES[$lang][sprintf('%02d', $cal_month)] ?? $cal_month) . ' ' . $cal_year;

$events_by_day = [];
$month_events = [];
$undated_events = [];
foreach ($all_stored_events as $i => $ev) {
    if (empty($ev['date'])) {
        $undated_events[$i] = $ev;
        continue;
    }
    if (substr($ev['date'], 0, 7) === $month_param) {
        $day_num = (int)substr($ev['date'], 8, 2);
        $events_by_day[$day_num][$i] = $ev;
        $month_events[$i] = $ev;
    }
}

// Newest first (top-left in the card grid); uasort/krsort keep the original
// stored index as the key, since edit/delete/apply forms rely on it.
uasort($month_events, fn($a, $b) => strcmp(
    ($b['date'] ?? '') . ($b['hour'] ?? ''),
    ($a['date'] ?? '') . ($a['hour'] ?? '')
));
krsort($undated_events);

$today_str = date('Y-m-d');

$event_hour_options = [];
for ($hh = 8; $hh <= 23; $hh++) {
    $event_hour_options[] = sprintf('%02d:00', $hh);
}
$event_game_items = array_filter(load_library_items(), fn($it) => ($it['type'] ?? '') === 'game');
?>
    <section id="events-calendar" class="section-clear">
        <div class="container">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['events_page_subtitle']) ?></p>
            <?php if ($events_page_status): ?>
                <p style="text-align:center;color:var(--gold-light);margin-bottom:1.5rem;"><?= h($events_page_status) ?></p>
            <?php endif; ?>
            <?php if ($event_status): ?>
                <p style="text-align:center;color:var(--gold-light);margin-bottom:1.5rem;"><?= h($event_status) ?></p>
            <?php endif; ?>

            <div class="cal-nav">
                <a href="index.php?page=events&amp;month=<?= h($prev_month) ?>" class="btn-secondary"><?= h($t['cal_prev']) ?></a>
                <span class="cal-month-label"><?= h($month_label) ?></span>
                <a href="index.php?page=events&amp;month=<?= h($next_month) ?>" class="btn-secondary"><?= h($t['cal_next']) ?></a>
            </div>

            <?php if (can_create_events($role)): ?>
                <p class="library-empty-note"><?= h($t['events_click_to_create']) ?></p>
            <?php endif; ?>

            <?= calendar_grid($cal_year, $cal_month, $events_by_day, $t['weekday_labels'], $today_str, $username, $role) ?>

            <h3 class="card-title" style="margin-top:2.5rem;text-align:center;"><?= h($month_label) ?></h3>
            <?= render_events_detail_list($month_events, $t, $username, $role, $t['events_no_this_month']) ?>

            <?php if (!empty($undated_events)): ?>
                <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['events_undated_title']) ?></h3>
                <?= render_events_detail_list($undated_events, $t, $username, $role, '') ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if (can_create_events($role)): ?>
    <div id="event-create-modal" class="modal-overlay" aria-hidden="true">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="event-create-heading">
            <button type="button" class="modal-close" id="event-create-close" aria-label="<?= h($t['modal_close']) ?>">&times;</button>
            <h3 class="card-title" id="event-create-heading" data-title-edit="<?= h($t['event_edit_title']) ?>"><?= h($t['create_event_title']) ?></h3>
            <form method="post" action="index.php?page=events&amp;month=<?= h($month_param) ?>" id="popup-event-form" style="display:grid;gap:1rem;margin-top:1rem;">
                <input type="hidden" id="popup-event-action" name="action" value="add_event">
                <input type="hidden" id="popup-event-index" name="event_index" value="">
                <div>
                    <label class="rune-label" for="popup-event-date"><?= h($t['event_date_label']) ?></label>
                    <input class="rune-input" type="date" id="popup-event-date" name="date" min="<?= h(date('Y-m-d')) ?>">
                </div>
                <div>
                    <label class="rune-label" for="popup-event-name"><?= h($t['event_name_label']) ?></label>
                    <input class="rune-input" type="text" id="popup-event-name" name="name">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div>
                        <label class="rune-label" for="popup-event-hour"><?= h($t['event_hour_label']) ?></label>
                        <input class="rune-input" type="text" id="popup-event-hour" name="hour" list="popup-event-hour-options"
                               pattern="([01]\d|2[0-3]):[0-5]\d" maxlength="5" placeholder="HH:MM" title="<?= h($t['event_hour_label']) ?>: HH:MM"
                               style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                        <datalist id="popup-event-hour-options">
                            <?php foreach ($event_hour_options as $hour_opt): ?>
                                <option value="<?= h($hour_opt) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div>
                        <label class="rune-label" for="popup-event-table"><?= h($t['event_table_label']) ?></label>
                        <select class="rune-select" id="popup-event-table" name="table"
                                style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                            <?php for ($table_num = 1; $table_num <= 3; $table_num++): ?>
                                <option value="<?= $table_num ?>"><?= h(sprintf($t['event_table_option'], $table_num)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="rune-label" for="popup-event-game"><?= h($t['event_game_label']) ?></label>
                    <select class="rune-select" id="popup-event-game" name="library_item_index"
                            style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                        <option value=""><?= h($t['event_game_none']) ?></option>
                        <?php foreach ($event_game_items as $gi => $gitem): ?>
                            <option value="<?= h($gi) ?>"><?= h($gitem['title'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="rune-label" for="popup-event-description"><?= h($t['event_description_label']) ?></label>
                    <textarea class="rune-textarea" id="popup-event-description" name="description" style="min-height:70px;"></textarea>
                </div>
                <div>
                    <label class="rune-label" for="popup-event-max-players"><?= h($t['event_max_players_label']) ?></label>
                    <select class="rune-select" id="popup-event-max-players" name="max_players"
                            style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                        <option value=""><?= h($t['event_max_players_none']) ?></option>
                        <?php for ($mp = 1; $mp <= 10; $mp++): ?>
                            <option value="<?= $mp ?>" <?= $mp === 1 ? 'selected' : '' ?>><?= $mp ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="checkbox-row">
                    <input type="checkbox" id="popup-event-is-public" name="is_public" value="1" checked>
                    <label class="rune-label" for="popup-event-is-public"><?= h($t['event_public_label']) ?></label>
                </div>
                <div class="checkbox-row" id="popup-event-signup-row">
                    <input type="checkbox" id="popup-event-sign-me-up" name="sign_me_up" value="1" checked>
                    <label class="rune-label" for="popup-event-sign-me-up"><?= h($t['event_signup_me_label']) ?></label>
                </div>
                <div style="text-align:center;">
                    <button type="submit" class="btn-primary" id="popup-event-submit-btn" data-label-edit="<?= h($t['event_save_button']) ?>"><?= h($t['event_add_button']) ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
