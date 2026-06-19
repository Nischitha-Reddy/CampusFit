<?php
session_start();
require 'send_otp.php';

if (!isset($_POST['signup'])) die("Invalid request");

$name     = trim($_POST['name']);
$email    = trim($_POST['email']);
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);
$gender   = $_POST['gender'];

/* Store data in session temporarily */
$_SESSION['temp_user'] = [
    'name'     => $name,
    'email'    => $email,
    'password' => $password,
    'gender'   => $gender
];

/* Generate OTP */
$otp = rand(100000, 999999);
$_SESSION['otp'] = $otp;
$_SESSION['otp_expires'] = time() + 600;

/* Send OTP */
if (sendOTP($email, $otp)) {
    header("Location: verify_otp.php");
    exit;
} else {
    die("OTP sending failed");
}
