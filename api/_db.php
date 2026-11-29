<?php
declare(strict_types=1);

// CORS SETTINGS
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// USE YOUR EXISTING DATABASE CONFIGURATION
require_once __DIR__ . '/db.php';

// COMPATIBILITY: JSON INPUT
function json_input(): array {
    return json_in();
}

// COMPATIBILITY: JSON RESPONSE
function json_response(
    array $data,
    int $status = 200
): never {
    json_out($data, $status);
}

// METHOD VALIDATION
function method_not_allowed(array $allowed): never {
    header('Allow: ' . implode(', ', $allowed));

    json_response([
        'error' => 'Method not allowed'
    ], 405);
}

// VALIDATE URL ID
function positive_id(string $key = 'id'): int {
    $id = filter_input(
        INPUT_GET,
        $key,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        json_response([
            'error' => "A valid {$key} is required"
        ], 400);
    }

    return $id;
}

// HANDLE DATABASE ERRORS
function handle_db_error(Throwable $e): never {

    error_log((string)$e);

    if (
        $e instanceof PDOException &&
        $e->getCode() === '23000'
    ) {
        json_response([
            'error' => 'Record conflict or existing relationship'
        ], 409);
    }

    json_response([
        'error' => 'Server error'
    ], 500);
}
