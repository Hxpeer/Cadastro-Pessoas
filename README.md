# Cadastro de Pessoas — CRUD didático (frontend + backend separados)

Projeto de estudo que implementa dois CRUDs completos (**C**reate, **R**ead, **U**pdate, **D**elete):

- **Pessoas** (`nome`, `cpf`, `rg`, `nome da genitora`, `data de nascimento`, `e-mail`, `telefone`);
- **Endereços** (segundo formulário): cada endereço pertence a uma pessoa (`CEP`, `logradouro`, `número`,
  `complemento`, `bairro`, `cidade`, `UF`). Ao excluir a pessoa, os endereços dela são excluídos junto.

> Os erros encontrados no código original estão em [`erros.readme.md`](erros.readme.md).
> Se você nunca usou GitHub, siga o [`GUIA-GITHUB.md`](GUIA-GITHUB.md).

O objetivo é **pedagógico**: mostrar, com o mínimo de ferramentas possível, como um frontend e um backend
separados se comunicam por HTTP/JSON, e como organizar o código em camadas.

**Sem frameworks.** Nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm.
Apenas Apache, PHP, MySQL, JavaScript, HTML, CSS e Docker. (O `frontend/package.json` existe só para
declarar `type: module` e o script `npm test`; não há dependências para instalar.)

---

## 1. Stack e portas

| Camada        | Tecnologia                                 | Endereço                 |
| ------------- | ------------------------------------------ | ------------------------ |
| Frontend      | Apache `httpd:2.4-alpine` + HTML/CSS/JS    | http://localhost:8080    |
| Backend (API) | Apache + PHP 8.3 (imagem `php:8.3-apache`) | http://localhost:8081    |
| Banco         | MySQL 8.4 via PDO (volume Docker `mysql-data`) | interno (container `mysql`) |

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → MySQL           │
                                                       └──────────────────────────┘
```

Os três containers (frontend, API, MySQL) são independentes: o frontend **não** executa PHP e a API **não** devolve HTML.
O único contrato entre eles é a API JSON documentada abaixo.

---

## 2. Como executar

Pré-requisitos: Docker e Docker Compose.

```bash
# na raiz do projeto
docker compose up --build
```

Na primeira vez o MySQL leva uns 30 segundos para iniciar. Aguarde o backend ficar `healthy` e acesse <http://localhost:8080>.

Para parar:

```bash
docker compose down          # mantém os dados (volume)
docker compose down -v       # apaga também os dados do MySQL
```

Para ver logs:

```bash
docker compose logs -f backend
docker compose logs -f mysql
docker compose logs -f frontend
```

---

## 3. Estrutura do projeto

```
.
├── docker-compose.yml          # serviços da aplicação + perfis de teste
├── backend/
│   ├── Dockerfile              # php:8.3-apache + mod_rewrite
│   ├── bin/init-db.php         # espera o MySQL e cria as tabelas na subida do container
│   ├── database/schema.sql     # DDL do MySQL (pessoas + enderecos)
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   ├── mysql-init/         # cria o banco de testes (1ª vez do volume)
│   │   └── entrypoint.sh       # inicializa o banco e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # runner: 182 casos (usa o MySQL de teste)
│   │   ├── rodar.php           # suíte HTTP contra o container: 88 casos
│   │   ├── contrato.php        # 18 promessas de PessoaRepository, rodadas 2×
│   │   ├── repositorioEmMemoria.php # dublê que prova o contrato sem SQL
│   │   ├── assertivas.php      # micro-runner (afirmar, afirmarIgual, capturar)
│   │   ├── http.php            # cliente HTTP mínimo (sem curl)
│   │   ├── apoioHttp.php       # pedido à API, CPF novo, pessoa descartável
│   │   ├── grupos/             # cpf, validação, rotas, serviço, endereços, erros, banco
│   │   └── casos/              # HTTP: crud, enderecos e protocolo (CORS, 405, JSON)
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root (monta as dependências)
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # fábrica de conexão PDO
│       ├── Domain/             # Pessoa, Endereco, Cpf, ValidationResult, validadores + interfaces
│       ├── Repository/         # interface + implementação PDO
│       ├── Service/            # regras de negócio (CPF único, pessoa existe etc.)
│       ├── Controller/         # tradução HTTP <-> serviço
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, Presenter
│       └── Exception/          # erros com semântica HTTP (sem JSON)
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # só metadados + script de teste (sem dependências)
│   ├── tests/                  # suíte do navegador, sem npm install
│   │   ├── rodar.js            # runner: 114 casos (cpf, validação, api, máscaras, endereço)
│   │   ├── assertivas.js       # micro-runner (afirmar, afirmarIgual, capturar)
│   │   └── grupos/             # cpf, validação, api, formulário, formatos, endereço
│   └── public/
│       ├── index.html
│       ├── css/style.css
│       └── js/
│           ├── config.js       # endereço da API
│           ├── api.js          # cliente HTTP (fetch injetável)
│           ├── cpf.js          # máscara e validação de CPF
│           ├── validador.js    # validação de pessoa no navegador
│           ├── validadorEndereco.js # validação de endereço no navegador
│           ├── telefone.js, cep.js, data.js # máscaras e formatos
│           ├── enderecos.js    # orquestração do 2º formulário
│           ├── ui.js           # fachada da apresentação
│           ├── ui/
│           │   ├── formulario.js  # campos, erros e eventos
│           │   ├── tabela.js      # listagem de pessoas, carregamento e ações
│           │   ├── enderecos.js   # formulário e tabela de endereços
│           │   └── mensagens.js   # feedback ao usuário
│           └── app.js          # orquestração dos eventos
└── scripts/smoke-test.sh       # teste de fumaça do CRUD com curl
```

**Por que essa divisão?** Cada arquivo tem uma responsabilidade (SRP):

- `Domain/Pessoa` não conhece HTTP nem SQL; `PessoaValidator` devolve um `ValidationResult` (dados + erros);
- `Controller` só converte HTTP em chamadas de serviço;
- `Service` aplica regras (validação, CPF único) e depende de `PessoaRepository` e `PessoaValidatorInterface`;
- `Repository` é uma interface; `PdoPessoaRepository` é a implementação MySQL.
  Trocar banco = criar outra implementação e mudar uma linha do `Bootstrap`.
- `Http/ErrorHandler` é o único lugar que transforma exceções em JSON de erro;
- `Http/PessoaPresenter` é o único lugar que define o formato de saída de uma pessoa.

---

## 4. API

Base: `http://localhost:8081`

