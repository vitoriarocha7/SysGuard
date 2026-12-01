# Validação — SysGuard

Registro das **15 perguntas de validação** usadas para conferir o escopo, as decisões e as suposições do projeto. Cada resposta aponta para a implementação e para a evidência correspondente.

> Este documento complementa [`PLANEJAMENTO.md`](PLANEJAMENTO.md), [`SEGURANCA.md`](SEGURANCA.md) e [`TESTES.md`](TESTES.md).

---

## 1. Qual problema o SysGuard resolve e qual é o seu escopo?

**Resposta:** centralizar a abertura e o atendimento de chamados de TI em uma aplicação Full Stack segura. O escopo inclui autenticação, autorização por perfil, CRUD de chamados com escopo de propriedade, painel de indicadores, auditoria, gestão de usuários e histórico de comentários.

**Evidência:** `README.md` (visão geral e funcionalidades), `PLANEJAMENTO.md` (RF01–RF14).

---

## 2. Quais perfis existem e como cada um é criado?

**Resposta:** `funcionario` e `administrador`. O cadastro público cria **sempre** funcionário. O administrador inicial é criado pelo `database/seed.php`; depois, um administrador autenticado pode promover outros usuários pela tela de gestão.

**Evidência:** `app/Controllers/AuthController.php` (`register`), `app/Repositories/UserRepository.php` (`createEmployee`), `database/seed.php`, `app/Controllers/UserController.php` (`toggleRole`).

---

## 3. O cadastro público permite autopromoção a administrador?

**Resposta:** não. Nenhum campo de perfil/role é lido no cadastro. Mesmo enviando `perfil=administrador` ou `role=administrador`, a conta é criada como `funcionario`.

**Evidência:** teste **05** em `tests/run.php`; SQL fixo em `UserRepository::createEmployee`.

---

## 4. Como as senhas são armazenadas e verificadas?

**Resposta:** com `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) e `password_verify`. Há rehash automático, limite de 72 bytes, exigência de letra + número e mínimo de 8 caracteres. Nenhuma senha é gravada em texto puro.

**Evidência:** `app/Controllers/AuthController.php`, `app/config.php`, teste **03**.

---

## 5. Como a sessão é protegida?

**Resposta:** cookie `HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS, modo estrito, regeneração do ID no login, timeout ocioso (30 min) e absoluto (8 h), logout destrutivo e `Cache-Control: no-store`. Conta desativada tem a sessão destruída na requisição seguinte.

**Evidência:** `app/Support/Security.php`, `app/Auth.php`, testes **12**, **15** e **17**.

---

## 6. Como as permissões são verificadas?

**Resposta:** em duas camadas: middleware de rota (`auth`, `guest`, `admin`) e verificação no controller/repositório. Funcionário só acessa os próprios chamados; administrador acessa todos e as rotas `/admin` e `/admin/users`. Toda escrita repete a condição de propriedade no SQL quando aplicável.

**Evidência:** `app/Router.php`, `app/routes.php`, `app/Controllers/TicketController.php`, `app/Controllers/UserController.php`, testes **01**, **06**, **07** e **18**.

---

## 7. Como o sistema previne SQL Injection?

**Resposta:** todas as consultas usam PDO com prepared statements e `ATTR_EMULATE_PREPARES=false`. `LIMIT`/`OFFSET` são inteiros vinculados; filtros são validados contra listas fechadas; o nome do banco é validado por regex.

**Evidência:** `app/Database.php`, `app/Repositories/*`, teste **08**.

---

## 8. Como o sistema previne XSS?

**Resposta:** toda saída dinâmica passa por `e()` (`htmlspecialchars` com `ENT_QUOTES | ENT_SUBSTITUTE`). Descrições, respostas e comentários usam `nl2br(e(...))`. A CSP não permite scripts inline.

**Evidência:** `app/helpers.php`, `app/Views/**`, `app/Support/Security.php`, testes **09** e **19**.

---

## 9. Como o sistema previne CSRF?

**Resposta:** token aleatório de 64 hex por sessão, validado globalmente em **todo** POST antes do controller, com `hash_equals`. O token é rotacionado após login/cadastro. Falha retorna HTTP 419.

