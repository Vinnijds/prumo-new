<?php

namespace App\Support;

/**
 * Cor de destaque da empresa e as variações usadas nas telas (CSS em <x-brand-style>).
 * O texto sobre a cor (branco ou tinta) é escolhido pelo contraste, então qualquer cor fica legível.
 */
class BrandPalette
{
    /** Cor padrão da empresa (âmbar), enquanto ela não escolhe outra na Personalização. */
    public const DEFAULT = '#C2941D';

    /** Sugestões na Personalização (a empresa também pode escolher qualquer outra). */
    public const PRESETS = [
        '#C2941D' => 'Âmbar',
        '#9B2335' => 'Vinho',
        '#3D5A80' => 'Ardósia',
        '#2E7D5B' => 'Verde',
        '#6B4E9B' => 'Ameixa',
        '#C2541C' => 'Cobre',
        '#1F6F8B' => 'Petróleo',
        '#14212B' => 'Tinta',
    ];

    public const INK = '#14212B';

    public static function isValid(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) === 1;
    }

    /** Variáveis CSS: --brand-rgb, --brand-dark-rgb, --brand-soft-rgb e --on-brand (texto sobre a cor). */
    public static function cssVariables(string $hex): array
    {
        [$r, $g, $b] = self::rgb($hex);
        $dark = array_map(fn ($c) => (int) round($c * 0.78), [$r, $g, $b]);
        $soft = array_map(fn ($c) => (int) round($c + (255 - $c) * 0.88), [$r, $g, $b]);

        return [
            '--brand-rgb' => "{$r} {$g} {$b}",
            '--brand-dark-rgb' => implode(' ', $dark),
            '--brand-soft-rgb' => implode(' ', $soft),
            '--on-brand' => self::textOn($hex),
            // Texto na cor da empresa sobre fundo claro: cor clara (texto escuro por cima) vira um tom mais escuro
            // Modo escuro: fundo da tela e superfícies em tinta com um toque da cor da empresa
            '--dark-page-rgb' => self::mix([14, 23, 30], [$r, $g, $b], 0.06),
            '--dark-surface-rgb' => self::mix([27, 42, 53], [$r, $g, $b], 0.09),
            '--brand-ink-rgb' => self::textOn($hex) === self::INK
                ? implode(' ', array_map(fn ($x) => (int) round($x * 0.6), [$r, $g, $b]))
                : "{$r} {$g} {$b}",
        ];
    }

    /** Branco ou tinta, o que der mais contraste sobre a cor (WCAG). */
    public static function textOn(string $hex): string
    {
        $l = self::luminance($hex);
        $withWhite = 1.05 / ($l + 0.05);
        $withInk = ($l + 0.05) / (self::luminance(self::INK) + 0.05);

        return $withWhite >= $withInk ? '#FFFFFF' : self::INK;
    }

    private static function luminance(string $hex): float
    {
        $channel = function (int $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        [$r, $g, $b] = self::rgb($hex);

        return 0.2126 * $channel($r) + 0.7152 * $channel($g) + 0.0722 * $channel($b);
    }

    private static function mix(array $base, array $accent, float $amount): string
    {
        return implode(' ', array_map(fn ($b, $a) => (int) round($b + ($a - $b) * $amount), $base, $accent));
    }

    private static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }
}
