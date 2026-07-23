<?php
/** Home page content — included from index.php (shares its variable scope). */

$all_events = array_values(array_filter(
    array_merge($EVENTS[$lang], load_dynamic_events()),
    'is_upcoming_event'
));
?>
    <section id="events" class="section-dark">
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
