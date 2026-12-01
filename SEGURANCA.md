# Segurança — SysGuard

Este documento mapeia os requisitos de segurança **RS01–RS10** para as implementações do SysGuard, com referência aos arquivos e aos testes que comprovam cada controle.

---

## Resumo

| Requisito | Tema | Controle principal | Teste |
|-----------|------|--------------------|-------|
| RS01 | Senhas | Hash bcrypt + validação de força | 03 |
| RS02 | Autenticação | Login genérico + throttling | 02, 13 |
| RS03 | Permissões | Guards `auth`/`admin` + checagem por registro | 01, 06, 07, 18 |
| RS04 | SQL Injection | PDO com prepared statements reais | 08 |
| RS05 | XSS | Escape de saída em todas as views | 09, 19 |
| RS06 | IDOR | Verificação de propriedade no controller | 04, 19 |
| RS07 | CSRF | Token em todo POST + `hash_equals` | 10, 16 |
| RS08 | Sessão | Regeneração, timeouts, cookie seguro | 12, 15, 17 |
| RS09 | Validação | Validação server-side de todos os campos | 05, 11, 17, 19 |
| RS10 | Escalonamento | Perfil nunca vem do cliente; mudança só por admin | 05, 20 |

---

## RS01 — Armazenamento seguro de senhas

**Risco:** senhas em texto puro ou com hash fraco permitem vazamento e reuso de credenciais.

**Controle implementado:**
- Senhas criadas com `password_hash($senha, PASSWORD_DEFAULT)` (bcrypt).
- Verificação com `password_verify`.
- Rehash automático quando `password_needs_rehash` indica algoritmo/custo desatualizado.
- Limite de 72 bytes (limite do bcrypt) e regra de complexidade (letra + número, mínimo 8).
- Hash descartável (`dummy_password_hash`) para equalizar o tempo de resposta quando o e-mail não existe.

**Arquivos:**
- `app/Controllers/AuthController.php` — cadastro, login, rehash.
- `app/config.php` — `password_min_length`, `password_max_bytes`, `dummy_password_hash`.
- `database/seed.php` — hash no seed.

**Evidência:** todas as senhas no banco começam com `$2y$` (ou `$argon2`), com tamanho ≥ 55, e `password_verify` valida as senhas de seed (teste 03).

---

## RS02 — Autenticação resistente a força bruta e enumeração

**Risco:** ataques de força bruta e mensagens que revelam se um e-mail existe.

**Controle implementado:**
- Mensagem **genérica** `E-mail ou senha inválidos.` para qualquer falha.
- Throttling por `(e-mail, IP)` — `LOGIN_MAX_ATTEMPTS` (padrão 5) em `LOGIN_WINDOW_MINUTES` (padrão 15).
- Limite adicional por IP (5× o limite por conta) para dificultar bloqueio trivial de várias contas.
- Janela de tempo calculada com `NOW()` do banco, evitando divergência de fuso.
- Limpeza de tentativas antigas (> 1 dia) a cada registro.
- Sucesso limpa as tentativas do par e-mail+IP.

**Arquivos:**
- `app/Controllers/AuthController.php`
- `app/Repositories/LoginAttemptRepository.php`

**Evidência:** após 5 falhas, a 6ª tentativa exibe “Muitas tentativas de login…” (teste 13).

---

## RS03 — Controle de permissões por perfil

**Risco:** acesso indevido a áreas administrativas ou a dados de terceiros.

**Controle implementado:**
- Middleware no roteador: `auth` (exige login), `guest` (só visitante), `admin` (exige administrador).
- Rotas administrativas protegidas por `admin`: `/admin`, `/admin/users`, ativação/perfil de usuários e `POST /tickets/{id}/atendimento`.
- Segunda barreira no controller `TicketController::adminUpdate()` com `Auth::isAdmin()` e em `UserController::requireAdmin()`.
- Escopo de dados no repositório: funcionário filtra por `user_id`; administrador consulta todos.
- Contas com `active = 0` são rejeitadas no login e têm a sessão destruída na próxima requisição.

**Arquivos:**
- `app/Router.php` — `runMiddleware`.
- `app/Auth.php` — `requireAuth`, `requireGuest`, `requireAdmin` e validação de `active`.
- `app/routes.php`
- `app/Controllers/TicketController.php`
- `app/Controllers/UserController.php`
- `app/Repositories/TicketRepository.php`
- `app/Repositories/UserRepository.php`

**Evidência:** funcionário recebe 403 em `/admin` e em `/admin/users`, e mantém acesso à própria lista (testes 06, 07 e 18).

