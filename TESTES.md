# Testes — SysGuard

Plano de testes e resultados da suíte automatizada de segurança do SysGuard.

---

## 1. Pré-requisitos

- Banco criado e populado:

  ```bash
  php scripts/setup.php
  php database/seed.php
  ```

- `.env` preenchido (inclui `ADMIN_PASSWORD` e `DEMO_USER_PASSWORD`).
- Servidor em execução:

  ```bash
  php -S 127.0.0.1:8000 -t public
  ```

- Extensão `curl` habilitada no PHP.

---

## 2. Como executar

```bash
php tests/run.php
```

Opcionalmente, aponte para outro ambiente:

```powershell
$env:TEST_BASE_URL = "http://127.0.0.1:8000/index.php"
php tests/run.php
```

A suíte:

- valida se o servidor responde e se há dados de seed;
- limpa `login_attempts` antes e depois da execução;
- executa cada caso isoladamente, reportando `PASSOU`/`FALHOU`;
- retorna código de saída `0` quando todos passam.

---

## 3. Resultado da última execução

```
SysGuard - suíte de segurança
Alvo: http://127.0.0.1:8000/index.php
----------------------------------------------------------------------
[PASSOU] 01. Acesso sem autenticação é bloqueado
[PASSOU] 02. Credenciais inválidas são rejeitadas
[PASSOU] 03. Senhas são armazenadas somente como hash
[PASSOU] 04. IDOR: funcionário não acessa chamado de terceiro
[PASSOU] 05. Escalonamento de privilégios no cadastro é ignorado
[PASSOU] 06. Rota administrativa é negada a funcionário
[PASSOU] 07. Funcionário não altera status de chamado
[PASSOU] 08. SQL Injection é tratado como dado
[PASSOU] 09. XSS é neutralizado na saída
[PASSOU] 10. CSRF: POST sem token é rejeitado
[PASSOU] 11. Edição e exclusão são bloqueadas após início do atendimento
[PASSOU] 12. Logout encerra a sessão
[PASSOU] 13. Bloqueio temporário após tentativas inválidas
[PASSOU] 14. Fluxo administrativo respeita transições e permite exclusão
[PASSOU] 15. Sessão é regenerada no login e cabeçalhos são aplicados
[PASSOU] 16. POST sem autenticação também exige CSRF
[PASSOU] 17. Administrador ativa/desativa contas e o bloqueio vale no login
[PASSOU] 18. Funcionário não acessa a gestão de usuários
[PASSOU] 19. Histórico de comentários é escapado e restrito ao chamado
[PASSOU] 20. Administrador não desativa nem rebaixa a própria conta
----------------------------------------------------------------------
Resultado: 20 aprovado(s), 0 reprovado(s), 20 total.
```

---

## 4. Casos de teste

### 4.1 Checklist obrigatório (12 itens)

#### 01. Acesso sem autenticação é bloqueado
- **Objetivo:** garantir que áreas privadas exijam login.
- **Procedimento:** acessar `tickets`, `admin` e `dashboard` sem sessão.
- **Resultado esperado:** HTTP 303 para `?r=login` em todas.
- **Status:** ✅

#### 02. Credenciais inválidas são rejeitadas
- **Objetivo:** impedir login com senha errada e não revelar a causa.
- **Procedimento:** POST de login com e-mail válido e senha incorreta.
- **Resultado esperado:** HTTP 200, mensagem `E-mail ou senha inválidos`, sem sessão criada.
- **Status:** ✅

#### 03. Senhas são armazenadas somente como hash
- **Objetivo:** confirmar que não há senha em texto puro.
- **Procedimento:** ler `password_hash` de todos os usuários.
- **Resultado esperado:** hashes com formato `$2y$`/`$argon2`, tamanho ≥ 55; `password_verify` valida as senhas de seed.
- **Status:** ✅

#### 04. IDOR: funcionário não acessa chamado de terceiro
- **Objetivo:** impedir acesso a registros de outros usuários.
- **Procedimento:** Carlos tenta `GET /tickets/{id}` e `/edit` de um chamado de Mariana.
- **Resultado esperado:** HTTP 403 e conteúdo de terceiro não exposto.
- **Status:** ✅

#### 05. Escalonamento de privilégios no cadastro é ignorado
- **Objetivo:** impedir autopromoção a administrador.
- **Procedimento:** cadastro enviando `perfil=administrador` e `role=administrador`.
- **Resultado esperado:** conta criada como `funcionario`, redireciona ao dashboard, `/admin` retorna 403.
- **Status:** ✅

#### 06. Rota administrativa é negada a funcionário
- **Objetivo:** restringir o painel administrativo.
- **Procedimento:** funcionário acessa `/admin` e depois `/tickets`.
- **Resultado esperado:** 403 em `/admin`; 200 na própria lista.
- **Status:** ✅

#### 07. Funcionário não altera status de chamado
- **Objetivo:** manter a mudança de status exclusiva do administrador.
- **Procedimento:** funcionário faz POST em `/tickets/{id}/atendimento`.
- **Resultado esperado:** HTTP 403 e status inalterado no banco.
- **Status:** ✅

