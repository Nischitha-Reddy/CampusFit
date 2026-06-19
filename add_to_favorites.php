<?php
session_start();
require 'db.php';

// Check if this is an AJAX request
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    if ($is_ajax) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
    } else {
        header("Location: login.php");
    }
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle both POST and AJAX requests
$request_method = $_SERVER['REQUEST_METHOD'];
$wardrobe_id = intval($_POST['wardrobe_id'] ?? 0);
$outfit_id = intval($_POST['outfit_id'] ?? 0);
$action = strtolower($_POST['action'] ?? 'add');

// Handle wardrobe favorites (AJAX)
if ($wardrobe_id > 0 && $is_ajax) {
    // Verify wardrobe item belongs to user
    $verify = $conn->prepare("SELECT wardrobe_id FROM user_wardrobe WHERE wardrobe_id = ? AND user_id = ?");
    $verify->bind_param("ii", $wardrobe_id, $user_id);
    $verify->execute();
    if ($verify->get_result()->num_rows === 0) {
        $verify->close();
        echo json_encode(['success' => false, 'message' => 'Item not found']);
        exit;
    }
    $verify->close();

    // Create wardrobe_favorites table if it doesn't exist
    $create_table = "
        CREATE TABLE IF NOT EXISTS wardrobe_favorites (
            favorite_id INT PRIMARY KEY AUTO_INCREMENT,
            wardrobe_id INT NOT NULL,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_favorite (wardrobe_id, user_id),
            FOREIGN KEY (wardrobe_id) REFERENCES user_wardrobe(wardrobe_id),
            FOREIGN KEY (user_id) REFERENCES users(user_id)
        )
    ";
    $conn->query($create_table);

    if ($action === 'add') {
        // Check if already favorited
        $check = $conn->prepare("SELECT favorite_id FROM wardrobe_favorites WHERE wardrobe_id = ? AND user_id = ?");
        $check->bind_param("ii", $wardrobe_id, $user_id);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $check->close();
            echo json_encode(['success' => false, 'message' => 'Already in favorites']);
        } else {
            $check->close();
            // Add to favorites
            $add = $conn->prepare("INSERT INTO wardrobe_favorites (wardrobe_id, user_id) VALUES (?, ?)");
            $add->bind_param("ii", $wardrobe_id, $user_id);
            
            if ($add->execute()) {
                $add->close();
                echo json_encode(['success' => true, 'message' => 'Added to favorites']);
            } else {
                $add->close();
                echo json_encode(['success' => false, 'message' => 'Failed to add to favorites']);
            }
        }
    } elseif ($action === 'remove') {
        // Remove from favorites
        $remove = $conn->prepare("DELETE FROM wardrobe_favorites WHERE wardrobe_id = ? AND user_id = ?");
        $remove->bind_param("ii", $wardrobe_id, $user_id);
        
        if ($remove->execute()) {
            $remove->close();
            echo json_encode(['success' => true, 'message' => 'Removed from favorites']);
        } else {
            $remove->close();
            echo json_encode(['success' => false, 'message' => 'Failed to remove from favorites']);
        }
    }
    exit;
}

// Handle outfit favorites (legacy - POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $outfit_id > 0) {
    $user_id = intval($_POST['user_id'] ?? 0);

    // Security: Verify user is adding to their own favorites
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $user_id) {
        die("Unauthorized access!");
    }

    if (!$user_id || !$outfit_id) {
        die("Invalid request.");
    }

    // Check if already in favorites
    $stmt = $conn->prepare("SELECT * FROM favorites WHERE user_id=? AND outfit_id=?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("ii", $user_id, $outfit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        $message = "This outfit is already in your favorites! ❤️";
    } else {
        // Insert into favorites using prepared statement
        $stmt = $conn->prepare("INSERT INTO favorites (user_id, outfit_id) VALUES (?, ?)");
        if (!$stmt) {
            die("Database error: " . $conn->error);
        }
        $stmt->bind_param("ii", $user_id, $outfit_id);
        if ($stmt->execute()) {
            $message = "Outfit added to favorites! ❤️";
        } else {
            $message = "Failed to add to favorites. Please try again.";
        }
        $stmt->close();
    }

    // Redirect back with message
    $msg = urlencode($message);
    $redirect_url = $_SERVER['HTTP_REFERER'] ?? "recommendation.php?user_id=$user_id";
    header("Location: $redirect_url&msg=$msg");
    exit;
}

// Invalid request
header("Location: index.php");
exit;
?>
}
?>