---

## RS04 — Prevenção de SQL Injection

**Risco:** injeção de SQL em login, busca e filtros.

**Controle implementado:**
- Todas as consultas usam **PDO prepared statements** com parâmetros nomeados.
- `PDO::ATTR_EMULATE_PREPARES => false` — prepared statements reais no servidor.
- Valores de `LIMIT`/`OFFSET` são convertidos para inteiro e vinculados com `PDO::PARAM_INT`.
- Filtros validados contra listas fechadas (`Ticket::STATUSES`, `PRIORITIES`, `CATEGORIES`).
- Nome do banco validado por regex `^[A-Za-z0-9_]+$`.
- O intervalo de tempo do throttling é um inteiro normalizado (`max(1, …)`), nunca entrada crua.

**Arquivos:**
- `app/Database.php`
- `app/Repositories/UserRepository.php`
- `app/Repositories/TicketRepository.php`
- `app/Repositories/LoginAttemptRepository.php`
- `app/Repositories/AuditRepository.php`

**Evidência:** payload `' OR '1'='1' --` não autentica nem retorna dados de terceiros (teste 08).

---

## RS05 — Prevenção de XSS

**Risco:** execução de scripts injetados em título, descrição, resposta ou comentário.

**Controle implementado:**
- Função `e()` central (`htmlspecialchars` com `ENT_QUOTES | ENT_SUBSTITUTE`, UTF-8).
- **Toda** saída dinâmica nas views é escapada.
- Descrições, respostas e comentários usam `nl2br(e(...))` — preserva quebras de linha sem interpretar HTML.
- CSP restritiva (`default-src 'self'; script-src 'self'`) sem `unsafe-inline`.
- JavaScript externo (`assets/js/app.js`), sem scripts inline.

**Arquivos:**
- `app/helpers.php` — `e()`.
- `app/Views/**` — todas as saídas.
- `app/Support/Security.php` — CSP.

**Evidência:** `<script>alert(1)</script>` e `<img onerror>` aparecem escapados (`&lt;script&gt;…`), sem execução (testes 09 e 19).

---

## RS06 — Prevenção de IDOR

**Risco:** acessar/editar/excluir chamados de outros usuários alterando o `id` na URL.

**Controle implementado:**
- `authorizeView`: funcionário só vê chamado com `user_id` igual ao seu; administrador vê todos.
- `authorizeEdit`: exige propriedade **e** status `pendente`.
- `authorizeDelete`: administrador pode qualquer um; funcionário exige propriedade **e** `pendente`.
- `addComment`: administrador comenta qualquer chamado; funcionário só o próprio; terceiros recebem 403.
- As queries de escrita também repetem a condição (`WHERE id = :id AND user_id = :user_id AND status = 'pendente'`), como defesa em profundidade.
- IDs de rota são convertidos para inteiro no roteador.

**Arquivos:**
- `app/Controllers/TicketController.php`
- `app/Repositories/TicketRepository.php`
- `app/Repositories/CommentRepository.php`
- `app/Router.php`

**Evidência:** Carlos recebe 403 ao acessar/editar chamado de Mariana e Mariana não consegue comentar no chamado de Carlos (testes 04 e 19).

---

## RS07 — Proteção contra CSRF

**Risco:** requisições forjadas em nome de um usuário autenticado.

**Controle implementado:**
- Token aleatório de 64 hex (`random_bytes(32)`) por sessão.
- Validação **global** para todo `POST` no roteador, antes do controller.
- Comparação com `hash_equals` (tempo constante).
- Token rotacionado após login e após cadastro.
- Campo `csrf_field()` presente em todos os formulários.
- Falha de validação retorna **419** e não executa a ação.

**Arquivos:**
- `app/Csrf.php`
- `app/Router.php`
- `app/helpers.php` — `csrf_field()`.
- `app/Views/**` — formulários.

**Evidência:** POST sem token retorna 419 e não cria chamado — inclusive anônimo (testes 10 e 16).

---

## RS08 — Segurança de sessão

**Risco:** fixação/sequestro de sessão e sessões eternas.

**Controle implementado:**
- `session.use_strict_mode=1`, `use_only_cookies=1`.
- Cookie `HttpOnly`, `SameSite=Lax`, `Secure` quando HTTPS.
- `session_regenerate_id(true)` no login (previne fixação).
- Timeout **ocioso** (padrão 30 min) e **absoluto** (padrão 8 h).
- Logout destrutivo: limpa `$_SESSION`, expira o cookie e chama `session_destroy`.
- `sid_length=48` e `sid_bits_per_character=6`.
- `Cache-Control: no-store` para páginas autenticadas.

