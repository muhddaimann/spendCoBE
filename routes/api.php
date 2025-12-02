<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/userController.php';
require_once __DIR__ . '/../controllers/authController.php';
require_once __DIR__ . '/../middlewares/authMiddleware.php';

$request_uri = $_SERVER['REQUEST_URI'];
$request_method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/spendCo', '', $path); // Adjust this if your project is in a different subfolder

$database = new Database();
$db = $database->getConnection();

// Basic router
switch ($path) {
    // User routes
    case '/api/users/register':
        if ($request_method == 'POST') {
            $controller = new UserController($db);
            $controller->register();
        }
        break;

    // Auth routes
    case '/api/auth/login':
        if ($request_method == 'POST') {
            $controller = new AuthController($db);
            $controller->login();
        }
        break;

    case '/api/auth/logout':
        if ($request_method == 'POST') {
            $middleware = new AuthMiddleware($db);
            $user = $middleware->handle(); // Returns user data or exits with 401
            $controller = new AuthController($db);
            $controller->logout($user);
        }
        break;

    case '/api/email/verify':
        if ($request_method == 'POST') {
            $controller = new AuthController($db);
            $controller->verifyEmail();
        }
        break;
        
    case '/api/email/resend':
        if ($request_method == 'POST') {
            $middleware = new AuthMiddleware($db);
            $user = $middleware->handle(); // Returns user data or exits with 401
            $controller = new AuthController($db);
            $controller->resendVerificationEmail($user);
        }
        break;

    case '/api/auth/forgot-password':
        if ($request_method == 'POST') {
            $controller = new AuthController($db);
            $controller->forgotPassword();
        }
        break;

    case '/api/auth/reset-password':
        if ($request_method == 'POST') {
            $controller = new AuthController($db);
            $controller->resetPassword();
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(["message" => "Endpoint not found."]);
        break;
}
?>
