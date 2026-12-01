<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Address;
use App\Support\Company;
use Illuminate\Http\Request;

/**
 * Configurações da empresa: contato institucional e endereço (no cadastro da empresa; aparecem no site e
 * são a partida padrão do deslocamento) e as regras de atendimento do cliente (em settings).
 */
class SettingController extends Controller
{
    /** Regras de atendimento do cliente (chave em settings => definição). */
    private function moduleFields(): array
    {
        return [
            'customer_booking_days' => [
                'label' => 'Até quantos dias à frente o cliente pode sugerir a visita',
                'help' => 'Ex: 30 = ao solicitar, o cliente vê os dias livres dos próximos 30 dias.',
                'rules' => ['required', 'integer', 'min:1', 'max:180'],
                'default' => \App\Services\VisitAvailability::CUSTOMER_DAYS,
                'min' => 1, 'max' => 180,
            ],
            'customer_date_range' => [
                'label' => 'Permitir que o cliente indique um período',
                'help' => 'Além de um dia, o cliente pode escolher "qualquer dia entre" duas datas. Desmarcado: só um dia.',
                'rules' => ['required', 'boolean'],
                'default' => 1,
                'type' => 'boolean',
            ],
        ];
    }

    public function index()
    {
        $business = Company::business();
        $fields = $this->moduleFields();
        $values = collect($fields)->map(fn ($field, $key) => Setting::getVal($key, $field['default']))->all();

        return view('admin.settings.index', compact('business', 'fields', 'values'));
    }

    public function update(Request $request)
    {
        $fields = $this->moduleFields();

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
        ] + Address::rules(required: false) + Address::pointRules()
          + collect($fields)->map(fn ($field) => $field['rules'])->all(), [], [
            'phone' => 'telefone', 'email' => 'e-mail',
        ] + Address::attributes() + collect($fields)->map(fn ($field) => mb_strtolower($field['label']))->all());

        $address = Address::normalize($validated);

        Company::business()->update([
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            // Resumo em uma linha (campo antigo) + endereço estruturado e ponto no mapa (partida padrão do deslocamento)
            'address' => Address::oneLine($address),
        ] + Address::toUserColumns($address) + Address::point($validated));

        foreach ($fields as $key => $field) {
            $type = ($field['type'] ?? null) === 'boolean' ? 'boolean' : (in_array('integer', $field['rules'], true) ? 'integer' : 'string');
            Setting::put($key, $type === 'boolean' ? (int) (bool) $validated[$key] : $validated[$key], $type);
        }

        return back()->with('success', 'Configurações atualizadas com sucesso.');
    }
}
