<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

try {

    $method = $_SERVER['REQUEST_METHOD'];

    // LOGIN AND LOGOUT
    if ($method === 'POST') {

        $body = json_input();

        $action = $body['action'] ?? 'login';

        // LOGIN
        if ($action === 'login') {

            $username = trim(
                (string)($body['username'] ?? '')
            );

            $password = (string)(
                $body['password'] ?? ''
            );

            // VALIDATE INPUT
            if ($username === '' || $password === '') {

                json_response([
                    'error' => 'Username and password are required'
                ], 422);
            }

            // FIND USER IN DATABASE
            $stmt = db()->prepare(
                'SELECT
                    id,
                    name,
                    username,
                    password,
                    role,
                    office
                 FROM users
                 WHERE username = ?
                 LIMIT 1'
            );

            $stmt->execute([$username]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // CHECK PLAIN-TEXT PASSWORD
            if (
                !$user ||
                $password !== $user['password']
            ) {

                json_response([
                    'error' => 'Invalid username or password'
                ], 401);
            }

            // REGENERATE SESSION ID
            session_regenerate_id(true);

            // REMOVE PASSWORD BEFORE SAVING USER SESSION
            unset($user['password']);

            // SAVE USER SESSION
            $_SESSION['user'] = $user;

            json_response([
                'message' => 'Login successful',
                'user' => $user
            ], 200);
        }

        // LOGOUT
        if ($action === 'logout') {

            $_SESSION = [];

            // REMOVE SESSION COOKIE
            if (ini_get('session.use_cookies')) {

                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();

            json_response([
                'message' => 'Logged out successfully'
            ], 200);
        }

        // INVALID ACTION
        json_response([
            'error' => 'Unknown action'
        ], 400);
    }

    // GET CURRENT LOGGED-IN USER
    if ($method === 'GET') {

        $user = require_login();

        json_response([
            'user' => $user
        ], 200);
    }

    // UNSUPPORTED METHOD
    method_not_allowed(['GET', 'POST']);

} catch (Throwable $e) {

    handle_db_error($e);
}
