-- =========================================================
-- أثر — ترقية الإدارة والنشر
-- آمنة لإضافتها إلى قاعدة athar_db الموجودة.
-- MySQL 8 / MariaDB 10.4+ / InnoDB / utf8mb4
-- =========================================================

USE athar_db;

ALTER TABLE programs
  ADD COLUMN IF NOT EXISTS is_featured BOOLEAN NOT NULL DEFAULT FALSE AFTER is_active;

ALTER TABLE traces
  ADD COLUMN IF NOT EXISTS review_note VARCHAR(500) DEFAULT NULL AFTER reviewed_by,
  ADD COLUMN IF NOT EXISTS published_at TIMESTAMP NULL DEFAULT NULL AFTER review_note;

ALTER TABLE admins
  ADD COLUMN IF NOT EXISTS last_login_at TIMESTAMP NULL DEFAULT NULL AFTER full_name;

CREATE TABLE IF NOT EXISTS admin_audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  entity_type VARCHAR(40) NOT NULL,
  entity_id   INT UNSIGNED DEFAULT NULL,
  action      VARCHAR(40) NOT NULL,
  details     JSON DEFAULT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
  INDEX idx_audit_entity (entity_type, entity_id),
  INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;

UPDATE programs SET is_featured = TRUE WHERE sort_order <= 4 AND is_active = TRUE;
UPDATE traces SET published_at = COALESCE(reviewed_at, submitted_at) WHERE status = 'approved' AND published_at IS NULL;

-- مثال إنشاء حساب مشرف: استبدل الهاش الناتج من password_hash() ولا تضع كلمة المرور صريحة.
-- INSERT INTO admins (username, password_hash, full_name)
-- VALUES ('admin', '$2y$10$...ناتج_password_hash...', 'مدير المنصة');
