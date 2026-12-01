<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TicketController;
use App\Controllers\UserController;

return [
    ['GET', '/', [DashboardController::class, 'index'], ['auth']],
    ['GET', '/dashboard', [DashboardController::class, 'index'], ['auth']],
    ['GET', '/admin', [DashboardController::class, 'admin'], ['admin']],
    ['GET', '/admin/users', [UserController::class, 'index'], ['admin']],
    ['POST', '/admin/users/{id}/active', [UserController::class, 'toggleActive'], ['admin']],
    ['POST', '/admin/users/{id}/role', [UserController::class, 'toggleRole'], ['admin']],

    ['GET', '/login', [AuthController::class, 'showLogin'], ['guest']],
    ['POST', '/login', [AuthController::class, 'login'], ['guest']],
    ['GET', '/register', [AuthController::class, 'showRegister'], ['guest']],
    ['POST', '/register', [AuthController::class, 'register'], ['guest']],
    ['POST', '/logout', [AuthController::class, 'logout'], []],

    ['GET', '/tickets', [TicketController::class, 'index'], ['auth']],
    ['GET', '/tickets/create', [TicketController::class, 'createForm'], ['auth']],
    ['POST', '/tickets/create', [TicketController::class, 'store'], ['auth']],
    ['GET', '/tickets/{id}', [TicketController::class, 'show'], ['auth']],
    ['GET', '/tickets/{id}/edit', [TicketController::class, 'editForm'], ['auth']],
    ['POST', '/tickets/{id}/edit', [TicketController::class, 'update'], ['auth']],
    ['POST', '/tickets/{id}/delete', [TicketController::class, 'delete'], ['auth']],
    ['POST', '/tickets/{id}/atendimento', [TicketController::class, 'adminUpdate'], ['admin']],
    ['POST', '/tickets/{id}/comentarios', [TicketController::class, 'addComment'], ['auth']],
];
