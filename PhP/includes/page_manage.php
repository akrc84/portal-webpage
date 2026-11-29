<?php
/** Manage (Council Chamber) page content — included from index.php. */

$role_label = $ROLE_LABELS[$lang][$role] ?? $role;

$manage_tabs = [];
if (EVENTS_ENABLED && can_create_events($role)) {
    $manage_tabs['events'] = $t['tab_events'];
}
if (can_manage_library($role)) {
    $all_library_items = load_library_items();
    // Keys are kept: they are the stored item indexes the action forms post back.
    $pending_reservations = array_filter($all_library_items, fn($it) => !empty($it['reserved_by']) && empty($it['approved_by']));
    $active_loans = array_filter($all_library_items, fn($it) => !empty($it['reserved_by']) && !empty($it['approved_by']));
    $manage_tabs['library'] = $t['tab_library'];
    $manage_tabs['reservations'] = $t['tab_reservations'] . ' (' . count($pending_reservations) . ')';
    $manage_tabs['loans'] = $t['tab_loans'] . ' (' . count($active_loans) . ')';
}
if (can_manage_users($role)) {
    $manage_tabs['users'] = $t['tab_users'];
}
$requested_tab = $_GET['tab'] ?? $_POST['tab'] ?? null;
$active_tab = isset($manage_tabs[$requested_tab]) ? $requested_tab : array_key_first($manage_tabs);
?>
    <section id="manage" class="section-clear">
        <div class="container" style="max-width:<?= in_array($active_tab, ['library', 'users'], true) ? '1000px' : '760px' ?>;">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;">
                <?= h(sprintf($t['welcome_back'], $username, $role_label)) ?>
            </p>

            <?php if ($role === 'Player'): ?>
                <p style="text-align:center;opacity:.8;font-style:italic;"><?= h($t['readonly_notice']) ?></p>
            <?php endif; ?>

            <?php if (!empty($manage_tabs)): ?>
            <div class="manage-tabs">
                <div class="manage-tab-nav" role="tablist">
                    <?php foreach ($manage_tabs as $key => $label): ?>
                        <a href="index.php?page=manage&amp;tab=<?= h($key) ?>"
                           class="manage-tab-btn<?= $key === $active_tab ? ' active' : '' ?>"
                           data-tab-target="<?= h($key) ?>" role="tab"><?= h($label) ?></a>
                    <?php endforeach; ?>
                </div>

                <?php if (EVENTS_ENABLED && can_create_events($role)): ?>
                <div class="manage-tab-panel<?= $active_tab === 'events' ? ' active' : '' ?>" data-tab-panel="events">
                    <?php
                        $sorted_dynamic_events = load_dynamic_events();
                        uasort($sorted_dynamic_events, fn($a, $b) => strcmp(
                            ($b['date'] ?? '') . ($b['hour'] ?? ''),
                            ($a['date'] ?? '') . ($a['hour'] ?? '')
                        ));
                    ?>
                    <?= render_dynamic_events_manage_list($sorted_dynamic_events, $t, $t['no_dynamic_events'], $username, $role) ?>
                </div>
                <?php endif; ?>

                <?php if (can_manage_library($role)): ?>
                <div class="manage-tab-panel<?= $active_tab === 'library' ? ' active' : '' ?>" data-tab-panel="library">
                    <h3 class="card-title" style="margin-top:1.5rem;"><?= h($t['library_add_title']) ?></h3>
                    <form method="post" action="index.php?page=manage" style="display:grid;gap:1.1rem;margin-top:1rem;">
                        <input type="hidden" name="action" value="add_library_item">
                        <input type="hidden" name="tab" value="library">
                        <div>
                            <label class="rune-label" for="library-title"><?= h($t['library_item_title_label']) ?></label>
                            <input class="rune-input" type="text" id="library-title" name="title">
                        </div>
                        <div>
                            <label class="rune-label" for="library-type"><?= h($t['library_item_type_label']) ?></label>
                            <select class="rune-select" id="library-type" name="type"
                                    style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                <?php foreach ($t['library_types'] as $value => $label): ?>
                                    <option value="<?= h($value) ?>"><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="rune-label" for="library-genre"><?= h($t['library_item_genre_label']) ?></label>
                            <select class="rune-select" id="library-genre" name="genre"
                                    style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                <?php foreach ($t['library_genres'] as $value => $label): ?>
                                    <option value="<?= h($value) ?>"<?= $value === 'other' ? ' selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="rune-label" for="library-description"><?= h($t['library_item_description_label']) ?></label>
                            <textarea class="rune-textarea" id="library-description" name="description" style="min-height:80px;"></textarea>
                        </div>
                        <div>
                            <label class="rune-label" for="library-link"><?= h($t['library_item_link_label']) ?></label>
                            <input class="rune-input" type="url" id="library-link" name="link">
                        </div>
                        <div>
                            <label class="rune-label" for="library-image"><?= h($t['library_item_image_label']) ?></label>
                            <input class="rune-input" type="url" id="library-image" name="image">
                        </div>
                        <div style="text-align:center;">
                            <button type="submit" class="btn-primary"><?= h($t['library_add_button']) ?></button>
                        </div>
                        <?php if ($library_status && $active_tab === 'library'): ?>
                            <div class="form-error js-flash" style="color:var(--gold-light);"><?= h($library_status) ?></div>
                        <?php endif; ?>
                    </form>

                    <h3 class="card-title" style="margin-top:2.5rem;text-align:center;"><?= h($t['library_catalog_title']) ?></h3>
                    <?php
                        $manage_filters = library_filters_from_request();
                        $manage_items = filter_library_items($all_library_items, $manage_filters);
                        $manage_action_url = library_filter_url(['page' => 'manage', 'tab' => 'library'], $manage_filters);
                    ?>
                    <?= render_library_filter_form($t, $manage_filters, ['page' => 'manage', 'tab' => 'library'], 'manage-library', '.library-manage-list > .library-manage-row') ?>
                    <?= render_library_manage_list($manage_items, $t,
                            library_filters_active($manage_filters) ? $t['library_no_results'] : $t['library_empty'],
                            $manage_action_url) ?>
                    <?php if (!empty($manage_items)): ?>
                        <p id="manage-library-no-results" class="library-empty-note" style="display:none;"><?= h($t['library_no_results']) ?></p>
                    <?php endif; ?>
                </div>

                <?php foreach (['reservations' => $pending_reservations, 'loans' => $active_loans] as $loan_tab => $loan_items): ?>
                <div class="manage-tab-panel<?= $active_tab === $loan_tab ? ' active' : '' ?>" data-tab-panel="<?= h($loan_tab) ?>">
                    <?php if ($library_status && $active_tab === $loan_tab): ?>
                        <p class="role-status js-flash" style="text-align:center;margin-top:1rem;"><?= h($library_status) ?></p>
                    <?php endif; ?>
                    <?= render_library_loans_list($loan_items, $loan_tab, $t) ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>

                <?php if (can_manage_users($role)): ?>
                <div class="manage-tab-panel<?= $active_tab === 'users' ? ' active' : '' ?>" data-tab-panel="users">
                    <h3 class="card-title" style="margin-top:1.5rem;"><?= h($t['pending_signups_title']) ?></h3>
                    <?php if ($signup_admin_status): ?>
                        <p class="role-status" style="text-align:center;"><?= h($signup_admin_status) ?></p>
                    <?php endif; ?>
                    <?= render_pending_signups_list(load_pending_signups(), $t) ?>

                    <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['reset_requests_title']) ?></h3>
                    <?php if ($reset_temp_password !== null): ?>
                        <div class="form-confirmation visible temp-password-box" id="temp-password-box">
                            <button type="button" class="modal-close js-temp-password-close" aria-label="<?= h($t['modal_close']) ?>">&times;</button>
                            <?= h(sprintf($t['reset_temp_password_intro'], $reset_temp_username)) ?>
                            <code class="temp-password"><?= h($reset_temp_password) ?></code>
                            <span class="library-admin-info" style="display:block;"><?= h($t['reset_temp_password_note']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($reset_admin_status): ?>
                        <p class="role-status" style="text-align:center;"><?= h($reset_admin_status) ?></p>
                    <?php endif; ?>
                    <?= render_password_reset_requests_list(load_password_reset_requests(), $t) ?>

                    <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['users_title']) ?></h3>
                    <?php $member_list = list_users(); ?>
                    <form method="post" action="index.php?page=manage">
                        <input type="hidden" name="action" value="update_members">
                        <input type="hidden" name="tab" value="users">
                        <?php foreach ($member_list as $mi => $u): ?>
                            <div class="user-row">
                                <input type="hidden" name="members[<?= $mi ?>][username]" value="<?= h($u['username']) ?>">
                                <?php if (can_rename_user($u['username'])): ?>
                                    <span class="user-name-edit">
                                        <input type="text" name="members[<?= $mi ?>][new_username]" class="rune-input user-name-input"
                                               value="<?= h($u['username']) ?>" maxlength="<?= USERNAME_MAX_LENGTH ?>" required
                                               aria-label="<?= h(sprintf($t['user_name_label'], $u['username'])) ?>">
                                        <?php if ($u['username'] === $username): ?><span class="user-row-name"><?= h($t['user_row_you']) ?></span><?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="user-row-name">
                                        <?= h($u['username']) ?><?= $u['username'] === $username ? ' ' . h($t['user_row_you']) : '' ?>
                                    </span>
                                <?php endif; ?>
                                <select name="members[<?= $mi ?>][role]" class="rune-select user-role-select"
                                        aria-label="<?= h($t['role_col']) ?>"
                                        style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                    <?php foreach (ROLES as $r): ?>
                                        <option value="<?= h($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>>
                                            <?= h($ROLE_LABELS[$lang][$r]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="members[<?= $mi ?>][note]" class="rune-input user-note-input"
                                       value="<?= h($u['note']) ?>" maxlength="<?= USER_NOTE_MAX_LENGTH ?>"
                                       placeholder="<?= h($t['user_note_placeholder']) ?>"
                                       aria-label="<?= h(sprintf($t['user_note_label'], $u['username'])) ?>">
                                <?php if ($u['username'] !== $username): ?>
                                    <button type="submit" form="delete-user-<?= h(md5($u['username'])) ?>"
                                            class="btn-secondary role-save-btn event-delete-btn"><?= h($t['delete_user_button']) ?></button>
                                <?php else: ?>
                                    <span></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div style="text-align:center;margin-top:1.5rem;">
                            <button type="submit" class="btn-primary"><?= h($t['members_save_button']) ?></button>
                        </div>
                    </form>
                    <?php /* Delete forms live outside the table form (forms can't nest); the row buttons target them via form="…". */ ?>
                    <?php foreach ($member_list as $u): ?>
                        <?php if ($u['username'] !== $username): ?>
                            <form method="post" action="index.php?page=manage" id="delete-user-<?= h(md5($u['username'])) ?>"
                                  class="js-confirm" data-confirm="<?= h(sprintf($t['delete_user_confirm'], $u['username'])) ?>" hidden>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="tab" value="users">
                                <input type="hidden" name="target_username" value="<?= h($u['username']) ?>">
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($role_status): ?>
                        <p class="role-status" style="text-align:center;"><?= h($role_status) ?></p>
                    <?php endif; ?>

                    <h3 class="card-title" style="margin-top:2rem;"><?= h($t['add_user_title']) ?></h3>
                    <form method="post" action="index.php?page=manage" style="display:grid;gap:1.1rem;margin-top:1rem;">
                        <input type="hidden" name="action" value="add_user">
                        <input type="hidden" name="tab" value="users">
                        <div>
                            <label class="rune-label" for="adduser-username"><?= h($t['add_user_username_label']) ?></label>
                            <input class="rune-input" type="text" id="adduser-username" name="new_username">
                        </div>
                        <div>
                            <label class="rune-label" for="adduser-password"><?= h($t['add_user_password_label']) ?></label>
                            <input class="rune-input" type="text" id="adduser-password" name="new_password" minlength="<?= PASSWORD_MIN_LENGTH ?>">
                            <p class="library-admin-info password-hint"><?= h(sprintf($t['password_policy_hint'], PASSWORD_MIN_LENGTH)) ?></p>
                        </div>
                        <div>
                            <label class="rune-label" for="adduser-role"><?= h($t['add_user_role_label']) ?></label>
                            <select name="new_role" id="adduser-role" class="rune-select"
                                    style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                <?php foreach (ROLES as $r): ?>
                                    <option value="<?= h($r) ?>" <?= $r === 'Player' ? 'selected' : '' ?>><?= h($ROLE_LABELS[$lang][$r]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="text-align:center;">
                            <button type="submit" class="btn-primary"><?= h($t['add_user_button']) ?></button>
                        </div>
                        <?php if ($adduser_status): ?>
                            <div class="form-error" style="color:var(--gold-light);"><?= h($adduser_status) ?></div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
