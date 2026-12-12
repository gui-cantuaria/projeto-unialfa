<?php
declare(strict_types=1);
namespace App\Database;
use App\Config\Config;
use PDO;

final class Connection
{
    public static function create(Config $config): PDO
    {
        $dsn = "pgsql:host={$config->dbHost};port={$config->dbPort};dbname={$config->dbName}";
        return new PDO($dsn, $config->dbUser, $config->dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
