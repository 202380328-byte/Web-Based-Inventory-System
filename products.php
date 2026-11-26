<?php
require_once 'database.php';
require_once 'functions.php';

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT p.product_id, p.product_code, p.product_name, p.unit, p.reorder_level,
           c.category_name, COALESCE(s.total_stock, 0) AS total_stock,
           CASE WHEN COALESCE(s.total_stock, 0) <= p.reorder_level THEN 1 ELSE 0 END AS is_low
    FROM products p
    LEFT JOIN categories c ON c.category_id = p.category_id
    LEFT JOIN (
        SELECT product_id, SUM(quantity_remaining) AS total_stock
        FROM stock_batches WHERE expiration_date IS NULL OR expiration_date >= CURDATE() GROUP BY product_id
    ) s ON s.product_id = p.product_id
";
$params = [];
if ($search !== '') {
    $sql .= " WHERE p.product_name LIKE ? OR p.product_code LIKE ? OR c.category_name LIKE ?";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY p.product_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Inventory | Jerson Streetfood</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <?php show_flash(); ?>
    <header class="page-header">
        <div><h1>Manage Inventory</h1><p class="muted">View and maintain your ingredients and supplies.</p></div>
        <a class="button" href="add.php">+ Add Item</a>
    </header>
    <nav class="nav">
        <a href="index.php">Dashboard</a><a class="active" href="products.php">Manage Inventory</a>
        <a href="add.php">Add Item</a><a href="stock.php">Stock In / Stock Out</a>
    </nav>

    <section class="panel">
        <form class="search-form" method="get">
            <input type="search" name="search" placeholder="Search name, code, or category..." value="<?= e($search) ?>">
            <button type="submit">Search</button>
            <?php if ($search !== ''): ?><a class="button secondary" href="products.php">Clear</a><?php endif; ?>
        </form>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Item</th><th>Category</th><th>Available stock</th><th>Reorder level</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="7">No inventory items found. <a href="add.php">Add your first item</a>.</td></tr>
            <?php else: foreach ($products as $p): ?>
                <tr>
                    <td><?= e($p['product_code']) ?></td>
                    <td><?= e($p['product_name']) ?></td>
                    <td><?= e($p['category_name'] ?: 'Uncategorized') ?></td>
                    <td><?= e($p['total_stock']) ?> <?= e($p['unit']) ?></td>
                    <td><?= e($p['reorder_level']) ?> <?= e($p['unit']) ?></td>
                    <td><?php if ($p['is_low']): ?><span class="badge low">Low stock</span><?php else: ?><span class="badge okay">In stock</span><?php endif; ?></td>
                    <td class="actions">
                        <a href="view.php?id=<?= e($p['product_id']) ?>">View</a>
                        <a href="edit.php?id=<?= e($p['product_id']) ?>">Edit</a>
                        <form method="post" action="delete.php" style="display:inline" onsubmit="return confirm('Delete this item and its stock history? This cannot be undone.')"><input type="hidden" name="product_id" value="<?= e($p['product_id']) ?>"><button type="submit" class="link-button">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</div>
</body>
</html>
