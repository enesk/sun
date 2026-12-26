<?php

declare(strict_types=1);

namespace App\ProfileRequests\Actions;

use App\Models\Portal\Company;
use App\Models\User;
use App\ProfileRequests\Enums\RequestEventType;
use App\ProfileRequests\Models\ProfileRequest;
use App\ProfileRequests\Models\RequestEvent;
use App\ProfileRequests\Support\FieldRenderer;
use Illuminate\Support\Str;

/**
 * Den zugeordneten Betrieb direkt aus dem Vorgang heraus bearbeiten.
 *
 * Der Weg neben dem Diff: Enes liest die Anfrage und tippt die Korrektur
 * selbst ein, statt auf einen Vorschlag der KI zu warten. Geschrieben wird
 * ueber {@see ApplyChanges::writeValues()} — dieselbe Feldlogik, derselbe
 * Kontextwechsel ins Portal, dieselben Caches.
 *
 * Bewusst **kein Statuswechsel und keine Mail**: die Bearbeitung ist
 * Handarbeit am Profil, keine Entscheidung ueber den Vorgang. Was geaendert
 * wurde, steht mit Alt- und Neuwert im Protokoll des Vorgangs.
 */
class EditCompany
{
    /**
     * Felder des Formulars. `city` ist der Ortsname; alles andere sind
     * Spalten von `companies`.
     *
     * @var list<string>
     */
    public const FIELDS = [
        'name',
        'street',
        'house_no',
        'zipcode',
        'city',
        'tel',
        'email',
        'website',
        'description',
        'social_facebook',
        'social_instagram',
        'social_linkedin',
        'social_youtube',
        'video_url',
    ];

    public function __construct(
        private readonly ApplyChanges $applyChanges,
    ) {}

    /**
     * Der heutige Stand des Betriebs fuer das Formular. null, wenn kein
     * Betrieb zugeordnet ist oder er im Portal nicht (mehr) liegt.
     *
     * @return array<string, string>|null
     */
    public function current(ProfileRequest $request): ?array
    {
        if ($request->tenant_id === null || $request->company_id === null) {
            return null;
        }

        return $request->runInTenantContext(function () use ($request): ?array {
            $company = Company::find($request->company_id);

            if ($company === null) {
                return null;
            }

            $values = [];

            foreach (self::FIELDS as $field) {
                $values[$field] = $field === 'city'
                    ? (string) ($company->city->name ?? '')
                    : (string) ($company->getAttribute($field) ?? '');
            }

            return $values;
        });
    }

    /**
     * @param  array<string, mixed>  $data  Formularwerte, Schluessel aus {@see self::FIELDS}
     * @return array{ok: bool, applied: list<string>, skipped: array<string, string>, message: string}
     */
    public function __invoke(ProfileRequest $request, array $data, ?User $actor = null): array
    {
        $current = $this->current($request);

        if ($current === null) {
            return $this->fail('Kein Betrieb zugeordnet, oder der Eintrag liegt nicht mehr im Portal.');
        }

        $values = [];
        $before = [];

        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $new = $this->normalize($field, $data[$field]);

            if ($new === $this->normalize($field, $current[$field])) {
                continue;
            }

            $values[$field] = $new;
            $before[$field] = $current[$field];
        }

        if ($values === []) {
            return $this->fail('Keine Änderung — es wurde nichts gespeichert.');
        }

        if (array_key_exists('name', $values) && $values['name'] === '') {
            return $this->fail('Der Firmenname darf nicht leer sein.');
        }

        $result = $this->applyChanges->writeValues($request, $values);

        $request->recordEvent(
            RequestEventType::NOTE,
            [
                'note' => $result['applied'] === []
                    ? 'Betrieb bearbeiten fehlgeschlagen'
                    : 'Betrieb von Hand bearbeitet',
                'action' => 'edit_company',
                'fields' => $result['applied'],
                'vorher' => array_intersect_key($before, array_flip($result['applied'])),
                'nachher' => array_intersect_key($values, array_flip($result['applied'])),
                'skipped' => $result['skipped'],
            ],
            $actor === null ? RequestEvent::ACTOR_SYSTEM : RequestEvent::ACTOR_USER,
            $actor?->getKey() === null ? null : (int) $actor->getKey(),
        );

        $request->forgetCompany();

        if ($result['applied'] === []) {
            return [
                'ok' => false,
                'applied' => [],
                'skipped' => $result['skipped'],
                'message' => 'Nichts gespeichert: '.$this->reasons($result['skipped']),
            ];
        }

        $message = sprintf(
            'Gespeichert: %s.',
            implode(', ', array_map(FieldRenderer::label(...), $result['applied'])),
        );

        if ($result['skipped'] !== []) {
            $message .= ' Nicht gespeichert: '.$this->reasons($result['skipped']);
        }

        return [
            'ok' => true,
            'applied' => $result['applied'],
            'skipped' => $result['skipped'],
            'message' => $message,
        ];
    }

    /**
     * Vergleichsform eines Werts: Leerraum am Rand zaehlt nicht, und die
     * Beschreibung behaelt ihre Zeilenumbrueche.
     */
    private function normalize(string $field, mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return $field === 'description'
            ? trim(str_replace("\r\n", "\n", $text))
            : Str::squish($text);
    }

    /**
     * @param  array<string, string>  $skipped
     */
    private function reasons(array $skipped): string
    {
        $parts = [];

        foreach ($skipped as $field => $reason) {
            $parts[] = $field === '*'
                ? $reason
                : FieldRenderer::label((string) $field).' ('.$reason.')';
        }

        return implode('; ', $parts).'.';
    }

    /** @return array{ok: bool, applied: list<string>, skipped: array<string, string>, message: string} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'applied' => [], 'skipped' => [], 'message' => $message];
    }
}
