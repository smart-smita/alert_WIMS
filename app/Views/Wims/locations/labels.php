<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title><?= esc($title) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 16px; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .label-card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; display: flex; justify-content: space-between; align-items: center; page-break-inside: avoid; }
        .code { font-weight: bold; font-size: 13px; margin-bottom: 4px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="margin-bottom: 12px;">
    <button onclick="window.print()">Print Labels (<?= count($positions) ?>)</button>
</div>
<div class="grid">
    <?php foreach ($positions as $p): ?>
        <div class="label-card">
            <div>
                <div class="code"><?= esc($p['location_code']) ?></div>
                <div><?= $p['barcode_svg'] ?></div>
            </div>
            <div><?= $p['qr_svg'] ?></div>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>

