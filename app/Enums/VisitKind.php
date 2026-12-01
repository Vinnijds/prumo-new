<?php

namespace App\Enums;

/**
 * Tipo de visita. "service" executa o serviço (concluí-la conclui a solicitação);
 * "inspection" é uma etapa prévia (concluí-la deixa a solicitação aguardando a próxima visita).
 */
enum VisitKind: string
{
    case Service = 'service';
    case Inspection = 'inspection';

    public function label(): string
    {
        return match ($this) {
            self::Service => 'Execução do serviço',
            self::Inspection => 'Vistoria técnica',
        };
    }
}
