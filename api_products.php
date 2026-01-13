<?php
// api_products.php
Header('Content-Type: application/json');
Require_once 'config.php';

$search = clean_input($_GET['search'] ?? '');
$category = clean_input($_GET['category'] ?? '');
$limit = intval($_GET['limit'] ?? 20);
$offset = intval($_GET['offset'] ?? 0);

$sql = "SELECT 
    p.product_id,
    p.product_name,
    p.description,
    p.price,
    p.stock_quantity,
    p.category,
    p.image_url,
    u.username as seller_name,
    u.phone as seller_phone
FROM products p
JOIN users u ON p.seller_id = u.user_id
WHERE 1=1";

$params = [];
$types = "";

If (!empty($search)) {
    $sql .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $types .= "ss";
}

If (!empty($category)) {
    $sql .= " AND p.category = ?";
    $params[] = &$category;
    $types .= "s";
}

$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = &$limit;
$params[] = &$offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
If (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$products = [];
While ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

Echo json_encode([
    'success' => true,
    'products' => $products,
    'count' => count($products)
]);
?>