#### 08. SQL Injection é tratado como dado
- **Objetivo:** confirmar uso de prepared statements.
- **Procedimento:** enviar `' OR '1'='1' --` no login e na busca.
- **Resultado esperado:** não autentica, não vaza dados de terceiros, não expõe erro SQL.
- **Status:** ✅

#### 09. XSS é neutralizado na saída
- **Objetivo:** impedir execução de scripts injetados.
- **Procedimento:** criar chamado com `<script>alert(1)</script>` e `<img onerror>`.
- **Resultado esperado:** conteúdo aparece escapado (`&lt;script&gt;…`), sem tags executáveis.
- **Status:** ✅

#### 10. CSRF: POST sem token é rejeitado
- **Objetivo:** bloquear requisições forjadas.
- **Procedimento:** funcionário autenticado faz POST de criação sem `csrf_token`.
- **Resultado esperado:** HTTP 419 e nenhum chamado criado.
- **Status:** ✅

#### 11. Edição e exclusão bloqueadas após início do atendimento
- **Objetivo:** garantir imutabilidade fora do status `pendente`.
- **Procedimento:** funcionário tenta editar e excluir chamado `em_atendimento`.
- **Resultado esperado:** HTTP 403 nas duas ações e registro preservado.
- **Status:** ✅

#### 12. Logout encerra a sessão
- **Objetivo:** invalidar a sessão ao sair.
- **Procedimento:** login, logout e nova tentativa de acesso privado.
- **Resultado esperado:** logout 303; acesso posterior redireciona ao login.
- **Status:** ✅

### 4.2 Testes adicionais

#### 13. Bloqueio temporário após tentativas inválidas
- 5 falhas de login → 6ª tentativa exibe “Muitas tentativas de login”. ✅

#### 14. Fluxo administrativo respeita transições e permite exclusão
- Salto `pendente → resolvido` retorna 422.
- `pendente → em_atendimento → resolvido` funciona.
- Administrador visualiza chamado de qualquer usuário.
- Exclusão administrativa remove o registro. ✅

#### 15. Sessão é regenerada no login e cabeçalhos são aplicados
- ID de sessão antes/depois do login é diferente.
- CSP contém `default-src 'self'`.
- `X-Content-Type-Options: nosniff` e `X-Frame-Options: DENY` presentes. ✅

#### 16. POST sem autenticação também exige CSRF
- POST anônimo sem token retorna 419. ✅

### 4.3 Extras: gestão de usuários e comentários

#### 17. Administrador ativa/desativa contas e o bloqueio vale no login
- Administrador cria uma conta temporária e a desativa via `/admin/users/{id}/active`.
- Conta inativa recebe HTTP 200 com mensagem genérica e não cria sessão.
- Reativação permite novo login.
- Conta temporária é removida ao final. ✅

#### 18. Funcionário não acessa a gestão de usuários
- `GET /admin/users` retorna 403.
- `POST /admin/users/{id}/active` retorna 403 e não altera o administrador. ✅

#### 19. Histórico de comentários é escapado e restrito ao chamado
- Carlos publica comentário com `<script>` no próprio chamado; saída aparece escapada.
- Administrador visualiza o mesmo comentário.
- Mariana recebe 403 ao tentar comentar no chamado de Carlos; nenhum registro é gravado. ✅

#### 20. Administrador não desativa nem rebaixa a própria conta
- Autodesativação e autorrebaixamento são recusados com mensagem de erro.
- Conta permanece ativa e com perfil `administrador`. ✅

---

## 5. Verificações manuais complementares

| Verificação | Como | Esperado |
|-------------|------|----------|
| Lint de todos os PHP | `php -l` em cada arquivo | Sem erros |
| Páginas públicas | `GET ?r=login` e `?r=register` | 200 e título “SysGuard” |
| Assets | `GET /assets/css/app.css` e `/assets/js/app.js` | 200 com conteúdo |
| Recuperação de sessão | Esperar o timeout ocioso e navegar | Redireciona com aviso de sessão expirada |
| Responsividade | Redimensionar para 430/680/920 px | Layout adapta sem overflow |
| Acessibilidade | Navegar por teclado | `skip-link` e foco visível |

Resultado do lint: **44 arquivos PHP sem erros de sintaxe**.

---

## 6. Cobertura por requisito

| Requisito | Testes |
|-----------|--------|
| RS01 Senhas | 03 |
| RS02 Autenticação | 02, 13 |
| RS03 Permissões | 01, 06, 07, 14, 18 |
| RS04 SQLi | 08 |
| RS05 XSS | 09, 19 |
| RS06 IDOR | 04, 11, 19 |
| RS07 CSRF | 10, 16 |
| RS08 Sessão | 12, 15, 17 |
| RS09 Validação | 05, 11, 14, 17, 19 |
| RS10 Escalonamento | 05, 20 |

---

## 7. Limpeza

Os testes criam registros temporários e os removem ao final de cada caso. A suíte também limpa `login_attempts` e remove comentários/contas temporárias. Caso uma execução seja interrompida, é seguro rodar novamente após:

```bash
php scripts/setup.php
php database/seed.php
```

O seed é idempotente e não duplica dados existentes.
