<?php
require_once __DIR__ . '/_rules.php';

try {

    $method = $_SERVER['REQUEST_METHOD'];

    // RECORDS OFFICER ONLY
    require_officer();

    // GET ALL BOXES
    if ($method === 'GET') {

        $stmt = db()->query(
            'SELECT id, box_code, shelf_location,
                    description, created_at
             FROM boxes
             ORDER BY id DESC'
        );

        json_response([
            'data' => $stmt->fetchAll()
        ]);
    }

    // ADD BOX
    if ($method === 'POST') {

        $b = json_input();

        $stmt = db()->prepare(
            'INSERT INTO boxes
             (box_code, shelf_location, description)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([

            validate_text(
                $b['box_code'] ?? null,
                'box_code',
                100
            ),

            validate_text(
                $b['shelf_location'] ?? null,
                'shelf_location',
                200
            ),

            isset($b['description'])
                ? trim((string)$b['description'])
                : null
        ]);

        json_response([
            'message' => 'Box created',
            'id' => (int)db()->lastInsertId()
        ], 201);
    }

    // UPDATE BOX
    if ($method === 'PUT') {

        $id = positive_id();

        $b = json_input();

        $stmt = db()->prepare(
            'UPDATE boxes
             SET box_code = ?,
                 shelf_location = ?,
                 description = ?
             WHERE id = ?'
        );

        $stmt->execute([

            validate_text(
                $b['box_code'] ?? null,
                'box_code',
                100
            ),

            validate_text(
                $b['shelf_location'] ?? null,
                'shelf_location',
                200
            ),

            isset($b['description'])
                ? trim((string)$b['description'])
                : null,

            $id
        ]);

        if (!$stmt->rowCount()) {

            $check = db()->prepare(
                'SELECT id FROM boxes WHERE id = ?'
            );

            $check->execute([$id]);

            if (!$check->fetch()) {
                json_response([
                    'error' => 'Box not found'
                ], 404);
            }
        }

        json_response([
            'message' => 'Box updated'
        ]);
    }

    // DELETE BOX
    if ($method === 'DELETE') {

        $id = positive_id();

        $stmt = db()->prepare(
            'DELETE FROM boxes WHERE id = ?'
        );

        $stmt->execute([$id]);

        if (!$stmt->rowCount()) {
            json_response([
                'error' => 'Box not found'
            ], 404);
        }

        json_response([
            'message' => 'Box deleted'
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
