<?php
/**
 * أثر — نقطة الدخول الموحدة (Front Controller)
 * توجّه كل طلبات /api/* إلى المتحكم المناسب.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/ProgramController.php';
require_once __DIR__ . '/../controllers/TraceController.php';
require_once __DIR__ . '/../controllers/AdminController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$db = (new Database())->getConnection();

$route = trim((string) ($_GET['route'] ?? ''), '/');
if ($route !== '') {
    $parts = explode('/', $route);
} else {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $path = preg_replace('#^.*?/api/#', 'api/', $path) ?: $path;
    $parts = explode('/', preg_replace('#^api/#', '', $path));
}
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

$programController = new ProgramController($db);
$traceController = new TraceController($db);
$adminController = new AdminController($db);

try {
    switch (true) {
        // ---- Programs public ----
        case $parts[0] === 'programs' && count($parts) === 1 && $method === 'GET':
            $programController->index();
            break;

        case $parts[0] === 'programs' && ($parts[1] ?? '') === 'featured' && $method === 'GET':
            $programController->featured((int) ($_GET['limit'] ?? 4));
            break;

        case $parts[0] === 'programs' && count($parts) === 2 && $method === 'GET':
            $programController->show($parts[1]);
            break;

        case $parts[0] === 'programs' && ($parts[2] ?? '') === 'traces' && $method === 'GET':
            $traceController->forProgram($parts[1]);
            break;

        // ---- Traces public ----
        case $parts[0] === 'traces' && count($parts) === 1 && $method === 'POST':
            $traceController->store($input);
            break;

        // ---- Admin auth ----
        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'login' && $method === 'POST':
            $adminController->login((string) ($input['username'] ?? ''), (string) ($input['password'] ?? ''));
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'logout' && $method === 'POST':
            $adminController->logout();
            break;

        // ---- Admin stats and programs ----
        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'stats' && count($parts) === 2 && $method === 'GET':
            $adminController->stats();
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'programs' && count($parts) === 2 && $method === 'GET':
            $adminController->programs($_GET['search'] ?? null);
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'programs' && count($parts) === 2 && $method === 'POST':
            $adminController->createProgram($input);
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'programs' && ($parts[3] ?? '') === 'active' && $method === 'POST':
            $adminController->setProgramActive((int) $parts[2], !empty($input['active']));
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'programs' && ($parts[3] ?? '') === 'featured' && $method === 'POST':
            $adminController->setProgramFeatured((int) $parts[2], !empty($input['featured']));
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'programs' && count($parts) === 3 && $method === 'POST':
            $adminController->updateProgram((int) $parts[2], $input);
            break;

        // ---- Admin trace management ----
        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'traces' && count($parts) === 2 && $method === 'GET':
            $traceController->adminIndex($_GET['status'] ?? null, $_GET['search'] ?? null);
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'traces' && ($parts[3] ?? '') === 'status' && $method === 'POST':
            $traceController->updateStatus((int) $parts[2], (string) ($input['status'] ?? ''), $input['note'] ?? null);
            break;

        case $parts[0] === 'admin' && ($parts[1] ?? '') === 'traces' && count($parts) === 3 && $method === 'DELETE':
            $traceController->destroy((int) $parts[2]);
            break;

        default:
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'المسار غير موجود'], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    error_log('[athar-api] ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'حدث خطأ في الخادم'], JSON_UNESCAPED_UNICODE);
}
