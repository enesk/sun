<?php

declare(strict_types=1);

namespace App\Categories;

use App\Models\Portal\Category;
use App\Models\Tenant;
use App\Support\TenantCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

/**
 * Kategorieliste je Tenant per KI (SUN-KAT #2).
 *
 * Erwartet einen initialisierten Tenant-Kontext: gelesen und geschrieben wird
 * ueber das Category-Model (TenantConnection), nie ueber eigene Verbindungen.
 *
 * Der KI-Aufruf nutzt die vorhandene Anthropic-Anbindung: Schluessel und
 * Basis-URL aus config/ai.php, Messages API ueber den Laravel-HTTP-Client wie
 * in App\ProfileRequests\Ai\RequestClassifier. Kein Prefill — die aktuellen
 * Modelle lehnen einen vorgegebenen Antwortanfang ab.
 *
 * Diese Klasse legt ausschliesslich Kategorien an. Sie ordnet keine Firma zu
 * und aendert oder loescht keine bestehende Kategorie.
 */
class CategoryGenerator
{
    private const NAME_MAX = 40;

    private const DESCRIPTION_MAX = 160;

    private const SLUG_MAX = 60;

    private const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Cache-Schluessel der Portal-Kategorielisten (ohne Stadt-Varianten). */
    private const CACHE_KEYS = [
        'portal.categories.home',
        'portal.categories.index',
        'portal.categories.sidebar',
    ];

    /**
     * Bestehende Kategorien ohne Auffang-Kategorien wie 'Sonstiges'.
     */
    public function realCategoryCount(): int
    {
        return $this->existingCategories()
            ->reject(fn (Category $category): bool => $this->isFallback($category))
            ->count();
    }

    /**
     * @return Collection<int, Category>
     */
    public function existingCategories(): Collection
    {
        return Category::query()->get(['id', 'name', 'slug', 'sort_order']);
    }

