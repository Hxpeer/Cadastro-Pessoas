<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endereco;

/** Contrato de persistência dos endereços. */
interface EnderecoRepository
{
    /** @return Endereco[] */
    public function todos(): array;

    public function buscar(int $id): ?Endereco;

    public function criar(Endereco $endereco): Endereco;

    /** @return bool true quando o registro existia e foi alterado */
    public function atualizar(Endereco $endereco): bool;

    /** @return bool true quando o registro existia e foi removido */
    public function remover(int $id): bool;
}
