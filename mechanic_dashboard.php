<?php
// mechanic_dashboard.php
require_once 'config.php';

// For demo, simulate mechanic login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 2; // Demo mechanic
}

require_user_type('mechanic');
$user = get_curren_user();

// Get mechanic's shop info
$sql = "SELECT * FROM mechanic_shops WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$shop = $stmt->get_result()->fetch_assoc();

// Get service requests
$sql = "SELECT 
    sr.*,
    u.username as customer_name,
    u.phone as customer_phone,
    br.latitude,
    br.longitude,
    br.vehicle_info,
    br.issue_description
FROM service_requests sr
JOIN users u ON sr.customer_id = u.user_id
LEFT JOIN breakdown_reports br ON sr.breakdown_report_id = br.report_id
WHERE sr.mechanic_id = ? OR sr.mechanic_id IS NULL
ORDER BY sr.created_at DESC
LIMIT 20";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$requests = $stmt->get_result();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $request_id = intval($_POST['request_id']);
    $status = clean_input($_POST['status']);
    
    $sql = "UPDATE service_requests SET status = ?, mechanic_id = ? WHERE request_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $status, $_SESSION['user_id'], $request_id);
    $stmt->execute();
    
    header('Location: mechanic_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Dashboard - Auto Parts Tracker</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .nav { background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .nav a { margin-right: 20px; color: #f5576c; text-decoration: none; font-weight: 600; }
        .nav a:hover { text-decoration: underline; }
        .content { display: grid; grid-template-columns: 1fr 1.5fr; gap: 20px; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h2 { margin-bottom: 20px; color: #333; }
        .shop-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .shop-info h3 { font-size: 18px; margin-bottom: 10px; color: #333; }
        .shop-info p { margin: 5px 0; font-size: 14px; color: #666; }
        .request-card { border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; margin-bottom: 15px; background: white; }
        .request-card.pending { border-left: 4px solid #ffc107; }
        .request-card.accepted { border-left: 4px solid #28a745; }
        .request-card.rejected { border-left: 4px solid #dc3545; }
        .request-card.completed { border-left: 4px solid #007bff; }
        .request-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .request-header h3 { font-size: 16px; color: #333; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.accepted { background: #d4edda; color: #155724; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }
        .status-badge.completed { background: #d1ecf1; color: #0c5460; }
        .request-info { margin-bottom: 15px; }
        .request-info p { margin: 5px 0; font-size: 14px; color: #666; }
        .request-actions { display: flex; gap: 10px; }
        .btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; font-size: 13px; font-weight: 600; }
        .btn-accept { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .btn-complete { background: #007bff; color: white; }
        .btn:hover { opacity: 0.9; }
        #map { height: 500px; border-radius: 10px; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #f5576c; }
        .stat-card .label { font-size: 14px; color: #666; margin-top: 5px; }
        @media (max-width: 768px) { .content { grid-template-columns: 1fr; } .stats { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔧 Mechanic Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($user['username']); ?>! Manage service requests and customers</p>
        </div>

        <div class="nav">
            <a href="index.php">🏠 Home</a>
            <a href="mechanic_dashboard.php">📋 Requests</a>
            <a href="logout.php">🚪 Logout</a>
        </div>

        <?php
        $requests->data_seek(0);
        $stats = ['pending' => 0, 'accepted' => 0, 'completed' => 0, 'total' => $requests->num_rows];
        while ($r = $requests->fetch_assoc()) {
            $stats[$r['status']]++;
        }
        $requests->data_seek(0);
        ?>

        <div class="stats">
            <div class="stat-card">
                <div class="number"><?php echo $stats['total']; ?></div>
                <div class="label">Total Requests</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $stats['pending']; ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $stats['accepted']; ?></div>
                <div class="label">Accepted</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $stats['completed']; ?></div>
                <div class="label">Completed</div>
            </div>
        </div>

        <div class="content">
            <div>
                <?php if ($shop): ?>
                <div class="card">
                    <h2>🏪 Your Shop</h2>
                    <div class="shop-info">
                        <h3><?php echo htmlspecialchars($shop['shop_name']); ?></h3>
                        <p><strong>📍 Address:</strong> <?php echo htmlspecialchars($shop['address']); ?></p>
                        <p><strong>📞 Phone:</strong> <?php echo htmlspecialchars($shop['phone']); ?></p>
                        <p><strong>🔧 Services:</strong> <?php echo htmlspecialchars($shop['services']); ?></p>
                        <p><strong>⭐ Rating:</strong> <?php echo $shop['rating']; ?>/5.0</p>
                        <p><strong>Status:</strong> <?php echo $shop['is_active'] ? '✅ Active' : '❌ Inactive'; ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <h2>📍 Customer Locations</h2>
                    <div id="map"></div>
                </div>
            </div>

            <div class="card">
                <h2>📋 Service Requests</h2>
                <?php if ($requests->num_rows > 0): ?>
                    <?php while ($request = $requests->fetch_assoc()): ?>
                        <div class="request-card <?php echo $request['status']; ?>">
                            <div class="request-header">
                                <h3>Request #<?php echo $request['request_id']; ?></h3>
                                <span class="status-badge <?php echo $request['status']; ?>">
                                    <?php echo $request['status']; ?>
                                </span>
                            </div>
                            
                            <div class="request-info">
                                <p><strong>👤 Customer:</strong> <?php echo htmlspecialchars($request['customer_name']); ?></p>
                                <p><strong>📞 Phone:</strong> <?php echo htmlspecialchars($request['customer_phone']); ?></p>
                                <p><strong>🚗 Vehicle:</strong> <?php echo htmlspecialchars($request['vehicle_info'] ?: 'Not specified'); ?></p>
                                <p><strong>📝 Issue:</strong> <?php echo htmlspecialchars($request['issue_description'] ?: $request['message']); ?></p>
                                <p><strong>📅 Requested:</strong> <?php echo date('d M Y, h:i A', strtotime($request['created_at'])); ?></p>
                                <?php if ($request['latitude'] && $request['longitude']): ?>
                                    <p><strong>📍 Location:</strong> 
                                        <a href="#" onclick="showOnMap(<?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>, '<?php echo htmlspecialchars($request['customer_name']); ?>'); return false;">
                                            View on map
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($request['status'] === 'pending'): ?>
                                <div class="request-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                        <input type="hidden" name="status" value="accepted">
                                        <button type="submit" name="update_status" class="btn btn-accept">✅ Accept</button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" name="update_status" class="btn btn-reject">❌ Reject</button>
                                    </form>
                                </div>
                            <?php elseif ($request['status'] === 'accepted'): ?>
                                <div class="request-actions">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" name="update_status" class="btn btn-complete">✔️ Mark Complete</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px 0;">
                        No service requests yet. Customers will appear here when they contact you.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map;
        const shopLocation = <?php echo json_encode($shop ? ['lat' => (float)$shop['latitude'], 'lng' => (float)$shop['longitude']] : null); ?>;
        const requests = <?php 
            $requests->data_seek(0);
            $reqData = [];
            while ($r = $requests->fetch_assoc()) {
                if ($r['latitude'] && $r['longitude']) {
                    $reqData[] = [
                        'id' => $r['request_id'],
                        'lat' => (float)$r['latitude'],
                        'lng' => (float)$r['longitude'],
                        'customer' => $r['customer_name'],
                        'status' => $r['status'],
                        'vehicle' => $r['vehicle_info'],
                        'issue' => $r['issue_description']
                    ];
                }
            }
            echo json_encode($reqData);
        ?>;

        function initMap() {
            if (shopLocation) {
                map = L.map('map').setView([shopLocation.lat, shopLocation.lng], 12);
            } else {
                map = L.map('map').setView([28.6139, 77.2090], 12);
            }
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);

            // Add shop marker
            if (shopLocation) {
                const shopIcon = L.divIcon({
                    html: '<div style="background: #f5576c; color: white; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);">🔧</div>',
                    iconSize: [45, 45],
                    iconAnchor: [22, 22]
                });
                
                L.marker([shopLocation.lat, shopLocation.lng], { icon: shopIcon })
                    .addTo(map)
                    .bindPopup('<b>Your Shop</b><br>📍 Your Location')
                    .openPopup();
            }

            // Add customer request markers
            requests.forEach((req, index) => {
                const color = req.status === 'pending' ? '#ffc107' : 
                              req.status === 'accepted' ? '#28a745' : 
                              req.status === 'completed' ? '#007bff' : '#dc3545';
                
                const customerIcon = L.divIcon({
                    html: `<div style="background: ${color}; color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: bold; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);">${index + 1}</div>`,
                    iconSize: [35, 35],
                    iconAnchor: [17, 17]
                });

                L.marker([req.lat, req.lng], { icon: customerIcon })
                    .addTo(map)
                    .bindPopup(`
                        <div style="min-width: 200px;">
                            <h3>Request #${req.id}</h3>
                            <p><strong>Customer:</strong> ${req.customer}</p>
                            <p><strong>Status:</strong> ${req.status}</p>
                            <p><strong>Vehicle:</strong> ${req.vehicle || 'N/A'}</p>
                            <p><strong>Issue:</strong> ${req.issue || 'N/A'}</p>
                        </div>
                    `);
            });
        }

        function showOnMap(lat, lng, customerName) {
            map.setView([lat, lng], 15);
            
            // Find and open the popup for this marker
            map.eachLayer(function(layer) {
                if (layer instanceof L.Marker) {
                    const latLng = layer.getLatLng();
                    if (latLng.lat === lat && latLng.lng === lng) {
                        layer.openPopup();
                    }
                }
            });
        }

        // Initialize map on load
        initMap();
    </script>
</body>
</html>

