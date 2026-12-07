<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/_auth.php';

function json_input(): array
{
    return json_in();
}

function json_response(array $data, int $status = 200): never
{
    json_out($data, $status);
}

function method_not_allowed(array $allowed): never
{
    header('Allow: ' . implode(', ', $allowed));

    json_response([
        'error' => 'Method not allowed'
    ], 405);
}

function positive_id(string $key = 'id'): int
{
    $id = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
        json_response([
            'error' => "A valid {$key} is required"
        ], 400);
    }

    return $id;
}

function validate_text(
    mixed $value,
    string $field,
    int $max = 200
): string {
    if (!is_string($value) || trim($value) === '') {
        json_response([
            'error' => "{$field} is required"
        ], 422);
    }

    $value = trim($value);

    if (mb_strlen($value) > $max) {
        json_response([
            'error' => "{$field} is too long"
        ], 422);
    }

    return $value;
}

function validate_year(mixed $value): int
{
    $year = filter_var($value, FILTER_VALIDATE_INT);

    if ($year === false || $year < 1900 || $year > 9999) {
        json_response([
            'error' => 'A valid year is required'
        ], 422);
    }

    return $year;
}

function validate_positive_int(
    mixed $value,
    string $field
): int {
    $number = filter_var($value, FILTER_VALIDATE_INT);

    if ($number === false || $number < 1) {
        json_response([
            'error' => "{$field} must be a positive integer"
        ], 422);
    }

    return $number;
}

function validate_request_office(array $user, array $file): void
{
    if (
        ($user['role'] ?? '') === 'Office Staff' &&
        ($file['office'] ?? '') !== ($user['office'] ?? '')
    ) {
        json_response([
            'error' => 'You can only access files belonging to your assigned office'
        ], 403);
    }
}

function handle_db_error(Throwable $e): never
{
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