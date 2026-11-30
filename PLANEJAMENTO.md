# Planejamento — SysGuard

Documento de planejamento do sistema **SysGuard (Sistema de Monitoramento e Proteção)**, descrevendo escopo, requisitos, modelagem, arquitetura, decisões técnicas e cronograma de execução.

---

## 1. Objetivo

Construir um sistema Full Stack de **chamados de TI** seguro, em PHP + MySQL, que permita:

- cadastro e autenticação de usuários;
- abertura e acompanhamento de chamados por funcionários;
- atendimento e administração de chamados por administradores;
- painel com indicadores;
- aplicação dos controles de segurança RS01–RS10.

---

## 2. Escopo funcional

### 2.1 Perfis

| Perfil | Como é criado | Permissões |
|--------|---------------|------------|
| `funcionario` | Cadastro público (sempre) | Abrir, listar, ver, editar e excluir **os próprios** chamados enquanto `pendente`; acompanhar status e resposta |
| `administrador` | Somente via `database/seed.php` | Ver **todos** os chamados, identificar autores, alterar status, responder e excluir qualquer chamado |

### 2.2 Regras de negócio

1. Todo chamado nasce com status `pendente`.
2. Apenas o administrador altera status, respeitando `pendente → em_atendimento → resolvido`.
3. Funcionário só edita/exclui chamados próprios e `pendente`.
4. Administrador pode excluir qualquer chamado, em qualquer status.
5. O autor de um chamado nunca é definido pelo cliente; vem do usuário autenticado.
6. O cadastro público não aceita definição de perfil.
7. Contadores do painel são calculados no banco e respeitam o escopo do perfil.

### 2.3 Requisitos funcionais (RF)

| Código | Descrição |
|--------|-----------|
| RF01 | Cadastrar usuário funcionário |
| RF02 | Autenticar usuário e iniciar sessão |
| RF03 | Encerrar sessão |
| RF04 | Abrir chamado |
| RF05 | Listar chamados com busca, filtros e paginação |
| RF06 | Visualizar detalhe do chamado |
| RF07 | Editar chamado próprio pendente |
| RF08 | Excluir chamado próprio pendente |
| RF09 | Administrador alterar status e responder chamado |
| RF10 | Administrador excluir qualquer chamado |
| RF11 | Exibir painel com contadores por status |
| RF12 | Registrar auditoria das ações sensíveis |

### 2.4 Requisitos não funcionais (RNF)

- PHP 8.1+, MySQL/MariaDB, PDO.
- Sem framework e sem dependências externas.
- Interface responsiva e acessível.
- Segurança conforme RS01–RS10.
- Código organizado em camadas (controllers, repositories, models, views, support).

---

## 3. Modelagem de dados

### 3.1 Entidades

**users**
- `id` (PK, BIGINT UNSIGNED)
- `nome` (VARCHAR 100)
- `email` (VARCHAR 190, UNIQUE)
- `password_hash` (VARCHAR 255)
- `perfil` (ENUM `funcionario`, `administrador`)
- `created_at` (TIMESTAMP)

**tickets**
- `id` (PK)
- `user_id` (FK → users.id, ON DELETE RESTRICT)
- `titulo` (VARCHAR 120)
- `descricao` (TEXT)
- `categoria` (ENUM `hardware`, `software`, `rede`, `outros`)
- `prioridade` (ENUM `baixa`, `media`, `alta`)
- `status` (ENUM `pendente`, `em_atendimento`, `resolvido`)
- `resposta` (TEXT, NULL)
- `created_at`, `updated_at`

**login_attempts**
- `id`, `email`, `ip`, `attempted_at`
- Índices para consulta por `(email, ip, attempted_at)` e `(ip, attempted_at)`.

**audit_logs**
- `id`, `user_id` (FK → users.id, ON DELETE SET NULL), `action`, `entity`, `entity_id`, `details`, `ip`, `user_agent`, `created_at`.

### 3.2 Relacionamentos

```
users (1) ──── (N) tickets
users (1) ──── (N) audit_logs   (SET NULL ao excluir usuário)
```

### 3.3 Restrições

- FKs com `ON UPDATE CASCADE` / `ON DELETE RESTRICT` (tickets) e `SET NULL` (audit).
- `CHECK` de tamanho mínimo para `nome`, `titulo` e `descricao`.
- `UNIQUE` em `users.email`.
- Índices para filtros por status, prioridade e data.

---

## 4. Arquitetura

Padrão **MVC simplificado + front controller**, sem framework:

```
Requisição → public/index.php
            → app/bootstrap.php (env, config, autoload, sessão, headers)
            → Router (rota + middleware + CSRF global em POST)
            → Controller
            → Repository (PDO prepared)
            → View + Layout
```

