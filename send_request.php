<?php
// send_request.php
header('Location:vechicle_owner_dashboard.php');
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

if (!is_logged_in()) {
    echo json_encode(['error' => 'Please login first']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$customer_id = $_SESSION['user_id'];
$mechanic_shop_id = intval($data['shop_id'] ?? 0);
$message = clean_input($data['message'] ?? '');
$vehicle_info = clean_input($data['vehicle_info'] ?? '');
$issue_description = clean_input($data['issue_description'] ?? '');
$latitude = floatval($data['latitude'] ?? 0);
$longitude = floatval($data['longitude'] ?? 0);

if ($mechanic_shop_id == 0) {
    echo json_encode(['error' => 'Invalid mechanic shop']);
    exit;
}

// Get mechanic user_id from shop_id
$sql = "SELECT user_id FROM mechanic_shops WHERE shop_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $mechanic_shop_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Mechanic shop not found']);
    exit;
}

$mechanic = $result->fetch_assoc();
$mechanic_id = $mechanic['user_id'];

// Create breakdown report if location provided
$breakdown_report_id = null;
if ($latitude != 0 && $longitude != 0) {
    $sql = "INSERT INTO breakdown_reports (user_id, latitude, longitude, vehicle_info, issue_description) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iddss", $customer_id, $latitude, $longitude, $vehicle_info, $issue_description);
    $stmt->execute();
    $breakdown_report_id = $stmt->insert_id;
}

// Create service request
$sql = "INSERT INTO service_requests (customer_id, mechanic_id, breakdown_report_id, message) 
        VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiis", $customer_id, $mechanic_id, $breakdown_report_id, $message);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'request_id' => $stmt->insert_id,
        'message' => 'Request sent successfully to the mechanic!'
    ]);
} else {
    echo json_encode(['error' => 'Failed to send request']);
}
?>



