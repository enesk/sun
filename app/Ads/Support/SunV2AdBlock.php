<?php

declare(strict_types=1);

namespace App\Ads\Support;

use App\Models\Tenant;

/**
 * Werbung aus im Theme sun-v2 für ausgewählte Portale (Vorgabe von Enes,
 * 09.12.2026).
 *
 * Greift nur, wenn beides zutrifft: das Portal steht in
 * `ad-slots.sun_v2_disabled_domains` UND läuft gerade mit sun-v2
 * ({@see AdThemeContext}). Stellt ein Portal zurück auf `default`, liefert es
 * dort wieder seine Werbung aus — die Sperre gilt dem Theme, nicht dem Portal.
 *
 * Abgefragt an denselben zwei Stellen wie der Vorschau-Modus:
 * {@see \App\View\Components\AdSlot::isSuppressed()} (Generation 1, Auto Ads,
 * Sticky, AdSense-Loader) und {@see \App\View\Components\Sun\AdSlot::shouldRender()}
 * (Anker der Generation 2). Ohne gerenderten Platz zählt auch die eigene
 * Impressionszählung nichts. `ads.txt` bleibt unberührt.
 */
final class SunV2AdBlock
{
    public static function active(): bool
    {
        $tenant = function_exists('tenant') ? tenant() : null;

        if (! $tenant instanceof Tenant || AdThemeContext::forTenant($tenant) !== 'sun-v2') {
            return false;
        }

        $domain = strtolower((string) $tenant->domain);
        $domain = str_starts_with($domain, 'www.') ? substr($domain, 4) : $domain;

        $gesperrt = array_map(
            static fn ($d): string => strtolower(trim((string) $d)),
            (array) config('ad-slots.sun_v2_disabled_domains', []),
        );

        return in_array($domain, $gesperrt, true);
    }
}
