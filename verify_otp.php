<?php
session_start();
require 'db.php';

if (!isset($_SESSION['temp_user'])) {
    die("Session expired. Please sign up again.");
}

if (isset($_POST['verify'])) {

    $entered_otp = trim($_POST['otp']);

    if (time() > $_SESSION['otp_expires']) {
        die("OTP expired");
    }

    if ($entered_otp != $_SESSION['otp']) {
        die("Invalid OTP");
    }

    /* OTP verified — now insert user */
    $data = $_SESSION['temp_user'];

    $stmt = $conn->prepare(
        "INSERT INTO users (full_name, email, password, gender, email_verified, is_first_login)
         VALUES (?,?,?,?,1,1)"
    );
    $stmt->bind_param(
        "ssss",
        $data['name'],
        $data['email'],
        $data['password'],
        $data['gender']
    );

    if (!$stmt->execute()) {
        die("Signup failed: " . $stmt->error);
    }

    /* Cleanup */
    unset($_SESSION['temp_user'], $_SESSION['otp'], $_SESSION['otp_expires']);

    header("Location: login_old.html");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Email Verification</title>

<style>
body{
    margin:0;
    font-family: Arial, sans-serif;
    background: rgba(0,0,0,0.6);
}

/* Overlay */
.overlay{
    position: fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    display:flex;
    justify-content:center;
    align-items:center;
}

/* Popup box */
.modal{
    background:#fff;
    padding:35px 30px;
    border-radius:16px;
    width:350px;
    text-align:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.25);
    animation: pop 0.3s ease;
}

@keyframes pop{
    from{transform:scale(0.8); opacity:0;}
    to{transform:scale(1); opacity:1;}
}

.modal h2{
    margin-bottom:10px;
}

.modal p{
    font-size:14px;
    color:#666;
    margin-bottom:20px;
}

.modal input{
    width:100%;
    padding:12px;
    border-radius:8px;
    border:1px solid #ccc;
    font-size:16px;
    text-align:center;
    letter-spacing:3px;
}

.modal button{
    width:100%;
    margin-top:15px;
    padding:12px;
    border:none;
    border-radius:8px;
    background:#667eea;
    color:white;
    font-size:16px;
    font-weight:bold;
    cursor:pointer;
    transition:0.2s;
}

.modal button:hover{
    background:#5563d6;
}

.resend{
    margin-top:12px;
    font-size:13px;
}

.resend a{
    color:#667eea;
    text-decoration:none;
    font-weight:bold;
}
</style>
</head>
<body>

<div class="overlay">
    <div class="modal">
        <h2>Verify Your Email</h2>
        <p>Enter the 6-digit OTP sent to your email</p>

        <form method="POST">
            <input type="text" name="otp" maxlength="6" placeholder="------" required>
            <button type="submit" name="verify">Verify OTP</button>
        </form>

        <div class="resend">
            Didn’t receive code? <a href="#">Resend</a>
        </div>
    </div>
</div>

</body>
</html>

