<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

// VALIDATE REQUIRED TEXT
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

// VALIDATE YEAR
function validate_year(mixed $value): int {
    $year = filter_var(
        $value,
        FILTER_VALIDATE_INT
    );

    if (!$year || $year < 1900 || $year > 9999) {
        json_response([
            'error' => 'A valid year is required'
        ], 422);
    }

    return $year;
}

// VALIDATE POSITIVE INTEGER
function validate_positive_int(
    mixed $value,
    string $field
): int {

    $number = filter_var(
        $value,
        FILTER_VALIDATE_INT
    );

    if ($number === false || $number < 1) {
        json_response([
            'error' => "{$field} must be a positive integer"
        ], 422);
    }

    return $number;
}

// CHECK OFFICE PERMISSION
function validate_request_office(
    array $user,
    array $file
): void {

    if (
        ($user['role'] ?? '') === 'Office Staff' &&
        $file['office'] !== $user['office']
    ) {
        json_response([
            'error' => 'You can only access files belonging to your assigned office'
        ], 403);
    }
}

// RETENTION CALCULATION
// Disposal year = File year + retention years.
// Retention period 0 means permanent.
function disposal_year_sql(): string {
    return '(f.`year` + rp.retention_years)';
}
