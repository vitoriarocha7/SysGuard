<?php

declare(strict_types=1);

namespace App\Models;

final class Ticket
{
    public const CATEGORIES = [
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede' => 'Rede',
        'outros' => 'Outros',
    ];

    public const PRIORITIES = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
    ];

    public const STATUSES = [
        'pendente' => 'Pendente',
        'em_atendimento' => 'Em atendimento',
        'resolvido' => 'Resolvido',
    ];

    public const TRANSITIONS = [
        'pendente' => ['em_atendimento'],
        'em_atendimento' => ['resolvido'],
        'resolvido' => [],
    ];

    public static function categoryLabel(string $value): string
    {
        return self::CATEGORIES[$value] ?? $value;
    }

    public static function priorityLabel(string $value): string
    {
        return self::PRIORITIES[$value] ?? $value;
    }

    public static function statusLabel(string $value): string
    {
        return self::STATUSES[$value] ?? $value;
    }

    public static function statusClass(string $value): string
    {
        return match ($value) {
            'pendente' => 'badge-warning',
            'em_atendimento' => 'badge-info',
            'resolvido' => 'badge-success',
            default => 'badge-neutral',
        };
    }

    public static function priorityClass(string $value): string
    {
        return match ($value) {
            'alta' => 'badge-danger',
            'media' => 'badge-warning',
            'baixa' => 'badge-neutral',
            default => 'badge-neutral',
        };
    }

    public static function canTransition(string $from, string $to): bool
    {
        if (!array_key_exists($from, self::STATUSES) || !array_key_exists($to, self::STATUSES)) {
            return false;
        }

        return $from === $to || in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * @return array<string, string>
     */
    public static function allowedStatusOptions(string $current): array
    {
        $allowed = [$current => self::statusLabel($current)];
        foreach (self::TRANSITIONS[$current] ?? [] as $next) {
            $allowed[$next] = self::statusLabel($next);
        }

        return $allowed;
    }
}
