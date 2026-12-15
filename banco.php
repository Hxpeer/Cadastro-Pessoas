<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Endereco;
use App\Domain\Pessoa;
use App\Http\ErrorHandler;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;

/**
 * O que só o MySQL de verdade prova: UNIQUE, chave estrangeira, cascata e a
 * mensagem real dos erros. Roda no banco de TESTE (cadastro_teste), recriado a cada grupo.
 *
 * @return int|null null = pulado porque o MySQL não está acessível
 */
function testeBanco(): ?int
{
    $pdo = bancoDeTeste();

    if ($pdo === null) {
        return null;
    }

    $casos = 0;
    $pessoas = new PdoPessoaRepository($pdo);
    $enderecos = new PdoEnderecoRepository($pdo);

    $maria = $pessoas->criar(new Pessoa(null, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', '1990-05-17', 'maria@exemplo.com', ''));
    $idMaria = (int) $maria->id();

    try {
        $pessoas->criar(new Pessoa(null, 'Outra Pessoa', new Cpf('11144477735'), 'MG-1', 'Ana', '1991-01-01', 'outra@exemplo.com', ''));
        afirmar('o UNIQUE do schema deveria recusar o CPF repetido', false);
    } catch (PDOException $recusado) {
        $resposta = (new ErrorHandler())->toResponse($recusado);
        afirmarIgual([409, 'cpf_conflict'], [$resposta->status, $resposta->body['error']['code'] ?? ''], 'a mensagem real do MySQL para CPF repetido vira 409 cpf_conflict');
        $casos++;
    }

    afirmarIgual(true, $pessoas->atualizar($maria), 'atualizar com valores idênticos devolve true (MYSQL_ATTR_FOUND_ROWS)');
    $casos++;

    $casa = $enderecos->criar(new Endereco(null, $idMaria, '74000000', 'Rua 7', '120', 'Apto 3', 'Centro', 'Goiânia', 'GO'));
    afirmar('criar endereço devolve o id gravado', $casa->id() !== null);
    $casos++;
    $lido = $enderecos->buscar((int) $casa->id());
    afirmarIgual(
        [$idMaria, '74000000', 'Rua 7', '120', 'Apto 3', 'Centro', 'Goiânia', 'GO'],
        $lido === null ? [] : [$lido->pessoaId(), $lido->cep(), $lido->logradouro(), $lido->numero(), $lido->complemento(), $lido->bairro(), $lido->cidade(), $lido->uf()],
        'buscar devolve os oito campos gravados (acentos incluídos)',
    );
    $casos++;
    afirmarIgual(null, $enderecos->buscar(999), 'buscar id ausente devolve null');
    $casos++;

    $enderecos->criar(new Endereco(null, $idMaria, '74000001', 'Av. Goiás', 'S/N', '', 'Setor Sul', 'Goiânia', 'GO'));
    afirmarIgual(2, count($enderecos->todos()), 'todos lista os dois endereços');
    $casos++;
    afirmarIgual(true, $enderecos->atualizar($casa), 'atualizar endereço idêntico devolve true');
    $casos++;
    afirmarIgual(false, $enderecos->atualizar(new Endereco(999, $idMaria, '74000000', 'Rua 7', '1', '', 'Centro', 'Goiânia', 'GO')), 'atualizar id ausente devolve false');
    $casos++;

    try {
        $enderecos->criar(new Endereco(null, 999999, '74000000', 'Rua 7', '1', '', 'Centro', 'Goiânia', 'GO'));
        afirmar('a chave estrangeira deveria recusar pessoa inexistente', false);
    } catch (PDOException $recusado) {
        $arquivo = sys_get_temp_dir() . '/crud-pessoas-banco-fk.log';
        $anterior = ini_set('error_log', $arquivo);
        $resposta = (new ErrorHandler())->toResponse($recusado);
        ini_set('error_log', $anterior === false ? '' : $anterior);
        @unlink($arquivo);
        afirmarIgual([409, 'integrity_conflict'], [$resposta->status, $resposta->body['error']['code'] ?? ''], 'a mensagem real da chave estrangeira vira 409 integrity_conflict (sem culpar o CPF)');
        $casos++;
    }

    afirmarIgual(true, $pessoas->remover($idMaria), 'remover a pessoa devolve true');
    $casos++;
    afirmarIgual([], $enderecos->todos(), 'e os endereços dela somem junto (ON DELETE CASCADE)');
    $casos++;
    afirmarIgual(false, $enderecos->remover(999), 'remover endereço ausente devolve false');
    $casos++;

    return $casos;
}
