<?php
/**
 * نموذج الآثار — Trace Model
 */

class Trace
{
    private PDO $db;
    private string $table = 'traces';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** الآثار المعتمدة فقط لبرنامج معيّن (تُعرض في صفحة البرنامج) */
    public function approvedForProgram(int $programId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table}
             WHERE program_id = :pid AND status = 'approved'
             ORDER BY submitted_at DESC"
        );
        $stmt->execute(['pid' => $programId]);
        return $stmt->fetchAll();
    }

    /** كل الآثار مع إمكانية الفلترة حسب الحالة (للوحة الإدارة) */
    public function all(?string $status = null, ?string $search = null): array
    {
        $sql = "SELECT t.*, p.name AS program_name
                FROM {$this->table} t
                JOIN programs p ON p.id = t.program_id
                WHERE 1=1";
        $params = [];

        if ($status !== null && $status !== 'all') {
            $sql .= " AND t.status = :status";
            $params['status'] = $status;
        }
        if ($search !== null && $search !== '') {
            $sql .= " AND (t.participant_name LIKE :search OR t.body LIKE :search OR t.batch LIKE :search OR t.activity_name LIKE :search OR t.material_name LIKE :search OR t.track_name LIKE :search OR p.name LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        $sql .= " ORDER BY t.submitted_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** إنشاء أثر جديد بحالة "قيد الانتظار" */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table}
                (program_id, participant_name, batch, activity_name, material_name, track_name, body, status)
             VALUES
                (:program_id, :participant_name, :batch, :activity_name, :material_name, :track_name, :body, 'pending')"
        );

        $stmt->execute([
            'program_id'       => $data['program_id'],
            'participant_name' => $data['participant_name'] ?: null,
            'batch'            => $data['batch'],
            'activity_name'    => $data['activity_name'] ?? null,
            'material_name'    => $data['material_name'] ?? null,
            'track_name'       => $data['track_name'] ?? null,
            'body'             => $data['body'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** تحديث حالة أثر (قبول / رفض) */
    public function updateStatus(int $id, string $status, int $reviewerId, ?string $reviewNote = null): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET status = :status,
                 reviewed_at = NOW(),
                 reviewed_by = :reviewer,
                 review_note = :review_note,
                 published_at = CASE WHEN :status_publish = 'approved' THEN NOW() ELSE NULL END
             WHERE id = :id"
        );
        return $stmt->execute([
            'status' => $status,
            'reviewer' => $reviewerId,
            'review_note' => $reviewNote ?: null,
            'status_publish' => $status,
            'id' => $id,
        ]);
    }

    /** حذف أثر */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
