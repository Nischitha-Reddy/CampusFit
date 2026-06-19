<?php
require 'send_otp.php';

if (sendOTP('vbm5274@gmail.com', 123456)) {
    echo "OTP sent successfully";
} else {
    echo "OTP failed";
}
