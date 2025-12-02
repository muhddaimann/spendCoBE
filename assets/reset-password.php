<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background-color: #f4f4f9; padding: 20px; box-sizing: border-box; }
        .container { text-align: center; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        .logo { max-width: 100px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; text-align: left; }
        label { display: block; margin-bottom: 5px; }
        input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #007bff; color: white; padding: 12px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 1em; }
        button:hover { background-color: #0056b3; }
        .message { padding: 10px; margin-top: 15px; border-radius: 4px; display: none; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <img src="/spendCo/assets/spendCo.jpg" alt="SpendCo Logo" class="logo">
        <h2>Reset Your Password</h2>
        <?php
            $token = isset($_GET['token']) ? htmlspecialchars($_GET['token']) : '';
            if (empty($token)) {
                echo "<div class='message error' style='display: block;'>Invalid password reset link. No token provided.</div>";
            } else {
        ?>
        <form id="reset-form">
            <input type="hidden" id="token" value="<?php echo $token; ?>">
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" required>
            </div>
            <div class="form-group">
                <label for="confirm-password">Confirm New Password</label>
                <input type="password" id="confirm-password" required>
            </div>
            <button type="submit">Reset Password</button>
        </form>
        <div id="response-message" class="message"></div>
        
        <script>
            document.getElementById('reset-form').addEventListener('submit', function(e) {
                e.preventDefault();

                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm-password').value;
                const token = document.getElementById('token').value;
                const messageDiv = document.getElementById('response-message');

                if (password.length < 6) {
                    messageDiv.textContent = 'Password must be at least 6 characters long.';
                    messageDiv.className = 'message error';
                    messageDiv.style.display = 'block';
                    return;
                }

                if (password !== confirmPassword) {
                    messageDiv.textContent = 'Passwords do not match.';
                    messageDiv.className = 'message error';
                    messageDiv.style.display = 'block';
                    return;
                }

                fetch('/spendCo/api/auth/reset-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        token: token,
                        password: password
                    })
                })
                .then(response => response.json())
                .then(data => {
                    messageDiv.textContent = data.message;
                    if (data.message.includes('successfully')) {
                        messageDiv.className = 'message success';
                        document.getElementById('reset-form').style.display = 'none';
                    } else {
                        messageDiv.className = 'message error';
                    }
                    messageDiv.style.display = 'block';
                })
                .catch(error => {
                    messageDiv.textContent = 'An unexpected error occurred.';
                    messageDiv.className = 'message error';
                    messageDiv.style.display = 'block';
                });
            });
        </script>
        <?php } ?>
    </div>
</body>
</html>
