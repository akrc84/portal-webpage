<?php
/** Home (landing) page — included from index.php (shares its variable scope). */
?>
    <section id="hero">
        <div class="hero-inner">
            <h1 class="hero-title"><?= $t['home_title'] /* trusted translation string, contains <em> */ ?></h1>
            <p class="hero-text"><?= h($t['home_text']) ?></p>
            <a href="index.php?page=library" class="btn-primary"><?= h($t['home_library_button']) ?></a>
        </div>
    </section>

    <section id="contact" class="section-dark">
        <div class="container" style="max-width:760px;">
            <h2 class="card-title" style="text-align:center;font-size:1.2rem;margin-bottom:1.5rem;"><?= h($t['contact_title']) ?></h2>
            <div class="card-grid contact-grid">
                <div class="feature-card contact-card">
                    <span class="rune-label"><?= h($t['contact_email_label']) ?></span>
                    <a href="mailto:<?= h(CONTACT_EMAIL) ?>" class="contact-link"><?= h(CONTACT_EMAIL) ?></a>
                </div>
                <div class="feature-card contact-card">
                    <span class="rune-label"><?= h($t['contact_discord_label']) ?></span>
                    <a href="<?= h(CONTACT_DISCORD) ?>" class="contact-link" target="_blank" rel="noopener noreferrer"><?= h($t['contact_discord_link']) ?></a>
                </div>
            </div>
        </div>
    </section>

<?php if (EVENTS_ENABLED):
    $all_events = array_values(array_filter(
        array_merge($EVENTS[$lang], load_dynamic_events()),
        'is_upcoming_event'
    ));
?>
    <section id="events" class="section-clear">
        <div class="container">
            <ul class="event-list" role="list">
                <?php foreach ($all_events as $ev): ?>
                    <?= event_item($ev) ?>
                <?php endforeach; ?>
            </ul>
            <p style="text-align:center;margin-top:2rem;">
                <a href="index.php?page=events" class="btn-secondary"><?= h($t['btn_full_calendar']) ?></a>
            </p>
        </div>
    </section>
<?php endif; ?>
