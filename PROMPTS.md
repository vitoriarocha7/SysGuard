# Prompts — Registro de uso de IA no desenvolvimento

Este documento registra como a Inteligência Artificial foi utilizada na construção do **SysGuard**, incluindo os prompts empregados, o que foi aceito/ajustado e as verificações humanas realizadas.

> Objetivo: dar transparência ao processo, demonstrar uso crítico da IA e documentar a autoria das decisões técnicas.

---

## 1. Diretrizes de uso

- A IA foi usada como **assistente de implementação**, não como substituta da análise.
- Todo código gerado foi **revisado**, testado com `php -l` e validado pela suíte de segurança.
- Credenciais reais nunca foram enviadas ou commitadas; o `.env` é local e ignorado.
- Decisões de arquitetura, modelagem e segurança foram conferidas contra os requisitos do enunciado.
- O resultado final foi verificado por testes automatizados (20 casos) e inspeção manual.

---

## 2. Ferramentas utilizadas

| Ferramenta | Uso |
|------------|-----|
| Assistente de IA (agente de código) | Geração e revisão de código, documentação e testes |
| PHP CLI | Lint (`php -l`) e execução de scripts |
| cURL via PHP | Suíte de testes HTTP |
| Navegador | Verificação visual e de assets |

---

## 3. Registro de prompts por etapa

### Etapa 1 — Entendimento e planejamento

> **Prompt:** “Leia o enunciado da atividade final Full Stack e produza um sistema de chamados em PHP + MySQL com autenticação, perfis funcionário e administrador, CRUD de chamados, painel e controles de segurança RS01–RS10. Sem framework. Explique a arquitetura antes de codar.”

**Resultado:** definição de MVC simplificado com front controller, tabelas `users`, `tickets`, `login_attempts` e `audit_logs`, e lista de requisitos.

**Ajuste humano:** confirmado que o cadastro público sempre cria funcionário e que o admin só existe via seed.

---

### Etapa 2 — Identidade do sistema

> **Prompt:** “O nome do sistema será SysGuard (Sistema de Monitoramento e Proteção). Aplique essa identidade na interface, nos títulos e na documentação.”

**Resultado:** nome, logo de escudo, paleta azul-marinho + branco e textos de “central de chamados” em todas as telas.

**Ajuste humano:** revisão de consistência do nome em títulos, `config` e layouts.

---

### Etapa 3 — Banco de dados

> **Prompt:** “Modele o banco com FKs, ENUMs, índices e CHECKs. Crie `database/schema.sql`, um `scripts/setup.php` idempotente e um `database/seed.php` que lê senhas do `.env` e cria admin, dois funcionários e chamados fictícios variados.”

**Resultado:** schema relacional completo, setup que cria o banco e aplica o DDL, seed idempotente.

**Ajuste humano:** verificação de que o seed não duplica registros e não imprime senhas.

---

### Etapa 4 — Núcleo da aplicação

> **Prompt:** “Implemente bootstrap, carregador de `.env`, config, autoload PSR-4 manual, Router com parâmetros `{id}` e middleware `auth`/`guest`/`admin`, e helpers de escape/URL/flash.”

**Resultado:** `bootstrap.php`, `Env`, `config`, `Router`, `helpers`, `View`, `Database`, `Csrf`, `Auth`.

**Ajuste humano:** revisão do roteamento por query string e da ordem CSRF-antes-do-controller.

---

### Etapa 5 — Autenticação

> **Prompt:** “Implemente login, cadastro e logout com hash bcrypt, mensagens genéricas, regeneração de sessão, rotação de CSRF e throttling de tentativas. O cadastro não pode aceitar perfil.”

**Resultado:** `AuthController`, `LoginAttemptRepository`, `Security::bootSession/destroySession`, `Audit`.

**Ajuste humano:** confirmação de que nenhum campo de perfil é lido e de que o bloqueio usa o relógio do banco.

---

### Etapa 6 — Chamados

> **Prompt:** “Implemente CRUD de chamados com escopo por perfil, verificação de propriedade (anti-IDOR), fluxo de status pendente → em_atendimento → resolvido, filtros, busca e paginação. Funcionário só edita/exclui pendentes e próprios; admin altera status/resposta e exclui qualquer um.”

**Resultado:** `TicketController`, `TicketRepository`, `Ticket` (modelo de status), views de lista, criação, edição e detalhe.

**Ajuste humano:** reforço das condições de escrita no SQL (`user_id` + status) e validação de transições no controller e no model.

---

### Etapa 7 — Painéis

> **Prompt:** “Crie o painel do funcionário e o painel administrativo com contadores calculados no banco, escopo por perfil, chamados recentes e trilha de auditoria.”

**Resultado:** `DashboardController`, views `dashboard/index` e `admin/index`.

