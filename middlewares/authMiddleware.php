<?php
class AuthMiddleware {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function handle() {
        $auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token = str_replace('Bearer ', '', $auth_header);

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
                return $result->fetch_assoc(); // Return user data
            }
        }
        
        // If token is invalid or not provided
        http_response_code(401);
        echo json_encode(["message" => "Unauthorized"]);
        exit(); // Stop script execution
    }
}
?>
