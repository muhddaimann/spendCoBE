<?php
function getVerificationEmailTemplate($verification_link) {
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
            <h2>Verify Your Email Address</h2>
        </div>
        <div class="content">
            <p>Welcome to SpendCo! Please click the button below to verify your email address and complete your registration.</p>
            <p><a href="{$verification_link}" class="button">Verify Email</a></p>
            <p>If you cannot click the button, please copy and paste this link into your browser:</p>
            <p>{$verification_link}</p>
        </div>
    </div>
</body>
</html>
HTML;
    return $body;
}
?>
