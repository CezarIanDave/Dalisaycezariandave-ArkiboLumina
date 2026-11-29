<?php
require_once __DIR__ . '/_db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    method_not_allowed(['GET']);
}

try {
    db()->query('SELECT 1');

    json_response([
        'status' => 'ok',
        'message' => 'ArkiboLumina API is running',
        'database' => 'connected'
    ]);

} catch (Throwable $e) {

    error_log((string)$e);

    json_response([
        'status' => 'error',
        'message' => 'Database connection failed'
    ], 503);
}
