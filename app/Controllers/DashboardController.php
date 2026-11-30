<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Repositories\AuditRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\View;

final class DashboardController
{
    public function index(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        if ($user['perfil'] === 'administrador') {
            redirect('admin');
        }

        $tickets = new TicketRepository();

        View::render('dashboard/index', [
            'pageTitle' => 'Meu painel | SysGuard',
            'user' => $user,
            'stats' => $tickets->statusCounts((int) $user['id']),
            'recent' => $tickets->recent((int) $user['id'], 5),
        ]);
    }

    public function admin(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        $tickets = new TicketRepository();
        $users = new UserRepository();

        View::render('admin/index', [
            'pageTitle' => 'Painel administrativo | SysGuard',
            'user' => $user,
            'stats' => $tickets->statusCounts(null),
            'recent' => $tickets->recent(null, 8),
            'usersCount' => $users->countAll(),
            'employeesCount' => $users->countEmployees(),
            'audit' => (new AuditRepository())->recent(8),
        ]);
    }
}
