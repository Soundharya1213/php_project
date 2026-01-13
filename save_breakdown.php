<?php
// save_breakdown.php
Header('Content-Type: application/json');
Require_once 'config.php';

If ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Echo json_encode(['error' => 'Invalid request method']);
    Exit;
}

If (!is_logged_in()) {
    Echo json_encode(['error' => 'Please login first']);
    Exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$latitude = floatval($data['latitude'] ?? 0);
$longitude = floatval($data['longitude'] ?? 0);
$vehicle_info = clean_input($data['vehicle_info'] ?? '');
$issue_description = clean_input($data['issue_description'] ?? '');

If ($latitude == 0 || $longitude == 0) {
    Echo json_encode(['error' => 'Invalid location']);
    Exit;
}

$sql = "INSERT INTO breakdown_reports (user_id, latitude, longitude, vehicle_info, issue_description) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iddss", $user_id, $latitude, $longitude, $vehicle_info, $issue_description);

If ($stmt->execute()) {
    Echo json_encode([
        'success' => true,
        'report_id' => $stmt->insert_id,
        'message' => 'Breakdown report saved successfully'
    ]);
} else {
    Echo json_encode(['error' => 'Failed to save report']);
}
?>
