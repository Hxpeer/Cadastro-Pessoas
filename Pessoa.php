<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Entidade de domínio: não conhece HTTP nem banco de dados.
 */
final class Pessoa
{
    /**
     * @param string $dataNascimento AAAA-MM-DD
     * @param string $telefone       só dígitos (DDD + número) ou '' quando não informado
     */
    public function __construct(
        private readonly ?int $id,
        private readonly string $nome,
        private readonly Cpf $cpf,
        private readonly string $rg,
        private readonly string $nomeGenitora,
        private readonly string $dataNascimento,
        private readonly string $email,
        private readonly string $telefone,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function rg(): string
    {
        return $this->rg;
    }

    public function nomeGenitora(): string
    {
        return $this->nomeGenitora;
    }

    public function dataNascimento(): string
    {
        return $this->dataNascimento;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function telefone(): string
    {
        return $this->telefone;
    }

    /** Cópia com o id atribuído pela persistência (a entidade continua imutável). */
    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->nome,
            $this->cpf,
            $this->rg,
            $this->nomeGenitora,
            $this->dataNascimento,
            $this->email,
            $this->telefone,
        );
    }
}
