<?php
require_once __DIR__ . '/../utils/mailer.php';

class AuthController {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login() {
        $data = json_decode(file_get_contents("php://input"));

        if (!empty($data->login) && !empty($data->password)) {
            $login = $data->login;
            $password = $data->password;

            // Find user by username or email
            $query = "SELECT id, username, password, email_verified_at FROM users WHERE username = ? OR email = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $login, $login);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {
                    // Check if email is verified
                    // For now, allow login without verification, but you might want to enforce it
                    /*
                    if($user['email_verified_at'] == null){
                        http_response_code(403);
                        echo json_encode(["message" => "Please verify your email before logging in."]);
                        return;
                    }
                    */

                    // Create auth token
                    $token = bin2hex(random_bytes(50));
                    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
                    
                    $insert_token_query = "INSERT INTO auth_tokens (user_id, token, expires_at) VALUES (?, ?, ?)";
                    $token_stmt = $this->conn->prepare($insert_token_query);
                    $token_stmt->bind_param("iss", $user['id'], $token, $expires);
                    
                    if($token_stmt->execute()){
                        http_response_code(200);
                        echo json_encode([
                            "message" => "Successful login.",
                            "token" => $token
                        ]);
                    } else {
                        http_response_code(500);
                        echo json_encode(["message" => "Failed to create session."]);
                    }
                    $token_stmt->close();

                } else {
                    http_response_code(401);
                    echo json_encode(["message" => "Invalid credentials."]);
                }
            } else {
                http_response_code(404);
                echo json_encode(["message" => "User not found."]);
            }
            $stmt->close();
        } else {
            http_response_code(400);
            echo json_encode(["message" => "Login data is incomplete."]);
        }
    }

    public function logout($user, $token) {
        if($token && $user){
            $query = "DELETE FROM auth_tokens WHERE token = ? AND user_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("si", $token, $user['id']);
            if($stmt->execute() && $stmt->affected_rows > 0){
                http_response_code(200);
                echo json_encode(["message" => "Logged out successfully."]);
            } else {
                http_response_code(500);
                echo json_encode(["message" => "Failed to logout. Token may have already been invalidated."]);
            }
            $stmt->close();
        } else {
            // This case should theoretically not be reached if middleware is working
            http_response_code(401);
            echo json_encode(["message" => "Not authorized."]);
        }
    }

    public function verifyEmail() {
        if (!empty($_GET['token'])) {
            $token = $_GET['token'];

            // Find token
            $query = "SELECT id, user_id, expires_at FROM email_verifications WHERE token = ? AND expires_at > NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $verification = $result->fetch_assoc();
                $user_id = $verification['user_id'];
                $verification_id = $verification['id'];
                $stmt->close();

                // Update user's verification status
                $update_query = "UPDATE users SET email_verified_at = NOW() WHERE id = ?";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bind_param("i", $user_id);
                
                if($update_stmt->execute()){
                    $update_stmt->close();

                    // Delete the token
                    $delete_query = "DELETE FROM email_verifications WHERE id = ?";
                    $delete_stmt = $this->conn->prepare($delete_query);
                    $delete_stmt->bind_param("i", $verification_id);
                    $delete_stmt->execute();
                    $delete_stmt->close();

                    http_response_code(200);
                    echo json_encode(["message" => "Email verified successfully."]);

                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Failed to update user status."]);
                }

            } else {
                http_response_code(400);
                echo json_encode(["message" => "Invalid or expired token."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["message" => "Token is required."]);
        }
    }

    public function resendVerificationEmail($user) {
        // Check if email is already verified
        if (!empty($user['email_verified_at'])) {
            http_response_code(400);
            echo json_encode(["message" => "Email is already verified."]);
            return;
        }

        // Create a new verification token
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $query = "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iss", $user['id'], $token, $expires);
        
        if($stmt->execute()){
            $stmt->close();
            
            // Send the email using the new template-based mailer
            $subject = "Verify your email for SpendCo";
            $verification_link = "http://localhost/spendCo/assets/verify-email.php?token=" . $token;

            if (Mailer::send($user['email'], $subject, $verification_link, 'verification')) {
                http_response_code(200);
                echo json_encode(["message" => "A new verification email has been sent."]);
            } else {
                http_response_code(500);
                echo json_encode(["message" => "Failed to send verification email."]);
            }
            return;
        }

        http_response_code(500);
        echo json_encode(["message" => "Failed to create verification token."]);
    }



    public function forgotPassword() {
        $data = json_decode(file_get_contents("php://input"));

        if (!empty($data->email)) {
            $email = $data->email;

            // Find user by email
            $query = "SELECT id, email FROM users WHERE email = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                $user_id = $user['id'];
                $user_email = $user['email'];
                $stmt->close();

                // Create password reset token
                $token = bin2hex(random_bytes(50));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $insert_query = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)";
                $insert_stmt = $this->conn->prepare($insert_query);
                $insert_stmt->bind_param("iss", $user_id, $token, $expires);
                
                if($insert_stmt->execute()){
                    $insert_stmt->close();
                    
                    // Send the email using the new template-based mailer
                    $subject = "Password Reset Request for SpendCo";
                    $reset_link = "http://localhost/spendCo/assets/reset-password.php?token=" . $token;
                    
                    Mailer::send($user_email, $subject, $reset_link, 'password_reset');
                }
            }
            
            // Always return a success message to prevent user enumeration
            http_response_code(200);
            echo json_encode(["message" => "If an account with that email exists, a password reset link has been sent."]);

        } else {
            http_response_code(400);
            echo json_encode(["message" => "Email is required."]);
        }
    }

    public function resetPassword() {
        $data = json_decode(file_get_contents("php://input"));

        if (!empty($data->token) && !empty($data->password)) {
            $token = $data->token;
            $new_password = $data->password;

            // Find token
            $query = "SELECT id, user_id, expires_at FROM password_resets WHERE token = ? AND expires_at > NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $reset_request = $result->fetch_assoc();
                $user_id = $reset_request['user_id'];
                $reset_id = $reset_request['id'];
                $stmt->close();

                // Hash new password
                $password_hash = password_hash($new_password, PASSWORD_BCRYPT);

                // Update user's password
                $update_query = "UPDATE users SET password = ? WHERE id = ?";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bind_param("si", $password_hash, $user_id);

                if($update_stmt->execute()){
                    $update_stmt->close();

                    // Delete the token
                    $delete_query = "DELETE FROM password_resets WHERE id = ?";
                    $delete_stmt = $this->conn->prepare($delete_query);
                    $delete_stmt->bind_param("i", $reset_id);
                    $delete_stmt->execute();
                    $delete_stmt->close();

                    http_response_code(200);
                    echo json_encode(["message" => "Password has been reset successfully."]);

                } else {
                    http_response_code(500);
                    echo json_encode(["message" => "Failed to update password."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Invalid or expired token."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["message" => "Token and new password are required."]);
        }
    }
}
?>
