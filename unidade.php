<?php

declare(strict_types=1);

/**
 * Suíte de unidade: nada de rede e nada de Apache.
 *
 *   php backend/tests/unidade.php
 *   docker compose --profile testes run --rm unidade
 *
 * O contrato roda duas vezes: contra o MySQL de TESTE e contra o dublê em memória.
 * Grupos que precisam de MySQL são pulados (com aviso) quando ele não responde,
 * a menos que EXIGIR_BANCO=1 (o docker-compose define), caso em que é falha.
 */

require __DIR__ . '/assertivas.php';
require_once dirname(__DIR__) . '/src/autoload.php';
require_once __DIR__ . '/repositorioEmMemoria.php';
require_once __DIR__ . '/contrato.php';

foreach (glob(__DIR__ . '/grupos/*.php') ?: [] as $arquivo) {
    require_once $arquivo;
}

/**
 * Conexão com o banco de TESTE, com as tabelas apagadas e recriadas.
 * Devolve null quando o MySQL não responde.
 */
function bancoDeTeste(): ?PDO
{
    $nomeTeste = getenv('DB_NAME_TESTE') ?: 'cadastro_teste';

    // Trava: estes testes apagam tabelas e nunca podem apontar para o banco dos cadastros.
    afirmar('DB_NAME_TESTE não pode ser o banco dos cadastros (DB_NAME)', $nomeTeste !== (getenv('DB_NAME') ?: 'cadastro'));

    try {
        $pdo = App\Database\Connection::create(
            getenv('DB_HOST') ?: '127.0.0.1',
            (int) (getenv('DB_PORT') ?: 3306),
            $nomeTeste,
            getenv('DB_USER') ?: 'cadastro',
            getenv('DB_PASSWORD') ?: '',
        );
    } catch (PDOException $erro) {
        if (getenv('EXIGIR_BANCO') === '1') {
            throw new FalhaDeTeste('MySQL de teste inacessível: ' . $erro->getMessage());
        }

        return null;
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('DROP TABLE IF EXISTS enderecos');
    $pdo->exec('DROP TABLE IF EXISTS pessoas');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $esquema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    afirmar('database/schema.sql precisa existir', $esquema !== false);
    $pdo->exec($esquema);

    return $pdo;
}

$testes = [
    'cpf' => 'testeCpf',
    'validação' => 'testeValidacao',
    'resultado' => 'testeResultado',
    'rotas' => 'testeRotas',
    'serviço' => 'testeServico',
    'endereço: validação' => 'testeEnderecoValidacao',
    'endereço: serviço' => 'testeEnderecoServico',
    'erros' => 'testeErros',
    'contrato: MySQL' => static function (): ?int {
        $pdo = bancoDeTeste();

        return $pdo === null ? null : contrato(new App\Repository\PdoPessoaRepository($pdo), 'mysql');
    },
    'contrato: memória' => static fn (): int => contrato(new PessoaRepositoryEmMemoria(), 'memória'),
    'banco: MySQL de verdade' => 'testeBanco',
];

$inicio = hrtime(true);
$falhas = 0;
$casos = 0;
$pulados = 0;

foreach ($testes as $nome => $funcao) {
    try {
        $quantos = $funcao();

        if ($quantos === null) {
            $pulados++;
            echo "PULADO $nome (MySQL de teste inacessível; veja DB_HOST, DB_USER, DB_PASSWORD)\n";
            continue;
        }

        $casos += $quantos;
        echo "ok    $nome ($quantos casos)\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA $nome\n      "
            . str_replace("\n", "\n      ", $erro->getMessage()) . "\n";
    }
}

$duracao = (hrtime(true) - $inicio) / 1e6;

echo "\n" . count($testes) . " grupos, $casos casos, $falhas falha(s), $pulados pulado(s) em "
    . number_format($duracao, 1, ',', '.') . " ms\n";

exit($falhas === 0 ? 0 : 1);
