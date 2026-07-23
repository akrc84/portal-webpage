<?php
/** Library page — public list of games/books available to borrow. */

$library_items = load_library_items();
$search_query = trim($_GET['q'] ?? '');
if ($search_query !== '') {
    $library_items = array_values(array_filter($library_items, function ($item) use ($search_query) {
        $haystack = ($item['title'] ?? '') . ' ' . ($item['description'] ?? '');
        return stripos($haystack, $search_query) !== false;
    }));
}
$library_empty_label = $search_query !== '' ? $t['library_no_results'] : $t['library_empty'];
?>
    <section id="library" class="section-clear">
        <div class="container">
            <p style="text-align:center;margin-bottom:2rem;opacity:.85;font-style:italic;"><?= h($t['library_subtitle']) ?></p>
            <?php if ($library_status): ?>
                <p style="text-align:center;color:var(--gold-light);margin-bottom:1.5rem;"><?= h($library_status) ?></p>
            <?php endif; ?>

            <form method="get" action="index.php" class="library-search-form" role="search">
                <input type="hidden" name="page" value="library">
                <input type="search" id="library-search" name="q" class="rune-input"
                       value="<?= h($search_query) ?>" placeholder="<?= h($t['library_search_placeholder']) ?>"
                       aria-label="<?= h($t['library_search_placeholder']) ?>">
                <button type="submit" class="btn-secondary"><?= h($t['library_search_button']) ?></button>
            </form>

            <?= render_library_list($library_items, $t, $username, $role, $library_empty_label) ?>
            <?php if (!empty($library_items)): ?>
                <p id="library-no-results" class="library-empty-note" style="display:none;"><?= h($t['library_no_results']) ?></p>
            <?php endif; ?>
        </div>
    </section>
