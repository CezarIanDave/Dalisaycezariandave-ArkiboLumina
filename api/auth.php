<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $body = json_input();
        $action = $body['action'] ?? 'login';

        if ($action === 'login') {
            $username = trim((string)($body['username'] ?? ''));
            $password = (string)($body['password'] ?? '');

            if ($username === '' || $password === '') {
                json_response([
                    'error' => 'Username and password are required'
                ], 422);
            }

            $stmt = db()->prepare(
                'SELECT id, name, username, password, role, office
                 FROM users
                 WHERE username = ?
                 LIMIT 1'
            );

            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user) {
                json_response([
                    'error' => 'Invalid username or password'
                ], 401);
            }

            $storedPassword = (string)$user['password'];

            $passwordIsValid = password_verify(
                $password,
                $storedPassword
            );

            // Upgrade an old plain-text password after successful login.
            if (!$passwordIsValid && hash_equals($storedPassword, $password)) {
                $passwordIsValid = true;

                $newHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = db()->prepare(
                    'UPDATE users SET password = ? WHERE id = ?'
                );

                $update->execute([
                    $newHash,
                    $user['id']
                ]);
            }

            if (!$passwordIsValid) {
                json_response([
                    'error' => 'Invalid username or password'
                ], 401);
            }

            if (password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                $newHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = db()->prepare(
                    'UPDATE users SET password = ? WHERE id = ?'
                );

                $update->execute([
                    $newHash,
                    $user['id']
                ]);
            }

            session_regenerate_id(true);

            unset($user['password']);
            $_SESSION['user'] = $user;

            json_response([
                'message' => 'Login successful',
                'user' => $user
            ]);
        }

        if ($action === 'logout') {
            $_SESSION = [];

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
            ]);
        }

        json_response([
            'error' => 'Unknown action'
        ], 400);
    }

    if ($method === 'GET') {
        $user = require_login();

        json_response([
            'user' => $user
        ]);
    }

    method_not_allowed(['GET', 'POST']);
} catch (Throwable $e) {
    handle_db_error($e);
}