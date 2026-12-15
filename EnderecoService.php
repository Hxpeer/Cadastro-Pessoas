<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Endereco;
use App\Domain\EnderecoValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EnderecoRepository;
use App\Repository\PessoaRepository;

/** Regras dos endereços. A principal: todo endereço pertence a uma pessoa que precisa existir. */
final class EnderecoService
{
    public const MENSAGEM_PESSOA_INEXISTENTE = 'A pessoa selecionada não existe.';

    public function __construct(
        private readonly EnderecoRepository $enderecos,
        private readonly PessoaRepository $pessoas,
        private readonly EnderecoValidatorInterface $validator,
    ) {
    }

    /** @return Endereco[] */
    public function listar(): array
    {
        return $this->enderecos->todos();
    }

    public function buscar(int $id): Endereco
    {
        return $this->enderecos->buscar($id) ?? throw new NotFoundException('Endereço não encontrado.');
    }

    /** @param array<string, mixed> $dados */
    public function criar(array $dados): Endereco
    {
        return $this->enderecos->criar($this->montar(null, $this->validar($dados)));
    }

    /** @param array<string, mixed> $dados */
    public function atualizar(int $id, array $dados): Endereco
    {
        // 404 antes de validar: recurso inexistente é o erro mais específico.
        $this->buscar($id);

        $endereco = $this->montar($id, $this->validar($dados));

        if (!$this->enderecos->atualizar($endereco)) {
            throw new NotFoundException('Endereço não encontrado.');
        }

        return $endereco;
    }

    public function remover(int $id): void
    {
        if (!$this->enderecos->remover($id)) {
            throw new NotFoundException('Endereço não encontrado.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    private function validar(array $dados): array
    {
        $resultado = $this->validator->validar($dados);

        if (!isset($resultado->erros()['pessoa_id']) && $this->pessoas->buscar((int) $resultado->dados()['pessoa_id']) === null) {
            $resultado = $resultado->comErro('pessoa_id', self::MENSAGEM_PESSOA_INEXISTENTE);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    /** @param array<string, string> $dados */
    private function montar(?int $id, array $dados): Endereco
    {
        return new Endereco(
            $id,
            (int) $dados['pessoa_id'],
            $dados['cep'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
        );
    }
}
