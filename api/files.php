<?php
require_once __DIR__ . '/_rules.php';

try {

    $method = $_SERVER['REQUEST_METHOD'];

    $user = require_login();

    // SEARCH AND VIEW FILES
    if ($method === 'GET') {

        $where = [];
        $params = [];

        // OFFICE STAFF RESTRICTION
        if ($user['role'] === 'Office Staff') {

            $where[] = 'f.office = ?';

            $params[] = $user['office'];

        } elseif ($user['role'] !== 'Records Officer') {

            json_response([
                'error' => 'Invalid user role'
            ], 403);
        }

        // SEARCH BY TITLE, BOX CODE, OR LOCATION
        if (
            isset($_GET['q']) &&
            trim($_GET['q']) !== ''
        ) {

            $where[] = '
                (
                    f.title LIKE ?
                    OR b.box_code LIKE ?
                    OR b.shelf_location LIKE ?
                )
            ';

            $q = '%' . trim($_GET['q']) . '%';

            array_push(
                $params,
                $q,
                $q,
                $q
            );
        }

        // SEARCH BY YEAR
        if (
            isset($_GET['year']) &&
            $_GET['year'] !== ''
        ) {

            $where[] = 'f.`year` = ?';

            $params[] = validate_year($_GET['year']);
        }

        // FILE QUERY WITH BOX AND RETENTION DETAILS
        $sql = '
            SELECT
                f.id,
                f.title,
                f.`year`,
                f.office,
                f.box_id,
                f.retention_period_id,
                f.created_at,

                b.box_code,
                b.shelf_location,

                rp.record_type,
                rp.retention_years,

                CASE
                    WHEN rp.retention_years = 0
                    THEN NULL
                    ELSE f.`year` + rp.retention_years
                END AS disposal_year

            FROM files f

            JOIN boxes b
                ON b.id = f.box_id

            JOIN retention_periods rp
                ON rp.id = f.retention_period_id
        ';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY f.id DESC';

        $stmt = db()->prepare($sql);

        $stmt->execute($params);

        json_response([
            'data' => $stmt->fetchAll()
        ]);
    }

    // ONLY RECORDS OFFICER CAN MODIFY FILES
    require_officer();

    // ADD FILE
    if ($method === 'POST') {

        $b = json_input();

        $stmt = db()->prepare(
            'INSERT INTO files
            (
                title,
                `year`,
                office,
                box_id,
                retention_period_id
            )
            VALUES (?, ?, ?, ?, ?)'
        );

        $stmt->execute([

            validate_text(
                $b['title'] ?? null,
                'title',
                200
            ),

            validate_year(
                $b['year'] ?? null
            ),

            validate_text(
                $b['office'] ?? null,
                'office',
                150
            ),

            validate_positive_int(
                $b['box_id'] ?? null,
                'box_id'
            ),

            validate_positive_int(
                $b['retention_period_id'] ?? null,
                'retention_period_id'
            )
        ]);

        json_response([
            'message' => 'File created',
            'id' => (int)db()->lastInsertId()
        ], 201);
    }

    // UPDATE FILE
    if ($method === 'PUT') {

        $id = positive_id();

        $b = json_input();

        $stmt = db()->prepare(
            'UPDATE files
             SET title = ?,
                 `year` = ?,
                 office = ?,
                 box_id = ?,
                 retention_period_id = ?
             WHERE id = ?'
        );

        $stmt->execute([

            validate_text(
                $b['title'] ?? null,
                'title',
                200
            ),

            validate_year(
                $b['year'] ?? null
            ),

            validate_text(
                $b['office'] ?? null,
                'office',
                150
            ),

            validate_positive_int(
                $b['box_id'] ?? null,
                'box_id'
            ),

            validate_positive_int(
                $b['retention_period_id'] ?? null,
                'retention_period_id'
            ),

            $id
        ]);

        if (!$stmt->rowCount()) {

            $check = db()->prepare(
                'SELECT id FROM files WHERE id = ?'
            );

            $check->execute([$id]);

            if (!$check->fetch()) {
                json_response([
                    'error' => 'File not found'
                ], 404);
            }
        }

        json_response([
            'message' => 'File updated'
        ]);
    }

    // DELETE FILE
    if ($method === 'DELETE') {

        $id = positive_id();

        $stmt = db()->prepare(
            'DELETE FROM files WHERE id = ?'
        );

        $stmt->execute([$id]);

        if (!$stmt->rowCount()) {
            json_response([
                'error' => 'File not found'
            ], 404);
        }

        json_response([
            'message' => 'File deleted'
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
