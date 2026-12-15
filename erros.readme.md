# Erros encontrados no código

Este arquivo lista os erros e problemas que encontrei ao analisar o projeto original
(PHP + SQLite) e ao migrá-lo para MySQL. Cada item diz **onde**, **o que acontecia**,
**como foi reproduzido** e **como foi corrigido**.

> Os itens 1 a 5 foram **reproduzidos de verdade** (rodando o código original e vendo o erro
> acontecer). Os itens 6 a 9 apareceram ao trocar SQLite por MySQL e também foram reproduzidos,
> dessa vez num MariaDB 10.11 (compatível com MySQL). Cada correção tem teste automatizado.

---

## A. Erros no código original

### 1. Nome com acento "solto" era recusado

- **Onde:** `backend/src/Domain/PessoaValidator.php` e `frontend/public/js/validador.js`
- **O que acontecia:** o padrão (regex) do nome só aceitava letras prontas (`é`, `á`).
  Quando o acento chega separado da letra (`e` + `´`, forma chamada *NFD*, comum em textos
  vindos de macOS/iOS ou colados de PDFs), a API respondia `422 O nome contém caracteres inválidos`.
- **Como reproduzi:** `POST /pessoas` com o nome `José Santos` em forma decomposta.
- **Correção:** o padrão passou a aceitar marcas de acento (`\p{M}`).
- **Teste:** `backend/tests/grupos/validacao.php` e `frontend/tests/grupos/validacao.js`.

### 2. Apóstrofo tipográfico era recusado

- **Onde:** mesmos arquivos do item 1.
- **O que acontecia:** `Joana D'Ávila` (apóstrofo reto) passava, mas `Joana D’Ávila` (curvo,
  que celulares e o Word inserem sozinhos) dava `nome contém caracteres inválidos`.
- **Como reproduzi:** `POST /pessoas` com `D’Ávila`.
- **Correção:** o padrão aceita `'` e `’`.

### 3. Corpo JSON que não é um objeto gerava um erro confuso

- **Onde:** `backend/src/Http/Request.php`, método `json()`.
- **O que acontecia:** enviar `"oi"`, `42` ou `[1,2]` (JSON válido, mas que não é um cadastro)
  fazia a API devolver `422` dizendo que **todos os campos estavam vazios**, o que engana quem
  está chamando a API.
- **Como reproduzi:** `curl -X POST /pessoas -H 'Content-Type: application/json' -d '"oi"'`.
- **Correção:** agora responde `400 invalid_json` com a mensagem "O corpo da requisição deve ser um objeto JSON."
- **Teste:** `backend/tests/casos/protocolo.php` (`testeCorpoNaoObjeto`).

### 4. RG não tinha os espaços repetidos tratados

- **Onde:** `PessoaValidator.php` e `validador.js`.
- **O que acontecia:** o nome tinha espaços repetidos reduzidos a um só, o RG não.
  `12  34` (dois espaços) era gravado exatamente assim, e dois cadastros do mesmo RG podiam
  parecer diferentes.
- **Como reproduzi:** `POST /pessoas` com `"rg": "12  34"` e conferi o que voltou.
- **Correção:** o RG passou pela mesma normalização de espaços dos nomes (nos dois lados).

### 5. Faltava o `.gitattributes` (quebra de linha no Windows)

- **Onde:** raiz do projeto.
- **O que acontecia:** o Git no Windows costuma trocar o fim de linha para CRLF ao baixar o
  projeto. Um script `.sh` com CRLF **não roda no Linux** (dentro do Docker), e o container do
  backend não sobe.
- **Como reproduzi:** criei um `.sh` com CRLF e executei: `not found`, código de saída 127.
- **Correção:** adicionado o `.gitattributes` forçando LF em `.sh`, `.php`, `.conf`, `.ini`, `.sql`, `.yml`.

---

## B. Erros ao trocar o SQLite pelo MySQL

O banco era SQLite e o pedido foi usar MySQL. O código original tinha vários trechos
específicos do SQLite que **quebram** no MySQL:

### 6. `schema.sql` com sintaxe do SQLite

