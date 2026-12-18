<?php
/**
 * متحكم الآثار — Trace Controller
 */

require_once __DIR__ . '/../models/Trace.php';
require_once __DIR__ . '/../models/Program.php';

class TraceController
{
    private Trace $model;
    private Program $programModel;
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->model = new Trace($db);
        $this->programModel = new Program($db);
    }

    /** GET /api/programs/{slug}/traces — الآثار المعتمدة لبرنامج معيّن */
    public function forProgram(string $slug): void
    {
        $program = $this->programModel->findBySlug($slug);
        if (!$program) {
            http_response_code(404);
            $this->respond(['error' => 'البرنامج غير موجود']);
            return;
        }
        $this->respond($this->model->approvedForProgram((int) $program['id']));
    }

    /**
     * POST /api/traces — استقبال مشاركة جديدة من صفحة "شارك أثرك"
     * الحقول المتوقعة: program_slug, participant_name, batch, body,
     * activity_name / material_name / track_name (بحسب البرنامج)
     */
    public function store(array $input): void
    {
        $errors = $this->validate($input);
        if (!empty($errors)) {
            http_response_code(422);
            $this->respond(['errors' => $errors]);
            return;
        }

        $program = $this->programModel->findBySlug($input['program_slug']);
        if (!$program) {
            http_response_code(404);
            $this->respond(['error' => 'البرنامج غير موجود']);
            return;
        }

        $id = $this->model->create([
            'program_id'       => $program['id'],
            'participant_name' => trim($input['participant_name'] ?? ''),
            'batch'            => trim($input['batch']),
            'activity_name'    => $program['requires_activity_name'] ? trim($input['activity_name'] ?? '') : null,
            'material_name'    => $program['requires_material_name'] ? trim($input['material_name'] ?? '') : null,
            'track_name'       => $program['requires_track'] ? trim($input['track_name'] ?? '') : null,
            'body'             => trim($input['body']),
        ]);

        http_response_code(201);
        $this->respond([
            'id'      => $id,
            'message' => 'تم إرسال مشاركتك وهي الآن في انتظار مراجعة الإدارة.',
        ]);
    }

    /** GET /api/admin/traces?status=pending&search=... — للوحة الإدارة (تتطلب جلسة مشرف) */
    public function adminIndex(?string $status, ?string $search): void
    {
        $this->requireAdmin();
        $this->respond($this->model->all($status, $search));
    }

    /** POST /api/admin/traces/{id}/status — قبول أو رفض */
    public function updateStatus(int $id, string $status, ?string $note = null): void
    {
        $adminId = $this->requireAdmin();
        $note = trim((string) $note);
        $ok = $this->model->updateStatus($id, $status, $adminId, $note !== '' ? $this->textSlice($note, 0, 500) : null);
        if ($ok) $this->audit($adminId, 'trace', $id, $status, $note !== '' ? ['note' => $note] : null);
        $this->respond(['success' => $ok]);
    }

    /** DELETE /api/admin/traces/{id} */
    public function destroy(int $id): void
    {
        $adminId = $this->requireAdmin();
        $ok = $this->model->delete($id);
        if ($ok) $this->audit($adminId, 'trace', $id, 'delete');
        $this->respond(['success' => $ok]);
    }

    private function validate(array $input): array
    {
        $errors = [];
        $batch = trim((string) ($input['batch'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        $participant = trim((string) ($input['participant_name'] ?? ''));

        if (empty($input['program_slug'])) $errors[] = 'يرجى اختيار البرنامج';
        if ($batch === '') $errors[] = 'يرجى إدخال الدفعة';
        if ($this->textLength($batch) > 100) $errors[] = 'اسم الدفعة طويل جداً';
        if ($body === '') $errors[] = 'يرجى كتابة نص الأثر';
        if ($this->textLength($body) < 10) $errors[] = 'يرجى كتابة أثر أوضح قليلاً';
        if ($this->textLength($body) > 10000) $errors[] = 'نص الأثر طويل جداً';
        if ($this->textLength($participant) > 150) $errors[] = 'الاسم طويل جداً';
        return $errors;
    }

    private function textLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function textSlice(string $value, int $start, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, $start, $length, 'UTF-8') : substr($value, $start, $length);
    }

    private function audit(int $adminId, string $entityType, int $entityId, string $action, ?array $details = null): void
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
            // يمكن أن تكون قاعدة قديمة قبل تنفيذ migration_admin_publish.sql.
        }
    }

    private function requireAdmin(): int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($_SESSION['admin_id'])) {
            http_response_code(401);
            $this->respond(['error' => 'يجب تسجيل الدخول كمشرف']);
            exit;
        }
        return (int) $_SESSION['admin_id'];
    }

    private function respond($data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
