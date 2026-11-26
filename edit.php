<?php
require_once 'database.php';
require_once 'functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('Invalid item ID.'); }

$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { http_response_code(404); exit('Inventory item not found.'); }

$categories = get_categories($pdo);
$suppliers = get_suppliers($pdo);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name'] ?? '');
    $supplierId = ($_POST['supplier_id'] ?? '') !== '' ? (int)$_POST['supplier_id'] : null;
    $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
    $unit = trim($_POST['unit'] ?? '');
    $costPrice = (float)($_POST['cost_price'] ?? 0);
    $reorderLevel = filter_var($_POST['reorder_level'] ?? 5, FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $unit === '') $errors[] = 'Item name and unit are required.';
    if ($costPrice < 0) $errors[] = 'Cost price cannot be negative.';
    if ($reorderLevel === false || $reorderLevel < 0) $errors[] = 'Reorder level must be zero or higher.';

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("UPDATE products SET product_name = ?, category_id = ?, supplier_id = ?, unit = ?, cost_price = ?, reorder_level = ?, description = ? WHERE product_id = ?");
            $stmt->execute([$name, $categoryId, $supplierId, $unit, $costPrice, $reorderLevel, $description !== '' ? $description : null, $id]);
            set_flash('Inventory item updated successfully.');
            header('Location: view.php?id=' . $id);
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not update this item.';
        }
    }
    $product = array_merge($product, [
        'product_name' => $name, 'category_id' => $categoryId, 'supplier_id' => $supplierId,
        'unit' => $unit, 'cost_price' => $costPrice, 'reorder_level' => $reorderLevel,
        'description' => $description
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Item | Jerson Streetfood</title><link rel="stylesheet" href="style.css"></head>
<body><div class="container">
<header class="page-header"><div><h1>Edit Inventory Item</h1><p class="muted">Update the item details below.</p></div></header>
<nav class="nav"><a href="index.php">Dashboard</a><a href="products.php">Manage Inventory</a><a href="add.php">Add Item</a><a href="stock.php">Stock In / Stock Out</a></nav>
<section class="panel">
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-grid">
<label>Item code<input value="<?= e($product['product_code']) ?>" readonly></label>
<label>Item name *<input name="product_name" required value="<?= e($product['product_name']) ?>"></label>
<label>Category<select name="category_id"><option value="">Uncategorized</option><?php foreach ($categories as $c): ?><option value="<?= e($c['category_id']) ?>" <?= (string)$product['category_id'] === (string)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
<label>Supplier<select name="supplier_id"><option value="">No supplier selected</option><?php foreach ($suppliers as $supplier): ?><option value="<?= e($supplier['supplier_id']) ?>" <?= (string)$product['supplier_id'] === (string)$supplier['supplier_id'] ? 'selected' : '' ?>><?= e($supplier['supplier_name']) ?></option><?php endforeach; ?></select></label>
<label>Unit *<input name="unit" required value="<?= e($product['unit']) ?>"></label>
<label>Cost price per unit<input type="number" name="cost_price" min="0" step="0.01" value="<?= e($product['cost_price']) ?>"></label>
<label>Reorder level<input type="number" name="reorder_level" min="0" step="1" value="<?= e($product['reorder_level']) ?>"></label>
<label class="full">Description<textarea name="description" rows="4"><?= e($product['description']) ?></textarea></label>
<div class="full form-actions"><button type="submit">Save Changes</button><a class="button secondary" href="view.php?id=<?= e($id) ?>">Cancel</a></div>
</form>
</section></div></body></html>
