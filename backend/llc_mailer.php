<?php
/**
 * llc_mailer.php
 * Handles sending structured HTML emails for LLC approvals/rejections using PHPMailer
 */

require_once __DIR__ . '/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendLlcStatusEmail($userEmail, $fullName, $companyName, $status, $adminNotes) {
    $mail = new PHPMailer(true);

    try {
        // SMTP Configuration (matching existing system configuration)
        $mail->isSMTP();
        $mail->Host = 'localhost';
        $mail->SMTPAuth = true;
        $mail->Username = 'support@web3wallethub.com';
        $mail->Password = 'DxA7Hnn$q&E4C0Bd';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Sender
        $mail->setFrom('support@web3wallethub.com', 'Wyoming LLC Attorney Support');
        $mail->addAddress($userEmail, $fullName);

        $mail->isHTML(true);

        // Subject and Body selection
        if ($status === 'approved') {
            $mail->Subject = "CONGRATULATIONS! LLC Application Approved - " . $companyName;
            $mail->Body = buildApprovedLlcEmailHtml($fullName, $companyName, $adminNotes);
        } else {
            $mail->Subject = "Important Update: LLC Application Status - " . $companyName;
            $mail->Body = buildRejectedLlcEmailHtml($fullName, $companyName, $adminNotes);
        }

        return $mail->send();
    } catch (Exception $e) {
        error_log("LLC Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * HTML Body for approved applications
 */
function buildApprovedLlcEmailHtml($name, $company, $notes) {
    $notesHtml = !empty($notes) ? "<div style='background-color: #f8fafc; border-left: 4px solid #15225C; padding: 15px; margin: 20px 0; border-radius: 4px;'><strong style='color: #15225C; font-size: 14px;'>Agent Remarks:</strong><p style='margin: 5px 0 0 0; color: #334155; font-size: 13px; font-style: italic;'>\"" . nl2br(htmlspecialchars($notes)) . "\"</p></div>" : "";

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f6f9; color: #333333; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
            .header { bg-color: #15225C; background: #15225C; padding: 30px 20px; text-align: center; }
            .header h1 { color: #ffffff; margin: 0; font-size: 24px; font-weight: 700; letter-spacing: 0.5px; }
            .content { padding: 30px; line-height: 1.6; }
            .content h2 { color: #15225C; font-size: 20px; margin-top: 0; }
            .button-container { text-align: center; margin: 30px 0; }
            .btn { background-color: #F25B2B; color: #ffffff !important; text-decoration: none; padding: 12px 30px; border-radius: 6px; font-weight: bold; font-size: 15px; display: inline-block; transition: background-color 0.2s; }
            .footer { background-color: #f8fafc; padding: 20px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Wyoming LLC Attorney</h1>
            </div>
            <div class='content'>
                <h2>LLC Formation Approved!</h2>
                <p>Dear " . htmlspecialchars($name) . ",</p>
                <p>We are thrilled to inform you that your application to register <strong>" . htmlspecialchars($company) . "</strong> has been officially approved by our filing agents.</p>
                <p>All submitted information has been successfully verified, and our agents are moving forward with filing your corporate structure with the Wyoming Secretary of State.</p>
                " . $notesHtml . "
                <p>You can track the progress, review your digital registration papers, or submit further documents by accessing your corporate account dashboard.</p>
                <div class='button-container'>
                    <a href='http://localhost/wyoming/user/dashboard.html' class='btn'>Go to Dashboard</a>
                </div>
                <p>Should you have any questions or require additional support during the filing process, please reply directly to this email or contact support.</p>
                <p>Best regards,<br><strong>Wyoming LLC Attorney Team</strong></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Wyoming LLC Attorney. All rights reserved.</p>
                <p>support@web3wallethub.com | Business Portal Support</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * HTML Body for rejected applications
 */
function buildRejectedLlcEmailHtml($name, $company, $notes) {
    $notesHtml = !empty($notes) ? "<div style='background-color: #fffaf0; border-left: 4px solid #F25B2B; padding: 15px; margin: 20px 0; border-radius: 4px;'><strong style='color: #c05621; font-size: 14px;'>Reason for Action:</strong><p style='margin: 5px 0 0 0; color: #7b341e; font-size: 13px; font-style: italic;'>\"" . nl2br(htmlspecialchars($notes)) . "\"</p></div>" : "<div style='background-color: #fffaf0; border-left: 4px solid #F25B2B; padding: 15px; margin: 20px 0; border-radius: 4px;'><strong style='color: #c05621; font-size: 14px;'>Reason for Action:</strong><p style='margin: 5px 0 0 0; color: #7b341e; font-size: 13px;'>The submitted credentials/details require updates or correction by our compliance team.</p></div>";

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f6f9; color: #333333; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
            .header { bg-color: #15225C; background: #15225C; padding: 30px 20px; text-align: center; }
            .header h1 { color: #ffffff; margin: 0; font-size: 24px; font-weight: 700; letter-spacing: 0.5px; }
            .content { padding: 30px; line-height: 1.6; }
            .content h2 { color: #dc2626; font-size: 20px; margin-top: 0; }
            .button-container { text-align: center; margin: 30px 0; }
            .btn { background-color: #15225C; color: #ffffff !important; text-decoration: none; padding: 12px 30px; border-radius: 6px; font-weight: bold; font-size: 15px; display: inline-block; transition: background-color 0.2s; }
            .footer { background-color: #f8fafc; padding: 20px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Wyoming LLC Attorney</h1>
            </div>
            <div class='content'>
                <h2>Update on LLC Formation: " . htmlspecialchars($company) . "</h2>
                <p>Dear " . htmlspecialchars($name) . ",</p>
                <p>Thank you for submitting your business formation details for <strong>" . htmlspecialchars($company) . "</strong>.</p>
                <p>Upon reviewing your form, our agent found that we are unable to approve your application in its current state.</p>
                " . $notesHtml . "
                <p>Please log in to your dashboard to correct the required information and resubmit your formation application.</p>
                <div class='button-container'>
                    <a href='http://localhost/wyoming/user/dashboard.html' class='btn'>Correct Application</a>
                </div>
                <p>We apologize for any inconvenience caused and look forward to helping you launch your business once the details are updated.</p>
                <p>Best regards,<br><strong>Wyoming LLC Attorney Team</strong></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Wyoming LLC Attorney. All rights reserved.</p>
                <p>support@web3wallethub.com | Business Portal Support</p>
            </div>
        </div>
    </body>
    </html>";
}
