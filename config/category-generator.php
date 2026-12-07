<?php

/**
 * KI-Kategorien je Tenant (SUN-KAT #2), Befehl tenants:categories:generate.
 *
 * Der KI-Aufruf laeuft ueber die vorhandene Anthropic-Anbindung
 * (config/ai.php: Schluessel und Basis-URL, Laravel-HTTP-Client wie in
 * App\ProfileRequests\Ai\RequestClassifier). Nur das Modell steht hier.
 */
return [

    /*
    | Modell. Vorgabe ist das Modell, mit dem die Anthropic-Anbindung im Repo
    | aktuell laeuft (profile-requests.claude_model). Der Wert in
    | ai.providers.anthropic.model ('claude-sonnet-4-20250514') kennt der
    | Schluessel nicht mehr (404), deshalb nicht der.
    */
    'model' => env('CATEGORY_GENERATOR_MODEL', 'claude-sonnet-5-5'),

    'max_tokens' => 4000,

    'timeout' => 120,

    /*
    | Zielzahl der Kategorien (--count), erlaubt min..max.
    */
    'default_count' => 20,
    'min_count' => 15,
    'max_count' => 30,

    /*
    | Auffang-Kategorien: zaehlen beim Pruefen "hat der Tenant schon
    | Kategorien?" nicht mit. Vergleich ohne Gross-/Kleinschreibung gegen
    | Name und Slug.
    */
    'fallback_categories' => [
        'Sonstiges',
        'Sonstige',
        'Allgemein',
    ],

    /*
    | Gesundheitsportale bekommen im Prompt die Vorgabe "nur offizielle
    | Fachgebiets- bzw. Leistungsbezeichnungen". Erkannt wird ueber Tenant-IDs
    | oder ueber ein Stichwort in Branche (Tenant-Begriffe), Portalname oder
    | Domain.
    */
    'health' => [
        'tenant_ids' => [],
        'keywords' => [
            'arzt',
            'ärzt',
            'aerzt',
            'apotheke',
            'chirurg',
            'medizin',
        ],
    ],

];
