<?php
/**
 * متحكم البرامج — Program Controller
 * يعيد استجابات JSON تستهلكها صفحات الواجهة الأمامية.
 */

require_once __DIR__ . '/../models/Program.php';

class ProgramController
{
    private Program $model;

    public function __construct(PDO $db)
    {
        $this->model = new Program($db);
    }

    /** GET /api/programs — كل البرامج */
    public function index(): void
    {
        $this->respond($this->model->all());
    }

    /** GET /api/programs/featured?limit=4 — البرامج الأربعة الأولى للصفحة الرئيسية */
    public function featured(int $limit = 4): void
    {
        $this->respond($this->model->featured($limit));
    }

    /** GET /api/programs/{slug} — تفاصيل برنامج واحد + مساراته إن وجدت */
    public function show(string $slug): void
    {
        $program = $this->model->findBySlug($slug);
        if (!$program) {
            http_response_code(404);
            $this->respond(['error' => 'البرنامج غير موجود']);
            return;
        }
        $program['tracks'] = $this->model->tracks((int) $program['id']);
        $this->respond($program);
    }

    private function respond($data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
