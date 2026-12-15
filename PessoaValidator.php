<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Validação de campos independente de HTTP e de banco de dados.
 * Devolve os dados normalizados e os erros por campo dentro de um ValidationResult.
 */
final class PessoaValidator implements PessoaValidatorInterface
{
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 120;
    private const RG_MINIMO = 4;
    private const RG_MAXIMO = 20;
    private const EMAIL_MAXIMO = 120;
    private const ANO_MINIMO = 1900;

    /** Letras, acento solto (\p{M}, "José" decomposto), espaço, apóstrofo reto ou tipográfico, ponto e hífen. */
    private const PADRAO_NOME = "/^\\p{L}[\\p{L}\\p{M} '’.-]*$/u";

    private readonly DateTimeImmutable $hoje;

    /** @param DateTimeImmutable|null $hoje data de referência (os testes fixam; em produção é hoje) */
    public function __construct(?DateTimeImmutable $hoje = null)
    {
        $this->hoje = $hoje ?? new DateTimeImmutable('today');
    }

    /** @param array<string, mixed> $dados */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'nome' => $this->normalizarEspacos($this->texto($dados, 'nome')),
            'cpf' => preg_replace('/\D+/', '', $this->texto($dados, 'cpf')) ?? '',
            'rg' => $this->normalizarEspacos($this->texto($dados, 'rg')),
            'nome_genitora' => $this->normalizarEspacos($this->texto($dados, 'nome_genitora')),
            'data_nascimento' => $this->texto($dados, 'data_nascimento'),
            'email' => mb_strtolower($this->texto($dados, 'email')),
            'telefone' => preg_replace('/\D+/', '', $this->texto($dados, 'telefone')) ?? '',
        ];

        $erros = array_filter(
            [
                'nome' => $this->validarNome($normalizados['nome'], 'nome'),
                'cpf' => $this->validarCpf(new Cpf($normalizados['cpf'])),
                'rg' => $this->validarRg($normalizados['rg']),
                'nome_genitora' => $this->validarNome($normalizados['nome_genitora'], 'nome da genitora'),
                'data_nascimento' => $this->validarDataNascimento($normalizados['data_nascimento']),
                'email' => $this->validarEmail($normalizados['email']),
                'telefone' => $this->validarTelefone($normalizados['telefone']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    /** @param array<string, mixed> $dados */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private function normalizarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    private function validarNome(string $nome, string $rotulo): ?string
    {
        if ($nome === '') {
            return sprintf('O %s é obrigatório.', $rotulo);
        }

        if (mb_strlen($nome) < self::NOME_MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $rotulo, self::NOME_MINIMO);
        }

        if (mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $rotulo, self::NOME_MAXIMO);
        }

        if (preg_match(self::PADRAO_NOME, $nome) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }

    private function validarCpf(Cpf $cpf): ?string
    {
        if ($cpf->digitos() === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($cpf->digitos()) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        return $cpf->valido() ? null : 'O CPF informado é inválido.';
    }

    private function validarRg(string $rg): ?string
    {
        if ($rg === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($rg) < self::RG_MINIMO || mb_strlen($rg) > self::RG_MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::RG_MINIMO, self::RG_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }

    private function validarDataNascimento(string $valor): ?string
    {
        if ($valor === '') {
            return 'A data de nascimento é obrigatória.';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) !== 1) {
            return 'A data de nascimento deve estar no formato AAAA-MM-DD.';
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        // 31/02 passa no formato, mas vira março: se a data de volta difere, o dia não existe.
        if ($data === false || $data->format('Y-m-d') !== $valor) {
            return 'A data de nascimento não é uma data válida.';
        }

        if ($data > $this->hoje) {
            return 'A data de nascimento não pode ser no futuro.';
        }

        if ((int) $data->format('Y') < self::ANO_MINIMO) {
            return sprintf('A data de nascimento deve ser a partir de %d.', self::ANO_MINIMO);
        }

        return null;
    }

    private function validarEmail(string $email): ?string
    {
        if ($email === '') {
            return 'O e-mail é obrigatório.';
        }

        if (mb_strlen($email) > self::EMAIL_MAXIMO) {
            return sprintf('O e-mail deve ter no máximo %d caracteres.', self::EMAIL_MAXIMO);
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) === false ? 'O e-mail informado é inválido.' : null;
    }

    /** Opcional. Se vier: 10 dígitos (fixo) ou 11 (celular, começa com 9 depois do DDD). */
    private function validarTelefone(string $digitos): ?string
    {
        if ($digitos === '') {
            return null;
        }

        if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
            return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
        }

        $celularSemNove = strlen($digitos) === 11 && $digitos[2] !== '9';

        return (int) substr($digitos, 0, 2) < 11 || $celularSemNove ? 'O telefone informado é inválido.' : null;
    }
}
