-- Esquema do banco de dados (MySQL 8 / InnoDB / utf8mb4).
-- Executado por bin/init-db.php na subida do container; é idempotente
-- (CREATE TABLE IF NOT EXISTS), então pode rodar quantas vezes quiser.

CREATE TABLE IF NOT EXISTS pessoas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome            VARCHAR(120) NOT NULL,
    cpf             CHAR(11)     NOT NULL,
    rg              VARCHAR(20)  NOT NULL,
    nome_genitora   VARCHAR(120) NOT NULL,
    data_nascimento DATE         NOT NULL,
    email           VARCHAR(120) NOT NULL,
    telefone        VARCHAR(11)  NOT NULL DEFAULT '',
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pessoas_cpf (cpf),
    KEY idx_pessoas_nome (nome)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Segundo formulário: endereços (uma pessoa pode ter vários).
-- Ao excluir a pessoa, o MySQL exclui os endereços dela (ON DELETE CASCADE).
CREATE TABLE IF NOT EXISTS enderecos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pessoa_id     INT UNSIGNED NOT NULL,
    cep           CHAR(8)      NOT NULL,
    logradouro    VARCHAR(120) NOT NULL,
    numero        VARCHAR(10)  NOT NULL,
    complemento   VARCHAR(60)  NOT NULL DEFAULT '',
    bairro        VARCHAR(80)  NOT NULL,
    cidade        VARCHAR(80)  NOT NULL,
    uf            CHAR(2)      NOT NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_enderecos_pessoa (pessoa_id),
    CONSTRAINT fk_enderecos_pessoa
        FOREIGN KEY (pessoa_id) REFERENCES pessoas (id)
        ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
