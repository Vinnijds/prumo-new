<?php

namespace App\Enums;

/**
 * Situação de uma visita. Só visitas agendadas ou em andamento ocupam a agenda do instalador.
 *
 *   scheduled ──► in_progress ──► completed
 *       │              │
 *       ├► cancelled ◄─┘
 *       └► no_show
 */
enum VisitStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /** Valores que ocupam a agenda (também usados na restrição do PostgreSQL). */
    public const ACTIVE = ['scheduled', 'in_progress'];

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Scheduled => [self::InProgress, self::Cancelled, self::NoShow],
            self::InProgress => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled, self::NoShow => [],
        }, true);
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::ACTIVE, true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluída',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'Cliente ausente',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Scheduled => 'bg-indigo-50 text-indigo-800',
            self::InProgress => 'bg-yellow-50 text-yellow-800',
            self::Completed => 'bg-green-50 text-green-800',
            self::Cancelled, self::NoShow => 'bg-red-50 text-red-700',
        };
    }
}
