<?php

declare(strict_types=1);

use App\Database;
use App\Support\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$adminName = trim((string) Env::get('ADMIN_NAME', 'Roberto Administrador'));
$adminEmail = mb_strtolower(trim((string) Env::get('ADMIN_EMAIL', 'roberto.admin@example.com')));
$adminPassword = (string) Env::get('ADMIN_PASSWORD', '');
$userPassword = (string) Env::get('DEMO_USER_PASSWORD', '');

if ($adminPassword === '' || $userPassword === '') {
    fwrite(STDERR, "Defina ADMIN_PASSWORD e DEMO_USER_PASSWORD no .env antes de executar o seed.\n");
    exit(1);
}

foreach (['administrador' => $adminPassword, 'funcionário' => $userPassword] as $label => $password) {
    if (strlen($password) < 8 || !preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
        fwrite(STDERR, "A senha do {$label} deve ter ao menos 8 caracteres, com letra e número.\n");
        exit(1);
    }
}

$pdo = Database::pdo();
$createdUsers = 0;
$createdTickets = 0;
$createdComments = 0;

$ensureUser = static function (string $name, string $email, string $password, string $role) use ($pdo, &$createdUsers): int {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        echo "[=] Usuário já existe: {$email}\n";
        return (int) $id;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil)
         VALUES (:nome, :email, :password_hash, :perfil)'
    );
    $stmt->execute([
        ':nome' => $name,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':perfil' => $role,
    ]);
    $createdUsers++;
    echo "[+] Usuário criado: {$email} ({$role})\n";

    return (int) $pdo->lastInsertId();
};

$ensureTicket = static function (
    int $userId,
    string $title,
    string $description,
    string $category,
    string $priority,
    string $status,
    ?string $response,
    string $createdAt
) use ($pdo, &$createdTickets): void {
    $stmt = $pdo->prepare(
        'SELECT id FROM tickets WHERE user_id = :user_id AND titulo = :titulo LIMIT 1'
    );
    $stmt->execute([':user_id' => $userId, ':titulo' => $title]);
    if ($stmt->fetchColumn() !== false) {
        echo "[=] Chamado já existe: {$title}\n";
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO tickets
            (user_id, titulo, descricao, categoria, prioridade, status, resposta, created_at, updated_at)
         VALUES
            (:user_id, :titulo, :descricao, :categoria, :prioridade, :status, :resposta, :created_at, :updated_at)'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':titulo' => $title,
        ':descricao' => $description,
        ':categoria' => $category,
        ':prioridade' => $priority,
        ':status' => $status,
        ':resposta' => $response,
        ':created_at' => $createdAt,
        ':updated_at' => $createdAt,
    ]);
    $createdTickets++;
    echo "[+] Chamado criado: {$title} ({$status})\n";
};

$ensureComment = static function (
    string $ticketTitle,
    string $authorEmail,
    string $body,
    string $createdAt
) use ($pdo, &$createdComments): void {
    $ticketStmt = $pdo->prepare('SELECT id FROM tickets WHERE titulo = :titulo LIMIT 1');
    $ticketStmt->execute([':titulo' => $ticketTitle]);
    $ticketId = $ticketStmt->fetchColumn();

    $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $userStmt->execute([':email' => $authorEmail]);
    $userId = $userStmt->fetchColumn();

    if ($ticketId === false || $userId === false) {
        echo "[!] Comentário ignorado: chamado ou usuário não encontrado ({$ticketTitle}).\n";
        return;
    }

    $existsStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM ticket_comments
         WHERE ticket_id = :ticket_id AND user_id = :user_id AND body = :body'
    );
    $existsStmt->execute([
        ':ticket_id' => (int) $ticketId,
        ':user_id' => (int) $userId,
        ':body' => $body,
    ]);

    if ((int) $existsStmt->fetchColumn() > 0) {
        echo "[=] Comentário já existe: {$ticketTitle}\n";
        return;
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO ticket_comments (ticket_id, user_id, body, created_at)
         VALUES (:ticket_id, :user_id, :body, :created_at)'
    );
    $insertStmt->execute([
        ':ticket_id' => (int) $ticketId,
        ':user_id' => (int) $userId,
        ':body' => $body,
        ':created_at' => $createdAt,
    ]);
    $createdComments++;
    echo "[+] Comentário criado em: {$ticketTitle}\n";
};

