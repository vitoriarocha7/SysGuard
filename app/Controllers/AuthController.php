<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\UserRepository;
use App\Support\Audit;
use App\Support\Security;
use App\View;
use PDOException;

final class AuthController
{
    public function showLogin(): void
    {
        View::render('auth/login', [
            'pageTitle' => 'Entrar | SysGuard',
            'loggedOut' => isset($_GET['logged_out']),
            'errors' => [],
            'email' => '',
        ], 'guest');
    }

    public function login(): void
    {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Informe seu e-mail.';
        } elseif (mb_strlen($email) > 190) {
            $errors['email'] = 'E-mail inválido.';
        }

        if ($password === '') {
            $errors['password'] = 'Informe sua senha.';
        } elseif (strlen($password) > 1024) {
            $errors['password'] = 'Senha inválida.';
        }

        if ($errors !== []) {
            $this->renderLogin($errors, $email);
            return;
        }

        $ip = Security::clientIp();
        $attempts = new LoginAttemptRepository();
        $maxAttempts = (int) config('security.login_max_attempts', 5);
        $windowMinutes = (int) config('security.login_window_minutes', 15);

        if ($attempts->isBlocked($email, $ip, $maxAttempts, $windowMinutes)) {
            Audit::log('login_bloqueado', 'sessao', null, 'limite de tentativas excedido');
            $this->renderLogin([
                'geral' => 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.',
            ], $email);
            return;
        }

        $users = new UserRepository();
        $user = $users->findByEmail($email);
        $hash = $user['password_hash'] ?? (string) config('security.dummy_password_hash');
        $passwordMatches = password_verify($password, $hash);
        $valid = $user !== null && $passwordMatches;

        if ($valid && (int) ($user['active'] ?? 1) !== 1) {
            $attempts->record($email, $ip);
            Audit::log('login_falhou', 'sessao', null, 'conta desativada');

            // Mesma mensagem genérica para não revelar o estado da conta.
            $this->renderLogin(['geral' => 'E-mail ou senha inválidos.'], $email);
            return;
        }

        if (!$valid) {
            $attempts->record($email, $ip);
            Audit::log('login_falhou', 'sessao', null, 'credenciais inválidas');

            // Mensagem genérica: não confirma se o e-mail está cadastrado.
            $this->renderLogin(['geral' => 'E-mail ou senha inválidos.'], $email);
            return;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $attempts->clear($email, $ip);
        Auth::login($user);
        Csrf::rotate();
        Audit::log('login', 'sessao', null, 'autenticação bem-sucedida');
        flash('success', 'Bem-vindo, ' . $user['nome'] . '.');

        redirect($user['perfil'] === 'administrador' ? 'admin' : 'dashboard');
    }

    public function showRegister(): void
    {
        View::render('auth/register', [
            'pageTitle' => 'Criar conta | SysGuard',
            'errors' => [],
            'name' => '',
            'email' => '',
        ], 'guest');
    }

    public function register(): void
    {
        $name = trim((string) ($_POST['nome'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        $errors = $this->validateRegistration($name, $email, $password, $confirmation);
        if ($errors !== []) {
            $this->renderRegister($errors, $name, $email);
            return;
        }

        $users = new UserRepository();
        if ($users->findByEmail($email) !== null) {
            $this->renderRegister(['email' => 'Este e-mail já está cadastrado.'], $name, $email);
            return;
        }

        try {
            // Nenhum campo de perfil é lido da requisição.
            $userId = $users->createEmployee($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->renderRegister(['email' => 'Este e-mail já está cadastrado.'], $name, $email);
                return;
            }
            throw $exception;
        }

        Auth::login([
            'id' => $userId,
            'nome' => $name,
            'email' => $email,
            'perfil' => 'funcionario',
        ]);
        Csrf::rotate();
        Audit::log('cadastro', 'usuario', $userId, 'cadastro público como funcionário');
        flash('success', 'Conta criada com sucesso. Seu perfil é Funcionário.');

        redirect('dashboard');
    }

    public function logout(): void
    {
        if (Auth::check()) {
            Auth::logout(true);
        } else {
            Auth::logout(false);
        }

        redirect('login', ['logged_out' => '1']);
    }

    private function validateRegistration(
        string $name,
        string $email,
        string $password,
        string $confirmation
    ): array {
        $errors = [];

        if (mb_strlen($name) < 3) {
            $errors['nome'] = 'O nome deve ter pelo menos 3 caracteres.';
        } elseif (mb_strlen($name) > 100) {
            $errors['nome'] = 'O nome deve ter no máximo 100 caracteres.';
        }

        if ($email === '') {
            $errors['email'] = 'Informe o e-mail.';
        } elseif (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Informe um e-mail válido.';
        }

        $minLength = (int) config('security.password_min_length', 8);
        $maxBytes = (int) config('security.password_max_bytes', 72);

        if (strlen($password) < $minLength) {
            $errors['password'] = 'A senha deve ter pelo menos ' . $minLength . ' caracteres.';
        } elseif (strlen($password) > $maxBytes) {
            $errors['password'] = 'A senha deve ter no máximo ' . $maxBytes . ' bytes.';
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'A senha deve conter pelo menos uma letra e um número.';
        }

        if ($confirmation !== $password) {
            $errors['password_confirmation'] = 'A confirmação de senha não confere.';
        }

        return $errors;
    }

    private function renderLogin(array $errors, string $email): void
    {
        View::render('auth/login', [
            'pageTitle' => 'Entrar | SysGuard',
            'loggedOut' => false,
            'errors' => $errors,
            'email' => $email,
        ], 'guest');
    }

    private function renderRegister(array $errors, string $name, string $email): void
    {
        View::render('auth/register', [
            'pageTitle' => 'Criar conta | SysGuard',
            'errors' => $errors,
            'name' => $name,
            'email' => $email,
        ], 'guest');
    }
}