O mesmo contrato que o livro documenta no capítulo 3 e implementa no capítulo 10. Lá os caminhos
ganham o prefixo `/api` porque o mesmo processo também serve o site em HTML; aqui a API é o sistema
inteiro, então as rotas ficam na raiz.

| Método   | Rota            | Descrição            | Sucesso |
| -------- | --------------- | -------------------- | ------- |
| `GET`    | `/health`       | Verificação de saúde | `200`   |
| `GET`    | `/pessoas`      | Lista pessoas        | `200`   |
| `GET`    | `/pessoas/{id}` | Busca uma pessoa     | `200`   |
| `POST`   | `/pessoas`      | Cadastra pessoa      | `201`   |
| `PUT`    | `/pessoas/{id}` | Atualiza pessoa      | `200`   |
| `DELETE` | `/pessoas/{id}` | Remove pessoa (e os endereços dela) | `204`   |
| `GET`    | `/enderecos`      | Lista endereços      | `200`   |
| `GET`    | `/enderecos/{id}` | Busca um endereço    | `200`   |
| `POST`   | `/enderecos`      | Cadastra endereço    | `201`   |
| `PUT`    | `/enderecos/{id}` | Atualiza endereço    | `200`   |
| `DELETE` | `/enderecos/{id}` | Remove endereço      | `204`   |

### Corpo de entrada (POST/PUT)

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva",
  "data_nascimento": "1990-05-17",
  "email": "maria@exemplo.com",
  "telefone": "(62) 99999-1234"
}
```

O CPF e o telefone podem ser enviados com ou sem máscara: a API guarda apenas os dígitos.
O `telefone` é opcional. O e-mail é guardado em minúsculas.

Corpo de um endereço (`POST /enderecos`):

```json
{
  "pessoa_id": 1,
  "cep": "74000-000",
  "logradouro": "Rua 7",
  "numero": "120",
  "complemento": "Apto 3",
  "bairro": "Centro",
  "cidade": "Goiânia",
  "uf": "GO"
}
```

### Resposta de sucesso

```json
{
  "data": {
    "id": 1,
    "nome": "Maria da Silva",
    "cpf": "52998224725",
    "rg": "12.345.678-9",
    "nome_genitora": "Ana da Silva",
    "data_nascimento": "1990-05-17",
    "email": "maria@exemplo.com",
    "telefone": "62999991234"
  }
}
```

A listagem inclui `meta.total`. O `POST` devolve também o cabeçalho `Location: /pessoas/{id}`.

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "cpf": "O CPF informado é inválido."
    }
  }
}
```

