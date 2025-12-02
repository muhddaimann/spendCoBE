<?php
require_once __DIR__ . '/../utils/mailer.php';

class UserController {
    private $conn;
    private $table_name = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function register() {
        $data = json_decode(file_get_contents("php://input"));

        if (
            !empty($data) &&
            !empty($data->username) &&
            !empty($data->email) &&
            !empty($data->password)
        ) {
            // Check if user exists
            $find_user_query = "SELECT id FROM " . $this->table_name . " WHERE username = ? OR email = ?";
            $stmt = $this->conn->prepare($find_user_query);
            $stmt->bind_param("ss", $data->username, $data->email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                http_response_code(409); // Conflict
                echo json_encode(["message" => "User already exists."]);
                return;
            }
            $stmt->close();

            // Hash password
            $password_hash = password_hash($data->password, PASSWORD_BCRYPT);

            $query = "INSERT INTO " . $this->table_name . " (username, email, password, nickname) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);

            // Sanitize
            $username = htmlspecialchars(strip_tags($data->username));
            $email = htmlspecialchars(strip_tags($data->email));
            $nickname = isset($data->nickname) ? htmlspecialchars(strip_tags($data->nickname)) : $username;

            $stmt->bind_param("ssss", $username, $email, $password_hash, $nickname);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                $stmt->close();

                // Generate and send verification token
                if ($this->createAndSendVerificationToken($user_id, $email)) {
                    http_response_code(201);
                    echo json_encode(["message" => "User was created. A verification email has been sent."]);
                } else {
                    http_response_code(201); // User is still created, but email failed
                    echo json_encode(["message" => "User was created, but failed to send verification email."]);
                }

            } else {
                http_response_code(503);
                echo json_encode(["message" => "Unable to create user."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["message" => "Unable to create user. Data is incomplete."]);
        }
    }

    private function createAndSendVerificationToken($user_id, $email) {
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $query = "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iss", $user_id, $token, $expires);
        
        if($stmt->execute()){
            $stmt->close();
            
            // Send the email using the new template-based mailer
            $subject = "Verify your email for SpendCo";
            $verification_link = "http://localhost/spendCo/assets/verify-email.php?token=" . $token;
            
            return Mailer::send($email, $subject, $verification_link, 'verification');
        }

        $stmt->close();
        return false;
    }

    public function getMe($user) {
        // The user object is passed directly from the middleware
        // We can fetch fresh data from DB if needed, but for this, it's not strictly necessary
        // However, it's good practice to prevent stale data.
        $query = "SELECT id, username, email, nickname, created_at, updated_at, email_verified_at FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();

        if ($user_data) {
            http_response_code(200);
            echo json_encode($user_data);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "User not found."]);
        }
    }

    public function updateMe($user) {
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data) || empty($data->nickname)) {
            http_response_code(400);
            echo json_encode(["message" => "Nickname is required."]);
            return;
        }

        $nickname = htmlspecialchars(strip_tags($data->nickname));

        $query = "UPDATE " . $this->table_name . " SET nickname = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("si", $nickname, $user['id']);

        if ($stmt->execute()) {
            http_response_code(200);
            echo json_encode(["message" => "Profile updated successfully."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to update profile."]);
        }
        $stmt->close();
    }

    public function getAllUsers() {
        $query = "SELECT id, username, email, nickname, created_at FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();

        $users_arr = [];
        while ($row = $result->fetch_assoc()) {
            $users_arr[] = $row;
        }
        $stmt->close();

        http_response_code(200);
        echo json_encode($users_arr);
    }
}
?>
