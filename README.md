# SysGuard — Sistema de Monitoramento e Proteção

Sistema Full Stack de **chamados de TI** com autenticação, autorização por perfil, CRUD com escopo de propriedade, painel de indicadores e trilha de auditoria. Desenvolvido em **PHP puro (sem framework) + MySQL/MariaDB**, com foco em segurança de aplicações web.

> Projeto acadêmico da atividade final Full Stack. O nome do produto é **SysGuard**.

---

## 1. Visão geral

O SysGuard centraliza a abertura e o atendimento de solicitações de suporte:

- **Funcionário** abre chamados, acompanha o status, edita e exclui os próprios chamados **apenas enquanto pendentes**.
- **Administrador** visualiza todos os chamados, identifica o autor, altera o status seguindo um fluxo obrigatório, registra respostas e pode excluir qualquer chamado.
- **Painel** mostra contadores calculados diretamente no banco, com escopo de acordo com o perfil (funcionário vê só os seus; administrador vê todos).
- **Auditoria** registra logins, falhas de autenticação, cadastros e operações sobre chamados.

O fluxo de status é estritamente sequencial:

```
Pendente ──▶ Em atendimento ──▶ Resolvido
```

Não há retrocesso nem salto de etapas. Somente administradores mudam o status.

---

## 2. Stack e requisitos

| Item | Versão/observação |
|------|-------------------|
| PHP | 8.1+ (testado em 8.2 do XAMPP) |
| Banco | MySQL 8 ou MariaDB 10.4+ |
| Extensões PHP | `pdo_mysql`, `mbstring`, `curl` (para os testes), `openssl` |
| Front-end | HTML5, CSS e JavaScript puros (sem build) |
| Dependências externas | Nenhuma (sem Composer/npm) |

---

## 3. Estrutura do projeto

```
ATIVIDADEFINAL_FULLSTACK/
├── app/
│   ├── bootstrap.php          # bootstrap, autoload, .env, sessão e headers
│   ├── config.php             # configuração central (lê variáveis do .env)
│   ├── routes.php             # tabela de rotas
│   ├── Router.php             # front controller router + middleware + CSRF global
│   ├── Auth.php               # sessão, perfis e guards (auth/guest/admin)
│   ├── Csrf.php               # geração, validação e rotação de token CSRF
│   ├── Database.php           # conexão PDO singleton (prepared, sem emulação)
│   ├── View.php               # renderização de views e layouts
│   ├── helpers.php            # helpers de escape, URL, flash e formatação
│   ├── Controllers/           # Auth, Dashboard, Ticket
│   ├── Models/Ticket.php      # regras de status/transição/categorias
│   ├── Repositories/          # User, Ticket, LoginAttempt, Audit
│   ├── Support/               # Env, Security, Audit, Flash, HttpException
│   └── Views/                 # layouts, partials e telas
├── database/
│   ├── schema.sql             # DDL (users, tickets, login_attempts, audit_logs)
│   └── seed.php               # admin + funcionários + chamados fictícios
├── public/
│   ├── index.php              # front controller (document root)
│   ├── .htaccess
│   └── assets/                # css/app.css e js/app.js
├── scripts/
│   └── setup.php              # cria o banco e aplica o schema
├── tests/
│   └── run.php                # suíte de segurança (16 testes via cURL)
├── .env.example               # modelo de configuração (versionado)
├── .env                       # configuração local (IGNORADO no Git)
├── .gitignore
├── .htaccess                  # proteção de diretórios internos
├── README.md
├── PLANEJAMENTO.md
├── SEGURANCA.md
├── TESTES.md
└── PROMPTS.md
```

> O **document root** da aplicação é a pasta `public/`. As pastas `app/`, `database/`, `scripts/` e `tests/` nunca devem ser expostas pelo servidor.

---

## 4. Configuração

1. Copie o modelo e preencha os valores locais:

   ```bash
   cp .env.example .env
   ```

2. Ajuste o `.env` conforme o seu ambiente:

   ```dotenv
   APP_ENV=development
   APP_DEBUG=false
   APP_TIMEZONE=America/Sao_Paulo

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=chamados_db
   DB_USER=root
   DB_PASSWORD=

   SESSION_NAME=chamados_session
   SESSION_IDLE_TIMEOUT=1800
   SESSION_ABSOLUTE_TIMEOUT=28800

   LOGIN_MAX_ATTEMPTS=5
   LOGIN_WINDOW_MINUTES=15

   ADMIN_NAME=Roberto Administrador
   ADMIN_EMAIL=roberto.admin@example.com
   ADMIN_PASSWORD=defina_uma_senha_forte
   DEMO_USER_PASSWORD=defina_outra_senha_forte
   ```

   - `ADMIN_PASSWORD` e `DEMO_USER_PASSWORD` são usadas **somente** pelo `database/seed.php`.
   - O `.env` está no `.gitignore` e **não deve ser versionado**.
   - As senhas de seed precisam ter ao menos 8 caracteres, com letra e número.

