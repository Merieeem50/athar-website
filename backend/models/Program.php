<?php
/**
 * نموذج البرامج — Program Model
 */

class Program
{
    private PDO $db;
    private string $table = 'programs';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** جلب جميع البرامج المفعّلة مرتبة حسب sort_order */
    public function all(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY sort_order ASC, id ASC"
        );
        return $stmt->fetchAll();
    }

    /** جلب أول N برامج مفعّلة للصفحة الرئيسية */
    public function featured(int $limit = 4): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table}
             WHERE is_active = 1
             ORDER BY is_featured DESC, sort_order ASC, id ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** جلب برنامج واحد عبر الـ slug */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE slug = :slug AND is_active = 1 LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /** جلب برنامج واحد عبر id للإدارة، ولو كان غير مفعّل */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /** جلب مسارات برنامج معيّن */
    public function tracks(int $programId): array
    {
        $stmt = $this->db->prepare(
            "SELECT name FROM program_tracks WHERE program_id = :id ORDER BY sort_order ASC, id ASC"
        );
        $stmt->execute(['id' => $programId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** كل البرامج للإدارة مع عدد الآثار وحالاتها */
    public function adminAll(?string $search = null): array
    {
        $sql = "SELECT p.*,
                       COUNT(t.id) AS traces_count,
                       COALESCE(SUM(t.status = 'pending'), 0) AS pending_count,
                       COALESCE(SUM(t.status = 'approved'), 0) AS approved_count
                FROM {$this->table} p
                LEFT JOIN traces t ON t.program_id = p.id
                WHERE 1=1";
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (p.name LIKE :search OR p.category LIKE :search OR p.slug LIKE :search)";
            $params['search'] = '%' . trim($search) . '%';
        }

        $sql .= " GROUP BY p.id ORDER BY p.sort_order ASC, p.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** إنشاء برنامج جديد */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table}
                (slug, name, short_desc, full_desc, category, color_from, color_to, icon_key,
                 requires_activity_name, requires_material_name, requires_track, sort_order, is_active, is_featured)
             VALUES
                (:slug, :name, :short_desc, :full_desc, :category, :color_from, :color_to, :icon_key,
                 :requires_activity_name, :requires_material_name, :requires_track, :sort_order, :is_active, :is_featured)"
        );
        $stmt->execute($this->writeParams($data));
        return (int) $this->db->lastInsertId();
    }

    /** تحديث برنامج موجود */
    public function update(int $id, array $data): bool
    {
        $params = $this->writeParams($data);
        $params['id'] = $id;
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET slug = :slug,
                 name = :name,
                 short_desc = :short_desc,
                 full_desc = :full_desc,
                 category = :category,
                 color_from = :color_from,
                 color_to = :color_to,
                 icon_key = :icon_key,
                 requires_activity_name = :requires_activity_name,
                 requires_material_name = :requires_material_name,
                 requires_track = :requires_track,
                 sort_order = :sort_order,
                 is_active = :is_active,
                 is_featured = :is_featured
             WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    /** تغيير ظهور البرنامج في الموقع */
    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_active = :active WHERE id = :id");
        return $stmt->execute(['active' => $active ? 1 : 0, 'id' => $id]);
    }

    /** تعيين أو إلغاء تمييز برنامج في الواجهة الرئيسية */
    public function setFeatured(int $id, bool $featured): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_featured = :featured WHERE id = :id");
        return $stmt->execute(['featured' => $featured ? 1 : 0, 'id' => $id]);
    }

    private function writeParams(array $data): array
    {
        return [
            'slug'                    => $data['slug'],
            'name'                    => $data['name'],
            'short_desc'              => $data['short_desc'],
            'full_desc'               => $data['full_desc'],
            'category'                => $data['category'],
            'color_from'              => $data['color_from'] ?: '#0F5132',
            'color_to'                => $data['color_to'] ?: '#2E7D5A',
            'icon_key'                => $data['icon_key'] ?: null,
            'requires_activity_name' => !empty($data['requires_activity_name']) ? 1 : 0,
            'requires_material_name' => !empty($data['requires_material_name']) ? 1 : 0,
            'requires_track'         => !empty($data['requires_track']) ? 1 : 0,
            'sort_order'              => max(0, (int) $data['sort_order']),
            'is_active'               => !empty($data['is_active']) ? 1 : 0,
            'is_featured'             => !empty($data['is_featured']) ? 1 : 0,
        ];
    }
}