Os códigos são `validation_error`, `not_found`, `route_not_found`, `method_not_allowed`,
`invalid_json`, `unsupported_media_type`, `cpf_conflict` e `internal_error` — os mesmos do livro.

| Status | Quando acontece                                       |
| ------ | ----------------------------------------------------- |
| `400`  | JSON malformado ou que não é um objeto                |
| `404`  | Rota ou pessoa inexistente                            |
| `405`  | Método não permitido na rota (responde `Allow`)       |
| `409`  | CPF recusado pela restrição `UNIQUE` (corrida) ou outra violação de integridade |
| `415`  | Corpo enviado sem `Content-Type: application/json`    |
| `422`  | Validação de campos (inclusive CPF duplicado)         |
| `500`  | Erro inesperado (detalhes apenas no log do container) |

### Exemplos com curl

```bash
curl http://localhost:8081/pessoas

curl -X POST http://localhost:8081/pessoas \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva","data_nascimento":"1990-05-17","email":"maria@exemplo.com"}'

curl -X PUT http://localhost:8081/pessoas/1 \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria Santos","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva","data_nascimento":"1990-05-17","email":"maria@exemplo.com"}'

curl -X DELETE http://localhost:8081/pessoas/1
```

---

## 5. Regras de validação

| Campo           | Regra                                                                |
| --------------- | -------------------------------------------------------------------- |
| `nome`          | Obrigatório, 3–120 caracteres, letras/espaços/apóstrofo/ponto/hífen  |
| `cpf`           | Obrigatório, 11 dígitos, dígitos verificadores válidos e **único**    |
| `rg`            | Obrigatório, 4–20 caracteres (letras, números, `.`, `/`, `-`, espaço) |
| `nome_genitora` | Mesmas regras do `nome`                                              |
| `data_nascimento` | Obrigatória, `AAAA-MM-DD`, data real (não existe 31/02), não pode ser futura nem anterior a 1900 |
| `email`         | Obrigatório, até 120 caracteres, formato válido (guardado em minúsculas) |
| `telefone`      | **Opcional**. Com DDD: 10 dígitos (fixo) ou 11 (celular, começa com 9) |

Campos do **endereço**:

| Campo        | Regra                                                         |
| ------------ | ------------------------------------------------------------- |
| `pessoa_id`  | Obrigatório e a pessoa precisa existir                        |
| `cep`        | Obrigatório, 8 dígitos (aceita `74000-000`)                   |
| `logradouro` | Obrigatório, 3–120 caracteres                                 |
| `numero`     | Obrigatório, até 10 caracteres (`123`, `S/N`)                 |
| `complemento`| Opcional, até 60 caracteres                                   |
| `bairro`     | Obrigatório, 2–80 caracteres                                  |
| `cidade`     | Obrigatória, 2–80 caracteres, só letras                       |
| `uf`         | Obrigatória, sigla de estado válida (`GO`, `SP`...)           |

A validação existe **nos dois lados**, de propósito:

- no navegador (`js/validador.js` e `js/validadorEndereco.js`) para dar retorno rápido ao usuário;
- na API (`Domain/PessoaValidator.php` e `Domain/EnderecoValidator.php`), que são a **fonte da verdade**.

Nunca confie apenas na validação do frontend: qualquer pessoa pode chamar a API diretamente.

### CORS

Como o frontend (`:8080`) e a API (`:8081`) são origens diferentes, o navegador bloqueia as chamadas
`fetch` sem autorização. A classe `Http/Cors.php` responde com:

- `Access-Control-Allow-Origin` apenas para as origens listadas em `CORS_ALLOWED_ORIGINS`
  (padrão: `http://localhost:8080` e `http://127.0.0.1:8080`);
- `Vary: Origin` em todas as respostas, inclusive quando a origem é negada;
- resposta `204` para o *preflight* `OPTIONS`.

A classe `Http/Cors.php` não chama `header()`: devolve um mapa de cabeçalhos que o
`Bootstrap` anexa à `Response` (`withHeaders`). Assim a decisão fica testável,
separada do efeito de escrita na saída.

