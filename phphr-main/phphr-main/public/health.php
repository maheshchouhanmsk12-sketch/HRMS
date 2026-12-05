<?php
header('Content-Type: application/json');
http_response_code(200);

$out = [
    'status' => 'ok',
    'build' => '2026-12-05-v2',
];

if (isset($_GET['db']) && $_GET['db'] === '1') {
    mysqli_report(MYSQLI_REPORT_OFF);
    require_once __DIR__ . '/../app/config/database.php';
    require_once __DIR__ . '/../app/config/schema.php';

    $schemaErr = null;
    $schemaOk = phphr_ensure_schema($conn, $schemaErr);

    $tables = [];
    $res = mysqli_query($conn, 'SHOW TABLES');
    if ($res) {
        while ($row = mysqli_fetch_row($res)) {
            $tables[] = $row[0];
        }
        mysqli_free_result($res);
    }

    $userCount = null;
    $uRes = mysqli_query($conn, 'SELECT COUNT(*) FROM `phphr_users`');
    if ($uRes) {
        $uRow = mysqli_fetch_row($uRes);
        $userCount = $uRow ? (int) $uRow[0] : 0;
        mysqli_free_result($uRes);
    }

    $stmtTest = $conn->prepare('SELECT id, password_hash FROM phphr_users WHERE email = ? LIMIT 1');
    $prepareOk = (bool) $stmtTest;
    $prepareErr = $prepareOk ? null : $conn->error;
    if ($stmtTest) {
        $stmtTest->close();
    }

    $out['db_connected'] = true;
    $out['schema_ok'] = $schemaOk;
    $out['schema_error'] = $schemaErr;
    $out['tables'] = $tables;
    $out['users_count'] = $userCount;
    $out['prepare_ok'] = $prepareOk;
    $out['prepare_error'] = $prepareErr;
}

echo json_encode($out);
