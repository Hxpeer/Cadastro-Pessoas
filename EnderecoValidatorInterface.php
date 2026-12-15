<?php

declare(strict_types=1);

namespace App\Domain;

/** Contrato de validação de endereço usado pela camada de serviço. */
interface EnderecoValidatorInterface
{
    /** @param array<string, mixed> $dados */
    public function validar(array $dados): ValidationResult;
}
