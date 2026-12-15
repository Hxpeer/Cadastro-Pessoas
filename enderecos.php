<?php

declare(strict_types=1);

/** Casos HTTP do segundo formulário (endereços). Cada teste cria a própria pessoa e a apaga no fim. */

function testeEnderecoCriar(): int
{
    $idPessoa = cadastrar(pessoa());
    $resposta = api('POST', '/enderecos', endereco($idPessoa, ['uf' => 'go']));
    $criado = corpo($resposta)['data'] ?? [];

    afirmarIgual(201, $resposta['status'], 'criar endereço responde 201');
    afirmarIgual('/enderecos/' . ($criado['id'] ?? ''), $resposta['cabecalhos']['location'] ?? '', 'com Location do recurso');
    afirmarIgual($idPessoa, $criado['pessoa_id'] ?? 0, 'ligado à pessoa certa');
    afirmarIgual(['74000000', 'GO'], [$criado['cep'] ?? '', $criado['uf'] ?? ''], 'CEP só com dígitos e UF em maiúsculas');

    apagar($idPessoa);

    return 4;
}

function testeEnderecoInvalido(): int
{
    $resposta = api('POST', '/enderecos', ['pessoa_id' => '', 'cep' => '1', 'logradouro' => '', 'numero' => '', 'bairro' => '', 'cidade' => '', 'uf' => 'XX']);
    $erro = corpo($resposta)['error'] ?? [];

    afirmarIgual(422, $resposta['status'], 'endereço inválido responde 422');
    afirmarIgual('validation_error', $erro['code'] ?? '', 'com code validation_error');
    afirmarIgual(['pessoa_id', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'], array_keys($erro['fields'] ?? []), 'e um erro por campo');

    return 3;
}

function testeEnderecoPessoaInexistente(): int
{
    $resposta = api('POST', '/enderecos', endereco(999999));

    afirmarIgual(422, $resposta['status'], 'pessoa inexistente responde 422');
    afirmarIgual('A pessoa selecionada não existe.', corpo($resposta)['error']['fields']['pessoa_id'] ?? '', 'com a mensagem no campo pessoa_id');

    return 2;
}

function testeEnderecoBuscarListar(): int
{
    $idPessoa = cadastrar(pessoa());
    $idEndereco = cadastrarEndereco(endereco($idPessoa));

    $encontrado = api('GET', '/enderecos/' . $idEndereco);
    $ausente = api('GET', '/enderecos/999999');
    $lista = corpo(api('GET', '/enderecos'));

    afirmarIgual(200, $encontrado['status'], 'buscar endereço responde 200');
    afirmarIgual('Rua 7', corpo($encontrado)['data']['logradouro'] ?? '', 'com o endereço certo');
    afirmarIgual(404, $ausente['status'], 'id ausente responde 404');
    afirmarIgual('not_found', corpo($ausente)['error']['code'] ?? '', 'com code not_found');
    afirmarIgual(count($lista['data'] ?? []), $lista['meta']['total'] ?? -1, 'a lista informa meta.total');
    afirmar('e o endereço criado está na lista', in_array($idEndereco, array_column($lista['data'] ?? [], 'id'), true));

    apagar($idPessoa);

    return 6;
}

function testeEnderecoAtualizar(): int
{
    $idPessoa = cadastrar(pessoa());
    $idEndereco = cadastrarEndereco(endereco($idPessoa));

    $alterado = api('PUT', '/enderecos/' . $idEndereco, endereco($idPessoa, ['cidade' => 'Anápolis']));
    $igual = api('PUT', '/enderecos/' . $idEndereco, endereco($idPessoa, ['cidade' => 'Anápolis']));
    $ausente = api('PUT', '/enderecos/999999', endereco($idPessoa));

    afirmarIgual(200, $alterado['status'], 'atualizar endereço responde 200');
    afirmarIgual('Anápolis', corpo(api('GET', '/enderecos/' . $idEndereco))['data']['cidade'] ?? '', 'e a alteração fica gravada');
    afirmarIgual(200, $igual['status'], 'salvar sem mudar nada também responde 200');
    afirmarIgual(404, $ausente['status'], 'atualizar id ausente responde 404');

    apagar($idPessoa);

    return 4;
}

function testeEnderecoRemover(): int
{
    $idPessoa = cadastrar(pessoa());
    $idEndereco = cadastrarEndereco(endereco($idPessoa));

    $removido = api('DELETE', '/enderecos/' . $idEndereco);

    afirmarIgual(204, $removido['status'], 'remover endereço responde 204');
    afirmarIgual('', $removido['corpo'], 'sem corpo');
    afirmarIgual(404, api('GET', '/enderecos/' . $idEndereco)['status'], 'e o endereço some');

    apagar($idPessoa);

    return 3;
}

function testeEnderecoCascata(): int
{
    $idPessoa = cadastrar(pessoa());
    $idEndereco = cadastrarEndereco(endereco($idPessoa));

    afirmarIgual(200, api('GET', '/enderecos/' . $idEndereco)['status'], 'o endereço existe antes');
    apagar($idPessoa);
    afirmarIgual(404, api('GET', '/enderecos/' . $idEndereco)['status'], 'apagar a pessoa apaga o endereço dela (ON DELETE CASCADE)');

    return 2;
}
