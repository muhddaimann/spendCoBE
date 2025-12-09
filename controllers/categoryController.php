<?php
class CategoryController {
    private $conn;
    private $table_name = "categories";
    private $allowed_icon_keys = [
        'food', 'coffee', 'transport', 'shopping', 'home', 'bills',
        'entertainment', 'games', 'travel', 'card', 'savings'
    ];

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($user) {
        $query = "SELECT 
                    id,
                    user_id,
                    name,
                    icon_key,
                    active,
                    monthly_limit,
                    created_at,
                    updated_at
                  FROM {$this->table_name}
                  WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        $result = $stmt->get_result();

        $categories_arr = [];
        while ($row = $result->fetch_assoc()) {
            $categories_arr[] = $row;
        }
        $stmt->close();

        http_response_code(200);
        echo json_encode($categories_arr);
    }

    public function create($user) {
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data) || empty($data->name)) {
            http_response_code(400);
            echo json_encode(["message" => "Category name is required."]);
            return;
        }

        $name = htmlspecialchars(strip_tags($data->name));
        $icon_key = isset($data->icon_key) ? $data->icon_key : 'food';
        $monthly_limit = isset($data->monthly_limit) ? $data->monthly_limit : null;
        $active = isset($data->active) ? (int) !!$data->active : 1;

        if (!in_array($icon_key, $this->allowed_icon_keys)) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid icon_key."]);
            return;
        }

        $check_query = "SELECT id FROM {$this->table_name} WHERE user_id = ? AND name = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("is", $user['id'], $name);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) {
            http_response_code(409);
            echo json_encode(["message" => "A category with this name already exists."]);
            $check_stmt->close();
            return;
        }
        $check_stmt->close();

        $query = "INSERT INTO {$this->table_name}
                  (user_id, name, icon_key, active, monthly_limit)
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("issid", $user['id'], $name, $icon_key, $active, $monthly_limit);

        if ($stmt->execute()) {
            $stmt->close();

            $new_id = $this->conn->insert_id;

            $select = $this->conn->prepare(
                "SELECT 
                    id,
                    user_id,
                    name,
                    icon_key,
                    active,
                    monthly_limit,
                    created_at,
                    updated_at
                 FROM {$this->table_name}
                 WHERE id = ? AND user_id = ?"
            );
            $select->bind_param("ii", $new_id, $user['id']);
            $select->execute();
            $result = $select->get_result();
            $category = $result->fetch_assoc();
            $select->close();

            http_response_code(201);
            echo json_encode($category);
        } else {
            $stmt->close();
            http_response_code(503);
            echo json_encode(["message" => "Unable to create category."]);
        }
    }

    public function update($user, $category_id) {
        $data = json_decode(file_get_contents("php://input"));

        if (empty($data) || empty($category_id)) {
            http_response_code(400);
            echo json_encode(["message" => "No data provided or category ID missing."]);
            return;
        }

        $check_query = "SELECT id FROM {$this->table_name} WHERE id = ? AND user_id = ?";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bind_param("ii", $category_id, $user['id']);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows == 0) {
            http_response_code(404);
            echo json_encode(["message" => "Category not found or you do not have permission to edit it."]);
            $check_stmt->close();
            return;
        }
        $check_stmt->close();

        $updates = [];
        $params = [];
        $types = "";

        if (property_exists($data, 'name')) {
            $updates[] = "name = ?";
            $params[] = htmlspecialchars(strip_tags($data->name));
            $types .= "s";
        }

        if (property_exists($data, 'icon_key')) {
            if (!in_array($data->icon_key, $this->allowed_icon_keys)) {
                http_response_code(400);
                echo json_encode(["message" => "Invalid icon_key."]);
                return;
            }
            $updates[] = "icon_key = ?";
            $params[] = $data->icon_key;
            $types .= "s";
        }

        if (property_exists($data, 'active')) {
            $updates[] = "active = ?";
            $params[] = (int) !!$data->active;
            $types .= "i";
        }

        if (property_exists($data, 'monthly_limit')) {
            $updates[] = "monthly_limit = ?";
            $params[] = $data->monthly_limit;
            $types .= "d";
        }

        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(["message" => "No valid fields provided for update."]);
            return;
        }

        $params[] = $category_id;
        $params[] = $user['id'];
        $types .= "ii";

        $query = "UPDATE {$this->table_name}
                  SET " . implode(", ", $updates) . "
                  WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $stmt->close();

            $select = $this->conn->prepare(
                "SELECT 
                    id,
                    user_id,
                    name,
                    icon_key,
                    active,
                    monthly_limit,
                    created_at,
                    updated_at
                 FROM {$this->table_name}
                 WHERE id = ? AND user_id = ?"
            );
            $select->bind_param("ii", $category_id, $user['id']);
            $select->execute();
            $result = $select->get_result();
            $category = $result->fetch_assoc();
            $select->close();

            http_response_code(200);
            echo json_encode($category);
        } else {
            $stmt->close();
            http_response_code(503);
            echo json_encode(["message" => "Unable to update category."]);
        }
    }

    public function delete($user, $category_id) {
        if (empty($category_id)) {
            http_response_code(400);
            echo json_encode(["message" => "Category ID is required."]);
            return;
        }

        $query = "DELETE FROM {$this->table_name} WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ii", $category_id, $user['id']);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                http_response_code(200);
                echo json_encode(["message" => "Category deleted successfully."]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Category not found or you do not have permission to delete it."]);
            }
        } else {
            http_response_code(503);
            echo json_encode(["message" => "Unable to delete category."]);
        }
        $stmt->close();
    }
}
?>
