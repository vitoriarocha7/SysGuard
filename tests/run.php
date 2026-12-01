<?php

declare(strict_types=1);

use App\Database;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserRepository;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

final class HttpResponse
{
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body
    ) {
    }

    public function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? null;

        return is_array($values) ? implode("\n", $values) : $values;
    }

    public function location(): ?string
    {
        return $this->header('location');
    }
}

final class HttpClient
{
    private string $cookieFile;
    private $handle;

    public function __construct(private readonly string $baseUrl)
    {
        $cookie = tempnam(sys_get_temp_dir(), 'sysguard_cookies_');
        if ($cookie === false) {
            throw new RuntimeException('Não foi possível criar o arquivo de cookies do teste.');
        }
        $this->cookieFile = $cookie;
        $this->handle = curl_init();
    }

    public function __destruct()
    {
        if (is_resource($this->handle)) {
            curl_close($this->handle);
        }
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function get(string $route, array $query = []): HttpResponse
    {
        return $this->request('GET', $route, [], $query);
    }

    public function post(string $route, array $data = []): HttpResponse
    {
        return $this->request('POST', $route, $data);
    }

    public function csrfToken(string $route): string
    {
        $response = $this->get($route);
        testAssert($response->status === 200, "Não foi possível carregar {$route} para obter o token (HTTP {$response->status}).");

        if (!preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $response->body, $match)) {
            throw new RuntimeException("Token CSRF não encontrado em {$route}.");
        }

        return $match[1];
    }

    public function login(string $email, string $password): HttpResponse
    {
        $token = $this->csrfToken('login');

        return $this->post('login', [
            'csrf_token' => $token,
            'email' => $email,
            'password' => $password,
        ]);
    }

    private function request(string $method, string $route, array $data = [], array $query = []): HttpResponse
    {
        $params = array_merge(['r' => $route], $query);
        $url = $this->baseUrl . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        curl_setopt_array($this->handle, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_HTTPHEADER => ['Accept: text/html'],
            CURLOPT_USERAGENT => 'SysGuard-Security-Tests/1.0',
        ]);

        if ($method === 'POST') {
            curl_setopt($this->handle, CURLOPT_POST, true);
            curl_setopt($this->handle, CURLOPT_POSTFIELDS, http_build_query($data));
        } else {
            curl_setopt($this->handle, CURLOPT_HTTPGET, true);
        }

        $raw = curl_exec($this->handle);
        if ($raw === false) {
            throw new RuntimeException('Falha HTTP: ' . curl_error($this->handle));
        }

        $status = (int) curl_getinfo($this->handle, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($this->handle, CURLINFO_HEADER_SIZE);
        $rawHeaders = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);
        $headers = [];

        foreach (preg_split('/\r?\n/', $rawHeaders) ?: [] as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))][] = trim($value);
        }

        return new HttpResponse($status, $headers, $body);
    }
}

function testAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function testEq(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message . ' (esperado: ' . var_export($expected, true) . ', obtido: ' . var_export($actual, true) . ')'
        );
    }
}

function dbValue(string $sql, array $params = []): mixed
{
    $stmt = Database::pdo()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
}

