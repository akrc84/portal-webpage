<?php
/** Login page content — included from index.php (shares its variable scope). */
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
        </div>
    </section>

    <section id="signup-section" class="section-clear">
        <div class="container" style="max-width:420px;">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['signup_subtitle']) ?></p>
            <form method="post" action="index.php?page=login#signup-section" style="display:grid;gap:1.1rem;">
                <input type="hidden" name="action" value="signup">
                <div>
                    <label class="rune-label" for="signup-username"><?= h($t['signup_username_label']) ?></label>
                    <input class="rune-input" type="text" id="signup-username" name="username" autocomplete="username">
                </div>
                <div>
                    <label class="rune-label" for="signup-password"><?= h($t['signup_password_label']) ?></label>
                    <input class="rune-input" type="password" id="signup-password" name="password" autocomplete="new-password">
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
