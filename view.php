<?php
require_once 'database.php';
require_once 'functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('Invalid item ID.'); }

$stmt = $pdo->prepare("
    SELECT p.*, c.category_name, sp.supplier_name,
           COALESCE((SELECT SUM(b.quantity_remaining) FROM stock_batches b WHERE b.product_id = p.product_id AND (b.expiration_date IS NULL OR b.expiration_date >= CURDATE())), 0) AS total_stock
    FROM products p LEFT JOIN categories c ON c.category_id = p.category_id
    LEFT JOIN suppliers sp ON sp.supplier_id = p.supplier_id
    WHERE p.product_id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { http_response_code(404); exit('Inventory item not found.'); }

$stmt = $pdo->prepare("SELECT * FROM stock_batches WHERE product_id = ? ORDER BY (expiration_date IS NULL), expiration_date, batch_id DESC");
$stmt->execute([$id]);
$batches = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT movement_type, quantity, notes, movement_date, batch_id FROM stock_movements WHERE product_id = ? ORDER BY movement_date DESC, movement_id DESC LIMIT 30");
$stmt->execute([$id]);
$movements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($product['product_name']) ?> | Jerson Streetfood</title><link rel="stylesheet" href="style.css"></head>
<body><div class="container">
<?php show_flash(); ?>
<header class="page-header"><div><h1><?= e($product['product_name']) ?></h1><p class="muted">Item code: <?= e($product['product_code']) ?></p></div><div class="header-actions"><a class="button" href="stock.php?product_id=<?= e($id) ?>">Record Stock</a><a class="button secondary" href="edit.php?id=<?= e($id) ?>">Edit Item</a></div></header>
<nav class="nav"><a href="index.php">Dashboard</a><a class="active" href="products.php">Manage Inventory</a><a href="add.php">Add Item</a><a href="stock.php">Stock In / Stock Out</a></nav>
<section class="stats">
<article class="stat-card"><span>Available stock</span><strong><?= e($product['total_stock']) ?> <small><?= e($product['unit']) ?></small></strong></article>
<article class="stat-card"><span>Reorder level</span><strong><?= e($product['reorder_level']) ?> <small><?= e($product['unit']) ?></small></strong></article>
<article class="stat-card"><span>Category</span><strong class="stat-text"><?= e($product['category_name'] ?: 'Uncategorized') ?></strong></article>
</section>
<section class="panel">
<h2>Item details</h2>
<div class="details-grid">
<div><span class="muted">Unit</span><strong><?= e($product['unit']) ?></strong></div>
<div><span class="muted">Supplier</span><strong><?= e($product['supplier_name'] ?: 'Not specified') ?></strong></div>
<div><span class="muted">Cost per unit</span><strong>₱<?= number_format((float)$product['cost_price'], 2) ?></strong></div>
<div class="full"><span class="muted">Description</span><p><?= nl2br(e($product['description'] ?: 'No description provided.')) ?></p></div>
</div>
</section>
<section class="panel">
<h2>Stock batches and expiration dates</h2>
<div class="table-wrap"><table>
<thead><tr><th>Batch number</th><th>Purchase date</th><th>Expiration date</th><th>Received</th><th>Remaining</th><th>Status</th></tr></thead>
<tbody>
<?php if (!$batches): ?><tr><td colspan="6">No stock batches yet. Use Stock In to record a delivery.</td></tr>
<?php else: foreach ($batches as $b): ?>
<tr>
<td><?= e($b['batch_number'] ?: '—') ?></td><td><?= e($b['purchase_date'] ?: '—') ?></td><td><?= e($b['expiration_date'] ?: '—') ?></td>
<td><?= e($b['quantity_received']) ?> <?= e($product['unit']) ?></td><td><?= e($b['quantity_remaining']) ?> <?= e($product['unit']) ?></td>
<td><?php if ((int)$b['quantity_remaining'] === 0): ?><span class="badge">Depleted</span><?php elseif ($b['expiration_date'] && $b['expiration_date'] < date('Y-m-d')): ?><span class="badge expired">Expired</span><?php elseif ($b['expiration_date'] && $b['expiration_date'] <= date('Y-m-d', strtotime('+30 days'))): ?><span class="badge low">Expiring soon</span><?php else: ?><span class="badge okay">Available</span><?php endif; ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
<section class="panel">
<h2>Recent stock movements</h2>
<div class="table-wrap"><table>
<thead><tr><th>Date</th><th>Type</th><th>Quantity</th><th>Batch</th><th>Notes</th></tr></thead>
<tbody><?php if (!$movements): ?><tr><td colspan="5">No stock movements recorded yet.</td></tr>
<?php else: foreach ($movements as $m): ?><tr><td><?= e($m['movement_date']) ?></td><td><span class="badge <?= $m['movement_type'] === 'IN' ? 'okay' : 'low' ?>"><?= e($m['movement_type']) ?></span></td><td><?= e($m['quantity']) ?> <?= e($product['unit']) ?></td><td><?= e($m['batch_id'] ?: '—') ?></td><td><?= e($m['notes'] ?: '—') ?></td></tr><?php endforeach; endif; ?></tbody>
</table></div>
</section>
<p><a href="products.php">← Back to inventory</a></p>
</div></body></html>
