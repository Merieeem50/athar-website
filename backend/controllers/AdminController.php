<?php
/**
 * متحكم الإدارة — المصادقة وإدارة البرامج.
 */

require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Program.php';

class AdminController
{
    private Admin $model;
    private Program $programModel;
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->model = new Admin($db);
        $this->programModel = new Program($db);
    }

    /** POST /api/admin/login */
    public function login(string $username, string $password): void
    {
        $this->startSession();
        $admin = $this->model->verify(trim($username), $password);

        if (!$admin) {
            http_response_code(401);
            $this->respond(['error' => 'اسم المستخدم أو كلمة المرور غير صحيحة']);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'] ?: $admin['username'];
        $this->model->touchLogin((int) $admin['id']);
        $this->audit((int) $admin['id'], 'admin', (int) $admin['id'], 'login');
        $this->respond(['success' => true, 'name' => $_SESSION['admin_name']]);
    }

    /** POST /api/admin/logout */
    public function logout(): void
    {
        $this->startSession();
        $adminId = (int) ($_SESSION['admin_id'] ?? 0);
        if ($adminId > 0) {
            $this->audit($adminId, 'admin', $adminId, 'logout');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        $this->respond(['success' => true]);
    }

    /** GET /api/admin/programs */
    public function programs(?string $search = null): void
    {
        $adminId = $this->requireAdmin();
        $rows = $this->programModel->adminAll($search);
        foreach ($rows as &$row) {
            $row['tracks'] = $this->programModel->tracks((int) $row['id']);
        }
        unset($row);
        $this->respond($rows);
    }

    /** POST /api/admin/programs — إنشاء برنامج */
    public function createProgram(array $input): void
    {
        $adminId = $this->requireAdmin();
        $data = $this->validateProgram($input);
        if (isset($data['errors'])) {
            http_response_code(422);
            $this->respond($data);
            return;
        }

        try {
            $id = $this->programModel->create($data);
            $this->audit($adminId, 'program', $id, 'create', ['name' => $data['name']]);
            http_response_code(201);
            $this->respond(['success' => true, 'id' => $id]);
        } catch (PDOException $e) {
            http_response_code(409);
            $this->respond(['error' => 'تعذر إنشاء البرنامج. تأكد من أن الرابط المختصر غير مستخدم.']);
        }
    }

    /** POST /api/admin/programs/{id} — تحديث برنامج */
    public function updateProgram(int $id, array $input): void
    {
        $adminId = $this->requireAdmin();
        if (!$this->programModel->findById($id)) {
            http_response_code(404);
            $this->respond(['error' => 'البرنامج غير موجود']);
            return;
        }

        $data = $this->validateProgram($input);
        if (isset($data['errors'])) {
            http_response_code(422);
            $this->respond($data);
            return;
        }

        try {
            $ok = $this->programModel->update($id, $data);
            $this->audit($adminId, 'program', $id, 'update', ['name' => $data['name']]);
            $this->respond(['success' => $ok]);
        } catch (PDOException $e) {
            http_response_code(409);
            $this->respond(['error' => 'تعذر تحديث البرنامج. تأكد من أن الرابط المختصر غير مستخدم.']);
        }
    }

    /** POST /api/admin/programs/{id}/active */
    public function setProgramActive(int $id, bool $active): void
    {
        $adminId = $this->requireAdmin();
        $ok = $this->programModel->setActive($id, $active);
        $this->audit($adminId, 'program', $id, $active ? 'activate' : 'deactivate');
        $this->respond(['success' => $ok]);
    }

    /** POST /api/admin/programs/{id}/featured */
    public function setProgramFeatured(int $id, bool $featured): void
    {
        $adminId = $this->requireAdmin();
        $ok = $this->programModel->setFeatured($id, $featured);
        $this->audit($adminId, 'program', $id, $featured ? 'feature' : 'unfeature');
        $this->respond(['success' => $ok]);
    }

    /** GET /api/admin/stats */
    public function stats(): void
    {
        $this->requireAdmin();
        $stmt = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM programs) AS programs_total,
                (SELECT COUNT(*) FROM programs WHERE is_active = 1) AS programs_active,
                (SELECT COUNT(*) FROM traces) AS traces_total,
                (SELECT COUNT(*) FROM traces WHERE status = 'pending') AS traces_pending,
                (SELECT COUNT(*) FROM traces WHERE status = 'approved') AS traces_approved,
                (SELECT COUNT(*) FROM traces WHERE status = 'rejected') AS traces_rejected"
        );
        $this->respond($stmt->fetch() ?: []);
    }

    private function validateProgram(array $input): array
    {
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $short = trim((string) ($input['short_desc'] ?? ''));
        $full = trim((string) ($input['full_desc'] ?? ''));
        $category = trim((string) ($input['category'] ?? 'عام'));
        $errors = [];

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $errors[] = 'الرابط المختصر يجب أن يحتوي على حروف إنجليزية صغيرة وأرقام وشرطات فقط.';
        }
        if ($name === '' || $this->textLength($name) > 150) $errors[] = 'اسم البرنامج مطلوب وبحد أقصى 150 حرفاً.';
        if ($short === '' || $this->textLength($short) > 500) $errors[] = 'الوصف المختصر مطلوب وبحد أقصى 500 حرف.';
        if ($full === '') $errors[] = 'الوصف الكامل مطلوب.';
        if ($category === '') $errors[] = 'التصنيف مطلوب.';

        if ($errors) return ['errors' => $errors];

        return [
            'slug'                    => $slug,
            'name'                    => $name,
            'short_desc'              => $short,
            'full_desc'               => $full,
            'category'                => $category,
            'color_from'              => trim((string) ($input['color_from'] ?? '#0F5132')),
            'color_to'                => trim((string) ($input['color_to'] ?? '#2E7D5A')),
            'icon_key'                => trim((string) ($input['icon_key'] ?? '')),
            'requires_activity_name' => !empty($input['requires_activity_name']),
            'requires_material_name' => !empty($input['requires_material_name']),
            'requires_track'          => !empty($input['requires_track']),
            'sort_order'              => max(0, (int) ($input['sort_order'] ?? 0)),
            'is_active'               => !array_key_exists('is_active', $input) || !empty($input['is_active']),
            'is_featured'             => !empty($input['is_featured']),
        ];
    }

    private function requireAdmin(): int
    {
        $this->startSession();
        if (empty($_SESSION['admin_id'])) {
            http_response_code(401);
            $this->respond(['error' => 'يجب تسجيل الدخول كمشرف']);
            exit;
        }
        return (int) $_SESSION['admin_id'];
    }

    private function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private function audit(int $adminId, string $entityType, ?int $entityId, string $action, ?array $details = null): void
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO admin_audit_log (admin_id, entity_type, entity_id, action, details)
                 VALUES (:admin_id, :entity_type, :entity_id, :action, :details)"
            );
            $stmt->execute([
                'admin_id' => $adminId,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'action' => $action,
                'details' => $details === null ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (Throwable $e) {
            // سجل التدقيق لا يجب أن يمنع عملية الإدارة الأساسية عند ترقية قديمة.
        }
    }

    private function textLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function respond($data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
