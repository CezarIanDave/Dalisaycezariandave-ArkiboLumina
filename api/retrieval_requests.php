<?php
require_once __DIR__ . '/_rules.php';

try {

    $user = require_login();

    $method = $_SERVER['REQUEST_METHOD'];

    // GET RETRIEVAL REQUESTS
    if ($method === 'GET') {

        // RECORDS OFFICER: VIEW ALL REQUESTS
        if ($user['role'] === 'Records Officer') {

            $stmt = db()->query(
                'SELECT
                    rr.id,
                    rr.user_id,
                    u.name AS requester,
                    u.office AS requester_office,
                    rr.file_id,
                    f.title AS file_title,
                    f.office AS file_office,
                    rr.request_reason,
                    rr.status,
                    rr.requested_at,
                    rr.updated_at

                 FROM retrieval_requests rr

                 JOIN users u
                    ON u.id = rr.user_id

                 JOIN files f
                    ON f.id = rr.file_id

                 ORDER BY rr.requested_at DESC'
            );

            json_response([
                'data' => $stmt->fetchAll()
            ]);
        }

        // OFFICE STAFF: VIEW OWN REQUESTS ONLY
        if ($user['role'] === 'Office Staff') {

            $stmt = db()->prepare(
                'SELECT
                    rr.id,
                    rr.file_id,
                    f.title AS file_title,
                    f.office,
                    rr.request_reason,
                    rr.status,
                    rr.requested_at,
                    rr.updated_at

                 FROM retrieval_requests rr

                 JOIN files f
                    ON f.id = rr.file_id

                 WHERE rr.user_id = ?
                   AND f.office = ?

                 ORDER BY rr.requested_at DESC'
            );

            $stmt->execute([
                $user['id'],
                $user['office']
            ]);

            json_response([
                'data' => $stmt->fetchAll()
            ]);
        }

        json_response([
            'error' => 'Invalid user role'
        ], 403);
    }

    // OFFICE STAFF: SUBMIT RETRIEVAL REQUEST
    if ($method === 'POST') {

        require_staff();

        $b = json_input();

        $fileId = validate_positive_int(
            $b['file_id'] ?? null,
            'file_id'
        );

        // CHECK IF FILE EXISTS
        $stmt = db()->prepare(
            'SELECT id, office
             FROM files
             WHERE id = ?'
        );

        $stmt->execute([$fileId]);

        $file = $stmt->fetch();

        if (!$file) {
            json_response([
                'error' => 'File not found'
            ], 404);
        }

        // CHECK OFFICE PERMISSION
        validate_request_office($user, $file);

        $reason = isset($b['request_reason'])
            ? trim((string)$b['request_reason'])
            : null;

        // CREATE REQUEST
        $insert = db()->prepare(
            "INSERT INTO retrieval_requests
            (
                user_id,
                file_id,
                request_reason,
                status
            )
            VALUES (?, ?, ?, 'Pending')"
        );

        $insert->execute([
            $user['id'],
            $fileId,
            $reason
        ]);

        json_response([
            'message' => 'Retrieval request submitted',
            'id' => (int)db()->lastInsertId()
        ], 201);
    }

    // RECORDS OFFICER: APPROVE OR REJECT REQUEST
    if ($method === 'PUT') {

        require_officer();

        $id = positive_id();

        $b = json_input();

        $status = $b['status'] ?? '';

        $allowed = [
            'Approved',
            'Rejected',
            'Released',
            'Returned'
        ];

        if (!in_array($status, $allowed, true)) {

            json_response([
                'error' => 'Status must be Approved, Rejected, Released, or Returned'
            ], 422);
        }

        $stmt = db()->prepare(
            'UPDATE retrieval_requests
             SET status = ?
             WHERE id = ?'
        );

        $stmt->execute([
            $status,
            $id
        ]);

        if (!$stmt->rowCount()) {

            $check = db()->prepare(
                'SELECT id
                 FROM retrieval_requests
                 WHERE id = ?'
            );

            $check->execute([$id]);

            if (!$check->fetch()) {
                json_response([
                    'error' => 'Retrieval request not found'
                ], 404);
            }
        }

        json_response([
            'message' => 'Retrieval request updated'
        ]);
    }

    method_not_allowed([
        'GET',
        'POST',
        'PUT'
    ]);

} catch (Throwable $e) {

    handle_db_error($e);
}