**Evidência:** `app/Csrf.php`, `app/Router.php`, testes **10** e **16**.

---

## 10. Como o sistema previne IDOR?

**Resposta:** o controller compara o `user_id` do registro com o usuário autenticado em visualização, edição, exclusão e comentários. IDs de rota são convertidos para inteiro. Escritas de funcionário incluem `user_id` e `status = 'pendente'` no próprio SQL.

**Evidência:** `TicketController::authorizeView/authorizeEdit/authorizeDelete/addComment`, `TicketRepository`, testes **04**, **11** e **19**.

---

## 11. Como funciona o fluxo de status?

**Resposta:** o fluxo é estritamente `pendente → em_atendimento → resolvido`, sem salto ou retrocesso. Somente administrador altera o status. O status inicial é sempre `pendente`.

**Evidência:** `app/Models/Ticket.php`, `TicketController::adminUpdate`, `TicketRepository::updateByAdmin`, teste **14**.

---

## 12. Como os contadores do painel são calculados?

**Resposta:** diretamente no banco com `COUNT`/`SUM`, sem contagem no PHP. Funcionário consulta apenas os próprios chamados (`user_id`); administrador agrega todos.

**Evidência:** `TicketRepository::statusCounts`, `DashboardController`, `app/Views/dashboard/index.php` e `app/Views/admin/index.php`.

---

## 13. Como funcionam auditoria e throttling?

**Resposta:** `audit_logs` registra login, falha, bloqueio, logout, cadastro, operações de chamado, comentários e alterações de conta, com IP e user-agent. O throttling usa `login_attempts` por e-mail+IP e por IP, com janela configurável e relógio do banco.

**Evidência:** `app/Support/Audit.php`, `AuditRepository`, `LoginAttemptRepository`, teste **13**.

---

## 14. Quais extras foram implementados e quais regras os protegem?

**Resposta:**
- **Gestão de usuários:** listagem paginada, busca, ativação/bloqueio e promoção/rebaixamento. O administrador não pode desativar nem rebaixar a própria conta, e o sistema impede remover o último administrador ativo. Contas inativas não autenticam.
- **Histórico de comentários:** comentários em ordem cronológica, visíveis ao autor do chamado e à administração. Terceiros recebem 403. O corpo é validado (1–2.000 caracteres), escapado na saída e auditado.

**Evidência:** `UserController`, `CommentRepository`, `app/Views/admin/users.php`, `app/Views/tickets/show.php`, tabela `ticket_comments`, testes **17–20**.

---

## 15. Quais suposições foram adotadas diante de lacunas do enunciado?

**Resposta:**

| Tema | Suposição adotada |
|------|-------------------|
| RS01–RS10 | Interpretados como os controles clássicos de segurança web (senha, autenticação, permissões, SQLi, XSS, IDOR, CSRF, sessão, validação e escalonamento), mapeados em `SEGURANCA.md` |
| Tema visual | Fundo claro com azul-marinho estrutural e branco, conforme validado com o solicitante |
| Framework | PHP puro, sem Composer/npm, conforme o escopo |
| Administrador | Criado por seed; promoção posterior apenas por outro administrador |
| Credenciais | Contas e senhas fictícias de demonstração, documentadas no README; `.env` real não versionado |
| Testes | Suíte HTTP via cURL, sem PHPUnit, para manter zero dependências |
| Infraestrutura | Sem Docker, CI/CD ou VirtualHost de produção; instruções para o servidor embutido e Apache/XAMPP |
| Evidências visuais | Prints não incluídos no repositório; validação feita por HTTP, lint e navegador |

**Evidência:** `README.md`, `PLANEJAMENTO.md`, `SEGURANCA.md`, `TESTES.md` e `PROMPTS.md`.

---

## Checklist final

- [x] 12 itens obrigatórios cobertos pela suíte.
- [x] 20 testes automatizados aprovados.
- [x] 44 arquivos PHP sem erros de sintaxe.
- [x] `.env` fora do versionamento.
- [x] Documentação de segurança, testes, planejamento, validação e uso de IA.
