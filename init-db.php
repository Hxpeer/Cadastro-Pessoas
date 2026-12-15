<?php

declare(strict_types=1);

use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

/**
 * Cria as tabelas no MySQL. Roda na subida do container da API.
 * O MySQL demora alguns segundos para aceitar conexões; por isso tentamos várias vezes.
 */
const TENTATIVAS = 30;
const PAUSA_EM_SEGUNDOS = 2;

$pdo = null;

for ($tentativa = 1; $tentativa <= TENTATIVAS; $tentativa++) {
    try {
        $pdo = Connection::fromConfig();
        break;
    } catch (PDOException $erro) {
        fwrite(STDERR, sprintf(
            "[init-db] MySQL ainda não respondeu (%d/%d): %s%s",
            $tentativa,
            TENTATIVAS,
            $erro->getMessage(),
            PHP_EOL,
        ));
        sleep(PAUSA_EM_SEGUNDOS);
    }
}

if ($pdo === null) {
    fwrite(STDERR, "[init-db] Não foi possível conectar ao MySQL. Confira as variáveis DB_*." . PHP_EOL);
    exit(1);
}

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');

if ($schema === false) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

$pdo->exec($schema);

fwrite(STDOUT, "[init-db] Banco pronto (tabelas pessoas e enderecos)." . PHP_EOL);
