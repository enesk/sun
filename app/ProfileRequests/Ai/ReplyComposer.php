<?php

declare(strict_types=1);

namespace App\ProfileRequests\Ai;

use App\ProfileRequests\Models\ProfileRequest;
use App\ProfileRequests\Support\TenantCompanyResolver;
use App\Support\Tenancy\TenantMailBranding;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Antworttext aus Stichpunkten (Wunsch von Enes, 07.12.2026).
 *
 * Im Dialog „Antwort senden" schreibt Enes ein paar Zeilen, was er sagen
 * will; Claude macht daraus eine fertige Mail an den Anfragenden. Der
 * Entwurf aus der Klassifikation ({@see RequestClassifier}, `reply_draft`)
 * kennt nur die Anfrage, nicht Enes' Absicht — dieser Weg kennt beides, und
 * die Stichpunkte haben Vorrang.
 *
 * Verschickt wird hier nichts: das Ergebnis landet im Formularfeld und geht
 * erst mit dem Senden-Knopf raus. Der Übernahme-Hinweis gehört nicht in den
 * Text — er ist ein fester Baustein und wird von
 * {@see \App\ProfileRequests\Actions\SendReply::withHint()} angehängt.
 *
 * Derselbe Anthropic-Zugang wie die Klassifikation (`ai.providers.anthropic`,
 * Modell `profile-requests.claude_model`), ohne vorgegebenen Antwortanfang —
 * die aktuellen Modelle lehnen Prefill ab.
 */
class ReplyComposer
{
    /** Obergrenze für die Stichpunkte, damit das Feld kein Mailersatz wird. */
    public const MAX_NOTES = 2000;

    public function __construct(
        private readonly TenantCompanyResolver $resolver,
    ) {}

    /**
     * @return array{ok: true, text: string}|array{ok: false, message: string}
     */
    public function compose(ProfileRequest $request, string $stichpunkte): array
    {
        $stichpunkte = trim($stichpunkte);

        if ($stichpunkte === '') {
            return ['ok' => false, 'message' => 'Erst ein paar Stichpunkte eintragen.'];
        }

        $config = (array) config('ai.providers.anthropic');
        $apiKey = (string) ($config['api_key'] ?? '');

        if ($apiKey === '') {
            return ['ok' => false, 'message' => 'Kein Anthropic-Schlüssel hinterlegt — der Text lässt sich nicht erzeugen.'];
        }

        try {
            $text = trim($this->call($apiKey, $config, $this->prompt($request, Str::limit($stichpunkte, self::MAX_NOTES, ''))));
        } catch (Throwable $e) {
            Log::warning('profile-requests: Antworttext nicht erzeugt', [
                'request_id' => $request->id,
                'exception' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Claude hat keinen Text geliefert — Einzelheiten im Log.'];
        }

        if ($text === '') {
            return ['ok' => false, 'message' => 'Claude hat einen leeren Text geliefert.'];
        }

        return ['ok' => true, 'text' => $text];
    }

    public function prompt(ProfileRequest $request, string $stichpunkte): string
    {
        $tenant = $request->tenant_id === null
            ? null
            : $this->resolver->tenant((int) $request->tenant_id);

        $portal = TenantMailBranding::for($tenant)->portalName();

        $company = $this->resolver->resolve(
            $request->tenant_id === null ? null : (int) $request->tenant_id,
            $request->company_id === null ? null : (int) $request->company_id,
            withTrashed: true,
        );

        $betrieb = $company === null ? 'nicht zugeordnet' : (string) $company->name;
        $name = trim((string) $request->requester_name);
        $anfrage = Str::limit((string) $request->message, (int) config('profile-requests.classification.max_text_chars', 8000), ' […]');
        $zusammenfassung = trim((string) $request->ai_summary);

        return <<<PROMPT
        Du schreibst im Namen des Branchenportals „{$portal}" eine E-Mail an jemanden, der dem Portal geschrieben hat.

        ## Vorgang
        Art: {$request->type->label()}
        Betrieb: {$betrieb}
        Absender: {$name}
        Zusammenfassung: {$this->oderKeine($zusammenfassung)}

        ## Ursprüngliche Nachricht des Absenders
        ---
        {$this->oderKeine($anfrage)}
        ---

        ## Was die Antwort sagen soll (Stichpunkte des Portalbetreibers)
        ---
        {$stichpunkte}
        ---

        ## Regeln
        - Die Stichpunkte sind verbindlich: Sage, was dort steht, und nichts, was ihnen widerspricht. Die ursprüngliche Nachricht ist nur Zusammenhang.
        - Deutsche Sie-Form, höflich, sachlich, kurz. Keine Floskeln-Ketten.
        - Anrede: Ist der Absendername bekannt, „Guten Tag" mit dem vollen Namen und Komma. Rate kein Geschlecht, also kein „Herr" oder „Frau". Ohne Namen „Guten Tag,".
        - Keine Platzhalter in eckigen oder spitzen Klammern, keine erfundenen Fakten, Daten, Preise oder Termine.
        - Sage nichts zu, was nicht in den Stichpunkten steht.
        - Kein Hinweis auf die Übernahme des Eintrags oder auf Anfragen über das Portal — der steht als fester Baustein unter jeder Antwort.
        - Kein Betreff. Schließe mit „Freundliche Grüße" und in der nächsten Zeile „Ihr Team von {$portal}".

        Antworte ausschließlich mit dem Mailtext, ohne Vorbemerkung und ohne Codeblock.
        PROMPT;
    }

    private function oderKeine(string $text): string
    {
        return trim($text) === '' ? '(keine)' : $text;
    }

    /**
     * @param  array<string, mixed>  $config
     *
     * @throws \RuntimeException
     */
    private function call(string $apiKey, array $config, string $prompt): string
    {
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])
            ->timeout((int) config('profile-requests.classification.timeout', 60))
            ->retry(2, 2000, throw: false)
            ->post(rtrim((string) ($config['base_url'] ?? 'https://api.anthropic.com/v1'), '/').'/messages', [
                'model' => (string) config('profile-requests.claude_model'),
                'max_tokens' => 1500,
                'system' => 'Du schreibst kurze, korrekte geschäftliche E-Mails auf Deutsch für ein Branchenportal.',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException("Anthropic API {$response->status()}: ".Str::limit($response->body(), 300));
        }

        // Den ersten Textblock nehmen — ein Modell mit Denkschritten stellt
        // davor einen `thinking`-Block.
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
                return (string) $block['text'];
            }
        }

        return '';
    }
}
