<?php
// register.php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = clean_input($_POST['user_type']);
    $phone = clean_input($_POST['phone']);
    
    // Validation
    if (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!in_array($user_type, ['vehicle_owner', 'mechanic', 'seller'])) {
        $error = 'Invalid user type';
    } else {
        // Check if username or email already exists
        $sql = "SELECT user_id FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $sql = "INSERT INTO users (username, email, password, user_type, phone) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $username, $email, $hashed_password, $user_type, $phone);
            
            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                
                // If mechanic, create shop profile
                if ($user_type === 'mechanic') {
                    $shop_name = clean_input($_POST['shop_name']);
                    $address = clean_input($_POST['address']);
                    $latitude = floatval($_POST['latitude']);
                    $longitude = floatval($_POST['longitude']);
                    $services = clean_input($_POST['services']);
                    
                    $sql = "INSERT INTO mechanic_shops (user_id, shop_name, address, latitude, longitude, phone, services) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("issddss", $user_id, $shop_name, $address, $latitude, $longitude, $phone, $services);
                    $stmt->execute();
                }
                
                $success = 'Registration successful! You can now login.';
                
                // Auto login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_type'] = $user_type;
                
                // Redirect based on user type
                if ($user_type === 'seller') {
                    header('Location: seller_dashboard.php');
                } elseif ($user_type === 'mechanic') {
                    header('Location: mechanic_dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Auto Parts Tracker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; 
            padding: 40px 20px;
        }
        .register-container { 
            background: white; 
            padding: 40px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
            width: 100%; 
            max-width: 600px; 
            margin: 0 auto;
        }
        .register-container h1 { 
            text-align: center; 
            color: #333; 
            margin-bottom: 10px; 
        }
        .register-container p {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .user-type-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .user-type-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .user-type-card:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .user-type-card.selected {
            border-color: #667eea;
            background: #f0f4ff;
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.2);
        }
        .user-type-card .icon {
            font-size: 36px;
            margin-bottom: 10px;
        }
        .user-type-card .title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .user-type-card .desc {
            font-size: 12px;
            color: #666;
        }
        .form-group { 
            margin-bottom: 20px; 
        }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #555; 
            font-weight: 600; 
        }
        .form-group input, .form-group textarea, .form-group select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            font-size: 14px; 
        }
        .form-group input:focus, .form-group textarea:focus { 
            outline: none; 
            border-color: #667eea; 
        }
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .btn { 
            width: 100%; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            border: none; 
            padding: 14px; 
            border-radius: 8px; 
            font-size: 16px; 
            font-weight: 600; 
            cursor: pointer; 
            margin-top: 10px; 
        }
        .btn:hover { 
            transform: translateY(-2px); 
            transition: 0.2s; 
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3); 
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            text-align: center; 
        }
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            text-align: center; 
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .mechanic-fields, .location-btn {
            display: none;
        }
        .location-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 5px;
        }
        .location-btn:hover {
            background: #218838;
        }
        .help-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .user-type-selector {
                grid-template-columns: 1fr;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h1>🚗 Create Account</h1>
        <p>Join Auto Parts Tracker</p>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" id="registerForm">
            <!-- User Type Selection -->
            <div class="user-type-selector">
                <div class="user-type-card" onclick="selectUserType('vehicle_owner')">
                    <div class="icon">🚗</div>
                    <div class="title">Vehicle Owner</div>
                    <div class="desc">Find mechanics & parts</div>
                </div>
                <div class="user-type-card" onclick="selectUserType('mechanic')">
                    <div class="icon">🔧</div>
                    <div class="title">Mechanic</div>
                    <div class="desc">Receive service requests</div>
                </div>
                <div class="user-type-card" onclick="selectUserType('seller')">
                    <div class="icon">🛒</div>
                    <div class="title">Parts Seller</div>
                    <div class="desc">Sell auto parts</div>
                </div>
            </div>
            
            <input type="hidden" name="user_type" id="user_type" required>
            
            <!-- Basic Information -->
            <div class="form-row">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required minlength="3">
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" required placeholder="+91-1234567890">
                </div>
            </div>
            
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required minlength="6">
                    <div class="help-text">Minimum 6 characters</div>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
            </div>
            
            <!-- Mechanic-Specific Fields -->
            <div class="mechanic-fields" id="mechanicFields">
                <hr style="margin: 20px 0; border: none; border-top: 1px solid #e0e0e0;">
                <h3 style="margin-bottom: 15px; color: #333;">Shop Information</h3>
                
                <div class="form-group">
                    <label>Shop Name *</label>
                    <input type="text" name="shop_name" id="shop_name">
                </div>
                
                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" id="address"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Latitude *</label>
                        <input type="number" name="latitude" id="latitude" step="0.000001" placeholder="e.g., 28.6139">
                        <div class="help-text">Enter                        <button type="button" class="location-btn" id="getLocationBtn" onclick="getLocation()">
                            📍 Get My Location
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <label>Longitude *</label>
                        <input type="number" name="longitude" id="longitude" step="0.000001" readonly>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Services Offered *</label>
                    <textarea name="services" id="services" placeholder="e.g., Engine Repair, Brake Service, Oil Change, Electrical Work"></textarea>
                </div>
            </div>
            
            <button type="submit" class="btn" id="submitBtn" disabled>Register</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>

    <script>
        let selectedType = '';

        function selectUserType(type) {
            selectedType = type;
            document.getElementById('user_type').value = type;
            
            // Update UI
            document.querySelectorAll('.user-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Show/hide mechanic fields
            const mechanicFields = document.getElementById('mechanicFields');
            const locationBtn = document.getElementById('getLocationBtn');
            
            if (type === 'mechanic') {
                mechanicFields.style.display = 'block';
                locationBtn.style.display = 'block';
                
                // Make mechanic fields required
                document.getElementById('shop_name').required = true;
                document.getElementById('address').required = true;
                document.getElementById('latitude').required = true;
                document.getElementById('longitude').required = true;
                document.getElementById('services').required = true;
            } else {
                mechanicFields.style.display = 'none';
                locationBtn.style.display = 'none';
                
                // Remove required from mechanic fields
                document.getElementById('shop_name').required = false;
                document.getElementById('address').required = false;
                document.getElementById('latitude').required = false;
                document.getElementById('longitude').required = false;
                document.getElementById('services').required = false;
            }
            
            // Enable submit button
            document.getElementById('submitBtn').disabled = false;
        }

        function getLocation() {
            const btn = document.getElementById('getLocationBtn');
            btn.textContent = '⏳ Getting location...';
            btn.disabled = true;
            
            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        document.getElementById('latitude').value = position.coords.latitude.toFixed(6);
                        document.getElementById('longitude').value = position.coords.longitude.toFixed(6);
                        btn.textContent = '✅ Location set!';
                        btn.disabled = false;
                        
                        setTimeout(() => {
                            btn.textContent = '📍 Get My Location';
                        }, 2000);
                    },
                    (error) => {
                        alert('Unable to get location. Please enter manually or enable location permissions.');
                        document.getElementById('latitude').readOnly = false;
                        document.getElementById('longitude').readOnly = false;
                        btn.textContent = '❌ Failed - Enter manually';
                        btn.disabled = false;
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser');
                document.getElementById('latitude').readOnly = false;
                document.getElementById('longitude').readOnly = false;
                btn.textContent = '📍 Enter manually';
                btn.disabled = false;
            }
        }

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (!selectedType) {
                e.preventDefault();
                alert('Please select a user type!');
                return false;
            }
        });
    </script>
</body>
</html>