<?php
function getPasswordResetEmailTemplate($reset_link) {
    $body = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; }
        .container { padding: 20px; }
        .header { background-color: #f2f2f2; padding: 10px; text-align: center; }
        .content { padding: 20px; }
        .button { background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="cid:logo" alt="SpendCo Logo" style="max-width: 100px;">
            <h2>Password Reset Request</h2>
        </div>
        <div class="content">
            <p>You requested a password reset for your SpendCo account. Please click the button below to set a new password.</p>
            <p><a href="{$reset_link}" class="button">Reset Password</a></p>
            <p>If you cannot click the button, please copy and paste this link into your browser:</p>
            <p>{$reset_link}</p>
            <p>If you did not request this, you can safely ignore this email.</p>
        </div>
    </div>
</body>
</html>
HTML;
    return $body;
}
?>
