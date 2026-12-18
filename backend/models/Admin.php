<?php
/**
 * نموذج المشرف — Admin Model
 */

class Admin
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** التحقق من بيانات الدخول وإرجاع بيانات المشرف عند النجاح */
    public function verify(string $username, string $password): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = :u LIMIT 1");
        $stmt->execute(['u' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            unset($admin['password_hash']);
            return $admin;
        }
        return null;
    }

    /** تسجيل وقت آخر دخول دون تخزين أي كلمة مرور إضافية. */
    public function touchLogin(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE admins SET last_login_at = NOW() WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
