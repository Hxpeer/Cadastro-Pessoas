<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Endereço de uma pessoa (uma pessoa pode ter vários). Não conhece HTTP nem banco.
 */
final class Endereco
{
    /**
     * @param string $cep só dígitos (8)
     * @param string $uf  sigla em maiúsculas
     */
    public function __construct(
        private readonly ?int $id,
        private readonly int $pessoaId,
        private readonly string $cep,
        private readonly string $logradouro,
        private readonly string $numero,
        private readonly string $complemento,
        private readonly string $bairro,
        private readonly string $cidade,
        private readonly string $uf,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    public function cep(): string
    {
        return $this->cep;
    }

    public function logradouro(): string
    {
        return $this->logradouro;
    }

    public function numero(): string
    {
        return $this->numero;
    }

    public function complemento(): string
    {
        return $this->complemento;
    }

    public function bairro(): string
    {
        return $this->bairro;
    }

    public function cidade(): string
    {
        return $this->cidade;
    }

    public function uf(): string
    {
        return $this->uf;
    }

    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->pessoaId,
            $this->cep,
            $this->logradouro,
            $this->numero,
            $this->complemento,
            $this->bairro,
            $this->cidade,
            $this->uf,
        );
    }
}
