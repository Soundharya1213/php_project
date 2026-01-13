
<?php
// vehicle_owner_dashboard.php
require_once 'config.php';

// For demo, simulate vehicle owner login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Demo vehicle owner
}

$user = get_curren_user($_SESSION['user_id']);

// Get user's service requests
$sql = "SELECT 
    sr.*,
    ms.shop_name,
    ms.phone as shop_phone,
    ms.address as shop_address,
    u.username as mechanic_name
FROM service_requests sr
JOIN mechanic_shops ms ON sr.mechanic_id = (SELECT user_id FROM mechanic_shops WHERE user_id = sr.mechanic_id LIMIT 1)
LEFT JOIN users u ON sr.mechanic_id = u.user_id
WHERE sr.customer_id = ?
ORDER BY sr.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$my_requests = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vechicle Owner Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .nav { background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .nav a { margin-right: 20px; color: #667eea; text-decoration: none; font-weight: 600; }
        .nav a:hover { text-decoration: underline; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h2 { margin-bottom: 20px; color: #333; }
        .request-card { border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; margin-bottom: 15px; }
        .request-card.pending { border-left: 4px solid #ffc107; }
        .request-card.accepted { border-left: 4px solid #28a745; }
        .request-card.rejected { border-left: 4px solid #dc3545; }
        .request-card.completed { border-left: 4px solid #007bff; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; display: inline-block; }
        .status-badge.pending { background: #fff3cd; color: #856404; }
        .status-badge.accepted { background: #d4edda; color: #155724; }
        .status-badge.rejected { background: #f8d7da; color: #721c24; }
        .status-badge.completed { background: #d1ecf1; color: #0c5460; }
        .btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn:hover { transform: translateY(-2px); transition: 0.2s; }
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state .icon { font-size: 64px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 My Service Requests</h1>
            <p>Welcome, <?php echo htmlspecialchars($user['username']); ?>! Track your repair requests</p>
        </div>

        <div class="nav">
            <a href="index.php">🏠 Home</a>
            <a onclick="sendRequest()">📋 send Requests</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
        <script>
            function sendRequest(){
                navigator.geolocation.getCurrentPosition(pos =>{
                    fetch("send_request.php",{
                        method: "POST",
                        headers:{"Content-Type":"application/json"},
                        body: JSON.stringify({
                            shop_id: 5,
                            message: 'Bike not starting',
                            vechicle_info: "Honda Shine",
                            issue_description: "Engine issue",
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude
                        })
                    })
                    .then(r => r.json())
                    .then(d => alert(d.message || d.error));
                    
                });
            }
            </script>

        <div class="card">
            <h2>Service Requests</h2>
            <?php if ($my_requests->num_rows > 0): ?>
                <?php while ($request = $my_requests->fetch_assoc()): ?>
                    <div class="request-card <?php echo $request['status']; ?>">
                        <p><b>MECHANIC</b><?=$r['mechanic_name']?></p>
                        <p><b>shop:</b><?= $r['shop_name']??'N/a'?></p>
                        <p><b>message/b><?= $r['message']?></p>
                        <p class="status">status<?= ucfirst($r['sttus'])?></p>
                        <small><?date('d M Y h:i A', strtotime($r['created_at']))?></small>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">📋</div>
                    <h3>No service requests yet</h3>
                    <p>Find mechanics near you and send a repair request!</p>
                    <br>
                    <a href="index.php"><button class="btn">🔍 Find Mechanics</button></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<script src="js/send_request.js"></script>
</body>
</html>