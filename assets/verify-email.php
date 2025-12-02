<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-color: #f4f4f9; }
        .container { text-align: center; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .logo { max-width: 100px; margin-bottom: 20px; }
        .message { font-size: 1.2em; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <img src="/spendCo/assets/spendCo.jpg" alt="SpendCo Logo" class="logo">
        <div id="message-container" class="message">
            Verifying your email...
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const messageContainer = document.getElementById('message-container');
            const urlParams = new URLSearchParams(window.location.search);
            const token = urlParams.get('token');

            if (!token) {
                messageContainer.textContent = 'Verification token not found.';
                messageContainer.className = 'message error';
                return;
            }

            fetch(`/spendCo/api/email/verify?token=${token}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                messageContainer.textContent = data.message;
                if (data.message.includes('successfully')) {
                    messageContainer.className = 'message success';
                } else {
                    messageContainer.className = 'message error';
                }
            })
            .catch(() => {
                messageContainer.textContent = 'An error occurred during verification.';
                messageContainer.className = 'message error';
            });
        });
    </script>
</body>
</html>
