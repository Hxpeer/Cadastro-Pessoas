<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Repository\PessoaRepository;

/**
 * O contrato de PessoaRepository, escrito uma vez e rodado contra as duas
 * implementações: PdoPessoaRepository (MySQL) e PessoaRepositoryEmMemoria.
 *
 * $onde entra no prefixo de cada asserção porque um dublê que mente sozinho
 * não prova nada: quando um caso falha, a mensagem diz qual lado quebrou.
 * O contrato é o da interface, não o do MySQL — por isso nada aqui fala de
 * INSERT, lastInsertId ou rowCount.
 */
function contrato(PessoaRepository $repositorio, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $repositorio->todos(), "[$onde] a coleção começa vazia");
    $casos++;

    $maria = $repositorio->criar(
        new Pessoa(null, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1234', 'Ana Lima', '1990-05-17', 'maria@exemplo.com', '62999991234'),
    );

    afirmar("[$onde] criar devolve a pessoa com o id gravado", $maria->id() !== null);
    $casos++;
    afirmarIgual(
        ['Maria da Silva', '11144477735', 'MG-1234', 'Ana Lima'],
        [$maria->nome(), $maria->cpf()->digitos(), $maria->rg(), $maria->nomeGenitora()],
        "[$onde] criar devolve os quatro campos inteiros",
    );
    $casos++;
    afirmarIgual(
        ['1990-05-17', 'maria@exemplo.com', '62999991234'],
        [$maria->dataNascimento(), $maria->email(), $maria->telefone()],
        "[$onde] e os três campos novos (nascimento, e-mail, telefone)",
    );
    $casos++;

    $lida = $repositorio->buscar((int) $maria->id());
    afirmar(
        "[$onde] buscar devolve a pessoa gravada",
        $lida instanceof Pessoa && $lida->nome() === 'Maria da Silva',
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar(99), "[$onde] buscar de id ausente devolve null");
    $casos++;
    afirmarIgual(
        (int) $maria->id(),
        $repositorio->buscarPorCpf('11144477735')?->id(),
        "[$onde] buscarPorCpf acha pelo CPF só com dígitos",
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscarPorCpf('52998224725'), "[$onde] buscarPorCpf de CPF ausente devolve null");
    $casos++;

    $repositorio->criar(new Pessoa(null, 'Zeca Prado', new Cpf('52998224725'), 'SP-1', 'Rita Prado', '1985-01-02', 'zeca@exemplo.com', ''));
    $repositorio->criar(new Pessoa(null, 'ana Clara', new Cpf('12345678909'), 'RJ-2', 'Bia Clara', '2000-12-31', 'ana@exemplo.com', '1133334444'));

    afirmarIgual(
        ['ana Clara', 'Maria da Silva', 'Zeca Prado'],
        array_map(static fn (Pessoa $pessoa): string => $pessoa->nome(), $repositorio->todos()),
        "[$onde] todos ordena por nome sem diferenciar maiúsculas",
    );
    $casos++;
    afirmar("[$onde] todos devolve Pessoa, não array", $repositorio->todos()[0] instanceof Pessoa);
    $casos++;

    $alterada = new Pessoa((int) $maria->id(), 'Maria Santos', new Cpf('11144477735'), 'MG-1', 'Ana Lima', '1990-05-17', 'maria@exemplo.com', '62999991234');
    afirmarIgual(true, $repositorio->atualizar($alterada), "[$onde] atualizar de id existente devolve true");
    $casos++;
    afirmarIgual(
        'Maria Santos',
        $repositorio->buscar((int) $maria->id())?->nome(),
        "[$onde] e a alteração fica gravada",
    );
    $casos++;

    afirmarIgual(false, $repositorio->atualizar(
        new Pessoa(99, 'Fantasma', new Cpf('39053344705'), 'X-1', 'Y', '1970-01-01', 'f@exemplo.com', ''),
    ), "[$onde] atualizar de id ausente devolve false");
    $casos++;
    afirmarIgual(3, count($repositorio->todos()), "[$onde] e atualizar de id ausente não cria ninguém");
    $casos++;

    afirmarIgual(true, $repositorio->remover((int) $maria->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $maria->id()), "[$onde] e a pessoa some");
    $casos++;
    afirmarIgual(false, $repositorio->remover((int) $maria->id()), "[$onde] remover repetido devolve false");
    $casos++;

    $erro = capturar(static fn (): Pessoa => $repositorio->criar(
        new Pessoa(null, 'Outra Maria', new Cpf('52998224725'), 'MG-9', 'Ana Lima', '1991-03-04', 'outra@exemplo.com', ''),
    ));
    afirmar(
        "[$onde] criar com CPF repetido recusa em vez de sobrescrever",
        $erro instanceof PDOException,
        'recebi ' . $erro::class,
    );
    $casos++;

    return $casos;
}