---

## 5. Instalação do banco

Com o MySQL/MariaDB em execução:

```bash
# 1) Cria o banco (se não existir) e aplica o schema
php scripts/setup.php

# 2) Popula usuários e chamados fictícios
php database/seed.php
```

O `setup.php` cria o banco `chamados_db` (nome configurável em `DB_NAME`) com `utf8mb4` e aplica `database/schema.sql`. O `seed.php` é **idempotente**: não duplica usuários nem chamados já existentes.

### Credenciais de demonstração

O seed cria as seguintes contas (as senhas vêm do seu `.env`, não são versionadas):

| Perfil | E-mail |
|--------|--------|
| Administrador | `roberto.admin@example.com` |
| Funcionário | `carlos@example.com` |
| Funcionária | `mariana@example.com` |

O administrador usa `ADMIN_PASSWORD`; os funcionários usam `DEMO_USER_PASSWORD`.

---

## 6. Execução

A partir da raiz do projeto:

```bash
php -S 127.0.0.1:8000 -t public
```

Acesse **http://127.0.0.1:8000/index.php?r=login**.

O roteamento por *query string* (`?r=rota`) funciona tanto no servidor embutido do PHP quanto no Apache/XAMPP, sem depender de `mod_rewrite`.

### Com Apache/XAMPP

Aponte o *VirtualHost* (ou o `DocumentRoot`) para a pasta `public/`. Os arquivos `.htaccess` já incluem:

- bloqueio de listagem de diretórios (`Options -Indexes`);
- bloqueio de arquivos ocultos (`.env`, `.git`, etc.);
- bloqueio das pastas internas (`app`, `database`, `scripts`, `tests`);
- cabeçalhos de segurança (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).

---

## 7. Funcionalidades

### Autenticação
- Login com e-mail e senha (hash `bcrypt` via `password_hash`).
- Cadastro público que **sempre** cria `funcionario` (nenhum campo de perfil é lido).
- Logout destrutivo, com invalidação total da sessão.
- Mensagens de erro genéricas para não revelar existência de e-mail.
- Rehash automático quando o algoritmo de hash é atualizado.

### Chamados
- Criação com título, descrição, categoria e prioridade validados no servidor.
- Listagem paginada com busca textual e filtros por status, prioridade e categoria.
- Detalhe com linha do tempo do fluxo e resposta do administrador.
- Edição/exclusão por funcionário restritas ao próprio chamado e ao status `pendente`.
- Administrador atualiza status (transições válidas) e resposta; pode excluir qualquer chamado.

### Painel
- Contadores por status calculados por `COUNT/SUM` no banco.
- Escopo por permissão: funcionário filtra por `user_id`; administrador agrega tudo.
- Últimas ações de auditoria no painel administrativo.

---

## 8. Segurança

Resumo (detalhes em [`SEGURANCA.md`](SEGURANCA.md)):

- **Senhas**: `password_hash`/`password_verify` (bcrypt), limite de 72 bytes, validação de força.
- **Sessão**: `HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS, modo estrito, regeneração no login, timeout ocioso e absoluto.
- **Autorização**: guards `auth`/`admin` no roteador + verificações de propriedade no controller (anti-IDOR).
- **SQL Injection**: 100% PDO com *prepared statements* e `ATTR_EMULATE_PREPARES=false`.
- **XSS**: toda saída passa por `e()` (`htmlspecialchars` com `ENT_QUOTES`).
- **CSRF**: token em **todo** POST, validado antes do controller, com `hash_equals` e rotação após login.
- **Escalonamento de privilégio**: cadastro ignora qualquer campo de perfil; admin só via seed.
- **Força bruta**: throttling por e-mail+IP e por IP, com janela configurável.
- **Cabeçalhos**: CSP, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cache-Control: no-store` e HSTS em HTTPS.
- **Auditoria**: registro de ações sensíveis em `audit_logs`.

---

## 9. Testes

A suíte automatizada cobre os itens obrigatórios de segurança e extras. Com o servidor rodando:

```bash
php tests/run.php
```

Resultado esperado (última execução):

```
Resultado: 16 aprovado(s), 0 reprovado(s), 16 total.
```

Detalhes dos casos em [`TESTES.md`](TESTES.md).

---

## 10. Documentação complementar

- [`PLANEJAMENTO.md`](PLANEJAMENTO.md) — requisitos, modelagem, decisões e cronograma.
- [`SEGURANCA.md`](SEGURANCA.md) — mapeamento RS01–RS10 e controles implementados.
- [`TESTES.md`](TESTES.md) — plano de testes e resultados.
- [`PROMPTS.md`](PROMPTS.md) — registro do uso de IA no desenvolvimento.

---

## 11. Observações de entrega

- Nenhuma credencial real é versionada; o `.env` é ignorado.
- O banco pode ser recriado do zero com `scripts/setup.php` + `database/seed.php`.
- O código não usa framework, Composer ou dependências externas.
