<?php

class OTPService {
    /**
     * Generate a 6-digit numeric OTP.
     */
    public static function generateOTP() {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Send OTP via email (Mock implementation)
     */
    public static function sendOTP($email, $otp) {
        // In a real scenario, integrate PHPMailer or an API like SendGrid here.
        // For development, we will just simulate it by writing to a log file.
        $message = "Your password reset OTP is: $otp. It expires in 15 minutes.";
        file_put_contents(__DIR__ . '/../otp_log.txt', "To: $email\nMessage: $message\n\n", FILE_APPEND);
        return true;
    }
}
?>
