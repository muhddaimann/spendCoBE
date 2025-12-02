<?php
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

                // Generate verification token
                $this->createVerificationToken($user_id);

                http_response_code(201);
                echo json_encode(["message" => "User was created. Please verify your email."]);
            } else {
                http_response_code(503);
                echo json_encode(["message" => "Unable to create user."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["message" => "Unable to create user. Data is incomplete."]);
        }
    }

    private function createVerificationToken($user_id) {
        $token = bin2hex(random_bytes(50));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $query = "INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("iss", $user_id, $token, $expires);
        
        if($stmt->execute()){
            // In a real app, you would send an email here
            // mail($email, "Verify your email", "Verification token: " . $token);
            $stmt->close();
            return true;
        }

        $stmt->close();
        return false;
    }
}
?>
