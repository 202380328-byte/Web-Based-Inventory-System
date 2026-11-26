<?php
require_once 'database.php';
require_once 'functions.php';

$categories = get_categories($pdo);
$suppliers = get_suppliers($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name'] ?? '');
    $supplierId = ($_POST['supplier_id'] ?? '') !== '' ? (int)$_POST['supplier_id'] : null;
    $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
    $unit = trim($_POST['unit'] ?? 'pcs');
    $costPrice = (float)($_POST['cost_price'] ?? 0);
    $reorderLevel = filter_var($_POST['reorder_level'] ?? 5, FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $initialQuantity = filter_var($_POST['initial_quantity'] ?? 0, FILTER_VALIDATE_INT);
    $purchaseDate = trim($_POST['purchase_date'] ?? '');
    $expirationDate = trim($_POST['expiration_date'] ?? '');
    $batchNumber = trim($_POST['batch_number'] ?? '');

    if ($name === '') $errors[] = 'Item name is required.';
    if ($unit === '') $errors[] = 'Unit is required (for example: kg, L, pack, or pcs).';
    if ($costPrice < 0) $errors[] = 'Cost price cannot be negative.';
    if ($reorderLevel === false || $reorderLevel < 0) $errors[] = 'Reorder level must be zero or higher.';
    if ($initialQuantity === false || $initialQuantity < 0) $errors[] = 'Initial quantity must be zero or higher.';
    if ($expirationDate !== '' && $purchaseDate !== '' && $expirationDate < $purchaseDate) $errors[] = 'Expiration date cannot be earlier than the purchase date.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO products (product_name, category_id, supplier_id, unit, cost_price, reorder_level, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $categoryId, $supplierId, $unit, $costPrice, $reorderLevel, $description !== '' ? $description : null]);
            $productId = (int)$pdo->lastInsertId();

            if ($initialQuantity > 0) {
                $stmt = $pdo->prepare("INSERT INTO stock_batches (product_id, batch_number, quantity_received, quantity_remaining, purchase_date, expiration_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$productId, $batchNumber !== '' ? $batchNumber : null, $initialQuantity, $initialQuantity, $purchaseDate !== '' ? $purchaseDate : null, $expirationDate !== '' ? $expirationDate : null]);
                $batchId = (int)$pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO stock_movements (product_id, batch_id, movement_type, quantity, notes) VALUES (?, ?, 'IN', ?, 'Opening stock')");
                $stmt->execute([$productId, $batchId, $initialQuantity]);
            }
            $pdo->commit();
            set_flash('Inventory item added successfully.');
            header('Location: products.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not save the item. Check that your database tables match the setup SQL.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Add Item | Jerson Streetfood</title><link rel="stylesheet" href="style.css"></head>
<body><div class="container">
<header class="page-header"><div><h1>Add Inventory Item</h1><p class="muted">Add an ingredient or supply and, optionally, its opening stock.</p></div></header>
<nav class="nav"><a href="index.php">Dashboard</a><a href="products.php">Manage Inventory</a><a class="active" href="add.php">Add Item</a><a href="stock.php">Stock In / Stock Out</a></nav>
<section class="panel">
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-grid">
<label>Item name *<input name="product_name" required value="<?= e($_POST['product_name'] ?? '') ?>" placeholder="e.g. Cooking Oil"></label>
<label>Category<select name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $c): ?><option value="<?= e($c['category_id']) ?>" <?= (string)($_POST['category_id'] ?? '') === (string)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
<label>Supplier<select name="supplier_id"><option value="">No supplier selected</option><?php foreach ($suppliers as $supplier): ?><option value="<?= e($supplier['supplier_id']) ?>" <?= (string)($_POST['supplier_id'] ?? '') === (string)$supplier['supplier_id'] ? 'selected' : '' ?>><?= e($supplier['supplier_name']) ?></option><?php endforeach; ?></select></label>
<label>Unit *<input name="unit" required value="<?= e($_POST['unit'] ?? 'pcs') ?>" placeholder="kg, L, pack, pcs"></label>
<label>Cost price per unit<input type="number" name="cost_price" min="0" step="0.01" value="<?= e($_POST['cost_price'] ?? '0.00') ?>"></label>
<label>Reorder level<input type="number" name="reorder_level" min="0" step="1" value="<?= e($_POST['reorder_level'] ?? '5') ?>"></label>
<label class="full">Description<textarea name="description" rows="3"><?= e($_POST['description'] ?? '') ?></textarea></label>
<div class="full subheading"><h3>Optional opening stock</h3><p class="muted">Leave quantity at 0 if you will record stock later on the Stock In / Stock Out page.</p></div>
<label>Opening quantity<input type="number" name="initial_quantity" min="0" step="1" value="<?= e($_POST['initial_quantity'] ?? '0') ?>"></label>
<label>Batch / delivery number<input name="batch_number" value="<?= e($_POST['batch_number'] ?? '') ?>" placeholder="Optional"></label>
<label>Purchase date<input type="date" name="purchase_date" value="<?= e($_POST['purchase_date'] ?? date('Y-m-d')) ?>"></label>
<label>Expiration date<input type="date" name="expiration_date" value="<?= e($_POST['expiration_date'] ?? '') ?>"></label>
<div class="full form-actions"><button type="submit">Save Item</button><a class="button secondary" href="products.php">Cancel</a></div>
</form>
</section></div></body></html>