**Arquivos:**
- `app/Support/Security.php` — `bootSession`, `destroySession`.
- `app/Auth.php` — `login`, `logout`.

**Evidência:** o ID de sessão muda entre o formulário e o login; após logout, áreas privadas redirecionam ao login (testes 12 e 15).

---

## RS09 — Validação de entrada server-side

**Risco:** dados inválidos, tipos inesperados e campos fora de faixa.

**Controle implementado:**
- Cadastro: nome 3–100, e-mail válido ≤ 190, senha 8–72 bytes com letra+número, confirmação.
- Login: e-mail ≤ 190, senha ≤ 1024 (com hash dummy quando não existe).
- Chamado: título 5–120, descrição 10–5.000, categoria/prioridade em listas fechadas.
- Atendimento: status em `STATUSES`, transição válida, resposta ≤ 5.000.
- Comentário: corpo obrigatório e ≤ 2.000 caracteres.
- Gestão de usuários: ID inteiro, perfil restrito a `funcionario`/`administrador`; auto-bloqueio e autorrebaixamento proibidos.
- IDs sempre convertidos para inteiro.
- Erros retornam o formulário com mensagens por campo (sem perder os dados válidos).
- Regras equivalentes reforçadas no banco por `CHECK` e `ENUM`.

**Arquivos:**
- `app/Controllers/AuthController.php`
- `app/Controllers/TicketController.php`
- `app/Controllers/UserController.php`
- `app/Models/Ticket.php`
- `database/schema.sql`

**Evidência:** edição de chamado não pendente retorna 403; conta inativa não autentica; comentário inválido/de terceiro é rejeitado (testes 11, 17 e 19).

---

## RS10 — Prevenção de escalonamento de privilégios

**Risco:** usuário comum se tornar administrador via cadastro ou parâmetros manipulados.

**Controle implementado:**
- O cadastro público **não lê** nenhum campo de perfil/role.
- `UserRepository::createEmployee` grava `perfil = 'funcionario'` fixo no SQL.
- Administrador é criado inicialmente por `database/seed.php`, fora da aplicação web.
- A promoção/rebaixamento posterior exige sessão de administrador, rota com middleware `admin`, verificação no controller e registro em auditoria.
- O sistema impede alterar o próprio perfil, desativar a própria conta e remover o último administrador ativo.
- Guards verificam o perfil **do banco** a cada requisição (não confiam em dados do cliente).

**Arquivos:**
- `app/Controllers/AuthController.php` — `register`.
- `app/Controllers/UserController.php` — `toggleRole`, `toggleActive`.
- `app/Repositories/UserRepository.php` — `createEmployee`, `setRole`, `setActive`.
- `database/seed.php`

**Evidência:** cadastro com `perfil=administrador` e `role=administrador` resulta em `funcionario`; administrador não consegue se rebaixar nem desativar a própria conta (testes 05 e 20).

---

## Controles adicionais

| Controle | Implementação |
|----------|---------------|
| Cabeçalhos de segurança | `Security::sendHeaders()`: CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cache-Control: no-store`, HSTS em HTTPS |
| Anti-clickjacking | `X-Frame-Options: DENY` + `frame-ancestors 'none'` |
| Exposição de arquivos | `.htaccess` bloqueia `.env`, `.git`, arquivos ocultos e pastas internas |
| Auditoria | `audit_logs` registra login, falha, bloqueio, logout, cadastro, operações de chamado, comentários e alterações de conta |
| Contas desativadas | Login recusado com mensagem genérica; sessão existente é destruída em `Auth::user()` |
| Continuidade administrativa | Não é possível desativar/rebaixar a própria conta nem remover o último administrador ativo |
| Comentários | Tabela própria com FK para chamado/usuário, autorização no controller e escape de saída |
| Erros seguros | `APP_DEBUG=false`; detalhes vão para `error_log`, usuário vê mensagem genérica |
| Sessão/CSRF em erros | `HttpException` renderiza 403/404/405/419 de forma controlada |

---

## Boas práticas operacionais recomendadas

1. Usar HTTPS em produção (ativa `Secure` e HSTS automaticamente).
2. Trocar as senhas de seed e nunca versionar o `.env`.
3. Apontar o document root para `public/` e manter `app/`, `database/`, `scripts/` e `tests/` fora da web.
4. Realizar backup do banco e revisar periodicamente `audit_logs`.
5. Manter PHP e o banco atualizados.
