<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Endereço estruturado brasileiro (CEP, logradouro, número, complemento, bairro, município, UF).
 * Usado no cadastro de pessoas e no local de cada serviço externo. O preenchimento pelo CEP (ViaCEP)
 * é só uma ajuda na tela: todos os campos continuam editáveis e nada depende do serviço externo.
 */
class Address
{
    public const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB',
        'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    /** Regras de validação dos campos (nomes dos campos do formulário). */
    public static function rules(bool $required = true, bool $withReference = false): array
    {
        $req = $required ? 'required' : 'nullable';

        $rules = [
            'postal_code' => [$req, 'string', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => [$req, 'string', 'max:255'],
            'number' => [$req, 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:100'],
            'district' => [$req, 'string', 'max:100'],
            'city' => [$req, 'string', 'max:100'],
            'state' => [$req, 'string', 'size:2', 'in:' . implode(',', self::STATES) . ',' . implode(',', array_map('strtolower', self::STATES))],
        ];

        if ($withReference) {
            $rules['reference'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /** Ponto no mapa (opcional; os dois juntos), vindo de <x-address-chooser>. */
    public static function pointRules(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    /** Ponto validado nas colunas latitude/longitude (vazio = sem ponto). */
    public static function point(array $validated): array
    {
        $has = isset($validated['latitude'], $validated['longitude']) && $validated['latitude'] !== '' && $validated['longitude'] !== '';

        return [
            'latitude' => $has ? (float) $validated['latitude'] : null,
            'longitude' => $has ? (float) $validated['longitude'] : null,
        ];
    }

    /** Endereço da empresa no formato do formulário (as colunas são as mesmas do usuário). */
    public static function fromBusiness($business): array
    {
        return self::fromUser($business);
    }

    /** Resumo em uma linha (ex: businesses.address). */
    public static function oneLine(array $address): ?string
    {
        $line = trim(implode(', ', array_filter([
            trim(($address['street'] ?? '') . ', ' . ($address['number'] ?? ''), ', '),
            $address['district'] ?? null,
            trim(($address['city'] ?? '') . '/' . ($address['state'] ?? ''), '/'),
        ])), ', ');

        return $line === '' ? null : $line;
    }

    public static function attributes(): array
    {
        return [
            'postal_code' => 'CEP', 'street' => 'logradouro', 'number' => 'número', 'complement' => 'complemento',
            'district' => 'bairro', 'city' => 'município', 'state' => 'UF', 'reference' => 'ponto de referência',
            'latitude' => 'ponto no mapa', 'longitude' => 'ponto no mapa',
        ];
    }

    /** Padroniza o que foi digitado: CEP 00000-000, UF maiúscula, espaços aparados. */
    public static function normalize(array $input): array
    {
        $digits = preg_replace('/\D/', '', (string) ($input['postal_code'] ?? ''));
        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : preg_replace('/\s+/', ' ', $v);

        return [
            'postal_code' => strlen($digits) === 8 ? substr($digits, 0, 5) . '-' . substr($digits, 5) : null,
            'street' => $clean($input['street'] ?? null),
            'number' => $clean($input['number'] ?? null),
            'complement' => $clean($input['complement'] ?? null),
            'district' => $clean($input['district'] ?? null),
            'city' => $clean($input['city'] ?? null),
            'state' => ($s = $clean($input['state'] ?? null)) ? strtoupper($s) : null,
            'reference' => $clean($input['reference'] ?? null),
        ];
    }

    /** Campos do cadastro do usuário (a tabela users usa address_number). */
    public static function toUserColumns(array $address): array
    {
        return [
            'postal_code' => $address['postal_code'],
            'street' => $address['street'],
            'address_number' => $address['number'],
            'complement' => $address['complement'],
            'district' => $address['district'],
            'city' => $address['city'],
            'state' => $address['state'],
        ];
    }

    /** Endereço do cadastro do usuário no formato do formulário (para pré-preencher). */
    public static function fromUser($user): array
    {
        return [
            'postal_code' => $user?->postal_code, 'street' => $user?->street, 'number' => $user?->address_number,
            'complement' => $user?->complement, 'district' => $user?->district, 'city' => $user?->city,
            'state' => $user?->state, 'reference' => null,
        ];
    }

    /** Chave de comparação de município: sem acentos, minúsculas e espaços simples. */
    public static function cityKey(string $city): string
    {
        return Str::of(Str::ascii($city))->lower()->squish()->toString();
    }

    /** Link de navegação externa (abre o app de mapas do aparelho). */
    public static function mapsUrl(string $oneLine): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($oneLine);
    }
}
