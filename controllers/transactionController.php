<?php
class TransactionController {
    private $conn;
    private $table_name = "transactions";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($user) {
        $data = json_decode(file_get_contents("php://input"));

        if (
            empty($data) || 
            empty($data->category_id) || 
            !isset($data->amount) || 
            empty($data->transaction_date)
        ) {
            http_response_code(400);
            echo json_encode(["message" => "Incomplete data. Please provide category_id, amount, and transaction_date."]);
            return;
        }

        // Verify category_id belongs to the user
        $category_check_query = "SELECT id FROM categories WHERE id = ? AND user_id = ?";
        $category_stmt = $this->conn->prepare($category_check_query);
        $category_stmt->bind_param("ii", $data->category_id, $user['id']);
        $category_stmt->execute();
        $category_stmt->store_result();

        if ($category_stmt->num_rows == 0) {
            http_response_code(404);
            echo json_encode(["message" => "Category not found or does not belong to the user."]);
            $category_stmt->close();
            return;
        }
        $category_stmt->close();

        $query = "INSERT INTO " . $this->table_name . " (user_id, category_id, amount, transaction_date, note) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);

        $note = isset($data->note) ? htmlspecialchars(strip_tags($data->note)) : null;

        $stmt->bind_param("iids s", $user['id'], $data->category_id, $data->amount, $data->transaction_date, $note);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Transaction created successfully."]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to create transaction."]);
        }
        $stmt->close();
    }

    public function getAll($user) {
        // Basic implementation without filters for now
        $query = "SELECT t.id, t.amount, t.transaction_date, t.note, c.name as category_name 
                  FROM " . $this->table_name . " t
                  JOIN categories c ON t.category_id = c.id
                  WHERE t.user_id = ?
                  ORDER BY t.transaction_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();

        $transactions_arr = [];
        while ($row = $result->fetch_assoc()) {
            $transactions_arr[] = $row;
        }
        $stmt->close();

        http_response_code(200);
        echo json_encode($transactions_arr);
    }

    public function getOne($user, $transaction_id) {
        $query = "SELECT t.id, t.amount, t.transaction_date, t.note, t.category_id, c.name as category_name 
                  FROM " . $this->table_name . " t
                  JOIN categories c ON t.category_id = c.id
                  WHERE t.id = ? AND t.user_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $transaction_id, $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $transaction = $result->fetch_assoc();
        $stmt->close();

        if ($transaction) {
            http_response_code(200);
            echo json_encode($transaction);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Transaction not found."]);
        }
    }

    public function update($user, $transaction_id) {
        $data = json_decode(file_get_contents("php://input"));
        
        if (empty($data) || empty($transaction_id)) {
            http_response_code(400);
            echo json_encode(["message" => "No data provided to update."]);
            return;
        }

        // You would add more specific update logic here
        // For now, we'll allow updating amount, category_id, date, and note

        $updates = [];
        $params = [];
        $types = "";

        if (!empty($data->amount)) { $updates[] = "amount = ?"; $params[] = $data->amount; $types .= "d"; }
        if (!empty($data->category_id)) { $updates[] = "category_id = ?"; $params[] = $data->category_id; $types .= "i"; }
        if (!empty($data->transaction_date)) { $updates[] = "transaction_date = ?"; $params[] = $data->transaction_date; $types .= "s"; }
        if (isset($data->note)) { $updates[] = "note = ?"; $params[] = $data->note; $types .= "s"; }
        
        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(["message" => "No valid fields provided for update."]);
            return;
        }

        $params[] = $transaction_id;
        $params[] = $user['id'];
        $types .= "ii";

        $query = "UPDATE " . $this->table_name . " SET " . implode(", ", $updates) . " WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            if($stmt->affected_rows > 0) {
                http_response_code(200);
                echo json_encode(["message" => "Transaction updated successfully."]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Transaction not found or you do not have permission to edit it."]);
            }
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to update transaction."]);
        }
        $stmt->close();
    }

    public function delete($user, $transaction_id) {
        if (empty($transaction_id)) {
            http_response_code(400);
            echo json_encode(["message" => "Transaction ID is required."]);
            return;
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $transaction_id, $user['id']);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                http_response_code(200);
                echo json_encode(["message" => "Transaction deleted successfully."]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Transaction not found or you do not have permission to delete it."]);
            }
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to delete transaction."]);
        }
        $stmt->close();
    }
}
?>