**Ajuste humano:** conferência de que os contadores usam `COUNT/SUM` e filtram por `user_id` quando funcionário.

---

### Etapa 8 — Interface

> **Prompt:** “Crie um CSS responsivo e acessível para o SysGuard, com layout de autenticação em duas colunas, cards de indicadores, tabelas, badges de status, linha do tempo e estados vazios. Use apenas CSS/JS puros.”

**Resultado:** `public/assets/css/app.css` e `public/assets/js/app.js`, com breakpoints e `prefers-reduced-motion`.

**Ajuste humano:** validação de assets servindo 200 e revisão de contraste/foco.

---

### Etapa 9 — Testes

> **Prompt:** “Escreva uma suíte em PHP com cURL cobrindo os 12 itens obrigatórios de segurança e extras: CSRF, IDOR, SQLi, XSS, escalonamento, sessão, throttle e fluxo administrativo. Faça os testes criarem e limparem seus próprios dados.”

**Resultado:** `tests/run.php` com 20 casos.

**Ajuste humano:** correção de uma expectativa incorreta (lista de chamados retorna 200, não 303) e ajuste do throttle para usar `NOW()` do banco.

---

### Etapa 10 — Extras de gestão e colaboração

> **Prompt:** “Adicione gestão de usuários para o administrador (ativar/bloquear, promover/rebaixar) e histórico de comentários por chamado. Impeça auto-bloqueio, autorrebaixamento e remoção do último admin ativo. Comentários devem ser visíveis apenas ao autor e à administração, com escape de saída e auditoria.”

**Resultado:** `UserController`, `CommentRepository`, rotas `/admin/users` e `/tickets/{id}/comentarios`, migração idempotente de `users.active`, tabela `ticket_comments`, telas e estilos.

**Ajuste humano:** validação de que a conta desativada perde a sessão, de que o último admin é preservado e de que comentários de terceiros retornam 403 (testes 17–20).

---

### Etapa 11 — Documentação e versionamento

> **Prompt:** “Produza README, PLANEJAMENTO, SEGURANCA (mapeando RS01–RS10), TESTES, VALIDACAO e PROMPTS. Depois organize commits Git incrementais, garantindo que `.env` não seja versionado e publicando no repositório informado.”

**Resultado:** documentação completa, histórico de commits lógicos e publicação no GitHub.

---

## 4. O que foi aceito, ajustado e rejeitado

| Item | Decisão | Motivo |
|------|---------|--------|
| Framework (Laravel etc.) | **Rejeitado** | Enunciado exige PHP puro |
| Composer/npm | **Rejeitado** | Manter zero dependências |
| Roteamento por `mod_rewrite` | **Ajustado** para query string | Funciona no servidor embutido e no Apache |
| Perfil vindo do formulário | **Rejeitado** | Risco de escalonamento (RS10) |
| Mensagem “e-mail não encontrado” | **Rejeitado** | Evita enumeração de usuários |
| Token CSRF só em algumas rotas | **Ajustado** para global | Cobertura uniforme |
| Janela de throttle com hora do PHP | **Ajustado** para `NOW()` do banco | Evita divergência de fuso |
| `rowCount` como única prova de update | **Ajustado** com verificação no banco | `rowCount` pode ser 0 em update idêntico |
| Exclusão de usuários | **Rejeitada** em favor de desativação lógica | Preserva chamados, comentários e auditoria |
| Perfil editável pelo próprio usuário | **Rejeitado** | Risco de escalonamento; só admin altera, com travas |

---

## 5. Verificações humanas realizadas

- Leitura integral de cada arquivo gerado antes de considerar concluído.
- `php -l` em todos os arquivos PHP (44 arquivos, sem erros).
- Execução da suíte completa até `20 aprovado(s), 0 reprovado(s)`.
- Teste de páginas públicas e assets via HTTP (login, cadastro, CSS, JS).
- Conferência de que `.env` está no `.gitignore` e não é versionado.
- Revisão de que nenhuma senha real aparece no repositório.

---

## 6. Lições aprendidas

1. IA acelera muito a geração de código repetitivo (CRUD, views, CSS), mas as **decisões de segurança** exigem revisão humana.
2. Testes automatizados são o melhor filtro para validar sugestões da IA.
3. Documentar o processo (este arquivo) torna o uso da IA transparente e auditável.
4. Pequenos detalhes — como `rowCount` em updates idênticos e fuso horário do throttle — só aparecem com teste real, não com leitura superficial.

---

## 7. Declaração

O uso de IA neste projeto foi **assistivo e supervisionado**. A compreensão do código, a validação dos requisitos e a responsabilidade pela entrega são humanas. Nenhum segredo real foi compartilhado com a ferramenta.
