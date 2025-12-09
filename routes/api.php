<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/userController.php';
require_once __DIR__ . '/../controllers/authController.php';
require_once __DIR__ . '/../controllers/categoryController.php';
require_once __DIR__ . '/../middlewares/authMiddleware.php';

$request_uri    = $_SERVER['REQUEST_URI'];
$request_method = $_SERVER['REQUEST_METHOD'];
$path           = parse_url($request_uri, PHP_URL_PATH);

$path = str_replace('/spendCo', '', $path);

$database = new Database();
$db       = $database->getConnection();

$id = null;

if (preg_match('#^/api/categories/(\d+)(/)?$#', $path, $matches)) {
    $id   = (int) $matches[1];
    $path = '/api/categories/{id}';
} elseif (preg_match('#^/api/transactions/(\d+)(/)?$#', $path, $matches)) {
    $id   = (int) $matches[1];
    $path = '/api/transactions/{id}';
}

switch ($path) {
    // --- User Routes ---
    case '/api/users/register':
        if ($request_method === 'POST') {
            $controller = new UserController($db);
            $controller->register();
        }
        break;

    case '/api/users/me':
        $middleware = new AuthMiddleware($db);
        $auth_data  = $middleware->handle();
        $controller = new UserController($db);

        if ($request_method === 'GET') {
            $controller->getMe($auth_data['user']);
        } elseif ($request_method === 'PATCH') {
            $controller->updateMe($auth_data['user']);
        } else {
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed."]);
        }
        break;

    case '/api/users':
        if ($request_method === 'GET') {
            $middleware = new AuthMiddleware($db);
            $middleware->handle();
            $controller = new UserController($db);
            $controller->getAllUsers();
        }
        break;

    // --- Auth Routes ---
    case '/api/auth/login':
        if ($request_method === 'POST') {
            $controller = new AuthController($db);
            $controller->login();
        }
        break;

    case '/api/auth/logout':
        if ($request_method === 'POST') {
            $middleware = new AuthMiddleware($db);
            $auth_data  = $middleware->handle();
            $controller = new AuthController($db);
            $controller->logout($auth_data['user'], $auth_data['token']);
        }
        break;

    case '/api/email/verify':
        if ($request_method === 'GET') {
            $controller = new AuthController($db);
            $controller->verifyEmail();
        }
        break;

    case '/api/email/resend':
        if ($request_method === 'POST') {
            $middleware = new AuthMiddleware($db);
            $auth_data  = $middleware->handle();
            $controller = new AuthController($db);
            $controller->resendVerificationEmail($auth_data['user']);
        }
        break;

    case '/api/auth/forgot-password':
        if ($request_method === 'POST') {
            $controller = new AuthController($db);
            $controller->forgotPassword();
        }
        break;

    case '/api/auth/reset-password':
        if ($request_method === 'POST') {
            $controller = new AuthController($db);
            $controller->resetPassword();
        }
        break;

    // --- Category Routes ---
    case '/api/categories':
        $middleware = new AuthMiddleware($db);
        $auth_data  = $middleware->handle();
        $controller = new CategoryController($db);

        if ($request_method === 'GET') {
            $controller->getAll($auth_data['user']);
        } elseif ($request_method === 'POST') {
            $controller->create($auth_data['user']);
        } else {
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed."]);
        }
        break;

    case '/api/categories/{id}':
        $middleware = new AuthMiddleware($db);
        $auth_data  = $middleware->handle();
        $controller = new CategoryController($db);

        if ($request_method === 'PATCH') {
            $controller->update($auth_data['user'], $id);
        } elseif ($request_method === 'DELETE') {
            $controller->delete($auth_data['user'], $id);
        } else {
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed."]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(["message" => "Endpoint not found."]);
        break;
}
?>
