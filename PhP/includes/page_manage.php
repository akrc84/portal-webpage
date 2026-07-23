<?php
/** Manage (Council Chamber) page content — included from index.php. */

$role_label = $ROLE_LABELS[$lang][$role] ?? $role;

$manage_tabs = [];
if (can_create_events($role)) {
    $manage_tabs['events'] = $t['tab_events'];
}
if (can_manage_library($role)) {
    $manage_tabs['library'] = $t['tab_library'];
}
if (can_manage_users($role)) {
    $manage_tabs['users'] = $t['tab_users'];
}
$requested_tab = $_GET['tab'] ?? $_POST['tab'] ?? null;
$active_tab = isset($manage_tabs[$requested_tab]) ? $requested_tab : array_key_first($manage_tabs);
?>
    <section id="manage" class="section-clear">
        <div class="container" style="max-width:760px;">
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

                <?php if (can_create_events($role)): ?>
                <div class="manage-tab-panel<?= $active_tab === 'events' ? ' active' : '' ?>" data-tab-panel="events">
                    <h3 class="card-title" style="margin-top:1.5rem;"><?= h($t['create_event_title']) ?></h3>
                    <form method="post" action="index.php?page=manage" style="display:grid;gap:1.1rem;margin-top:1rem;">
                        <input type="hidden" name="action" value="add_event">
                        <input type="hidden" name="tab" value="events">
                        <div>
                            <label class="rune-label" for="event-date"><?= h($t['event_date_label']) ?></label>
                            <input class="rune-input" type="date" id="event-date" name="date" min="<?= h(date('Y-m-d')) ?>">
                        </div>
                        <div>
                            <label class="rune-label" for="event-name"><?= h($t['event_name_label']) ?></label>
                            <input class="rune-input" type="text" id="event-name" name="name">
                        </div>
                        <div>
                            <label class="rune-label" for="event-detail"><?= h($t['event_detail_label']) ?></label>
                            <input class="rune-input" type="text" id="event-detail" name="detail">
                        </div>
                        <div>
                            <label class="rune-label" for="event-description"><?= h($t['event_description_label']) ?></label>
                            <textarea class="rune-textarea" id="event-description" name="description" style="min-height:80px;"></textarea>
                        </div>
                        <div>
                            <label class="rune-label" for="event-max-players"><?= h($t['event_max_players_label']) ?></label>
                            <select class="rune-select" id="event-max-players" name="max_players"
                                    style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                <option value=""><?= h($t['event_max_players_none']) ?></option>
                                <?php for ($mp = 1; $mp <= 10; $mp++): ?>
                                    <option value="<?= $mp ?>" <?= $mp === 1 ? 'selected' : '' ?>><?= $mp ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="checkbox-row">
                            <input type="checkbox" id="event-is-public" name="is_public" value="1" checked>
                            <label class="rune-label" for="event-is-public"><?= h($t['event_public_label']) ?></label>
                        </div>
                        <div style="text-align:center;">
                            <button type="submit" class="btn-primary"><?= h($t['event_add_button']) ?></button>
                        </div>
                        <?php if ($event_status): ?>
                            <div class="form-error" style="color:var(--gold-light);"><?= h($event_status) ?></div>
                        <?php endif; ?>
                    </form>

                    <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['dynamic_events_title']) ?></h3>
                    <?php $upcoming_dynamic_events = array_filter(load_dynamic_events(), 'is_upcoming_event'); ?>
                    <?= render_dynamic_events_manage_list($upcoming_dynamic_events, $t, $t['no_dynamic_events']) ?>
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
                                <option value="sistem"><?= h($t['library_type_game']) ?></option>
                                <option value="namizna igra"><?= h($t['library_type_book']) ?></option>
                                <option value="knjiga"><?= h($t['library_type_book']) ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="rune-label" for="library-description"><?= h($t['library_item_description_label']) ?></label>
                            <textarea class="rune-textarea" id="library-description" name="description" style="min-height:80px;"></textarea>
                        </div>
                        <div style="text-align:center;">
                            <button type="submit" class="btn-primary"><?= h($t['library_add_button']) ?></button>
                        </div>
                        <?php if ($library_status): ?>
                            <div class="form-error" style="color:var(--gold-light);"><?= h($library_status) ?></div>
                        <?php endif; ?>
                    </form>

                    <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['library_catalog_title']) ?></h3>
                    <?= render_library_manage_list(load_library_items(), $t, $t['library_empty']) ?>
                </div>
                <?php endif; ?>

                <?php if (can_manage_users($role)): ?>
                <div class="manage-tab-panel<?= $active_tab === 'users' ? ' active' : '' ?>" data-tab-panel="users">
                    <h3 class="card-title" style="margin-top:1.5rem;"><?= h($t['pending_signups_title']) ?></h3>
                    <?php if ($signup_admin_status): ?>
                        <p class="role-status" style="text-align:center;"><?= h($signup_admin_status) ?></p>
                    <?php endif; ?>
                    <?= render_pending_signups_list(load_pending_signups(), $t) ?>

                    <h3 class="card-title" style="margin-top:2.5rem;"><?= h($t['users_title']) ?></h3>
                    <div>
                        <?php foreach (list_users() as $u): ?>
                            <form method="post" action="index.php?page=manage" class="user-row">
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="tab" value="users">
                                <input type="hidden" name="target_username" value="<?= h($u['username']) ?>">
                                <span class="user-row-name">
                                    <?= h($u['username']) ?><?= $u['username'] === $username ? '  (you)' : '' ?>
                                </span>
                                <select name="target_role" class="rune-select user-role-select"
                                        style="background:rgba(8,20,24,.9);border:1px solid rgba(201,162,39,.4);color:var(--bone);">
                                    <?php foreach (ROLES as $r): ?>
                                        <option value="<?= h($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>>
                                            <?= h($ROLE_LABELS[$lang][$r]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-secondary role-save-btn"><?= h($t['role_save_button']) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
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
                            <input class="rune-input" type="text" id="adduser-password" name="new_password">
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