function dbRow(string $sql, array $params = []): ?array
{
    $stmt = Database::pdo()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function ticketIdByTitle(string $title): ?int
{
    $id = dbValue('SELECT id FROM tickets WHERE titulo = :titulo LIMIT 1', [':titulo' => $title]);

    return $id !== false ? (int) $id : null;
}

function userTicketId(string $email, string $status): int
{
    $id = dbValue(
        'SELECT t.id
         FROM tickets t
         INNER JOIN users u ON u.id = t.user_id
         WHERE u.email = :email AND t.status = :status
         ORDER BY t.id ASC
         LIMIT 1',
        [':email' => $email, ':status' => $status]
    );

    if ($id === false) {
        throw new RuntimeException("Ticket {$status} não encontrado para {$email}.");
    }

    return (int) $id;
}

$baseUrl = rtrim((string) (getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000/index.php'), '?');
$adminEmail = (string) \App\Support\Env::get('ADMIN_EMAIL', 'roberto.admin@example.com');
$adminPassword = (string) \App\Support\Env::get('ADMIN_PASSWORD', '');
$demoPassword = (string) \App\Support\Env::get('DEMO_USER_PASSWORD', '');
$carlosEmail = 'carlos@example.com';
$marianaEmail = 'mariana@example.com';

if ($adminPassword === '' || $demoPassword === '') {
    fwrite(STDERR, "Defina ADMIN_PASSWORD e DEMO_USER_PASSWORD no .env para executar os testes.\n");
    exit(1);
}

if (dbValue('SELECT COUNT(*) FROM users') < 3) {
    fwrite(STDERR, "Dados iniciais ausentes. Execute scripts/setup.php e database/seed.php.\n");
    exit(1);
}

$probe = new HttpClient($baseUrl);
try {
    $probeResponse = $probe->get('login');
    if ($probeResponse->status !== 200) {
        throw new RuntimeException('HTTP ' . $probeResponse->status);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Servidor não respondeu em {$baseUrl}. Inicie com: php -S 127.0.0.1:8000 -t public\n");
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

(new LoginAttemptRepository())->clearAll();

$tests = [];
$suite = static function (string $name, callable $callback) use (&$tests): void {
    $tests[] = [$name, $callback];
};

/* --------------------------------------------------------------------------
 * Checklist obrigatório (12 itens)
 * ----------------------------------------------------------------------- */

$suite('01. Acesso sem autenticação é bloqueado', static function () use ($baseUrl): void {
    $client = new HttpClient($baseUrl);
    foreach (['tickets', 'admin', 'dashboard'] as $route) {
        $response = $client->get($route);
        testEq(303, $response->status, "GET {$route} deveria redirecionar");
        testAssert(
            str_contains((string) $response->location(), 'r=login'),
            "GET {$route} deveria redirecionar para o login"
        );
    }
});

$suite('02. Credenciais inválidas são rejeitadas', static function () use ($baseUrl, $carlosEmail): void {
    $client = new HttpClient($baseUrl);
    $token = $client->csrfToken('login');
    $response = $client->post('login', [
        'csrf_token' => $token,
        'email' => $carlosEmail,
        'password' => 'SenhaErrada#999',
    ]);

    testEq(200, $response->status, 'Login inválido não deveria redirecionar');
    testAssert(str_contains($response->body, 'E-mail ou senha inválidos'), 'Mensagem genérica de falha ausente');
    testEq(303, $client->get('tickets')->status, 'Sessão não deveria existir após falha de login');
});

$suite('03. Senhas são armazenadas somente como hash', static function () use ($adminEmail, $adminPassword, $demoPassword): void {
    $users = Database::pdo()->query('SELECT email, password_hash FROM users')->fetchAll();
    testAssert($users !== [], 'Nenhum usuário encontrado');

    foreach ($users as $user) {
        $hash = (string) $user['password_hash'];
        testAssert(strlen($hash) >= 55, 'Hash de senha curto ou inválido para ' . $user['email']);
        testAssert(
            str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2'),
            'Formato de hash inesperado para ' . $user['email']
        );
        testAssert($hash !== $adminPassword && $hash !== $demoPassword, 'Senha em texto puro encontrada');
    }

    $adminHash = (string) dbValue(
        'SELECT password_hash FROM users WHERE email = :email',
        [':email' => $adminEmail]
    );
    $carlosHash = (string) dbValue(
        'SELECT password_hash FROM users WHERE email = :email',
        [':email' => 'carlos@example.com']
    );
    testAssert(password_verify($adminPassword, $adminHash), 'Hash do administrador não valida a senha do seed');
    testAssert(password_verify($demoPassword, $carlosHash), 'Hash do funcionário não valida a senha do seed');
});

$suite('04. IDOR: funcionário não acessa chamado de terceiro', static function () use ($baseUrl, $carlosEmail, $demoPassword, $marianaEmail): void {
    $marianaTicket = userTicketId($marianaEmail, 'pendente');
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');

    $response = $client->get('tickets/' . $marianaTicket);
    testEq(403, $response->status, 'Acesso ao chamado de Mariana deveria retornar 403');
    testAssert(!str_contains($response->body, 'Computador lento ao abrir planilhas'), 'Conteúdo de terceiro foi exposto');

    $editResponse = $client->get('tickets/' . $marianaTicket . '/edit');
    testEq(403, $editResponse->status, 'Edição de chamado de terceiro deveria retornar 403');
});

$suite('05. Escalonamento de privilégios no cadastro é ignorado', static function () use ($baseUrl): void {
    $client = new HttpClient($baseUrl);
    $token = $client->csrfToken('register');
    $email = 'escalonamento.' . bin2hex(random_bytes(4)) . '@example.com';

    $response = $client->post('register', [
        'csrf_token' => $token,
        'nome' => 'Teste Escalonamento',
        'email' => $email,
        'password' => 'Teste#2026!User',
        'password_confirmation' => 'Teste#2026!User',
        'perfil' => 'administrador',
        'role' => 'administrador',
    ]);

    testEq(303, $response->status, 'Cadastro com campo de perfil adulterado deveria concluir como funcionário');
    $role = dbValue('SELECT perfil FROM users WHERE email = :email', [':email' => $email]);
    testEq('funcionario', $role, 'O perfil deveria permanecer funcionário');
    testAssert($response->location() !== null && str_contains($response->location(), 'r=dashboard'), 'Destino deveria ser o painel do funcionário');

    $adminAttempt = $client->get('admin');
    testEq(403, $adminAttempt->status, 'Usuário recém-cadastrado não deveria acessar /admin');

    (new UserRepository())->deleteByEmail($email);
});

$suite('06. Rota administrativa é negada a funcionário', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');

    testEq(403, $client->get('admin')->status, 'GET /admin deveria retornar 403 para funcionário');
    testEq(200, $client->get('tickets')->status, 'Funcionário deveria manter acesso à própria lista');
});

$suite('07. Funcionário não altera status de chamado', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $ticketId = userTicketId($carlosEmail, 'pendente');
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $token = $client->csrfToken('tickets/' . $ticketId);

    $response = $client->post('tickets/' . $ticketId . '/atendimento', [
        'csrf_token' => $token,
        'status' => 'em_atendimento',
        'resposta' => 'Tentativa indevida',
    ]);

    testEq(403, $response->status, 'Alteração de status por funcionário deveria retornar 403');
    testEq(
        'pendente',
        dbValue('SELECT status FROM tickets WHERE id = :id', [':id' => $ticketId]),
        'Status não deveria ser alterado'
    );
});

$suite('08. SQL Injection é tratado como dado', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $payload = "' OR '1'='1' --";

    $guest = new HttpClient($baseUrl);
    $token = $guest->csrfToken('login');
    $loginResponse = $guest->post('login', [
        'csrf_token' => $token,
        'email' => $payload,
        'password' => $payload,
    ]);
    testEq(200, $loginResponse->status, 'Payload de SQL Injection não deveria autenticar');
    testAssert(!str_contains((string) $loginResponse->location(), 'dashboard'), 'Login indevido por SQL Injection');

    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $search = $client->get('tickets', ['q' => $payload]);
    testEq(200, $search->status, 'Busca com payload deveria ser tratada normalmente');
    testAssert(!str_contains($search->body, 'Computador lento ao abrir planilhas'), 'Busca retornou dados de outro usuário');
    testAssert(!str_contains($search->body, 'SQLSTATE'), 'Erro de SQL exposto na resposta');
});

$suite('09. XSS é neutralizado na saída', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $title = 'Teste XSS <script>alert(1)</script> ' . bin2hex(random_bytes(3));
    $description = 'Descrição com <img src=x onerror=alert(2)> para validar o escape de saída.';
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $token = $client->csrfToken('tickets/create');

    $create = $client->post('tickets/create', [
        'csrf_token' => $token,
        'titulo' => $title,
        'descricao' => $description,
        'categoria' => 'software',
        'prioridade' => 'media',
    ]);
    testEq(303, $create->status, 'Criação do chamado de teste falhou');

    $ticketId = ticketIdByTitle($title);
    testAssert($ticketId !== null, 'Chamado de teste não encontrado no banco');

    $show = $client->get('tickets/' . $ticketId);
    testEq(200, $show->status, 'Visualização do chamado de teste falhou');
    testAssert(!str_contains($show->body, '<script>alert(1)</script>'), 'Script do título foi renderizado sem escape');
    testAssert(!str_contains($show->body, '<img src=x onerror=alert(2)>'), 'Tag da descrição foi renderizada sem escape');
    testAssert(str_contains($show->body, '&lt;script&gt;alert(1)&lt;/script&gt;'), 'Título escapado não encontrado na saída');

    Database::pdo()->prepare('DELETE FROM tickets WHERE id = :id')->execute([':id' => $ticketId]);
});

$suite('10. CSRF: POST sem token é rejeitado', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $title = 'Sem CSRF ' . bin2hex(random_bytes(4));
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');

    $response = $client->post('tickets/create', [
        'titulo' => $title,
        'descricao' => 'Esta requisição não possui token CSRF válido.',
        'categoria' => 'outros',
        'prioridade' => 'baixa',
    ]);

    testEq(419, $response->status, 'POST sem token deveria retornar 419');
    testEq(0, (int) dbValue('SELECT COUNT(*) FROM tickets WHERE titulo = :titulo', [':titulo' => $title]), 'Chamado não deveria ser criado');
});

