<?php
require_once __DIR__ . '/_rules.php';

try {

    require_officer();

    $method = $_SERVER['REQUEST_METHOD'];

    // GET RETENTION PERIODS
    if ($method === 'GET') {

        $stmt = db()->query(
            'SELECT
                id,
                record_type,
                retention_years,
                description,
                created_at
             FROM retention_periods
             ORDER BY id DESC'
        );

        json_response([
            'data' => $stmt->fetchAll()
        ]);
    }

    // ADD RETENTION PERIOD
    if ($method === 'POST') {

        $b = json_input();

        $years = filter_var(
            $b['retention_years'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($years === false || $years < 0) {
            json_response([
                'error' => 'retention_years must be zero or greater'
            ], 422);
        }

        $stmt = db()->prepare(
            'INSERT INTO retention_periods
            (
                record_type,
                retention_years,
                description
            )
            VALUES (?, ?, ?)'
        );

        $stmt->execute([

            validate_text(
                $b['record_type'] ?? null,
                'record_type',
                150
            ),

            $years,

            isset($b['description'])
                ? trim((string)$b['description'])
                : null
        ]);

        json_response([
            'message' => 'Retention period created',
            'id' => (int)db()->lastInsertId()
        ], 201);
    }

    // UPDATE RETENTION PERIOD
    if ($method === 'PUT') {

        $id = positive_id();

        $b = json_input();

        $years = filter_var(
            $b['retention_years'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($years === false || $years < 0) {
            json_response([
                'error' => 'retention_years must be zero or greater'
            ], 422);
        }

        $stmt = db()->prepare(
            'UPDATE retention_periods
             SET record_type = ?,
                 retention_years = ?,
                 description = ?
             WHERE id = ?'
        );

        $stmt->execute([

            validate_text(
                $b['record_type'] ?? null,
                'record_type',
                150
            ),

            $years,

            isset($b['description'])
                ? trim((string)$b['description'])
                : null,

            $id
        ]);

        if (!$stmt->rowCount()) {

            $check = db()->prepare(
                'SELECT id
                 FROM retention_periods
                 WHERE id = ?'
            );

            $check->execute([$id]);

            if (!$check->fetch()) {
                json_response([
                    'error' => 'Retention period not found'
                ], 404);
            }
        }

        json_response([
            'message' => 'Retention period updated'
        ]);
    }

    // DELETE RETENTION PERIOD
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

    method_not_allowed([
        'GET',
        'POST',
        'PUT',
        'DELETE'
    ]);

} catch (Throwable $e) {

    handle_db_error($e);
}
