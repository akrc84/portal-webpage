<?php
/** Library page — public list of games/books available to borrow. */

$library_filters = library_filters_from_request();
$library_items = filter_library_items(load_library_items(), $library_filters);
$library_empty_label = library_filters_active($library_filters) ? $t['library_no_results'] : $t['library_empty'];
?>
    <section id="library" class="section-clear">
        <div class="container">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['library_subtitle']) ?></p>
            <?php if ($library_status): ?>
                <p class="js-flash" style="text-align:center;color:var(--gold-light);margin-bottom:1.5rem;"><?= h($library_status) ?></p>
            <?php endif; ?>

            <?= render_library_filter_form($t, $library_filters, ['page' => 'library'], 'library', '#library .card-grid > .library-card') ?>

            <?= render_library_list($library_items, $t, $username, $role, $library_empty_label,
                    library_filter_url(['page' => 'library'], $library_filters)) ?>
            <?php if (!empty($library_items)): ?>
                <p id="library-no-results" class="library-empty-note" style="display:none;"><?= h($t['library_no_results']) ?></p>
            <?php endif; ?>
        </div>
    </section>