Para permitir outra origem, altere a variável no `docker-compose.yml` e recrie o backend:

```yaml
environment:
  CORS_ALLOWED_ORIGINS: "http://localhost:8080,http://localhost:3000"
```

O CORS é uma regra **do navegador**. `curl` e Postman ignoram esse bloqueio.

---

## 6. Banco de dados

O banco é o **MySQL 8.4**, num container próprio (`mysql`) com os dados no volume Docker `mysql-data`.
O acesso é feito exclusivamente com **PDO e prepared statements** (proteção contra SQL injection).
O `bin/init-db.php` espera o MySQL aceitar conexões (até ~60 s) e cria as tabelas, se ainda não existirem.

| Item     | Valor                                                              |
| -------- | ------------------------------------------------------------------ |
| Banco    | `cadastro` (e `cadastro_teste`, usado só pelos testes)             |
| Usuário  | `cadastro`                                                         |
| Senha    | `cadastro123` (**só para estudo**; troque em qualquer uso real)     |
| Root     | `root123`                                                          |

Tabelas (veja `backend/database/schema.sql`):

```sql
CREATE TABLE pessoas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cpf CHAR(11) NOT NULL UNIQUE,
    rg VARCHAR(20) NOT NULL,
    nome_genitora VARCHAR(120) NOT NULL,
    data_nascimento DATE NOT NULL,
    email VARCHAR(120) NOT NULL,
    telefone VARCHAR(11) NOT NULL DEFAULT '',
    ...
);

CREATE TABLE enderecos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pessoa_id INT UNSIGNED NOT NULL,   -- FOREIGN KEY ... ON DELETE CASCADE
    cep CHAR(8), logradouro, numero, complemento, bairro, cidade, uf CHAR(2),
    ...
);
```

Para olhar os dados direto no MySQL:

```bash
docker compose exec mysql mysql -ucadastro -pcadastro123 cadastro -e "SELECT * FROM pessoas;"
```

**Atenção:** trocar SQLite por MySQL exigiu mudar SQL e uma configuração do PDO
(`MYSQL_ATTR_FOUND_ROWS`). Os detalhes estão em [`erros.readme.md`](erros.readme.md).

---

## 7. Testando

### 7.1 Suítes automatizadas (sem PHPUnit)

```bash
docker compose --profile testes run --rm unidade           # 182 casos (usa o banco cadastro_teste)
docker compose --profile testes run --rm testes            # 88 casos, contra o container no ar
docker compose --profile testes run --rm frontend-testes   # 114 casos do navegador, sem instalar nada
```

Ou direto na máquina, se houver `php` e `node`:

```bash
# precisa de um MySQL acessível (DB_HOST, DB_USER, DB_PASSWORD); sem ele, os grupos de banco são pulados
php backend/tests/unidade.php                      # unidade + contrato
APP_URL=http://localhost:8081 php backend/tests/rodar.php
cd frontend && node tests/rodar.js                 # ou: bun tests/rodar.js
```

| Grupo | Casos | O que prova |
| ----- | ----: | ----------- |
| `cpf` | 11 | máscara, dígitos verificadores, sequências repetidas, entradas inválidas |
| `validação` | 18 | aceita e normaliza; uma mensagem por campo, com o texto exato |
| `resultado` | 5 | `ValidationResult` é imutável e preserva o primeiro erro do campo |
| `rotas` | 7 | `{id:int}` só casa com número, tipo desconhecido falha cedo, fábrica adia o controller |
| `serviço` | 19 | CPF único, 404 antes de validar, atualizar sem trocar o próprio CPF |
| `erros` | 15 | 422/405/404/400/409/500, `fields`, `Allow`, `UNIQUE` de CPF e 23000 que não é CPF |
| `endereço` | 34 | validação do formulário e regras do serviço (a pessoa precisa existir) |
| `contrato` | 18 × 2 | as **mesmas** promessas passam no `PdoPessoaRepository` (MySQL) e no dublê em memória |
| `banco` | 12 | só o MySQL real prova: UNIQUE, chave estrangeira, cascata, `FOUND_ROWS` |

