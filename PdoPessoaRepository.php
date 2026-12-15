<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Cpf;
use App\Domain\Pessoa;
use PDO;

final class PdoPessoaRepository implements PessoaRepository
{
    private const COLUMNS = 'id, nome, cpf, rg, nome_genitora, data_nascimento, email, telefone';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        // A collation utf8mb4_unicode_ci da tabela já ignora maiúsculas e acentos.
        $statement = $this->pdo->query('SELECT ' . self::COLUMNS . ' FROM pessoas ORDER BY nome, id');

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pessoas (nome, cpf, rg, nome_genitora, data_nascimento, email, telefone)
             VALUES (:nome, :cpf, :rg, :nome_genitora, :data_nascimento, :email, :telefone)',
        );
        $statement->execute($this->toParameters($pessoa));

        return $pessoa->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        // atualizado_em muda sozinho (ON UPDATE CURRENT_TIMESTAMP na tabela).
        $statement = $this->pdo->prepare(
            'UPDATE pessoas
                SET nome = :nome, cpf = :cpf, rg = :rg, nome_genitora = :nome_genitora,
                    data_nascimento = :data_nascimento, email = :email, telefone = :telefone
              WHERE id = :id',
        );
        $statement->execute($this->toParameters($pessoa) + ['id' => $pessoa->id()]);

        // Com MYSQL_ATTR_FOUND_ROWS (ver Connection) conta a linha encontrada, mesmo sem mudança.
        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /** @return array<string, string> */
    private function toParameters(Pessoa $pessoa): array
    {
        return [
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
            'data_nascimento' => $pessoa->dataNascimento(),
            'email' => $pessoa->email(),
            'telefone' => $pessoa->telefone(),
        ];
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Pessoa
    {
        return new Pessoa(
            (int) $row['id'],
            (string) $row['nome'],
            new Cpf((string) $row['cpf']),
            (string) $row['rg'],
            (string) $row['nome_genitora'],
            (string) $row['data_nascimento'],
            (string) $row['email'],
            (string) $row['telefone'],
        );
    }
}
