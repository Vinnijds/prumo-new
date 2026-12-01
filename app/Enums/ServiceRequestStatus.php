<?php

namespace App\Enums;

/**
 * Situação da solicitação do cliente (independente da situação de cada visita).
 *
 *   pending ──► accepted ◄──► scheduled ──► completed
 *      │            │              │
 *      └► rejected  └──► cancelled ◄┘      (pending também pode ser cancelada)
 *
 * accepted = aceita, sem visita ativa (aguardando agendamento ou a próxima etapa);
 * scheduled = há visita agendada ou em andamento.
 */
enum ServiceRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /** Transições permitidas (validadas no servidor, nunca só na tela). */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::Scheduled, self::Completed, self::Cancelled],
            self::Scheduled => [self::Accepted, self::Completed, self::Cancelled],
            self::Completed, self::Rejected, self::Cancelled => [],
        }, true);
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled], true);
    }

    /** Pode receber nova visita. */
    public function canSchedule(): bool
    {
        return in_array($this, [self::Accepted, self::Scheduled], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando análise',
            self::Accepted => 'Aceita, aguardando agendamento',
            self::Scheduled => 'Visita agendada',
            self::Completed => 'Concluída',
            self::Rejected => 'Recusada',
            self::Cancelled => 'Cancelada',
        };
    }

    /** Rótulo curto para filtros e listas. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendentes',
            self::Accepted => 'A agendar',
            self::Scheduled => 'Agendadas',
            self::Completed => 'Concluídas',
            self::Rejected => 'Recusadas',
            self::Cancelled => 'Canceladas',
        };
    }

    /** Classes do selo de situação (cores semânticas). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-yellow-50 text-yellow-800',
            self::Accepted => 'bg-blue-50 text-blue-800',
            self::Scheduled => 'bg-indigo-50 text-indigo-800',
            self::Completed => 'bg-green-50 text-green-800',
            self::Rejected, self::Cancelled => 'bg-red-50 text-red-700',
        };
    }
}