A suíte HTTP (`rodar.php`) cobre 16 testes: health, listagem, criação (201 + `Location`),
422 por campo, CPF repetido, busca, atualização, exclusão (204 e 404 depois), rota inexistente,
405 com `Allow`, JSON quebrado, `Content-Type` que não é JSON (415), `Content-Type` com caixa
diferente (`Application/JSON` é aceito), id não numérico (404 da rota, sem tocar no banco),
CORS (preflight, origem permitida e origem estranha) e `Content-Type`/`nosniff`. Cada teste cria
a própria pessoa com um CPF válido e inédito e apaga no fim, então a suíte pode rodar num banco com dados.

O contrato é o motivo de existir o dublê: as duas implementações passam pelos mesmos 17 casos,
o que transforma "respeita a interface" em algo verificado, e não apenas afirmado.

A suíte do frontend importa os módulos ES reais (`cpf.js`, `validador.js`, `api.js`,
`ui/formulario.js`) no Node, sem DOM e sem rede: `fetch` é injetado e a máscara recebe um objeto
com `value`/`selectionStart`. Cobre CPF, validação campo a campo, o cliente HTTP (erro da API,
2xx sem JSON, 204, queda de rede) e a máscara preservando o cursor. A orquestração de `app.js`
e o DOM não são exercitados automaticamente — ficam no checklist manual abaixo.

### 7.2 Teste de fumaça

Com a stack no ar:

```bash
./scripts/smoke-test.sh
```

O script verifica: health check, frontend, preflight CORS, cadastro, CPF duplicado, CPF inválido,
listagem, busca, atualização, `404` ao atualizar/excluir id inexistente, `405` com `Allow`,
exclusão, `404` após exclusão e rota inexistente.

### 7.3 Checklist manual

1. cadastrar uma pessoa válida → aparece na tabela;
2. tentar CPF repetido → mensagem no campo CPF;
3. editar → formulário entra em modo edição e salva com `PUT`;
4. excluir → confirmação e remoção da tabela;
5. recarregar a página → dados continuam lá (persistidos no volume);
6. clicar duas vezes em "Cadastrar" → botão desabilita e só um `POST` sai na aba Network;
7. corrigir um dígito no meio do CPF → o cursor fica onde estava, não pula para o fim;
8. cadastrar um endereço para a pessoa → aparece na segunda tabela;
9. excluir a pessoa → os endereços dela somem junto.

---

## 8. Decisões didáticas

- **Autoload próprio** em vez de Composer: mostra o que o `spl_autoload_register` faz.
- **`public/index.php` como único ponto de entrada**: `src/` e `database/` não são acessíveis pela web
  (teste: `http://localhost:8081/src/Domain/Pessoa.php` devolve `404`).
- **ES Modules nativos** (`<script type="module">`): separação de arquivos sem bundler.
- **`textContent` em vez de `innerHTML`** ao montar a tabela: evita XSS.
- **Camadas explícitas** (Controller → Service → Repository): cada uma pode ser lida isoladamente.
- **Erros padronizados em JSON** com erros por campo, permitindo que o frontend destaque o input certo.
- **Sem container de injeção**: o `Bootstrap` monta o grafo de dependências à mão
  (~15 linhas) — mais fácil de ler do que uma biblioteca de DI em um projeto deste tamanho.
- **Rota com tipo** (`/pessoas/{id:int}`): `GET /pessoas/abc` responde `404` no roteador, sem abrir
  conexão nem consultar o banco. Tipo desconhecido (`{id:uuid}`) falha na inicialização, não em produção.
- **`Content-Type` sem caixa**: `Request::exigirJson()` usa `stripos`, então `Application/JSON`
  com `charset` funciona como o RFC 9110 manda (o valor do cabeçalho é *case-insensitive*).
- **CPF duplicado convive com os outros erros**: se o `cpf` é válido mas já existe, o `422` traz
  `fields.cpf` junto com os demais campos inválidos — o usuário corrige tudo de uma vez.
- **`23000` interpretado com cuidado**: `ErrorHandler` só culpa o CPF quando a mensagem do driver
  cita `cpf` **e** `unique`/`duplicate`; qualquer outra violação de integridade vira
  `409 integrity_conflict`, então um `NOT NULL` nunca aparece como "CPF já cadastrado".
- **Exceções de domínio sem HTTP**: `NotFoundException`/`ValidationException` estendem
  `RuntimeException`; só `HttpException` carrega status. O `ErrorHandler` é o único tradutor.
- **PDO preguiçoso**: `Bootstrap` passa uma fábrica de controller para o `Router`, então `/health`
  e rotas inexistentes respondem sem tocar no banco (rota errada não derruba a API se o banco cair).