### 4.1 Camadas

| Camada | Responsabilidade |
|--------|------------------|
| `public/index.php` | Front controller; captura `HttpException` e renderiza erros |
| `Router` | Casa método+rota, aplica middleware (`auth`, `guest`, `admin`) e CSRF |
| `Auth` | Sessão, cache do usuário, guards de autorização |
| `Csrf` | Token por sessão, validação com `hash_equals`, rotação |
| Controllers | Validação de entrada, regras de negócio, autorização por registro |
| Repositories | Acesso a dados exclusivamente com prepared statements |
| Models | Constantes e regras puras (status, transições, rótulos) |
| Views | Saída escapada, layouts e partials |
| Support | `Env`, `Security`, `Audit`, `Flash`, `HttpException` |

### 4.2 Roteamento

Rotas declaradas em `app/routes.php` no formato `[método, caminho, handler, middleware]`, com parâmetros `{id}` convertidos para inteiro. POST passa obrigatoriamente por `Csrf::validateOrFail()` antes de qualquer controller.

---

## 5. Decisões técnicas

| Decisão | Justificativa |
|---------|---------------|
| PHP puro, sem framework | Requisito do enunciado; demonstra domínio dos fundamentos |
| Front controller + query string (`?r=`) | Funciona no servidor embutido e no Apache sem `mod_rewrite` |
| PDO com `EMULATE_PREPARES=false` | Prepared statements reais, proteção contra SQLi |
| Repositories separados | Isola SQL, facilita leitura e testes |
| Token CSRF global em POST | Cobertura uniforme, sem esquecer rotas novas |
| Sessão com timeouts ocioso e absoluto | Reduz janela de sequestro de sessão |
| Seed idempotente | Facilita reexecução e avaliação |
| `.env` ignorado no Git | Evita vazamento de credenciais |
| Testes via cURL em PHP | Sem dependências; valida o comportamento HTTP real |

---

## 6. Identidade visual

- Nome: **SysGuard**.
- Paleta: azul-marinho (`#0a2135` / `#0f3057`) + branco e azul claro de apoio (`#e9f0f8`) sobre fundo claro.
- Ícone: escudo com check, reforçando a proposta de monitoramento e proteção.
- Layout responsivo com breakpoints em 1080, 920, 680 e 430 px.
- Acessibilidade: `skip-link`, foco visível, `aria-*`, contraste e `prefers-reduced-motion`.

---

## 7. Cronograma de execução

| Etapa | Entregável |
|-------|------------|
| 1. Planejamento | Requisitos, modelagem e arquitetura (`PLANEJAMENTO.md`) |
| 2. Banco | `schema.sql`, `scripts/setup.php`, `database/seed.php` |
| 3. Núcleo | Bootstrap, config, Router, Auth, Csrf, Database, helpers, View |
| 4. Autenticação | Login, cadastro, logout, sessão e throttling |
| 5. Chamados | CRUD, escopo, filtros, paginação e fluxo de status |
| 6. Painéis | Dashboard do funcionário e painel administrativo |
| 7. Segurança | Guards, validações, headers, auditoria |
| 8. Interface | CSS/JS, identidade SysGuard, responsividade |
| 9. Testes | `tests/run.php` com 16 casos |
| 10. Documentação | README, Segurança, Testes, Prompts |
| 11. Versionamento | Commits Git incrementais |

---

## 8. Critérios de aceite

- [x] Cadastro público cria apenas funcionário.
- [x] Login/logout funcionam e a sessão é regenerada.
- [x] Funcionário não acessa chamado de terceiro (403).
- [x] Funcionário não acessa `/admin` (403).
- [x] Funcionário não altera status.
- [x] Transições de status são validadas.
- [x] SQLi e XSS são neutralizados.
- [x] POST sem CSRF é rejeitado (419).
- [x] Senhas armazenadas apenas como hash.
- [x] Painel com contadores no banco e escopo correto.
- [x] Suíte com 16 testes aprovados.
- [x] `.env` fora do versionamento.

---

## 9. Riscos e mitigações

| Risco | Mitigação |
|-------|-----------|
| Vazamento de credenciais | `.env` ignorado + `.env.example` sem segredos |
| IDOR em URLs de chamados | Verificação de propriedade no controller em toda ação |
| Escalonamento no cadastro | Perfil nunca lido da requisição |
| Força bruta | Throttling por e-mail+IP e por IP |
| Exposição de pastas internas | `.htaccess` + document root em `public/` |
| Divergência de fuso nos bloqueios | Uso de `NOW()` do banco nas janelas de tentativa |
