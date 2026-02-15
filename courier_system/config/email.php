<?php
// PHPMailer Configuration
require_once __DIR__ . '/../vendor/autoload.php'; // Adjust path as needed

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com'); // Change to your SMTP host
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com'); // Change to your email
define('SMTP_PASSWORD', 'your-app-password'); // Change to your app password
define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'Swift Courier Services');

/**
 * Send email using PHPMailer
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = $altBody;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Send booking confirmation email
 */
function sendBookingConfirmation($shipment_data) {
    $to = $shipment_data['sender_email'];
    $subject = "Booking Confirmation - " . $shipment_data['consignment_number'];
    
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #007bff; color: white; padding: 20px; text-align: center; }
            .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
            .footer { text-align: center; color: #666; font-size: 12px; }
            table { width: 100%; border-collapse: collapse; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .label { font-weight: bold; width: 40%; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Shipment Booked Successfully</h2>
            </div>
            <div class='content'>
                <p>Dear {$shipment_data['sender_name']},</p>
                <p>Your shipment has been booked successfully. Here are the details:</p>
                <table>
                    <tr>
                        <td class='label'>Consignment Number:</td>
                        <td><strong>{$shipment_data['consignment_number']}</strong></td>
                    </tr>
                    <tr>
                        <td class='label'>From:</td>
                        <td>{$shipment_data['sender_city']}</td>
                    </tr>
                    <tr>
                        <td class='label'>To:</td>
                        <td>{$shipment_data['receiver_city']}</td>
                    </tr>
                    <tr>
                        <td class='label'>Weight:</td>
                        <td>{$shipment_data['package_weight']} kg</td>
                    </tr>
                    <tr>
                        <td class='label'>Total Amount:</td>
                        <td>₹{$shipment_data['total_amount']}</td>
                    </tr>
                    <tr>
                        <td class='label'>Expected Delivery:</td>
                        <td>{$shipment_data['expected_delivery_date']}</td>
                    </tr>
                </table>
                <p>Track your shipment using consignment number: <strong>{$shipment_data['consignment_number']}</strong></p>
            </div>
            <div class='footer'>
                <p>Thank you for choosing Swift Courier Services</p>
                <p>For support, contact: 1800-COURIER</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($to, $subject, $body);
}

/**
 * Send status update email
 */
function sendStatusUpdateEmail($shipment_data, $status) {
    $to = $shipment_data['sender_email'];
    $subject = "Shipment Update - " . $shipment_data['consignment_number'];
    
    $statusMessage = [
        'In Transit' => 'Your shipment is in transit',
        'Out for Delivery' => 'Your shipment is out for delivery',
        'Delivered' => 'Your shipment has been delivered',
        'Cancelled' => 'Your shipment has been cancelled'
    ];
    
    $message = $statusMessage[$status] ?? 'Status updated';
    
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #28a745; color: white; padding: 20px; text-align: center; }
            .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
            .footer { text-align: center; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Shipment Status Update</h2>
            </div>
            <div class='content'>
                <p>Dear {$shipment_data['sender_name']},</p>
                <p><strong>{$message}</strong></p>
                <p>Consignment Number: <strong>{$shipment_data['consignment_number']}</strong></p>
                <p>Current Status: <strong>{$status}</strong></p>
                <p>Current Location: {$shipment_data['current_location']}</p>
            </div>
            <div class='footer'>
                <p>Thank you for choosing Swift Courier Services</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($to, $subject, $body);
}

/**
 * Send delivery notification to receiver
 */
function sendDeliveryNotification($shipment_data) {
    if (empty($shipment_data['receiver_email'])) {
        return false;
    }
    
    $to = $shipment_data['receiver_email'];
    $subject = "Package Delivered - " . $shipment_data['consignment_number'];
    
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #28a745; color: white; padding: 20px; text-align: center; }
            .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
            .footer { text-align: center; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Package Delivered</h2>
            </div>
            <div class='content'>
                <p>Dear {$shipment_data['receiver_name']},</p>
                <p>Your package has been successfully delivered.</p>
                <p>Consignment Number: <strong>{$shipment_data['consignment_number']}</strong></p>
                <p>From: {$shipment_data['sender_name']}, {$shipment_data['sender_city']}</p>
            </div>
            <div class='footer'>
                <p>Thank you for choosing Swift Courier Services</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($to, $subject, $body);
}
?>
