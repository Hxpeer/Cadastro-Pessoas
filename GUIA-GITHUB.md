# Guia: colocar este projeto no GitHub (para quem nunca usou)

Este guia leva você do zero até o projeto publicado no GitHub, no mesmo formato do repositório
de referência (<https://github.com/LukasLLC/Cadastro-Pessoas>). Não precisa saber programar para seguir.

> Os nomes de botões do site do GitHub mudam de vez em quando. Se algo estiver um pouco
> diferente na sua tela, procure o botão com nome parecido.

**Duas opções.** Escolha uma:

- **Opção A, pelo site (mais fácil):** arrasta e solta os arquivos. Não instala nada.
- **Opção B, pelo Git (recomendada):** é o jeito profissional e o que professores costumam esperar.
  Exige instalar o Git, mas são poucos comandos.

---

## Passo 0 — O que vai (e o que não vai) para o GitHub

A pasta final deve ficar assim (igual ao repositório de referência):

```
Cadastro-Pessoas/
├── .gitattributes
├── .gitignore
├── README.md
├── erros.readme.md
├── GUIA-GITHUB.md
├── docker-compose.yml
├── backend/
├── frontend/
└── scripts/
```

- **Não** envie a pasta `livro/` nem o `.zip` original. O repositório de referência também não tem.
- **Não** envie senhas reais. As senhas do `docker-compose.yml` (`cadastro123`, `root123`) são de
  estudo e podem ir. Se um dia usar senhas de verdade, use um arquivo `.env` (já está no `.gitignore`).

## Passo 1 — Criar a conta no GitHub

1. Entre em <https://github.com> e clique em **Sign up**.
2. Informe e-mail, senha e nome de usuário. Confirme o e-mail que eles enviarem.

## Passo 2 — Criar o repositório (a "pasta" online)

1. Logado, clique no **+** no canto superior direito e em **New repository**.
2. **Repository name:** `Cadastro-Pessoas`
3. **Description (opcional):** `CRUD de pessoas e endereços — PHP, MySQL, JavaScript e Docker`
4. Marque **Public** (ou Private, se o professor pedir para você compartilhar depois).
5. **Não marque** nenhuma das caixas "Add a README", ".gitignore" ou "license": já temos esses arquivos.
6. Clique em **Create repository**.

Você vai cair numa página quase vazia. Deixe ela aberta.

---

## Opção A — Enviar pelo site (sem instalar nada)

1. Extraia o projeto no seu computador (clique direito no `.zip` → **Extrair tudo**).
2. Na página do repositório, clique em **uploading an existing file**.
3. Abra a pasta do projeto, **selecione tudo que está dentro dela**
   (`backend`, `frontend`, `scripts`, `README.md`, `docker-compose.yml`, `.gitignore`,
   `.gitattributes`, `erros.readme.md`, `GUIA-GITHUB.md`) e arraste para a janela do navegador.
   - Arquivos que começam com ponto (`.gitignore`, `.gitattributes`) podem ficar escondidos no
     Windows. Se não aparecerem, na janela de pastas vá em **Exibir → Mostrar → Itens ocultos**.
4. Espere o envio terminar. Em **Commit changes**, escreva `Primeiro envio` e clique no botão verde **Commit changes**.
5. Atualize a página: você deve ver as pastas e o `README.md` aparecendo embaixo, formatado.

Pronto. Pule para o **Passo final: conferir**.

---

## Opção B — Enviar pelo Git (recomendada)

### B1. Instalar o Git

- **Windows:** baixe em <https://git-scm.com/download/win>, abra o instalador e vá clicando em **Next** (as opções padrão servem).
- **macOS:** abra o **Terminal** e digite `git --version`. Se pedir para instalar, aceite.
- **Linux (Ubuntu/Debian):** `sudo apt install git`

Para conferir, abra um terminal e digite:

```bash
git --version
```

Deve aparecer algo como `git version 2.x.x`.
No Windows, abra o **Git Bash** (instalado junto) ou o PowerShell.

### B2. Dizer ao Git quem é você (uma vez só)

Use o **mesmo e-mail** da sua conta do GitHub:

```bash
git config --global user.name "Seu Nome"
git config --global user.email "seuemail@exemplo.com"
```

### B3. Ir até a pasta do projeto

Extraia o `.zip` e entre na pasta. No terminal (troque pelo caminho real):

```bash
cd "C:/Users/SeuNome/Downloads/Cadastro-Pessoas"
```

Dica: no Windows, abra a pasta no Explorador, clique com o botão direito num espaço vazio e escolha **Git Bash Here**.

Confira que está no lugar certo. Este comando deve listar `backend`, `frontend`, `README.md`...:

```bash
ls
```

### B4. Criar o repositório local e fazer o primeiro commit

```bash
git init -b main
git add .
git commit -m "Cadastro de pessoas com MySQL, endereços e testes"
```

O que cada linha faz:

| Comando | Em português |
| ------- | ------------ |
| `git init -b main` | "Esta pasta agora é um repositório Git" (ramo principal chamado `main`) |
| `git add .` | "Separe todos os arquivos para o próximo registro" |
| `git commit -m "..."` | "Registre uma versão com esta mensagem" |

Para ver o que entrou (deve listar uns 90 arquivos, sem `livro/`):

```bash
git status
git log --oneline
```

### B5. Ligar ao GitHub e enviar

Na página do repositório (Passo 2), copie o endereço que termina em `.git`. Fica assim
(troque `SEU-USUARIO`):

```bash
git remote add origin https://github.com/SEU-USUARIO/Cadastro-Pessoas.git
git push -u origin main
```

- Na primeira vez, o Git abre uma janela do navegador para você **entrar no GitHub**. Faça login e autorize.
- **O GitHub não aceita mais a senha da conta no terminal.** Se pedir "password" e recusar,
  você precisa de um *token*: no site, **Settings → Developer settings → Personal access tokens →
  Tokens (classic) → Generate new token**, marque a permissão `repo`, copie o código gerado e use-o
  no lugar da senha.

Se aparecer algo como `Writing objects: 100%` e no fim `branch 'main' set up to track 'origin/main'`, deu certo.

### B6. Quando mudar algo depois

Sempre que editar arquivos e quiser atualizar o GitHub, são 3 comandos:

```bash
git add .
git commit -m "Descreva o que mudou"
git push
```

---

## Passo final: conferir

1. Abra `https://github.com/SEU-USUARIO/Cadastro-Pessoas` no navegador.
2. Confira se aparecem as pastas `backend`, `frontend`, `scripts` e os arquivos `README.md`,
   `erros.readme.md`, `docker-compose.yml`, `.gitignore`, `.gitattributes`.
3. Confirme que **não** existe pasta `livro/` nem arquivo `.zip`.
4. Abra o `README.md` no GitHub: ele deve aparecer formatado, com tabelas.
5. Mande o link do repositório ao professor.

## Testar se funciona do zero (recomendado antes de entregar)

Simule o que o professor vai fazer: baixar o projeto e rodar. Precisa do
[Docker Desktop](https://www.docker.com/products/docker-desktop/) instalado e **aberto**.

```bash
git clone https://github.com/SEU-USUARIO/Cadastro-Pessoas.git
cd Cadastro-Pessoas
docker compose up --build
```

Espere 1 a 2 minutos (na primeira vez o MySQL demora) e abra <http://localhost:8080>.
Cadastre uma pessoa e depois um endereço para ela.

Para rodar os testes automáticos (em outro terminal, com o sistema no ar):

```bash
docker compose --profile testes run --rm unidade
docker compose --profile testes run --rm testes
docker compose --profile testes run --rm frontend-testes
```

Para desligar: `docker compose down` (mantém os dados) ou `docker compose down -v` (apaga os dados).

## Problemas comuns

| O que aconteceu | O que fazer |
| --------------- | ----------- |
| `git: command not found` | O Git não está instalado, ou feche e abra o terminal depois de instalar |
| `fatal: not a git repository` | Você não está dentro da pasta do projeto (refaça o B3) |
| `Author identity unknown` | Faltou o B2 (`git config --global user.name` e `user.email`) |
| `remote origin already exists` | Já ligou antes. Use `git remote set-url origin https://github.com/SEU-USUARIO/Cadastro-Pessoas.git` |
| `Authentication failed` / `Permission denied` | Use o login pelo navegador ou um token (veja o B5) |
| `rejected ... fetch first` | Você marcou "Add a README" ao criar o repositório. Rode `git pull origin main --allow-unrelated-histories` e depois `git push` |
| O backend não sobe no Docker no Windows com `no such file or directory` | Fim de linha CRLF nos `.sh`. O `.gitattributes` já evita isso; se baixou o projeto como `.zip`, clone com `git clone` em vez disso |
| `port is already allocated` | As portas 8080/8081 estão em uso por outro programa; feche-o ou mude as portas no `docker-compose.yml` |
| Esqueci um arquivo | Coloque na pasta e rode `git add .`, `git commit -m "..."`, `git push` |
