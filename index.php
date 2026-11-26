<?php
require_once 'database.php';
require_once 'functions.php';

$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

$lowStock = (int)$pdo->query("
    SELECT COUNT(*) FROM products p
    LEFT JOIN (
        SELECT product_id, SUM(quantity_remaining) AS total_stock
        FROM stock_batches WHERE expiration_date IS NULL OR expiration_date >= CURDATE() GROUP BY product_id
    ) s ON s.product_id = p.product_id
    WHERE COALESCE(s.total_stock, 0) <= p.reorder_level
")->fetchColumn();

$expiredItems = (int)$pdo->query("
    SELECT COUNT(DISTINCT product_id) FROM stock_batches
    WHERE quantity_remaining > 0
      AND expiration_date IS NOT NULL
      AND expiration_date < CURDATE()
")->fetchColumn();

$expiringItems = (int)$pdo->query("
    SELECT COUNT(DISTINCT product_id) FROM stock_batches
    WHERE quantity_remaining > 0
      AND expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
")->fetchColumn();

$lowStockList = $pdo->query("
    SELECT p.product_id, p.product_name, p.unit, p.reorder_level,
           COALESCE(s.total_stock, 0) AS total_stock
    FROM products p
    LEFT JOIN (
        SELECT product_id, SUM(quantity_remaining) AS total_stock
        FROM stock_batches WHERE expiration_date IS NULL OR expiration_date >= CURDATE() GROUP BY product_id
    ) s ON s.product_id = p.product_id
    WHERE COALESCE(s.total_stock, 0) <= p.reorder_level
    ORDER BY p.product_name LIMIT 8
")->fetchAll();

$expiringList = $pdo->query("
    SELECT p.product_id, p.product_name, p.unit, sb.quantity_remaining, sb.expiration_date
    FROM stock_batches sb
    JOIN products p ON p.product_id = sb.product_id
    WHERE sb.quantity_remaining > 0
      AND sb.expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY sb.expiration_date ASC LIMIT 6
")->fetchAll();

$recentMovements = $pdo->query("
    SELECT sm.movement_type, sm.quantity, sm.movement_date, sm.notes,
           p.product_id, p.product_name, p.unit
    FROM stock_movements sm
    JOIN products p ON p.product_id = sm.product_id
    ORDER BY sm.movement_date DESC, sm.movement_id DESC LIMIT 6
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Jerson Streetfood Inventory</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">
<div class="container dashboard-container">
    <?php show_flash(); ?>
    <header class="dashboard-topbar">
        <div class="brand-lockup">
            <div class="brand-mark" aria-hidden="true">JS</div>
            <div>
                <p class="eyebrow">INVENTORY MANAGEMENT</p>
                <h1>Jerson Streetfood</h1>
                <p class="muted">Keep every ingredient, supply, and batch in check.</p>
            </div>
        </div>
        <a class="button" href="add.php">＋ Add inventory item</a>
    </header>

    <nav class="nav dashboard-nav" aria-label="Main navigation">
        <a class="active" href="index.php">▦ Dashboard</a>
        <a href="products.php">▤ Manage inventory</a>
        <a href="add.php">＋ Add item</a>
        <a href="stock.php">⇄ Stock in / out</a>
    </nav>

    <section class="welcome-banner">
        <div>
            <p class="eyebrow">BUSINESS OVERVIEW</p>
            <h2>Your inventory at a glance</h2>
            <p>Monitor stock levels, catch expiration risks early, and keep daily operations moving.</p>
        </div>
        <div class="banner-mark" aria-hidden="true">📦</div>
    </section>

    <section class="section-heading">
        <div><p class="eyebrow">SUMMARY</p><h2>Inventory overview</h2></div>
        <a class="text-link" href="products.php">View inventory <span aria-hidden="true">→</span></a>
    </section>
    <section class="stats dashboard-stats">
        <article class="stat-card stat-total">
            <div class="stat-icon" aria-hidden="true">▤</div><span>Total inventory items</span>
            <strong><?= e($totalProducts) ?></strong><small>Products registered</small>
        </article>
        <article class="stat-card stat-low">
            <div class="stat-icon" aria-hidden="true">↘</div><span>Low-stock items</span>
            <strong><?= e($lowStock) ?></strong><small>At or below reorder level</small>
        </article>
        <article class="stat-card stat-expired">
            <div class="stat-icon" aria-hidden="true">!</div><span>Items with expired stock</span>
            <strong><?= e($expiredItems) ?></strong><small>Review remaining batches</small>
        </article>
        <article class="stat-card stat-expiring">
            <div class="stat-icon" aria-hidden="true">◷</div><span>Expiring in 30 days</span>
            <strong><?= e($expiringItems) ?></strong><small>Plan to use these first</small>
        </article>
    </section>

    <section class="dashboard-columns">
        <article class="panel dashboard-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">RESTOCK WATCH</p><h2>Items that need attention</h2></div>
                <a class="text-link" href="products.php">See all →</a>
            </div>
            <?php if (!$lowStockList): ?>
                <div class="empty-state"><span aria-hidden="true">✓</span><strong>All clear for now</strong><p>No products are currently at or below their reorder level.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead><tr><th>Item</th><th>Current stock</th><th>Reorder level</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($lowStockList as $item): ?>
                            <tr>
                                <td><strong><?= e($item['product_name']) ?></strong></td>
                                <td><?= e($item['total_stock']) ?> <?= e($item['unit']) ?></td>
                                <td><?= e($item['reorder_level']) ?> <?= e($item['unit']) ?></td>
                                <td><span class="badge low">Low stock</span></td>
                                <td><a href="view.php?id=<?= e($item['product_id']) ?>">Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel dashboard-panel expiration-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">EXPIRATION TRACKER</p><h2>Use these soon</h2></div>
            </div>
            <?php if (!$expiringList): ?>
                <div class="empty-state compact"><span aria-hidden="true">✓</span><p>No batches are due to expire in the next 30 days.</p></div>
            <?php else: ?>
                <ul class="expiration-list">
                <?php foreach ($expiringList as $batch): ?>
                    <li>
                        <div class="expiration-dot" aria-hidden="true">◷</div>
                        <div class="expiration-details"><a href="view.php?id=<?= e($batch['product_id']) ?>"><strong><?= e($batch['product_name']) ?></strong></a><span><?= e($batch['quantity_remaining']) ?> <?= e($batch['unit']) ?> remaining</span></div>
                        <time datetime="<?= e($batch['expiration_date']) ?>"><?= e(date('M j', strtotime($batch['expiration_date']))) ?></time>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>

    <section class="panel dashboard-panel recent-panel">
        <div class="panel-heading">
            <div><p class="eyebrow">ACTIVITY LOG</p><h2>Recent stock movements</h2></div>
            <a class="text-link" href="stock.php">Record stock movement →</a>
        </div>
        <?php if (!$recentMovements): ?>
            <div class="empty-state compact"><p>No stock movements have been recorded yet. Use <strong>Stock in / out</strong> to record a delivery or usage.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="dashboard-table">
                    <thead><tr><th>Movement</th><th>Item</th><th>Quantity</th><th>Notes</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentMovements as $movement): ?>
                        <tr>
                            <td><span class="movement-pill <?= $movement['movement_type'] === 'IN' ? 'movement-in' : 'movement-out' ?>"><?= $movement['movement_type'] === 'IN' ? 'Stock in' : 'Stock out' ?></span></td>
                            <td><a href="view.php?id=<?= e($movement['product_id']) ?>"><?= e($movement['product_name']) ?></a></td>
                            <td><strong><?= $movement['movement_type'] === 'IN' ? '+' : '−' ?><?= e($movement['quantity']) ?></strong> <?= e($movement['unit']) ?></td>
                            <td><?= e($movement['notes'] ?: '—') ?></td>
                            <td><?= e(date('M j, Y', strtotime($movement['movement_date']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <p class="footer-note">Inventory tip: record each delivery as a separate stock-in batch so expiration dates can be tracked correctly.</p>
    <footer class="dashboard-footer"><span>Jerson Streetfood Inventory System</span><span>Stock smarter. Waste less.</span></footer>
</div>
</body>
</html>
