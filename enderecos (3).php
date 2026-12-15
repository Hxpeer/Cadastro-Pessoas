<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\EnderecoValidator;
use App\Domain\Pessoa;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Service\EnderecoService;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function enderecoValido(array $troca = []): array
{
    return $troca + [
        'pessoa_id' => 1, 'cep' => '74.000-000', 'logradouro' => 'Rua 7', 'numero' => '120',
        'complemento' => 'Apto 3', 'bairro' => 'Centro', 'cidade' => 'Goiânia', 'uf' => 'go',
    ];
}

function testeEnderecoValidacao(): int
{
    $casos = 0;
    $validador = new EnderecoValidator();

    $resultado = $validador->validar(enderecoValido());
    afirmarIgual(true, $resultado->valido(), 'aceita um endereço válido');
    $casos++;
    afirmarIgual(['1', '74000000', 'GO'], [$resultado->dados()['pessoa_id'], $resultado->dados()['cep'], $resultado->dados()['uf']], 'normaliza pessoa_id, CEP (só dígitos) e UF (maiúscula)');
    $casos++;
    afirmarIgual(true, $validador->validar(enderecoValido(['complemento' => '', 'pessoa_id' => '7']))->valido(), 'complemento é opcional e pessoa_id pode vir como texto');
    $casos++;
    afirmarIgual(true, $validador->validar(enderecoValido(['numero' => 'S/N']))->valido(), 'número aceita S/N');
    $casos++;

    $recusas = [
        'pessoa ausente' => [['pessoa_id' => ''], 'pessoa_id', 'Selecione a pessoa deste endereço.'],
        'pessoa zero' => [['pessoa_id' => 0], 'pessoa_id', 'Selecione a pessoa deste endereço.'],
        'pessoa texto' => [['pessoa_id' => 'abc'], 'pessoa_id', 'Selecione a pessoa deste endereço.'],
        'cep vazio' => [['cep' => ''], 'cep', 'O CEP é obrigatório.'],
        'cep curto' => [['cep' => '740-00'], 'cep', 'O CEP deve conter 8 dígitos.'],
        'logradouro vazio' => [['logradouro' => ''], 'logradouro', 'O logradouro é obrigatório.'],
        'logradouro curto' => [['logradouro' => 'Ru'], 'logradouro', 'O logradouro deve ter no mínimo 3 caracteres.'],
        'logradouro com símbolo' => [['logradouro' => 'Rua <b>'], 'logradouro', 'O logradouro contém caracteres inválidos.'],
        'número vazio' => [['numero' => ''], 'numero', 'O número é obrigatório.'],
        'número longo' => [['numero' => '12345678901'], 'numero', 'O número deve ter no máximo 10 caracteres.'],
        'complemento longo' => [['complemento' => str_repeat('a', 61)], 'complemento', 'O complemento deve ter no máximo 60 caracteres.'],
        'bairro vazio' => [['bairro' => ''], 'bairro', 'O bairro é obrigatório.'],
        'cidade vazia' => [['cidade' => ''], 'cidade', 'A cidade é obrigatória.'],
        'cidade com número' => [['cidade' => 'Goiânia 2'], 'cidade', 'A cidade contém caracteres inválidos.'],
        'uf vazia' => [['uf' => ''], 'uf', 'A UF é obrigatória.'],
        'uf inexistente' => [['uf' => 'XX'], 'uf', 'A UF informada é inválida.'],
    ];

    foreach ($recusas as $descricao => [$troca, $campo, $mensagem]) {
        afirmarIgual([$campo => $mensagem], $validador->validar(enderecoValido($troca))->erros(), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    afirmarIgual(
        ['pessoa_id', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'],
        array_keys($validador->validar([])->erros()),
        'sem nada, um erro por campo obrigatório (complemento é opcional)',
    );
    $casos++;

    return $casos;
}

function testeEnderecoServico(): int
{
    $casos = 0;
    $pessoas = new PessoaRepositoryEmMemoria();
    $maria = $pessoas->criar(new Pessoa(null, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima', '1990-05-17', 'maria@exemplo.com', ''));
    $enderecos = new EnderecoRepositoryEmMemoria();
    $servico = new EnderecoService($enderecos, $pessoas, new EnderecoValidator());
    $idMaria = (int) $maria->id();

    afirmarIgual([], $servico->listar(), 'lista vazia quando não há endereços');
    $casos++;

    $criado = $servico->criar(enderecoValido(['pessoa_id' => $idMaria]));
    afirmarIgual([1, $idMaria, '74000000', 'GO'], [$criado->id(), $criado->pessoaId(), $criado->cep(), $criado->uf()], 'criar grava o endereço normalizado e devolve o id');
    $casos++;

    $semPessoa = capturar(static fn () => $servico->criar(enderecoValido(['pessoa_id' => 99])));
    afirmarIgual(['pessoa_id' => 'A pessoa selecionada não existe.'], $semPessoa instanceof ValidationException ? $semPessoa->fields() : [], 'pessoa inexistente vira erro no campo pessoa_id');
    $casos++;
    afirmarIgual(1, count($servico->listar()), 'e nada é gravado');
    $casos++;

    $dois = capturar(static fn () => $servico->criar(enderecoValido(['pessoa_id' => 99, 'cep' => ''])));
    afirmarIgual(['cep', 'pessoa_id'], $dois instanceof ValidationException ? array_keys($dois->fields()) : [], 'pessoa inexistente e outro campo inválido chegam juntos');
    $casos++;

    afirmarIgual('Rua 7', $servico->buscar(1)->logradouro(), 'buscar devolve o endereço pelo id');
    $casos++;
    afirmar('buscar id ausente vira NotFoundException', capturar(static fn () => $servico->buscar(99)) instanceof NotFoundException);
    $casos++;
    afirmar('atualizar id ausente é 404 antes de validar', capturar(static fn () => $servico->atualizar(99, ['cep' => ''])) instanceof NotFoundException);
    $casos++;

    $alterado = $servico->atualizar(1, enderecoValido(['pessoa_id' => $idMaria, 'cidade' => 'Anápolis']));
    afirmarIgual('Anápolis', $alterado->cidade(), 'atualizar devolve o endereço com a cidade nova');
    $casos++;
    afirmarIgual('Anápolis', $enderecos->buscar(1)?->cidade() ?? '', 'e grava no repositório');
    $casos++;
    afirmar('mover o endereço para pessoa inexistente é recusado', capturar(static fn () => $servico->atualizar(1, enderecoValido(['pessoa_id' => 99]))) instanceof ValidationException);
    $casos++;

    afirmar('remover id ausente vira NotFoundException', capturar(static fn () => $servico->remover(99)) instanceof NotFoundException);
    $casos++;
    $servico->remover(1);
    afirmarIgual([], $servico->listar(), 'remover tira o endereço da coleção');
    $casos++;

    return $casos;
}
