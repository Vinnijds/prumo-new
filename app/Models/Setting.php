<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/**
 * Regra operacional simples da empresa atual (chave/valor). Ausente = valor padrão definido no código,
 * para que uma empresa nova funcione sem nenhuma configuração.
 */
class Setting extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['key', 'value', 'type'];

    public static function getVal(string $key, $default = null)
    {
        $value = self::where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function put(string $key, $value, string $type = 'string'): void
    {
        self::updateOrCreate(['key' => $key], ['value' => (string) $value, 'type' => $type]);
    }
}
