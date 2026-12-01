<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Support\Company;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * Dado da empresa (business_id): as consultas enxergam só a empresa do sistema e novos registros recebem
 * o business_id dela automaticamente. Sem empresa definida (ver App\Support\Company), nada é visível e nada
 * pode ser criado (falha fechada). A coluna existe porque o banco de produção ainda guarda dados de outras
 * empresas da época da plataforma; ver docs/DATABASE.md.
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $query) {
            $column = $query->getModel()->getTable() . '.business_id';

            if ($id = Company::id()) {
                $query->where($column, $id);
            } else {
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (empty($model->business_id)) {
                $model->business_id = Company::id();
            }

            if (empty($model->business_id)) {
                throw new LogicException('Registro de ' . static::class . ' sem empresa definida.');
            }
        });
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
