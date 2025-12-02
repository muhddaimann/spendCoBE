<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'spendco_local';
    private $username = 'root';
    private $password = '';
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->db_name
            );

            if ($this->conn->connect_error) {
                throw new Exception('Connection failed: ' . $this->conn->connect_error);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["message" => "Connection error: " . $e->getMessage()]);
            exit;
        }

        return $this->conn;
    }
}