$suite('11. Edição e exclusão são bloqueadas após início do atendimento', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $ticketId = userTicketId($carlosEmail, 'em_atendimento');
    $originalTitle = (string) dbValue('SELECT titulo FROM tickets WHERE id = :id', [':id' => $ticketId]);
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $token = $client->csrfToken('tickets/' . $ticketId);

    $edit = $client->post('tickets/' . $ticketId . '/edit', [
        'csrf_token' => $token,
        'titulo' => 'Alteração indevida em andamento',
        'descricao' => 'Tentativa de editar um chamado que já está em atendimento.',
        'categoria' => 'rede',
        'prioridade' => 'alta',
    ]);
    testEq(403, $edit->status, 'Edição de chamado em atendimento deveria retornar 403');

    $delete = $client->post('tickets/' . $ticketId . '/delete', ['csrf_token' => $token]);
    testEq(403, $delete->status, 'Exclusão de chamado em atendimento deveria retornar 403');
    testEq(
        $originalTitle,
        dbValue('SELECT titulo FROM tickets WHERE id = :id', [':id' => $ticketId]),
        'Chamado em atendimento foi alterado'
    );
});

$suite('12. Logout encerra a sessão', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    testEq(200, $client->get('tickets')->status, 'Sessão deveria estar ativa');

    $token = $client->csrfToken('dashboard');
    $logout = $client->post('logout', ['csrf_token' => $token]);
    testEq(303, $logout->status, 'Logout deveria redirecionar');

    $after = $client->get('tickets');
    testEq(303, $after->status, 'Acesso privado deveria redirecionar após logout');
    testAssert(str_contains((string) $after->location(), 'r=login'), 'Redirecionamento pós-logout deveria ir para o login');
});

