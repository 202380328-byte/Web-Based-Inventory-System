<?php
require_once 'database.php';
require_once 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
if (!$productId) {
    set_flash('Invalid inventory item.', 'error');
    header('Location: products.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $check = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ? FOR UPDATE");
    $check->execute([$productId]);
    if (!$check->fetch()) throw new RuntimeException('Inventory item was not found.');

    $stmt = $pdo->prepare("DELETE FROM stock_movements WHERE product_id = ?");
    $stmt->execute([$productId]);
    $stmt = $pdo->prepare("DELETE FROM stock_batches WHERE product_id = ?");
    $stmt->execute([$productId]);
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->execute([$productId]);
    $pdo->commit();
    set_flash('Inventory item and its stock history were deleted.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash($e instanceof RuntimeException ? $e->getMessage() : 'Could not delete this item.', 'error');
}
header('Location: products.php');
exit;
