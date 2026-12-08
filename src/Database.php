<?php

declare(strict_types=1);

class Database
{
    public const MAX_JANJI_AKTIF = 4;

    private string $host;
    private string $port;
    private string $dbName = 'db_fp_D121241082';
    private string $username = 'fp_1082';
    private string $password;

    public function __construct()
    {
        $envHost = getenv('FP_DB_HOST');
        $envPort = getenv('FP_DB_PORT');
        $envPass = getenv('FP_DB_PASS');

        $this->host = ($envHost !== false && $envHost !== '') ? $envHost : '127.0.0.1';
        $this->port = ($envPort !== false && $envPort !== '') ? $envPort : '3306';
        $this->password = ($envPass !== false) ? $envPass : 'ganti_dengan_sandi';
    }

    public function getConnection(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $this->host,
            $this->port,
            $this->dbName
        );

        return new PDO($dsn, $this->username, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        if (!is_string($token) || !isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    public static function setFlash(string $type, string $message): void
    {
        self::startSession();
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    public static function getFlash(): ?array
    {
        self::startSession();
        if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return [
            'type' => (string) ($flash['type'] ?? 'info'),
            'message' => (string) ($flash['message'] ?? ''),
        ];
    }
}