/* --------------------------------------------------------------------------
 * Testes adicionais de segurança e fluxo
 * ----------------------------------------------------------------------- */

$suite('13. Bloqueio temporário após tentativas inválidas', static function () use ($baseUrl): void {
    $client = new HttpClient($baseUrl);
    $token = $client->csrfToken('login');
    $email = 'bruteforce.' . bin2hex(random_bytes(4)) . '@example.com';

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $response = $client->post('login', [
            'csrf_token' => $token,
            'email' => $email,
            'password' => 'Errada#0000',
        ]);
        testEq(200, $response->status, "Tentativa {$attempt} deveria falhar sem redirecionar");
    }

    $blocked = $client->post('login', [
        'csrf_token' => $token,
        'email' => $email,
        'password' => 'Errada#0000',
    ]);
    testEq(200, $blocked->status, 'Tentativa bloqueada deveria renderizar o formulário');
    testAssert(str_contains($blocked->body, 'Muitas tentativas de login'), 'Mensagem de bloqueio temporário ausente');
});

$suite('14. Fluxo administrativo respeita transições e permite exclusão', static function () use ($baseUrl, $carlosEmail, $demoPassword, $adminEmail, $adminPassword, $marianaEmail): void {
    $title = 'Validação de fluxo ' . bin2hex(random_bytes(4));
    $carlos = new HttpClient($baseUrl);
    testEq(303, $carlos->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $token = $carlos->csrfToken('tickets/create');

    testEq(303, $carlos->post('tickets/create', [
        'csrf_token' => $token,
        'titulo' => $title,
        'descricao' => 'Chamado temporário criado pela suíte automatizada para validar o fluxo de atendimento.',
        'categoria' => 'outros',
        'prioridade' => 'baixa',
    ])->status, 'Criação do chamado temporário falhou');

    $ticketId = ticketIdByTitle($title);
    testAssert($ticketId !== null, 'Chamado temporário não encontrado');

    $admin = new HttpClient($baseUrl);
    testEq(303, $admin->login($adminEmail, $adminPassword)->status, 'Login do administrador falhou');
    testEq(200, $admin->get('tickets/' . userTicketId($marianaEmail, 'pendente'))->status, 'Administrador deveria visualizar chamado de qualquer usuário');

    $adminToken = $admin->csrfToken('tickets/' . $ticketId);
    $jump = $admin->post('tickets/' . $ticketId . '/atendimento', [
        'csrf_token' => $adminToken,
        'status' => 'resolvido',
        'resposta' => 'Tentativa de saltar etapa',
    ]);
    testEq(422, $jump->status, 'Salto Pendente → Resolvido deveria ser recusado');
    testEq('pendente', dbValue('SELECT status FROM tickets WHERE id = :id', [':id' => $ticketId]), 'Status não deveria mudar');

    $start = $admin->post('tickets/' . $ticketId . '/atendimento', [
        'csrf_token' => $adminToken,
        'status' => 'em_atendimento',
        'resposta' => 'Chamado assumido pela equipe de TI.',
    ]);
    testEq(303, $start->status, 'Transição para em atendimento falhou');
    testEq('em_atendimento', dbValue('SELECT status FROM tickets WHERE id = :id', [':id' => $ticketId]), 'Status em atendimento não persistiu');

    $finish = $admin->post('tickets/' . $ticketId . '/atendimento', [
        'csrf_token' => $adminToken,
        'status' => 'resolvido',
        'resposta' => 'Chamado concluído pela suíte de testes.',
    ]);
    testEq(303, $finish->status, 'Transição para resolvido falhou');
    testEq('resolvido', dbValue('SELECT status FROM tickets WHERE id = :id', [':id' => $ticketId]), 'Status resolvido não persistiu');

    testEq(303, $admin->post('tickets/' . $ticketId . '/delete', ['csrf_token' => $adminToken])->status, 'Exclusão administrativa falhou');
    testEq(0, (int) dbValue('SELECT COUNT(*) FROM tickets WHERE id = :id', [':id' => $ticketId]), 'Chamado deveria ter sido excluído');
});

$suite('15. Sessão é regenerada no login e cabeçalhos são aplicados', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $client = new HttpClient($baseUrl);
    $loginPage = $client->get('login');
    $before = $loginPage->header('set-cookie');

    $token = $client->csrfToken('login');
    $login = $client->post('login', [
        'csrf_token' => $token,
        'email' => $carlosEmail,
        'password' => $demoPassword,
    ]);
    testEq(303, $login->status, 'Login válido falhou');
    $after = $login->header('set-cookie');
    testAssert($before !== null && $after !== null, 'Cookies de sessão não encontrados');

    $sessionName = (string) config('session.name', 'chamados_session');
    preg_match('/' . preg_quote($sessionName, '/') . '=([^;]+)/', $before, $beforeMatch);
    preg_match('/' . preg_quote($sessionName, '/') . '=([^;]+)/', $after, $afterMatch);
    testAssert(isset($beforeMatch[1], $afterMatch[1]), 'Valores do cookie de sessão não encontrados');
    testAssert($beforeMatch[1] !== $afterMatch[1], 'O ID da sessão não foi regenerado no login');

    $headers = strtolower($login->header('content-security-policy') ?? '');
    testAssert(str_contains($headers, "default-src 'self'"), 'CSP ausente');
    testEq('nosniff', strtolower((string) $login->header('x-content-type-options')), 'X-Content-Type-Options ausente');
    testEq('DENY', strtoupper((string) $login->header('x-frame-options')), 'X-Frame-Options ausente');
});

