-- =========================================================
-- أثر — Database Schema
-- Engine: MySQL 8 / InnoDB / utf8mb4 (Arabic-safe)
-- =========================================================

CREATE DATABASE IF NOT EXISTS athar_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE athar_db;

-- ---------------------------------------------------------
-- Programs (البرامج)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS programs (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug          VARCHAR(150) NOT NULL UNIQUE,
  name          VARCHAR(150) NOT NULL,
  short_desc    VARCHAR(500) NOT NULL,
  full_desc     TEXT NOT NULL,
  category      VARCHAR(50)  NOT NULL,          -- تأسيسي / فكري / شرعي / نسائي / عام
  color_from    VARCHAR(7)   DEFAULT '#0F5132',
  color_to      VARCHAR(7)   DEFAULT '#2E7D5A',
  icon_key      VARCHAR(50)  DEFAULT NULL,       -- maps to a Lucide icon name on the front end
  requires_activity_name BOOLEAN NOT NULL DEFAULT FALSE, -- للأنشطة العامة
  requires_material_name BOOLEAN NOT NULL DEFAULT FALSE, -- لمواد الشيخ أحمد
  requires_track          BOOLEAN NOT NULL DEFAULT FALSE, -- لأكاديمية الجيل الصاعد
  sort_order    SMALLINT     NOT NULL DEFAULT 0,
    is_active    BOOLEAN      NOT NULL DEFAULT TRUE,
  is_featured  BOOLEAN      NOT NULL DEFAULT FALSE,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Program tracks (مسارات أكاديمية الجيل الصاعد وغيرها)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS program_tracks (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  program_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(150) NOT NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Traces (الآثار المُشارَكة)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS traces (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  program_id      INT UNSIGNED NOT NULL,
  participant_name VARCHAR(150) DEFAULT NULL,   -- NULL = مشارك مجهول (الاسم اختياري)
  batch           VARCHAR(100) NOT NULL,         -- الدفعة
  activity_name   VARCHAR(200) DEFAULT NULL,     -- عند اختيار الأنشطة العامة
  material_name   VARCHAR(200) DEFAULT NULL,     -- عند اختيار مواد الشيخ أحمد
  track_name      VARCHAR(150) DEFAULT NULL,     -- عند اختيار أكاديمية الجيل الصاعد
  body            TEXT NOT NULL,
  status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  submitted_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  reviewed_at     TIMESTAMP NULL DEFAULT NULL,
  reviewed_by     INT UNSIGNED DEFAULT NULL,
  review_note     VARCHAR(500) DEFAULT NULL,
  published_at    TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_program (program_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Admins (لوحة الإدارة)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,           -- store with password_hash(), never plain text
  full_name     VARCHAR(150) DEFAULT NULL,
  last_login_at TIMESTAMP NULL DEFAULT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Admin audit log (سجل قرارات الإدارة)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  entity_type VARCHAR(40) NOT NULL,
  entity_id   INT UNSIGNED DEFAULT NULL,
  action      VARCHAR(40) NOT NULL,
  details     JSON DEFAULT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
  INDEX idx_audit_entity (entity_type, entity_id),
  INDEX idx_audit_created (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Seed: the 13 programs described in the brief
-- ---------------------------------------------------------
INSERT INTO programs (slug, name, short_desc, full_desc, category, requires_activity_name, requires_material_name, requires_track, sort_order) VALUES
('madrasat-alarqam',        'مدرسة الأرقم',              'برنامج تأسيسي يبني القاعدة العلمية والسلوكية الأولى للمشارك.', 'برنامج تأسيسي متكامل يضع لَبِنات العلم الشرعي الأولى ويؤسس لعادات طلب علم صحيحة ومستدامة.', 'تأسيسي', FALSE, FALSE, FALSE, 1),
('albina-almanhaji',        'البناء المنهجي',            'مسار متدرج لبناء منهج علمي واضح ومتكامل لدى المشارك.',        'يعلّم المشارك كيف يبني شجرة معرفة متكاملة بدل التلقي العشوائي، عبر خطط قراءة ومخططات معرفية.', 'فكري', FALSE, FALSE, FALSE, 2),
('albina-alfikri',          'البناء الفكري',             'تنمية الملكة الفكرية والقدرة على التحليل والنقد البنّاء.',    'يركّز على تنمية أدوات التفكير: التحليل، والمقارنة، والتمييز بين الرأي والدليل.', 'فكري', FALSE, FALSE, FALSE, 3),
('aalim',                   'عالم',                      'برنامج معرفي واسع يربط العلوم الشرعية بواقع المشارك اليومي.', 'مسار معرفي شامل يغطي أبواب العلم الشرعي الأساسية مع ربط دائم بالواقع.', 'شرعي', FALSE, FALSE, FALSE, 4),
('madrasat-khadija',        'مدرسة خديجة',               'مسار علمي وتربوي مخصص للمشاركات، بأجواء هادئة ومحفزة.',       'برنامج مخصص للمشاركات يجمع بين العلم الشرعي والتربية الذاتية في بيئة نسائية هادئة.', 'نسائي', FALSE, FALSE, FALSE, 5),
('akademiat-aljil-alsaed',  'أكاديمية الجيل الصاعد',     'مسارات نوعية متعددة لبناء جيل واعٍ منذ الصغر.',               'برنامج موجه للناشئة بعدة مسارات بحسب اهتمام المشارك.', 'عام', FALSE, FALSE, TRUE, 6),
('bard-alyaqeen',           'برد اليقين',                'برنامج عقدي يرسّخ اليقين ويعالج الشبهات بأسلوب هادئ.',        'برنامج متخصص في العقيدة يبني اليقين ويعالج الشبهات المعاصرة.', 'شرعي', FALSE, FALSE, FALSE, 7),
('akademiat-alhadith',      'أكاديمية الحديث',           'دراسة علم الحديث رواية ودراية بمنهجية أكاديمية متدرجة.',      'برنامج متخصص في علم الحديث رواية ودراية.', 'شرعي', FALSE, FALSE, FALSE, 8),
('mashroo-alomr',           'مشروع العمر للمصلحين',      'برنامج طويل المدى لإعداد قيادات مصلحة في مجتمعاتها.',        'مسار طويل المدى يعدّ المشارك ليكون قائداً مصلحاً في محيطه.', 'عام', FALSE, FALSE, FALSE, 9),
('albina-almuyassar',       'البناء الميسر',             'نسخة مختصرة وميسّرة من البناء المنهجي لأصحاب الأوقات الضيقة.', 'يقدّم جوهر البناء المنهجي بصيغة مختصرة ومناسبة للأوقات المزدحمة.', 'تأسيسي', FALSE, FALSE, FALSE, 10),
('surat-almuslihin',        'سراة المصلحين',             'مجالس علمية وتربوية دورية لبناء شبكة من المصلحين المتعاونين.', 'برنامج شبكي يجمع خرّيجي البرامج في مجالس دورية.', 'عام', FALSE, FALSE, FALSE, 11),
('alanshita-alamma',        'الأنشطة العامة',            'فعاليات ومحاضرات ودورات قصيرة مفتوحة لعموم المهتمين.',        'مظلة تجمع الفعاليات والمحاضرات والدورات القصيرة المفتوحة للعموم.', 'عام', TRUE, FALSE, FALSE, 12),
('mawad-alshaikh-ahmad',    'مواد الشيخ أحمد',           'مكتبة صوتية ومرئية من دروس ومواد الشيخ أحمد المتنوعة.',        'مجموعة مواد علمية متنوعة للشيخ أحمد تغطي عدة أبواب علمية.', 'شرعي', FALSE, TRUE, FALSE, 13);

UPDATE programs SET is_featured = TRUE WHERE sort_order <= 4;

-- Sample tracks for أكاديمية الجيل الصاعد
INSERT INTO program_tracks (program_id, name, sort_order)
SELECT id, track, ord FROM programs
JOIN (
  SELECT 'المسار العلمي' AS track, 1 AS ord
  UNION ALL SELECT 'المسار المهاري', 2
  UNION ALL SELECT 'المسار السلوكي', 3
) t
WHERE programs.slug = 'akademiat-aljil-alsaed';
