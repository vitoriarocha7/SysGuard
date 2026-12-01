<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Repositories\UserRepository;
use App\Support\Audit;
use App\View;

final class UserController
{
    public function index(): void
    {
        $this->requireAdmin();

        $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $repository = new UserRepository();

        View::render('admin/users', [
            'pageTitle' => 'Gestão de usuários | SysGuard',
            'user' => Auth::user(),
            'search' => $search,
            'result' => $repository->paginate($search, $page, 10),
            'stats' => $repository->stats(),
        ]);
    }

    public function toggleActive(int $id): void
    {
        $admin = $this->requireAdmin();
        $target = $this->findOr404($id);
        $repository = new UserRepository();
        $active = (int) $target['active'] === 1;

        if ($active && (int) $target['id'] === (int) $admin['id']) {
            flash('error', 'Você não pode desativar a sua própria conta.');
            redirect('admin/users');
        }

        if ($active && $target['perfil'] === 'administrador' && $repository->countActiveAdmins() <= 1) {
            flash('error', 'O sistema precisa de pelo menos um administrador ativo.');
            redirect('admin/users');
        }

        $repository->setActive((int) $target['id'], !$active);
        Audit::log(
            $active ? 'usuario_desativado' : 'usuario_ativado',
            'usuario',
            (int) $target['id'],
            $target['email']
        );
        flash('success', $active ? 'Usuário desativado.' : 'Usuário reativado.');

        redirect('admin/users');
    }

    public function toggleRole(int $id): void
    {
        $admin = $this->requireAdmin();
        $target = $this->findOr404($id);
        $repository = new UserRepository();

        if ((int) $target['id'] === (int) $admin['id']) {
            flash('error', 'Você não pode alterar o seu próprio perfil.');
            redirect('admin/users');
        }

        $isAdmin = $target['perfil'] === 'administrador';
        if ($isAdmin && (int) $target['active'] === 1 && $repository->countActiveAdmins() <= 1) {
            flash('error', 'O sistema precisa de pelo menos um administrador ativo.');
            redirect('admin/users');
        }

        $newRole = $isAdmin ? 'funcionario' : 'administrador';
        $repository->setRole((int) $target['id'], $newRole);
        Audit::log(
            'usuario_perfil_alterado',
            'usuario',
            (int) $target['id'],
            $target['email'] . ': ' . $target['perfil'] . ' -> ' . $newRole
        );
        flash('success', $isAdmin ? 'Usuário rebaixado para funcionário.' : 'Usuário promovido a administrador.');

        redirect('admin/users');
    }

    private function requireAdmin(): array
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        if (!Auth::isAdmin()) {
            abort(403, 'Somente administradores podem gerenciar usuários.');
        }

        return $user;
    }

    private function findOr404(int $id): array
    {
        $target = (new UserRepository())->findById($id);
        if ($target === null) {
            abort(404, 'Usuário não encontrado.');
        }

        return $target;
    }
}