$suite('16. POST sem autenticação também exige CSRF', static function () use ($baseUrl): void {
    $client = new HttpClient($baseUrl);
    $response = $client->post('tickets/create', [
        'titulo' => 'Sem sessão e sem token',
        'descricao' => 'Tentativa anônima de criação de chamado.',
        'categoria' => 'outros',
        'prioridade' => 'baixa',
    ]);

    testEq(419, $response->status, 'POST anônimo sem token deveria retornar 419');
});

/* --------------------------------------------------------------------------
 * Extras: gestão de usuários e histórico de comentários
 * ----------------------------------------------------------------------- */

$suite('17. Administrador ativa/desativa contas e o bloqueio vale no login', static function () use ($baseUrl, $adminEmail, $adminPassword): void {
    $email = 'gestao.' . bin2hex(random_bytes(4)) . '@example.com';
    $password = 'Gestao#2026!User';
    $repository = new UserRepository();
    $userId = $repository->createEmployee('Teste Gestão', $email, password_hash($password, PASSWORD_DEFAULT));

    $admin = new HttpClient($baseUrl);
    testEq(303, $admin->login($adminEmail, $adminPassword)->status, 'Login do administrador falhou');

    $list = $admin->get('admin/users');
    testEq(200, $list->status, 'Listagem de usuários deveria responder 200');
    testAssert(str_contains($list->body, $email), 'Usuário de teste não apareceu na listagem');

    $token = $admin->csrfToken('admin/users');
    testEq(303, $admin->post('admin/users/' . $userId . '/active', ['csrf_token' => $token])->status, 'Desativação deveria redirecionar');
    testEq(0, (int) dbValue('SELECT active FROM users WHERE id = :id', [':id' => $userId]), 'Conta deveria estar inativa');

    $blocked = new HttpClient($baseUrl);
    $blockedResponse = $blocked->login($email, $password);
    testEq(200, $blockedResponse->status, 'Conta inativa não deveria autenticar');
    testAssert(str_contains($blockedResponse->body, 'E-mail ou senha inválidos'), 'Mensagem genérica ausente para conta inativa');

    $token = $admin->csrfToken('admin/users');
    testEq(303, $admin->post('admin/users/' . $userId . '/active', ['csrf_token' => $token])->status, 'Reativação deveria redirecionar');
    testEq(1, (int) dbValue('SELECT active FROM users WHERE id = :id', [':id' => $userId]), 'Conta deveria estar ativa');

    $reactivated = new HttpClient($baseUrl);
    testEq(303, $reactivated->login($email, $password)->status, 'Login após reativação deveria funcionar');

    $repository->deleteByEmail($email);
});

