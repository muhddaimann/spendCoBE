<?php
class AuthMiddleware {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function handle() {
        $auth_header = null;
        
        // Check for the Authorization header from different sources
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            $auth_header = $headers['Authorization'] ?? null;
        }

        if (!$auth_header) {
            http_response_code(401);
            echo json_encode(["message" => "Authorization header not found."]);
            exit();
        }

        // Check if the token is in the 'Bearer' format
        if (preg_match('/Bearer\s(\S+)/i', $auth_header, $matches)) {
            $token = $matches[1];
        } else {
            http_response_code(401);
            echo json_encode(["message" => "Invalid token format. Must be 'Bearer <token>'."]);
            exit();
        }

        if ($token) {
            $query = "SELECT u.id, u.username, u.email, u.email_verified_at 
                      FROM users u
                      JOIN auth_tokens at ON u.id = at.user_id
                      WHERE at.token = ? AND at.expires_at > NOW()";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                return ['user' => $user, 'token' => $token]; // Return user data and token
            }
        }
        
        // If token is invalid, expired, or not found
        http_response_code(401);
        echo json_encode(["message" => "Unauthorized: Invalid or expired token."]);
        exit();
    }
}
?>
