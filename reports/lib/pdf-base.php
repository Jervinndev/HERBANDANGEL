<?php
// Shared print helpers; included only by authenticated report and receipt routes.
function pdf_document_assets(string $title): void
{
    ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> | HAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/base.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/base.css') ?>" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/layout.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/layout.css') ?>" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/print.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/print.css') ?>" rel="stylesheet">
    <?php
}

function pdf_shop_header(string $branchName = '', string $branchAddress = '', string $branchPhone = ''): void
{
    ?>
    <h2>Herb &amp; Angel Motorshop</h2>
    <?php if ($branchName !== ''): ?><p class="text-center small mb-0"><?= e($branchName) ?></p><p class="text-center small"><?= e($branchAddress) ?><?= $branchPhone ? ' &middot; ' . e($branchPhone) : '' ?></p><?php endif; ?>
    <?php
}

function pdf_report_document(string $title, array $rows): void
{
    ?>
    <!doctype html><html lang="en"><head><?php pdf_document_assets($title); ?></head>
    <body class="bg-white"><main class="container-fluid p-4"><div class="d-flex justify-content-between align-items-start mb-3"><div><h1><?= e($title) ?></h1><p class="text-muted">Herb &amp; Angel Motorshop &middot; Generated <?= e(date('M j, Y g:i A')) ?></p></div><button class="btn btn-primary no-print" onclick="window.print()">Print / Save as PDF</button></div><div class="table-responsive"><table class="table table-striped"><thead><tr><?php foreach (array_keys($rows[0] ?? ['Report data' => 'No records']) as $heading): ?><th><?= e(ucwords(str_replace('_', ' ', $heading))) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><?php foreach ($row as $value): ?><td><?= e($value ?? "\u{2014}") ?></td><?php endforeach; ?></tr><?php endforeach; if (!$rows): ?><tr><td>No report records for this period.</td></tr><?php endif; ?></tbody></table></div></main></body></html>
    <?php
}
