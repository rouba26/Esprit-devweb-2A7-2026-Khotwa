<?php
 
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            // the account is in config/local.php; without it, the default XAMPP account is used
            $local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=khotwa_integration;charset=utf8mb4',    
                    $local['db_user'] ?? 'root',
                    $local['db_pass'] ?? '',
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log($e->getMessage());
                die('Database connection error. Check config/database.php and make sure MySQL is running.');
            }
        }
        return self::$pdo;
    }
}
