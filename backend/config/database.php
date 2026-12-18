<?php
/**
 * أثر — إعدادات الاتصال بقاعدة البيانات.
 * يمكن ضبطها من لوحة الاستضافة عبر متغيرات البيئة، وتبقى القيم المحلية
 * كقيم افتراضية للمعاينة فقط.
 */

class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private string $charset = 'utf8mb4';

    private ?PDO $connection = null;

    public function __construct()
    {
        $this->host = getenv('ATHAR_DB_HOST') ?: 'localhost';
        $this->dbName = getenv('ATHAR_DB_NAME') ?: 'athar_db';
        $this->username = getenv('ATHAR_DB_USER') ?: 'root';
        $this->password = getenv('ATHAR_DB_PASSWORD') ?: '';
    }

    /** يفتح أو يعيد استخدام اتصال PDO واحد بقاعدة البيانات. */
    public function getConnection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset={$this->charset}";

        try {
            $this->connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'تعذر الاتصال بقاعدة البيانات.'], JSON_UNESCAPED_UNICODE));
        }

        return $this->connection;
    }
}
