<?php
/** Login page content — included from index.php (shares its variable scope). */

// When the sign-up form was shown: a submission less than 3 s later is treated as a bot (see index.php).
$_SESSION['signup_form_at'] = time();
?>
    <section id="login" class="section-clear">
        <div class="container" style="max-width:420px;">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['login_subtitle']) ?></p>
            <form method="post" action="index.php?page=login" style="display:grid;gap:1.1rem;">
                <input type="hidden" name="action" value="login">
                <div>
                    <label class="rune-label" for="login-username"><?= h($t['login_username_label']) ?></label>
                    <input class="rune-input" type="text" id="login-username" name="username" autocomplete="username">
                </div>
                <div>
                    <label class="rune-label" for="login-password"><?= h($t['login_password_label']) ?></label>
                    <input class="rune-input" type="password" id="login-password" name="password" autocomplete="current-password">
                </div>
                <div style="text-align:center;">
                    <button type="submit" class="btn-primary"><?= h($t['login_button']) ?></button>
                </div>
                <?php if ($login_error): ?>
                    <div class="form-error"><?= h($login_error) ?></div>
                <?php endif; ?>
            </form>

            <p style="text-align:center;margin-top:1.5rem;">
                <a href="#signup-section" class="btn-secondary"><?= h($t['signup_toggle_button']) ?></a>
            </p>
            <p style="text-align:center;margin-top:1rem;">
                <a href="#reset-section" class="library-admin-info"><?= h($t['reset_toggle_link']) ?></a>
            </p>
        </div>
    </section>

    <section id="reset-section" class="section-clear">
        <div class="container" style="max-width:420px;">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['reset_request_subtitle']) ?></p>
            <form method="post" action="index.php?page=login#reset-section" style="display:grid;gap:1.1rem;">
                <input type="hidden" name="action" value="request_password_reset">
                <div>
                    <label class="rune-label" for="reset-username"><?= h($t['login_username_label']) ?></label>
                    <input class="rune-input" type="text" id="reset-username" name="username" autocomplete="username">
                </div>
                <div style="text-align:center;">
                    <button type="submit" class="btn-primary"><?= h($t['reset_request_button']) ?></button>
                </div>
                <?php if ($reset_request_error): ?>
                    <div class="form-error"><?= h($reset_request_error) ?></div>
                <?php endif; ?>
                <?php if ($reset_request_message): ?>
                    <div class="form-confirmation visible"><?= h($reset_request_message) ?></div>
                <?php endif; ?>
            </form>
            <p style="text-align:center;margin-top:1.5rem;">
                <a href="index.php?page=login" class="btn-secondary"><?= h($t['signup_back_to_login']) ?></a>
            </p>
        </div>
    </section>

    <section id="signup-section" class="section-clear">
        <div class="container" style="max-width:420px;">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['signup_subtitle']) ?></p>
            <form method="post" action="index.php?page=login#signup-section" style="display:grid;gap:1.1rem;">
                <input type="hidden" name="action" value="signup">
                <?php /* Honeypot — hidden from people (and screen readers); bots that fill every field get caught. */ ?>
                <div class="hp-field" aria-hidden="true">
                    <label for="signup-website">Website</label>
                    <input type="text" id="signup-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div>
                    <label class="rune-label" for="signup-username"><?= h($t['signup_username_label']) ?></label>
                    <input class="rune-input" type="text" id="signup-username" name="username" autocomplete="username"
                           minlength="<?= USERNAME_MIN_LENGTH ?>" maxlength="<?= USERNAME_MAX_LENGTH ?>">
                    <p class="library-admin-info password-hint"><?= h(sprintf($t['username_hint'], USERNAME_MIN_LENGTH, USERNAME_MAX_LENGTH)) ?></p>
                </div>
                <div>
                    <label class="rune-label" for="signup-password"><?= h($t['signup_password_label']) ?></label>
                    <input class="rune-input" type="password" id="signup-password" name="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>">
                    <p class="library-admin-info password-hint"><?= h(sprintf($t['password_policy_hint'], PASSWORD_MIN_LENGTH)) ?></p>
                </div>
                <div style="text-align:center;">
                    <button type="submit" class="btn-primary"><?= h($t['signup_button']) ?></button>
                </div>
                <?php if ($signup_error): ?>
                    <div class="form-error"><?= h($signup_error) ?></div>
                <?php endif; ?>
                <?php if ($signup_success): ?>
                    <div class="form-confirmation visible"><?= h($signup_success) ?></div>
                <?php endif; ?>
            </form>
            <p style="text-align:center;margin-top:1.5rem;">
                <a href="index.php?page=login" class="btn-secondary"><?= h($t['signup_back_to_login']) ?></a>
            </p>
        </div>
    </section>