$suite('18. Funcionário não acessa a gestão de usuários', static function () use ($baseUrl, $carlosEmail, $demoPassword): void {
    $adminId = (int) dbValue("SELECT id FROM users WHERE perfil = 'administrador' ORDER BY id ASC LIMIT 1");

    $client = new HttpClient($baseUrl);
    testEq(303, $client->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');

    testEq(403, $client->get('admin/users')->status, 'GET /admin/users deveria retornar 403 para funcionário');

    $token = $client->csrfToken('dashboard');
    testEq(
        403,
        $client->post('admin/users/' . $adminId . '/active', ['csrf_token' => $token])->status,
        'POST de gestão de usuários deveria retornar 403 para funcionário'
    );
    testEq(1, (int) dbValue('SELECT active FROM users WHERE id = :id', [':id' => $adminId]), 'Administrador não deveria ser desativado');
});

$suite('19. Histórico de comentários é escapado e restrito ao chamado', static function () use ($baseUrl, $carlosEmail, $demoPassword, $marianaEmail, $adminEmail, $adminPassword): void {
    $ticketId = userTicketId($carlosEmail, 'pendente');
    $payload = 'Comentário de teste <script>alert(9)</script> ' . bin2hex(random_bytes(3));

    $carlos = new HttpClient($baseUrl);
    testEq(303, $carlos->login($carlosEmail, $demoPassword)->status, 'Login de Carlos falhou');
    $token = $carlos->csrfToken('tickets/' . $ticketId);

    testEq(303, $carlos->post('tickets/' . $ticketId . '/comentarios', [
        'csrf_token' => $token,
        'comentario' => $payload,
    ])->status, 'Publicação de comentário deveria redirecionar');

    $show = $carlos->get('tickets/' . $ticketId);
    testEq(200, $show->status, 'Chamado deveria ser exibido');
    testAssert(str_contains($show->body, 'Histórico de comentários'), 'Painel de comentários ausente');
    testAssert(!str_contains($show->body, '<script>alert(9)</script>'), 'Comentário foi renderizado sem escape');
    testAssert(str_contains($show->body, '&lt;script&gt;alert(9)&lt;/script&gt;'), 'Versão escapada do comentário não encontrada');

    $admin = new HttpClient($baseUrl);
    testEq(303, $admin->login($adminEmail, $adminPassword)->status, 'Login do administrador falhou');
    testAssert(str_contains($admin->get('tickets/' . $ticketId)->body, '&lt;script&gt;alert(9)&lt;/script&gt;'), 'Administrador deveria ver o comentário');

    $before = (int) dbValue('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id = :id', [':id' => $ticketId]);
    $mariana = new HttpClient($baseUrl);
    testEq(303, $mariana->login($marianaEmail, $demoPassword)->status, 'Login de Mariana falhou');
    $marianaToken = $mariana->csrfToken('dashboard');
    testEq(403, $mariana->post('tickets/' . $ticketId . '/comentarios', [
        'csrf_token' => $marianaToken,
        'comentario' => 'Tentativa de comentar em chamado de terceiro.',
    ])->status, 'Comentário em chamado de terceiro deveria retornar 403');
    testEq($before, (int) dbValue('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id = :id', [':id' => $ticketId]), 'Comentário indevido foi gravado');

    Database::pdo()->prepare('DELETE FROM ticket_comments WHERE ticket_id = :id AND body = :body')
        ->execute([':id' => $ticketId, ':body' => $payload]);
});

$suite('20. Administrador não desativa nem rebaixa a própria conta', static function () use ($baseUrl, $adminEmail, $adminPassword): void {
    $adminId = (int) dbValue(
        'SELECT id FROM users WHERE email = :email',
        [':email' => $adminEmail]
    );

    $admin = new HttpClient($baseUrl);
    testEq(303, $admin->login($adminEmail, $adminPassword)->status, 'Login do administrador falhou');
    $token = $admin->csrfToken('admin/users');

    testEq(303, $admin->post('admin/users/' . $adminId . '/active', ['csrf_token' => $token])->status, 'Autodesativação deveria redirecionar com erro');
    testEq(1, (int) dbValue('SELECT active FROM users WHERE id = :id', [':id' => $adminId]), 'Administrador não deveria ser desativado');
    testAssert(str_contains($admin->get('admin/users')->body, 'não pode desativar a sua própria conta'), 'Aviso de autodesativação ausente');

    $token = $admin->csrfToken('admin/users');
    testEq(303, $admin->post('admin/users/' . $adminId . '/role', ['csrf_token' => $token])->status, 'Autorrebaixamento deveria redirecionar com erro');
    testEq('administrador', dbValue('SELECT perfil FROM users WHERE id = :id', [':id' => $adminId]), 'Perfil do administrador não deveria mudar');
    testAssert(str_contains($admin->get('admin/users')->body, 'não pode alterar o seu próprio perfil'), 'Aviso de autorrebaixamento ausente');
});

/* --------------------------------------------------------------------------
 * Execução
 * ----------------------------------------------------------------------- */

echo "SysGuard - suíte de segurança\n";
echo "Alvo: {$baseUrl}\n";
echo str_repeat('-', 70) . "\n";

$passed = 0;
$failed = 0;

foreach ($tests as [$name, $callback]) {
    try {
        $callback();
        $passed++;
        echo "[PASSOU] {$name}\n";
    } catch (Throwable $exception) {
        $failed++;
        echo "[FALHOU] {$name}\n";
        echo '         ' . $exception->getMessage() . "\n";
    }
}

(new LoginAttemptRepository())->clearAll();

echo str_repeat('-', 70) . "\n";
echo "Resultado: {$passed} aprovado(s), {$failed} reprovado(s), " . count($tests) . " total.\n";

exit($failed === 0 ? 0 : 1);
