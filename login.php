<?php
session_start();
require 'db.php';

// Error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error = "";

// Show message after OTP verification (optional)
if (isset($_GET['verified']) && $_GET['verified'] == 1) {
    $verified_msg = "✅ Your email has been verified. Please log in.";
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Fetch user
    $stmt = $conn->prepare(
        "SELECT user_id, full_name, password, is_first_login 
         FROM users 
         WHERE email = ? AND email_verified = 1"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($user_id, $full_name, $hashed_password, $is_first_login);
    $stmt->fetch();
    $stmt->close();

    if ($user_id) {
        if (password_verify($password, $hashed_password)) {

            $_SESSION['user_id'] = $user_id;
            $_SESSION['name'] = $full_name;

            // First login? Redirect accordingly
            if ($is_first_login == 1) {
                // Update first-login flag
                $stmt_update = $conn->prepare("UPDATE users SET is_first_login = 0 WHERE user_id = ?");
                $stmt_update->bind_param("i", $user_id);
                $stmt_update->execute();
                $stmt_update->close();

                header("Location: dashboard.php");
                exit;
            } else {
                header("Location: dashboard.php");
                exit;
            }

        } else {
            $error = "❌ Incorrect password!";
        }
    } else {
        $error = "❌ Email not verified or not registered!";
    }
}
?>
