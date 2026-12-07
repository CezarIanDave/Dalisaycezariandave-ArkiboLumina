<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];

    require_officer();

    if ($method === 'GET') {
        $stmt = db()->query(
            'SELECT id, record_type, retention_years, description, created_at
             FROM retention_periods
             ORDER BY id DESC'
        );

        json_response([
            'data' => $stmt->fetchAll()
        ]);
    }

    if ($method === 'POST') {
        $body = json_input();

        $years = filter_var(
            $body['retention_years'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($years === false || $years < 0) {
            json_response([
                'error' => 'retention_years must be zero or greater'
            ], 422);
        }

        $stmt = db()->prepare(
            'INSERT INTO retention_periods
             (record_type, retention_years, description)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([
            validate_text($body['record_type'] ?? null, 'record_type', 150),
            $years,
            isset($body['description'])
                ? trim((string)$body['description'])
                : null
        ]);

        json_response([
            'message' => 'Retention period created',
            'id' => (int)db()->lastInsertId()
        ], 201);
    }

    if ($method === 'PUT') {
        $id = positive_id();
        $body = json_input();

        $years = filter_var(
            $body['retention_years'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($years === false || $years < 0) {
            json_response([
                'error' => 'retention_years must be zero or greater'
            ], 422);
        }

        $stmt = db()->prepare(
            'UPDATE retention_periods
             SET record_type = ?, retention_years = ?, description = ?
             WHERE id = ?'
        );

        $stmt->execute([
            validate_text($body['record_type'] ?? null, 'record_type', 150),
            $years,
            isset($body['description'])
                ? trim((string)$body['description'])
                : null,
            $id
        ]);

        $check = db()->prepare(
            'SELECT id FROM retention_periods WHERE id = ?'
        );

        $check->execute([$id]);

        if (!$check->fetch()) {
            json_response([
                'error' => 'Retention period not found'
            ], 404);
        }

        json_response([
            'message' => 'Retention period updated'
        ]);
    }

    if ($method === 'DELETE') {
        $id = positive_id();

        $stmt = db()->prepare(
            'DELETE FROM retention_periods WHERE id = ?'
        );

        $stmt->execute([$id]);

        if (!$stmt->rowCount()) {
            json_response([
                'error' => 'Retention period not found'
            ], 404);
        }

        json_response([
            'message' => 'Retention period deleted'
        ]);
    }

    method_not_allowed(['GET', 'POST', 'PUT', 'DELETE']);
} catch (Throwable $e) {
    handle_db_error($e);
}