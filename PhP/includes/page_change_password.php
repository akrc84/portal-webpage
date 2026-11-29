<?php
/**
 * Forced "choose a new password" popup — included from index.php on every page
 * while the logged-in member still has a temporary password. It has no close
 * button on purpose; index.php also ignores every other POST action meanwhile.
 */
?>
    <div id="change-password-modal" class="modal-overlay open">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="change-password-heading">
            <h3 class="card-title" id="change-password-heading" style="text-align:center;"><?= h($t['change_password_title']) ?></h3>
            <p style="text-align:center;margin-bottom:1.5rem;opacity:.85;font-style:italic;"><?= h($t['change_password_text']) ?></p>
            <form method="post" action="index.php?page=<?= h($page) ?>" style="display:grid;gap:1.1rem;">
                <input type="hidden" name="action" value="change_password">
                <input type="text" name="username" value="<?= h($username) ?>" autocomplete="username" hidden>
                <div>
                    <label class="rune-label" for="new-password"><?= h($t['change_password_new_label']) ?></label>
                    <input class="rune-input" type="password" id="new-password" name="new_password"
                           autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required autofocus>
                    <p class="library-admin-info password-hint"><?= h(sprintf($t['password_policy_hint'], PASSWORD_MIN_LENGTH)) ?></p>
                </div>
                <div>
                    <label class="rune-label" for="new-password-confirm"><?= h($t['change_password_confirm_label']) ?></label>
                    <input class="rune-input" type="password" id="new-password-confirm" name="new_password_confirm"
                           autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
                </div>
                <div style="text-align:center;">
                    <button type="submit" class="btn-primary"><?= h($t['change_password_button']) ?></button>
                </div>
                <?php if ($change_password_error): ?>
                    <div class="form-error"><?= h($change_password_error) ?></div>
                <?php endif; ?>
            </form>
            <p style="text-align:center;margin-top:1rem;">
                <a href="index.php?action=logout" class="library-admin-info"><?= h($t['nav_logout']) ?></a>
            </p>
        </div>
    </div>
