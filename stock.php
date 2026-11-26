<?php
require_once 'database.php';
require_once 'functions.php';

$products = $pdo->query("
    SELECT p.product_id, p.product_name, p.unit,
           COALESCE(s.total_stock, 0) AS total_stock
    FROM products p
    LEFT JOIN (
        SELECT product_id, SUM(quantity_remaining) AS total_stock
        FROM stock_batches WHERE expiration_date IS NULL OR expiration_date >= CURDATE() GROUP BY product_id
    ) s ON s.product_id = p.product_id
    ORDER BY p.product_name
")->fetchAll();

$selectedProduct = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
    $type = $_POST['movement_type'] ?? '';
    $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
    $notes = trim($_POST['notes'] ?? '');
    $batchNumber = trim($_POST['batch_number'] ?? '');
    $purchaseDate = trim($_POST['purchase_date'] ?? '');
    $expirationDate = trim($_POST['expiration_date'] ?? '');

    if (!$productId) $errors[] = 'Please select an item.';
    if (!in_array($type, ['IN', 'OUT'], true)) $errors[] = 'Choose Stock In or Stock Out.';
    if ($quantity === false || $quantity < 1) $errors[] = 'Quantity must be at least 1.';
    if ($type === 'IN' && $expirationDate !== '' && $purchaseDate !== '' && $expirationDate < $purchaseDate) $errors[] = 'Expiration date cannot be earlier than the purchase date.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $check = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
            $check->execute([$productId]);
            if (!$check->fetch()) {
                throw new RuntimeException('Selected item does not exist.');
            }

            if ($type === 'IN') {
                $stmt = $pdo->prepare("INSERT INTO stock_batches (product_id, batch_number, quantity_received, quantity_remaining, purchase_date, expiration_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$productId, $batchNumber !== '' ? $batchNumber : null, $quantity, $quantity, $purchaseDate !== '' ? $purchaseDate : null, $expirationDate !== '' ? $expirationDate : null]);
                $batchId = (int)$pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO stock_movements (product_id, batch_id, movement_type, quantity, notes) VALUES (?, ?, 'IN', ?, ?)");
                $stmt->execute([$productId, $batchId, $quantity, $notes !== '' ? $notes : 'Stock received']);
                $successMessage = 'Stock received and batch recorded successfully.';
            } else {
                // Consume stock by earliest expiration date first (FEFO).
                $stmt = $pdo->prepare("
                    SELECT batch_id, quantity_remaining
                    FROM stock_batches
                    WHERE product_id = ? AND quantity_remaining > 0
                      AND (expiration_date IS NULL OR expiration_date >= CURDATE())
                    ORDER BY (expiration_date IS NULL), expiration_date, purchase_date, batch_id
                    FOR UPDATE
                ");
                $stmt->execute([$productId]);
                $batches = $stmt->fetchAll();
                $available = 0;
                foreach ($batches as $batch) $available += (int)$batch['quantity_remaining'];

                if ($available < $quantity) {
                    throw new RuntimeException("Not enough stock. Available quantity is {$available}.");
                }

                $remainingToRemove = $quantity;
                foreach ($batches as $batch) {
                    if ($remainingToRemove <= 0) break;
                    $take = min($remainingToRemove, (int)$batch['quantity_remaining']);
                    if ($take <= 0) continue;

                    $update = $pdo->prepare("UPDATE stock_batches SET quantity_remaining = quantity_remaining - ? WHERE batch_id = ?");
                    $update->execute([$take, $batch['batch_id']]);

                    $movementNotes = $notes !== '' ? $notes : 'Stock used or removed';
                    $movement = $pdo->prepare("INSERT INTO stock_movements (product_id, batch_id, movement_type, quantity, notes) VALUES (?, ?, 'OUT', ?, ?)");
                    $movement->execute([$productId, $batch['batch_id'], $take, $movementNotes]);
                    $remainingToRemove -= $take;
                }
                $successMessage = 'Stock out recorded successfully.';
            }

            $pdo->commit();
            set_flash($successMessage);
            header('Location: stock.php?product_id=' . $productId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Could not record this stock movement. Please check your database setup.';
        }
    }
    $selectedProduct = (int)($productId ?: 0);
}

$selectedName = '';
foreach ($products as $p) {
    if ((int)$p['product_id'] === $selectedProduct) {
        $selectedName = $p['product_name'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Stock In / Stock Out | Jerson Streetfood</title><link rel="stylesheet" href="style.css"></head>
<body><div class="container">
<?php show_flash(); ?>
<header class="page-header"><div><h1>Stock In / Stock Out</h1><p class="muted">Record deliveries or stock used by the business.</p></div></header>
<nav class="nav"><a href="index.php">Dashboard</a><a href="products.php">Manage Inventory</a><a href="add.php">Add Item</a><a class="active" href="stock.php">Stock In / Stock Out</a></nav>
<section class="panel">
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<?php if (!$products): ?>
<p>You need to <a href="add.php">add an inventory item</a> before recording stock.</p>
<?php else: ?>
<form method="post" class="form-grid">
<label class="full">Inventory item *
<select name="product_id" required>
<option value="">Select an item</option>
<?php foreach ($products as $p): ?>
<option value="<?= e($p['product_id']) ?>" <?= $selectedProduct === (int)$p['product_id'] ? 'selected' : '' ?>><?= e($p['product_name']) ?> — current stock: <?= e($p['total_stock']) ?> <?= e($p['unit']) ?></option>
<?php endforeach; ?>
</select></label>
<label>Movement type *
<select name="movement_type" id="movement_type" required>
<option value="IN" <?= ($_POST['movement_type'] ?? 'IN') === 'IN' ? 'selected' : '' ?>>Stock In (new delivery)</option>
<option value="OUT" <?= ($_POST['movement_type'] ?? '') === 'OUT' ? 'selected' : '' ?>>Stock Out (used/removed)</option>
</select></label>
<label>Quantity *<input type="number" name="quantity" min="1" step="1" required value="<?= e($_POST['quantity'] ?? '1') ?>"></label>
<div class="full" id="incoming-fields">
<div class="form-grid nested-grid">
<label>Batch / delivery number<input name="batch_number" value="<?= e($_POST['batch_number'] ?? '') ?>" placeholder="Optional"></label>
<label>Purchase date<input type="date" name="purchase_date" value="<?= e($_POST['purchase_date'] ?? date('Y-m-d')) ?>"></label>
<label>Expiration date<input type="date" name="expiration_date" value="<?= e($_POST['expiration_date'] ?? '') ?>"></label>
</div>
</div>
<label class="full">Notes<textarea name="notes" rows="3" placeholder="e.g. New delivery, used for today's sales, damaged stock"><?= e($_POST['notes'] ?? '') ?></textarea></label>
<div class="full form-actions"><button type="submit">Save Stock Movement</button></div>
</form>
<p class="muted">For Stock Out, the system uses batches with the earliest expiration date first. Each batch use is recorded separately.</p>
<?php endif; ?>
</section>
<script>
(function () {
    const type = document.getElementById('movement_type');
    const incoming = document.getElementById('incoming-fields');
    function toggleIncomingFields() {
        if (!type || !incoming) return;
        incoming.hidden = type.value !== 'IN';
    }
    if (type) {
        type.addEventListener('change', toggleIncomingFields);
        toggleIncomingFields();
    }
})();
</script>
</div></body></html>
