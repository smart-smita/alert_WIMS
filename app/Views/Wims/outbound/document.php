<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title><?= esc($title) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; font-size: 13px; }
        th { background: #f1f5f9; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="margin-bottom: 12px;"><button onclick="window.print()">Print / Save PDF</button></div>
<h2>Dispatch Manifest &mdash; <?= esc($order['order_no']) ?></h2>
<p><strong>Customer:</strong> <?= esc($order['customer_name']) ?> &middot; <strong>Status:</strong> <?= esc($order['status']) ?></p>
<table>
    <thead><tr><th>SKU</th><th>Product</th><th>Requested</th><th>Allocated</th><th>Packed</th></tr></thead>
    <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= esc($it['sku'] ?? '') ?></td>
                <td><?= esc($it['product_name'] ?? '') ?></td>
                <td><?= number_format((float) $it['requested_qty'], 2) ?></td>
                <td><?= number_format((float) $it['allocated_qty'], 2) ?></td>
                <td><?= number_format((float) $it['packed_qty'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>

