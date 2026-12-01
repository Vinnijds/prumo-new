<?php

namespace App\Enums;

/**
 * Situação que o cliente vê: Solicitado → Agendado → A caminho → Em andamento → Concluído (ou Cancelado).
 * É derivada dos estados internos (ServiceRequest::customerStatus), sem estado novo no banco.
 * "Em andamento" continua até o admin confirmar a conclusão, mesmo que o profissional já tenha sinalizado.
 */
enum CustomerStatus: string
{
    case Requested = 'requested';
    case Scheduled = 'scheduled';
    case OnTheWay = 'on_the_way';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitado',
            self::Scheduled => 'Agendado',
            self::OnTheWay => 'A caminho',
            self::InProgress => 'Em andamento',
            self::Completed => 'Concluído',
            self::Cancelled => 'Cancelado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Requested => 'bg-yellow-50 text-yellow-800',
            self::Scheduled => 'bg-indigo-50 text-indigo-800',
            self::OnTheWay, self::InProgress => 'bg-blue-50 text-blue-800',
            self::Completed => 'bg-green-50 text-green-800',
            self::Cancelled => 'bg-red-50 text-red-700',
        };
    }
}