- **No navegador**: trava de envio (clique duplo dispara um `POST` só), `2xx` sem JSON vira
  `ApiError` em vez de `null`, e a máscara de CPF preserva o cursor ao editar no meio do número.

### Aderência ao SOLID

| Princípio | Onde aparece                                              |
| --------- | --------------------------------------------------------- |
| **SRP**   | `Controller` (HTTP ↔ serviço), `Service` (regras), `Repository` (SQL), `Http/ErrorHandler` (exceções → JSON), `Http/PessoaPresenter` (entidade → contrato), `Routes` (tabela de rotas); no frontend, `ui/formulario.js`, `ui/tabela.js` e `ui/mensagens.js` |
| **OCP**   | `Router::map()` aceita qualquer verbo (novo verbo não exige editar o roteador); hierarquia de `Exception` extensível; `PessoaRepository` aceita novas implementações |
| **LSP**   | `PessoaRepository` tem duas implementações — `PdoPessoaRepository` e o dublê `PessoaRepositoryEmMemoria` — que passam no mesmo `tests/contrato.php` (17 casos cada, incluindo ordenação e CPF único); `MethodNotAllowedException` só acrescenta dados ao contrato de `HttpException` |
| **ISP**   | `PessoaValidatorInterface` expõe só `validar()`; `PessoaRepository` expõe só as operações usadas pelo serviço — o dublê de teste implementa a interface inteira em ~80 linhas, sem stub vazio |
| **DIP**   | `Service` depende de `PessoaValidatorInterface` + `PessoaRepository`; `Cors` apenas **devolve** cabeçalhos (quem escreve é o `ResponseEmitter`); no frontend, `criarPessoasApi({ baseUrl, fetchImpl })` permite injetar o `fetch` |

- **MySQL com chave estrangeira**: `enderecos.pessoa_id` aponta para `pessoas.id` com `ON DELETE CASCADE`;
  o banco garante que não existe endereço órfão, e o serviço dá uma mensagem amigável antes.
- **`MYSQL_ATTR_FOUND_ROWS`**: sem ele, salvar sem mudar nada responderia 404 (ver `erros.readme.md`).

O `Bootstrap` é o **composition root**: único lugar que instancia implementações concretas.
`Config` é um adaptador de variáveis de ambiente (`DB_*`) usado apenas por ele e pelo script
`bin/init-db.php` — por isso é estático e não recebe interface.

Uma divergência conhecida em relação ao livro: o `ErrorHandler` monta o payload por `instanceof`
(`ValidationException` acrescenta `fields`, `MethodNotAllowedException` acrescenta `Allow`), então
um **novo** formato de erro exige editar o handler. No livro (cap. 10), `ErroHttp` já carrega
`campos` na classe base e `traduzir()` pergunta uma única vez. O comportamento atual está fixado
em `backend/tests/grupos/erros.php` — se o handler mudar, o teste avisa.

---

## 9. Limitações (importante)

- Projeto **didático**: não há autenticação, autorização, HTTPS, rate limit nem paginação.
- As senhas do `docker-compose.yml` são de estudo; em uso real, use um `.env` fora do Git.
- CPF/RG são dados pessoais; use apenas dados fictícios (LGPD).
- `display_errors` está desligado no container; detalhes vão para `docker compose logs backend`.
- Não use em produção sem adicionar autenticação, HTTPS, backups e *hardening* do Apache/PHP.

---

## 10. Solução de problemas

| Sintoma                                 | Causa provável / solução                                     |
| --------------------------------------- | ------------------------------------------------------------ |
| `Não foi possível conectar ao servidor` | backend parado ou porta 8081 ocupada (`docker compose ps`)   |
| Erro de CORS no console                 | origem fora de `CORS_ALLOWED_ORIGINS`                        |
| Porta 8080/8081 em uso                  | altere o mapeamento no `docker-compose.yml` e `js/config.js` |
| Alterações não aparecem                 | rebuild: `docker compose up --build`                         |
| Backend reinicia / demora a subir       | o MySQL ainda está iniciando; veja `docker compose logs mysql` |
| Mudei o `schema.sql` e nada mudou       | o MySQL só cria o banco na 1ª vez: `docker compose down -v && docker compose up --build` |
| Quero começar com banco vazio           | `docker compose down -v && docker compose up --build`        |
