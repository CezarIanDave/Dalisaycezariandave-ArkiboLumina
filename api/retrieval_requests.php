<?php
declare(strict_types=1);

require_once __DIR__ . '/_rules.php';

try {
    $user = require_login();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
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
                 JOIN users u ON u.id = rr.user_id
                 JOIN files f ON f.id = rr.file_id
                 ORDER BY rr.requested_at DESC'
            );

            json_response([
                'data' => $stmt->fetchAll()
            ]);
        }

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
                 JOIN files f ON f.id = rr.file_id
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

    if ($method === 'POST') {
        require_staff();

        $body = json_input();

        $fileId = validate_positive_int(
            $body['file_id'] ?? null,
            'file_id'
        );

        $stmt = db()->prepare(
            'SELECT id, office FROM files WHERE id = ?'
        );

        $stmt->execute([$fileId]);
        $file = $stmt->fetch();

        if (!$file) {
            json_response([
                'error' => 'File not found'
            ], 404);
        }

        validate_request_office($user, $file);

        $reason = isset($body['request_reason'])
            ? trim((string)$body['request_reason'])
            : null;

        $insert = db()->prepare(
            "INSERT INTO retrieval_requests
             (user_id, file_id, request_reason, status)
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

    if ($method === 'PUT') {
        require_officer();

        $id = positive_id();
        $body = json_input();
        $status = $body['status'] ?? '';

        $allowedStatuses = [
            'Approved',
            'Rejected',
            'Released',
            'Returned'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            json_response([
                'error' => 'Invalid retrieval request status'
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

        $check = db()->prepare(
            'SELECT id FROM retrieval_requests WHERE id = ?'
        );

        $check->execute([$id]);

        if (!$check->fetch()) {
            json_response([
                'error' => 'Retrieval request not found'
            ], 404);
        }

        json_response([
            'message' => 'Retrieval request updated'
        ]);
    }

    method_not_allowed(['GET', 'POST', 'PUT']);
} catch (Throwable $e) {
    handle_db_error($e);
}