    /**
     * Vorschlaege der KI, geprueft. Ein zweiter Versuch bei ungueltiger
     * Antwort; scheitert auch der, fliegt eine Exception.
     *
     * @return list<array{name: string, slug: string, description: string}>
     */
    public function generate(Tenant $tenant, int $count): array
    {
        $existing = $this->existingCategories();
        $prompt = $this->prompt($tenant, $count, $existing);
        $lastError = '';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $currentPrompt = $attempt === 1
                ? $prompt
                : $prompt."\n\nDeine vorige Antwort war ungueltig ({$lastError}). Halte dich exakt an das Format und alle Vorgaben.";

            try {
                return $this->validate($this->call($currentPrompt), $existing);
            } catch (UnexpectedValueException $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new RuntimeException("Antwort zweimal ungueltig: {$lastError}");
    }

    /**
     * Legt die Kategorien in einer Transaktion an und leert danach den
     * Kategorien-Cache des Tenants. Befuellt nur Spalten, die die Tabelle hat.
     *
     * @param  list<array{name: string, slug: string, description: string}>  $proposals
     */
    public function store(array $proposals): int
    {
        $model = new Category;
        $connection = $model->getConnection();
        $columns = Schema::connection($connection->getName())->getColumnListing($model->getTable());

        $connection->transaction(function () use ($proposals, $columns): void {
            $sortOrder = in_array('sort_order', $columns, true)
                ? (int) Category::query()->max('sort_order')
                : 0;

            foreach ($proposals as $proposal) {
                $attributes = [];

                foreach (['name', 'slug', 'description'] as $column) {
                    if (in_array($column, $columns, true)) {
                        $attributes[$column] = $proposal[$column];
                    }
                }

                if (in_array('sort_order', $columns, true)) {
                    $attributes['sort_order'] = ++$sortOrder;
                }

                // Sichtbarkeit/Aktiv-Status nur, falls die Tabelle solche Spalten hat.
                foreach (['is_active', 'active', 'is_visible', 'visible'] as $flag) {
                    if (in_array($flag, $columns, true)) {
                        $attributes[$flag] = true;
                    }
                }

                (new Category)->forceFill($attributes)->save();
            }
        });

        foreach (self::CACHE_KEYS as $key) {
            TenantCache::forget($key);
        }

        return count($proposals);
    }

    /**
     * @param  Collection<int, Category>  $existing
     */
    public function prompt(Tenant $tenant, int $count, Collection $existing): string
    {
        $terms = (array) $tenant->terms;
        $branch = trim((string) ($terms['branche'] ?? ''));
        $branchPlural = trim((string) ($terms['branche_plural'] ?? ''));
        $portal = trim((string) ($terms['portal'] ?? $tenant->name));
        $domain = (string) ($tenant->getAttribute('domain') ?? '');

        $lines = [
            'Erstelle eine Kategorieliste fuer ein deutsches Branchenportal.',
            '',
            "Portalname: {$portal} ({$tenant->name})",
            "Hauptdomain: {$domain}",
            "Branche: {$branch}".($branchPlural !== '' ? " (Plural: {$branchPlural})" : ''),
            '',
            'Vorgaben:',
            "- Genau {$count} Kategorien, mindestens ".$this->minCount().' und hoechstens '.$this->maxCount().'.',
            '- Kategorien sind Leistungen oder Fachgebiete, die ein Betrieb dieser Branche fuer sich auswaehlen wuerde.',
            '- Keine Staedte, keine Marken, keine Ueberschneidungen zwischen Kategorien, keine Sammelbegriffe wie "Allgemein" oder "Sonstiges".',
            '- name: deutsch, Singular oder branchenuebliche Bezeichnung, hoechstens '.self::NAME_MAX.' Zeichen.',
            '- slug: klein, nur a-z, 0-9 und Bindestrich, Umlaute als ae/oe/ue, ß als ss, hoechstens '.self::SLUG_MAX.' Zeichen.',
            '- description: ein deutscher Satz, hoechstens '.self::DESCRIPTION_MAX.' Zeichen.',
            '- Keine doppelten Namen oder Slugs.',
            '- Beispiel fuer ein Gutachter-Portal: Kfz-Gutachter, Immobiliengutachter, Bausachverstaendiger.',
        ];

        if ($this->isHealthTenant($tenant)) {
            $lines[] = '- Dies ist ein Gesundheitsportal: nur offizielle Fachgebiets- bzw. Leistungsbezeichnungen '
                .'(z. B. nach Weiterbildungsordnung), keine erfundenen Begriffe.';
        }

        $orientation = $this->mappingOrientation($branch);

        if ($orientation !== []) {
            $lines[] = '';
            $lines[] = 'Zur Orientierung, bereits bekannte deutsche Kategorienamen dieser Branche: '.implode(', ', $orientation);
        }

        if ($existing->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Diese Kategorien gibt es schon; schlage keine davon erneut vor, auch nicht mit gleichem Slug:';

            foreach ($existing as $category) {
                $lines[] = "- {$category->name} ({$category->slug})";
            }
        }

        $lines[] = '';
        $lines[] = 'Antworte ausschliesslich mit reinem JSON ohne Begleittext und ohne Codeblock, '
            .'als Liste von Objekten: [{"name": "...", "slug": "...", "description": "..."}]';

        return implode("\n", $lines);
    }

    public function isHealthTenant(Tenant $tenant): bool
    {
        $ids = array_map('intval', (array) config('category-generator.health.tenant_ids', []));

        if (in_array((int) $tenant->getKey(), $ids, true)) {
            return true;
        }

        $haystack = mb_strtolower(implode(' ', [
            (string) (((array) $tenant->terms)['branche'] ?? ''),
            (string) $tenant->name,
            (string) ($tenant->getAttribute('domain') ?? ''),
        ]));

        foreach ((array) config('category-generator.health.keywords', []) as $keyword) {
            if ($keyword !== '' && str_contains($haystack, mb_strtolower((string) $keyword))) {
                return true;
            }
        }

        return false;
    }

    public function minCount(): int
    {
        return (int) config('category-generator.min_count', 15);
    }

    public function maxCount(): int
    {
        return (int) config('category-generator.max_count', 30);
    }

    /**
     * Deutsche Namen aus config/category-mapping.php, deren Gruppe zur Branche
     * passt (Teilwort-Treffer zwischen Branche und Kindkategorie).
     *
     * @return list<string>
     */
    private function mappingOrientation(string $branch): array
    {
        $branch = mb_strtolower($branch);

        if ($branch === '') {
            return [];
        }

        foreach ((array) config('category-mapping.categories', []) as $group) {
            foreach ((array) ($group['children'] ?? []) as $child) {
                $parts = array_map('trim', explode('&', mb_strtolower((string) ($child['name'] ?? ''))));

                foreach ($parts as $part) {
                    if (mb_strlen($part) >= 4 && (str_contains($branch, $part) || str_contains($part, $branch))) {
                        return array_values(array_map(
                            fn (array $item): string => (string) $item['name'],
                            (array) $group['children'],
                        ));
                    }
                }
            }
        }

        return [];
    }

    private function isFallback(Category $category): bool
    {
        $fallbacks = array_map(
            fn ($name): string => mb_strtolower(trim((string) $name)),
            (array) config('category-generator.fallback_categories', []),
        );
        $fallbackSlugs = array_map(fn (string $name): string => Str::slug($name), $fallbacks);

        return in_array(mb_strtolower(trim((string) $category->name)), $fallbacks, true)
            || in_array((string) $category->slug, $fallbackSlugs, true);
    }

    private function call(string $prompt): string
    {
        $config = (array) config('ai.providers.anthropic');
        $apiKey = (string) ($config['api_key'] ?? '');

        if ($apiKey === '') {
            throw new RuntimeException('ANTHROPIC_API_KEY ist nicht gesetzt.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])
            ->timeout((int) config('category-generator.timeout', 120))
            ->retry(2, 2000, throw: false)
            ->post(rtrim((string) ($config['base_url'] ?? 'https://api.anthropic.com/v1'), '/').'/messages', [
                'model' => (string) config('category-generator.model'),
                'max_tokens' => (int) config('category-generator.max_tokens', 4000),
                'system' => 'Du erstellst Kategorielisten fuer deutsche Branchenportale. '
                    .'Du antwortest ausschliesslich mit gueltigem JSON.',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Anthropic API {$response->status()}: ".Str::limit($response->body(), 300));
        }

        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
                return (string) $block['text'];
            }
        }

        throw new RuntimeException('Anthropic API: Antwort ohne Textblock.');
    }

    /**
     * @param  Collection<int, Category>  $existing
     * @return list<array{name: string, slug: string, description: string}>
     */
    private function validate(string $raw, Collection $existing): array
    {
        $raw = trim($raw);
        $raw = (string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);

        $start = strpos($raw, '[');
        $end = strrpos($raw, ']');

        if ($start === false || $end === false || $end < $start) {
            throw new UnexpectedValueException('keine JSON-Liste gefunden');
        }

        $data = json_decode(substr($raw, $start, $end - $start + 1), true);

        if (! is_array($data) || ! array_is_list($data)) {
            throw new UnexpectedValueException('kein gueltiges JSON');
        }

        $total = count($data);

        if ($total < $this->minCount() || $total > $this->maxCount()) {
            throw new UnexpectedValueException("{$total} Eintraege statt {$this->minCount()} bis {$this->maxCount()}");
        }

        $names = $existing->map(fn (Category $c): string => mb_strtolower(trim((string) $c->name)))->all();
        $slugs = $existing->map(fn (Category $c): string => (string) $c->slug)->all();
        $result = [];

        foreach ($data as $index => $item) {
            $position = $index + 1;

            if (! is_array($item)) {
                throw new UnexpectedValueException("Eintrag {$position} ist kein Objekt");
            }

            $name = trim((string) ($item['name'] ?? ''));
            $slug = trim((string) ($item['slug'] ?? ''));
            $description = trim((string) ($item['description'] ?? ''));

            if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
                throw new UnexpectedValueException("Eintrag {$position}: Name leer oder laenger als ".self::NAME_MAX.' Zeichen');
            }

            if (strlen($slug) > self::SLUG_MAX || preg_match(self::SLUG_PATTERN, $slug) !== 1) {
                throw new UnexpectedValueException("Eintrag {$position}: Slug '{$slug}' ungueltig");
            }

            if ($description === '' || mb_strlen($description) > self::DESCRIPTION_MAX) {
                throw new UnexpectedValueException("Eintrag {$position}: Beschreibung leer oder laenger als ".self::DESCRIPTION_MAX.' Zeichen');
            }

            $key = mb_strtolower($name);

            if (in_array($key, $names, true) || in_array($slug, $slugs, true)) {
                throw new UnexpectedValueException("Eintrag {$position}: '{$name}' / '{$slug}' doppelt");
            }

            $names[] = $key;
            $slugs[] = $slug;
            $result[] = ['name' => $name, 'slug' => $slug, 'description' => $description];
        }

        return $result;
    }
}
