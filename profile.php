<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Get user info
$user_id = $_SESSION['user_id'];
$user_info = null;
$message = '';

try {
    $conn = new mysqli(DB_SERVERNAME, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Fetch user information
    $stmt = $conn->prepare("SELECT user_id, username, email, created_at FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_info = $result->fetch_assoc();
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $message = "Error loading profile: " . $e->getMessage();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_email = $_POST['email'] ?? '';
    $new_username = $_POST['username'] ?? '';
    
    if (!empty($new_email) && !empty($new_username)) {
        try {
            $conn = new mysqli(DB_SERVERNAME, DB_USERNAME, DB_PASSWORD, DB_NAME);
            
            $stmt = $conn->prepare("UPDATE users SET email = ?, username = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $new_email, $new_username, $user_id);
            
            if ($stmt->execute()) {
                $message = "✅ Profile updated successfully!";
                $user_info['email'] = $new_email;
                $user_info['username'] = $new_username;
            } else {
                $message = "❌ Error updating profile: " . $stmt->error;
            }
            
            $stmt->close();
            $conn->close();
        } catch (Exception $e) {
            $message = "❌ Error: " . $e->getMessage();
        }
    } else {
        $message = "❌ Please fill in all fields";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile – CAMPUSFIT</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .profile-header h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .profile-card {
            border: 3px solid black;
            border-radius: 14px;
            padding: 30px;
            background: white;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid black;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #8b5cf6;
            box-shadow: 0 0 5px #8b5cf6;
        }

        .readonly-field {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            border: 3px solid black;
            border-radius: 12px;
            background: black;
            color: white;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 5px 5px 0 black;
            transition: all 0.3s;
            text-align: center;
        }

        .btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 7px 7px 0 black;
        }

        .btn-secondary {
            background: white;
            color: black;
            border-color: black;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .message.success {
            background: #c7ff00;
            color: #000;
            border: 2px solid black;
        }

        .message.error {
            background: #ff6b6b;
            color: white;
            border: 2px solid #cc0000;
        }

        .info-section {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            border-left: 4px solid #8b5cf6;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #ddd;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: bold;
            color: #666;
        }

        .nav-back {
            display: inline-block;
            margin-bottom: 20px;
            padding: 8px 12px;
            border: 2px solid black;
            border-radius: 8px;
            text-decoration: none;
            color: black;
            font-weight: bold;
            transition: all 0.3s;
        }

        .nav-back:hover {
            background: black;
            color: white;
        }

        @media (max-width: 600px) {
            .profile-container {
                margin: 20px;
            }

            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="profile-container">
    <a href="dashboard.php" class="nav-back">← Back to Dashboard</a>

    <div class="profile-header">
        <h1>👤 My Profile</h1>
        <p>Manage your account information</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($user_info): ?>
        <div class="profile-card">
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?php echo htmlspecialchars($user_info['username']); ?>" 
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo htmlspecialchars($user_info['email']); ?>" 
                        required
                    >
                </div>

                <div class="info-section">
                    <div class="info-item">
                        <span class="info-label">User ID:</span>
                        <span><?php echo htmlspecialchars($user_info['user_id']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Member Since:</span>
                        <span><?php echo htmlspecialchars($user_info['created_at']); ?></span>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn">Save Changes</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <div class="profile-card" style="margin-top: 20px; background: #fff3cd;">
            <h3 style="margin-top: 0;">⚙️ Other Actions</h3>
            <p>Want to do something else?</p>
            <ul style="padding-left: 20px; margin: 10px 0;">
                <li><a href="preferences.php">Set Your Preferences</a></li>
                <li><a href="dashboard.php">View Dashboard</a></li>
                <li><a href="logout.php" style="color: red; font-weight: bold;">Logout</a></li>
            </ul>
        </div>
    <?php else: ?>
        <div class="profile-card">
            <p style="text-align: center; color: red;">❌ Could not load profile information.</p>
            <a href="dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