- **O que acontecia:** `INTEGER PRIMARY KEY AUTOINCREMENT` e `strftime(...)` não existem no MySQL.
  Rodar o arquivo antigo dá `ERROR 1064: You have an error in your SQL syntax`.
- **Correção:** `schema.sql` reescrito com `INT UNSIGNED AUTO_INCREMENT`, `DATETIME DEFAULT CURRENT_TIMESTAMP`,
  `ENGINE=InnoDB` e `utf8mb4` (para acentos e emojis).

### 7. `ORDER BY nome COLLATE NOCASE`

- **Onde:** `backend/src/Repository/PdoPessoaRepository.php`
- **O que acontecia:** `NOCASE` é do SQLite. No MySQL: `Unknown collation: 'NOCASE'`.
- **Correção:** a coluna usa a collation `utf8mb4_unicode_ci`, que já ignora maiúsculas e acentos.

### 8. `strftime('%Y-%m-%dT%H:%M:%SZ','now')` no UPDATE

- **O que acontecia:** `FUNCTION strftime does not exist`.
- **Correção:** a coluna `atualizado_em` usa `ON UPDATE CURRENT_TIMESTAMP`; o MySQL atualiza sozinho.

### 9. `rowCount()` devolve 0 quando o UPDATE não muda nada (o mais perigoso)

- **Onde:** `PdoPessoaRepository::atualizar()`, usado por `PessoaService::atualizar()`.
- **O que acontecia:** no SQLite, `rowCount()` conta as linhas **encontradas**. No MySQL, por padrão,
  conta só as linhas **realmente alteradas**. Ao salvar uma pessoa **sem mudar nada**, o MySQL
  devolvia 0 e a API respondia **404 "Pessoa não encontrada"** para uma pessoa que existe.
  O código original estava correto para SQLite, mas tem esse defeito escondido ao trocar de banco.
- **Como reproduzi:** `UPDATE` com os mesmos valores no MariaDB: `rowCount=0` (esperado 1).
- **Correção:** a conexão usa `PDO::MYSQL_ATTR_FOUND_ROWS => true` (`backend/src/Database/Connection.php`).
- **Teste:** `backend/tests/grupos/banco.php` e `backend/tests/casos/crud.php` (`testeAtualizar`).
  Fiz também um teste de mutação: removendo essa linha, **3 testes falham**, ou seja, a suíte realmente pega o problema.

---

## C. Pontos de atenção (não são bugs, mas valem registro)

- **"genitora" × "mãe":** o texto do rótulo varia entre versões do projeto. Aqui ficou
  "nome da genitora", como no enunciado original. Se o professor preferir "mãe", troque nos
  arquivos `PessoaValidator.php`, `validador.js` e nos testes.
- **Validação duplicada (navegador e API):** é proposital, mas as duas precisam ficar iguais.
  Os testes dos dois lados usam as mesmas mensagens exatas para evitar divergência.
- **Detecção do CPF duplicado pelo texto do erro:** `ErrorHandler` reconhece o conflito de CPF
  procurando `cpf` e `duplicate` na mensagem do banco. Funciona porque o índice se chama
  `uq_pessoas_cpf`. Se renomear esse índice sem a palavra `cpf`, o erro vira um 409 genérico.
  O teste `grupos/banco.php` usa a mensagem real do MySQL e avisaria.
- **Segredos no `docker-compose.yml`:** as senhas (`cadastro123`, `root123`) são de **estudo**.
  Em um sistema real use um arquivo `.env` fora do Git.

## O que NÃO pude verificar

- **Docker:** o ambiente em que trabalhei não tem Docker, então os `Dockerfile` e o
  `docker-compose.yml` não foram executados por mim. A lógica (PHP, SQL, API, interface) foi toda
  testada contra um MariaDB real. No seu computador, rode `docker compose up --build` e me diga se algo falhar.
- **Navegador real:** testei a interface rodando o `app.js` verdadeiro num DOM simulado (jsdom),
  falando com a API real. Não pude abrir Chrome. Vale uma olhada visual rápida no layout.

> Se você já tinha anotado erros próprios do código, acrescente-os aqui seguindo o mesmo formato
> (onde, o que acontecia, correção).
