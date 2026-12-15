<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;
use App\Domain\ValidationResult;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function dadosValidos(array $troca = []): array
{
    return $troca + [
        'nome' => 'Maria da Silva',
        'cpf' => '111.444.777-35',
        'rg' => 'MG-1234',
        'nome_genitora' => 'Ana Lima',
        'data_nascimento' => '1990-05-17',
        'email' => 'maria@exemplo.com',
        'telefone' => '(62) 99999-1234',
    ];
}

function testeValidacao(): int
{
    $casos = 0;
    $validador = new PessoaValidator(new DateTimeImmutable('2026-12-14'));

    $resultado = $validador->validar(dadosValidos());
    afirmarIgual(true, $resultado->valido(), 'aceita todos os campos válidos');
    $casos++;
    afirmarIgual([], $resultado->erros(), 'sem erro quando aceita');
    $casos++;
    afirmarIgual('11144477735', $resultado->dados()['cpf'], 'normaliza o CPF para dígitos');
    $casos++;

    $espacos = $validador->validar(dadosValidos([
        'nome' => '  Maria   da   Silva  ',
        'nome_genitora' => " Ana\tLima ",
    ]));
    afirmarIgual(
        ['Maria da Silva', 'Ana Lima'],
        [$espacos->dados()['nome'], $espacos->dados()['nome_genitora']],
        'colapsa espaços repetidos nos nomes',
    );
    $casos++;

    $recusas = [
        'nome vazio' => [['nome' => ''], 'O nome é obrigatório.'],
        'nome curto' => [['nome' => 'Jo'], 'O nome deve ter no mínimo 3 caracteres.'],
        'nome com número' => [['nome' => 'Maria 2'], 'O nome contém caracteres inválidos.'],
        'nome longo demais' => [['nome' => str_repeat('a', 121)], 'O nome deve ter no máximo 120 caracteres.'],
        'cpf vazio' => [['cpf' => ''], 'O CPF é obrigatório.'],
        'cpf curto' => [['cpf' => '123'], 'O CPF deve conter 11 dígitos.'],
        'cpf com verificador errado' => [['cpf' => '111.444.777-36'], 'O CPF informado é inválido.'],
        'rg vazio' => [['rg' => ''], 'O RG é obrigatório.'],
        'rg curto' => [['rg' => '123'], 'O RG deve ter entre 4 e 20 caracteres.'],
        'rg com símbolo' => [['rg' => 'MG@1234'], 'O RG contém caracteres inválidos.'],
        'genitora vazia' => [['nome_genitora' => ''], 'O nome da genitora é obrigatório.'],
        'genitora curta' => [['nome_genitora' => 'Al'], 'O nome da genitora deve ter no mínimo 3 caracteres.'],
        'nascimento vazio' => [['data_nascimento' => ''], 'A data de nascimento é obrigatória.'],
        'nascimento em outro formato' => [['data_nascimento' => '17/05/1990'], 'A data de nascimento deve estar no formato AAAA-MM-DD.'],
        'nascimento 31 de fevereiro' => [['data_nascimento' => '1990-02-31'], 'A data de nascimento não é uma data válida.'],
        'nascimento no futuro' => [['data_nascimento' => '2026-12-15'], 'A data de nascimento não pode ser no futuro.'],
        'nascimento antes de 1900' => [['data_nascimento' => '1899-12-31'], 'A data de nascimento deve ser a partir de 1900.'],
        'e-mail vazio' => [['email' => ''], 'O e-mail é obrigatório.'],
        'e-mail sem arroba' => [['email' => 'maria.exemplo.com'], 'O e-mail informado é inválido.'],
        'e-mail sem domínio' => [['email' => 'maria@'], 'O e-mail informado é inválido.'],
        'e-mail longo demais' => [['email' => str_repeat('a', 112) . '@teste.com'], 'O e-mail deve ter no máximo 120 caracteres.'],
        'telefone curto' => [['telefone' => '6299991'], 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
        'telefone com DDD inexistente' => [['telefone' => '0299991234'], 'O telefone informado é inválido.'],
        'celular sem o nove' => [['telefone' => '62899991234'], 'O telefone informado é inválido.'],
    ];

    foreach ($recusas as $descricao => [$troca, $mensagem]) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([$mensagem], array_values($erros), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    $naoTexto = $validador->validar(dadosValidos(['nome' => ['Maria']]));
    afirmarIgual('O nome é obrigatório.', $naoTexto->erros()['nome'] ?? '', 'campo que não é texto conta como vazio');
    $casos++;

    $tudoErrado = $validador->validar(['nome' => '', 'cpf' => '', 'rg' => '', 'nome_genitora' => '']);
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'email'],
        array_keys($tudoErrado->erros()),
        'devolve um erro por campo obrigatório (telefone é opcional)',
    );
    $casos++;

    afirmarIgual(true, $validador->validar(dadosValidos(['telefone' => '']))->valido(), 'telefone vazio é aceito');
    $casos++;
    afirmarIgual('62999991234', $validador->validar(dadosValidos())->dados()['telefone'], 'telefone é guardado só com dígitos');
    $casos++;
    afirmarIgual('maria@exemplo.com', $validador->validar(dadosValidos(['email' => '  Maria@Exemplo.COM ']))->dados()['email'], 'e-mail é guardado sem espaços e em minúsculas');
    $casos++;
    afirmarIgual(true, $validador->validar(dadosValidos(['data_nascimento' => '2026-12-14']))->valido(), 'nascer hoje é permitido (só o futuro é recusado)');
    $casos++;

    // Bugs corrigidos: o regex antigo recusava acento solto (NFD) e apóstrofo tipográfico.
    foreach (["Jose\u{0301} Santos" => 'acento decomposto (NFD)', 'Joana D’Ávila' => 'apóstrofo tipográfico', "Ana D'Ávila" => 'apóstrofo reto'] as $nome => $quando) {
        afirmarIgual(true, $validador->validar(dadosValidos(['nome' => $nome]))->valido(), "aceita nome com $quando");
        $casos++;
    }

    afirmarIgual('MG 1234', $validador->validar(dadosValidos(['rg' => ' MG   1234 ']))->dados()['rg'], 'RG tem os espaços repetidos colapsados, como os nomes');
    $casos++;

    return $casos;
}

function testeResultado(): int
{
    $casos = 0;

    $limpo = new ValidationResult(['nome' => 'Maria']);
    afirmarIgual(true, $limpo->valido(), 'resultado sem erro é válido');
    $casos++;

    $comFalha = $limpo->comErro('cpf', 'O CPF é obrigatório.');
    afirmarIgual(true, $limpo->valido(), 'comErro devolve nova instância e não altera a original');
    $casos++;
    afirmarIgual(false, $comFalha->valido(), 'o novo resultado é inválido');
    $casos++;
    afirmarIgual(['nome' => 'Maria'], $comFalha->dados(), 'e preserva os dados normalizados');
    $casos++;

    $segunda = $comFalha->comErro('cpf', 'outra mensagem');
    afirmarIgual(
        'O CPF é obrigatório.',
        $segunda->erros()['cpf'] ?? '',
        'acrescentar erro ao mesmo campo não sobrescreve o primeiro',
    );
    $casos++;

    return $casos;
}
