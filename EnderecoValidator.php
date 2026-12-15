<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação do formulário de endereço, sem HTTP e sem banco.
 * Saber se a pessoa existe é regra do serviço (precisa consultar o banco).
 */
final class EnderecoValidator implements EnderecoValidatorInterface
{
    private const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    private const PADRAO_ENDERECO = "/^[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N} .,'’ºª°\\/-]*$/u";
    private const PADRAO_CIDADE = "/^\\p{L}[\\p{L}\\p{M} '’.-]*$/u";
    private const PADRAO_NUMERO = '#^[A-Za-z0-9./\- ]+$#';

    /** @param array<string, mixed> $dados */
    public function validar(array $dados): ValidationResult
    {
        $n = [
            'pessoa_id' => $this->normalizarId($dados['pessoa_id'] ?? null),
            'cep' => preg_replace('/\D+/', '', $this->texto($dados, 'cep')) ?? '',
            'logradouro' => $this->normalizarEspacos($this->texto($dados, 'logradouro')),
            'numero' => $this->normalizarEspacos($this->texto($dados, 'numero')),
            'complemento' => $this->normalizarEspacos($this->texto($dados, 'complemento')),
            'bairro' => $this->normalizarEspacos($this->texto($dados, 'bairro')),
            'cidade' => $this->normalizarEspacos($this->texto($dados, 'cidade')),
            'uf' => mb_strtoupper($this->texto($dados, 'uf')),
        ];

        $erros = array_filter(
            [
                'pessoa_id' => $n['pessoa_id'] === '' ? 'Selecione a pessoa deste endereço.' : null,
                'cep' => $this->validarCep($n['cep']),
                'logradouro' => $this->validarTexto($n['logradouro'], 'O', 'logradouro', 3, 120, self::PADRAO_ENDERECO, true),
                'numero' => $this->validarTexto($n['numero'], 'O', 'número', 1, 10, self::PADRAO_NUMERO, true),
                'complemento' => $this->validarTexto($n['complemento'], 'O', 'complemento', 1, 60, self::PADRAO_ENDERECO, false),
                'bairro' => $this->validarTexto($n['bairro'], 'O', 'bairro', 2, 80, self::PADRAO_ENDERECO, true),
                'cidade' => $this->validarTexto($n['cidade'], 'A', 'cidade', 2, 80, self::PADRAO_CIDADE, true),
                'uf' => $this->validarUf($n['uf']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($n, $erros);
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

    /** Aceita 3 ou "3"; qualquer outra coisa (0, -1, "abc", lista) vira ''. */
    private function normalizarId(mixed $valor): string
    {
        if (is_int($valor)) {
            return $valor > 0 ? (string) $valor : '';
        }

        if (is_string($valor) && preg_match('/^[1-9][0-9]{0,9}$/', trim($valor)) === 1) {
            return trim($valor);
        }

        return '';
    }

    private function validarCep(string $digitos): ?string
    {
        if ($digitos === '') {
            return 'O CEP é obrigatório.';
        }

        return strlen($digitos) === 8 ? null : 'O CEP deve conter 8 dígitos.';
    }

    private function validarUf(string $uf): ?string
    {
        if ($uf === '') {
            return 'A UF é obrigatória.';
        }

        return in_array($uf, self::UFS, true) ? null : 'A UF informada é inválida.';
    }

    /** $artigo concorda com o substantivo: "O logradouro é obrigatório", "A cidade é obrigatória". */
    private function validarTexto(
        string $valor,
        string $artigo,
        string $nome,
        int $minimo,
        int $maximo,
        string $padrao,
        bool $obrigatorio,
    ): ?string {
        if ($valor === '') {
            $adjetivo = $artigo === 'A' ? 'obrigatória' : 'obrigatório';

            return $obrigatorio ? sprintf('%s %s é %s.', $artigo, $nome, $adjetivo) : null;
        }

        if (mb_strlen($valor) < $minimo) {
            return sprintf('%s %s deve ter no mínimo %d caracteres.', $artigo, $nome, $minimo);
        }

        if (mb_strlen($valor) > $maximo) {
            return sprintf('%s %s deve ter no máximo %d caracteres.', $artigo, $nome, $maximo);
        }

        if (preg_match($padrao, $valor) !== 1) {
            return sprintf('%s %s contém caracteres inválidos.', $artigo, $nome);
        }

        return null;
    }
}
