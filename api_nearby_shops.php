<?php
// api_nearby_shops.php
Header('Content-Type: application/json');
Require_once 'config.php';

If ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Echo json_encode(['error' => 'Invalid request method']);
    Exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$user_lat = floatval($data['latitude'] ?? 0);
$user_lng = floatval($data['longitude'] ?? 0);
$max_distance = floatval($data['max_distance'] ?? 10); // km

If ($user_lat == 0 || $user_lng == 0) {
    Echo json_encode(['error' => 'Invalid coordinates']);
    Exit;
}

// Haversine formula to calculate distance
$sql = "SELECT 
    s.shop_id,
    s.shop_name,
    s.address,
    s.latitude,
    s.longitude,
    s.phone,
    s.services,
    s.rating,
    u.email,
    (6371 * ACOS(
        COS(RADIANS(?)) * 
        COS(RADIANS(s.latitude)) * 
        COS(RADIANS(s.longitude) – RADIANS(?)) + 
        SIN(RADIANS(?)) * 
        SIN(RADIANS(s.latitude))
    )) AS distance
FROM mechanic_shops s
JOIN users u ON s.user_id = u.user_id
WHERE s.is_active = 1
HAVING distance <= ?
ORDER BY distance ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("dddd", $user_lat, $user_lng, $user_lat, $max_distance);
$stmt->execute();
$result = $stmt->get_result();

$shops = [];
While ($row = $result->fetch_assoc()) {
    $shops[] = [
        'shop_id' => $row['shop_id'],
        'name' => $row['shop_name'],
        'address' => $row['address'],
        'latitude' => floatval($row['latitude']),
        'longitude' => floatval($row['longitude']),
        'phone' => $row['phone'],
        'services' => $row['services'],
        'rating' => floatval($row['rating']),
        'email' => $row['email'],
        'distance' => round(floatval($row['distance']), 2)
    ];
}

Echo json_encode([
    'success' => true,
    'user_location' => ['lat' => $user_lat, 'lng' => $user_lng],
    'shops' => $shops,
    'count' => count($shops)
]);
?>