try {
    $pdo->beginTransaction();

    $adminId = $ensureUser($adminName, $adminEmail, $adminPassword, 'administrador');
    $carlosId = $ensureUser('Carlos Ferreira', 'carlos@example.com', $userPassword, 'funcionario');
    $marianaId = $ensureUser('Mariana Souza', 'mariana@example.com', $userPassword, 'funcionario');

    $ensureTicket(
        $carlosId,
        'Impressora do financeiro indisponível',
        'A impressora do setor financeiro não responde desde o início da manhã. Já reiniciei o equipamento e verifiquei o cabo de rede, mas os trabalhos ficam presos na fila.',
        'hardware',
        'alta',
        'pendente',
        null,
        date('Y-m-d H:i:s', time() - (2 * 86400))
    );

    $ensureTicket(
        $carlosId,
        'Falha de conexão no setor',
        'O acesso à internet cai de forma intermitente no setor de vendas. O problema afeta pelo menos quatro estações e começou após a manutenção elétrica.',
        'rede',
        'media',
        'em_atendimento',
        'Estamos verificando o switch do andar e a configuração do ponto de rede. Previsão de retorno ainda hoje.',
        date('Y-m-d H:i:s', time() - (5 * 86400))
    );

    $ensureTicket(
        $carlosId,
        'Instalação do software de relatórios',
        'Preciso do software de relatórios instalado na estação de trabalho para consolidar os indicadores mensais do setor.',
        'software',
        'baixa',
        'resolvido',
        'Software instalado, licença validada e atalho criado na área de trabalho.',
        date('Y-m-d H:i:s', time() - (12 * 86400))
    );

    $ensureTicket(
        $marianaId,
        'Computador lento ao abrir planilhas',
        'O computador está muito lento ao abrir planilhas grandes. O disco permanece em uso elevado por vários minutos e o sistema travou duas vezes.',
        'hardware',
        'media',
        'pendente',
        null,
        date('Y-m-d H:i:s', time() - 86400)
    );

    $ensureTicket(
        $marianaId,
        'Acesso à pasta compartilhada',
        'Não consigo acessar a pasta compartilhada do setor de compras. A mensagem exibida informa que a permissão foi negada.',
        'rede',
        'alta',
        'em_atendimento',
        'Permissão em análise com a infraestrutura. O acesso deverá ser liberado após a validação do gestor.',
        date('Y-m-d H:i:s', time() - (4 * 86400))
    );

    $ensureTicket(
        $marianaId,
        'Erro no sistema de ponto',
        'O sistema de ponto não registra a saída desde ontem. A página apresenta erro ao salvar o horário e a inconsistência aparece no espelho de ponto.',
        'software',
        'media',
        'resolvido',
        'Base de dados do ponto corrigida e registros inconsistentes reprocessados.',
        date('Y-m-d H:i:s', time() - (10 * 86400))
    );

    $ensureComment(
        'Falha de conexão no setor',
        $adminEmail,
        'Identificamos a instabilidade no switch do andar e estamos validando a configuração do ponto de rede. O setor de vendas permanece priorizado.',
        date('Y-m-d H:i:s', time() - (4 * 86400))
    );

    $ensureComment(
        'Falha de conexão no setor',
        'carlos@example.com',
        'O acesso voltou por alguns minutos no fim da tarde, mas caiu novamente. As quatro estações continuam afetadas.',
        date('Y-m-d H:i:s', time() - (3 * 86400))
    );

    $ensureComment(
        'Acesso à pasta compartilhada',
        'mariana@example.com',
        'O gestor do setor de compras já enviou a aprovação de acesso por e-mail para a equipe de infraestrutura.',
        date('Y-m-d H:i:s', time() - (3 * 86400))
    );

    $ensureComment(
        'Acesso à pasta compartilhada',
        $adminEmail,
        'Permissão concedida e validada com a usuária. O acesso à pasta compartilhada foi restabelecido.',
        date('Y-m-d H:i:s', time() - (2 * 86400))
    );

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Falha ao executar o seed: ' . $exception->getMessage() . "\n");
    exit(1);
}

echo "\nSeed concluído: {$createdUsers} usuário(s), {$createdTickets} chamado(s) e {$createdComments} comentário(s) criado(s).\n";
echo "Administrador: {$adminEmail}\n";
echo "Funcionários: carlos@example.com e mariana@example.com\n";
echo "As senhas foram lidas do .env e não são exibidas.\n";
