<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function set_flash(string $message, string $type = 'success'): void {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function show_flash(): void {
    if (!empty($_SESSION['flash_message'])) {
        $type = ($_SESSION['flash_type'] ?? 'success') === 'error' ? 'error' : 'success';
        echo '<div class="alert ' . $type . '">' . e($_SESSION['flash_message']) . '</div>';
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
}

function get_categories(PDO $pdo): array {
    return $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll();
}

function get_suppliers(PDO $pdo): array {
    return $pdo->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name")->fetchAll();
}

function get_product_stock(PDO $pdo, int $productId): int {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_remaining), 0) FROM stock_batches WHERE product_id = ? AND (expiration_date IS NULL OR expiration_date >= CURDATE())");
    $stmt->execute([$productId]);
    return (int)$stmt->fetchColumn();
}
