<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\Config;
use PDO;

/**
 * Fábrica da conexão PDO com o MySQL.
 */
final class Connection
{
    public static function fromConfig(): PDO
    {
        return self::create(
            Config::dbHost(),
            Config::dbPort(),
            Config::dbName(),
            Config::dbUser(),
            Config::dbPassword(),
        );
    }

    public static function create(string $host, int $port, string $name, string $user, string $password): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);

        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // Sem isto, rowCount() de um UPDATE devolve 0 quando os valores novos
            // são iguais aos antigos, e a API responderia 404 para uma pessoa que existe.
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
        ]);
    }
}
