<?php

declare(strict_types=1);

use App\Support\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$db = config('db', []);
$name = (string) ($db['name'] ?? '');
$host = (string) ($db['host'] ?? '127.0.0.1');
$port = (int) ($db['port'] ?? 3306);
$user = (string) ($db['user'] ?? 'root');
$password = (string) ($db['password'] ?? '');

if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    fwrite(STDERR, "DB_NAME inválido. Use apenas letras, números e underscore.\n");
    exit(1);
}

try {
    $server = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $server->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $name
    ));
    echo "[+] Banco verificado: {$name}\n";

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name),
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $schemaFile = BASE_PATH . '/database/schema.sql';
    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        throw new RuntimeException('Não foi possível ler database/schema.sql.');
    }

    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    echo "[+] Tabelas criadas/verificadas com sucesso.\n";

    // Migrações idempotentes para bancos criados antes das funcionalidades novas.
    $columnExists = static function (PDO $pdo, string $database, string $table, string $column): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name'
        );
        $stmt->execute([
            ':schema' => $database,
            ':table_name' => $table,
            ':column_name' => $column,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    };

    $constraintExists = static function (PDO $pdo, string $database, string $table, string $constraint): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = :schema AND TABLE_NAME = :table_name AND CONSTRAINT_NAME = :constraint_name'
        );
        $stmt->execute([
            ':schema' => $database,
            ':table_name' => $table,
            ':constraint_name' => $constraint,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    };

    if (!$columnExists($pdo, $name, 'users', 'active')) {
        $pdo->exec(
            'ALTER TABLE users
             ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER perfil,
             ADD KEY idx_users_active (active)'
        );
        echo "[+] Migração aplicada: users.active\n";
    }

    if (!$constraintExists($pdo, $name, 'users', 'chk_users_active')) {
        try {
            $pdo->exec('ALTER TABLE users ADD CONSTRAINT chk_users_active CHECK (active IN (0, 1))');
            echo "[+] Migração aplicada: chk_users_active\n";
        } catch (Throwable $exception) {
            // Alguns motores antigos ignoram/limitam CHECK; a coluna continua válida.
            echo "[!] Aviso: não foi possível criar chk_users_active ({$exception->getMessage()}).\n";
        }
    }

    echo "\nPróximo passo: execute database/seed.php para criar os usuários e dados fictícios.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Falha no setup do banco: ' . $exception->getMessage() . "\n");
    exit(1);
}
