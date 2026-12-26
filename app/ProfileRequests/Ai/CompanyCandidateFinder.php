<?php

declare(strict_types=1);

namespace App\ProfileRequests\Ai;

use App\Models\Portal\Company;
use App\Models\Tenant;
use App\ProfileRequests\Models\ProfileRequest;
use App\ProfileRequests\Support\TenantCompanyResolver;
use App\ProfileRequests\Verification\SenderDomainMatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Firmensuche **vor** dem KI-Aufruf (SUN-RQ #6).
 *
 * Der Grund ist nicht Sparsamkeit, sondern Verlaesslichkeit: haette die KI
 * keine Liste, muesste sie eine `company_id` nennen, die sie nicht kennen
 * kann — und sie wuerde eine erfinden. Hier wird deshalb serverseitig in der
 * Tenant-DB des erkannten Portals gesucht, und die KI darf nur noch aus den
 * Treffern waehlen oder „keiner davon" sagen.
 *
 * Gesucht wird nach allem, was in einer Mail ueberhaupt verwertbar ist:
 *
 *  * **Profil-Link** — ein Link auf ein Profil eines unserer Portale
 *    (`https://portal.de/koeln/4711-fliesen-mueller`). Die Nummer vor dem
 *    Slug ist `companies.id`; die Domain nennt das Portal, auch wenn es aus
 *    der Empfaengeradresse nicht hervorging. Passt der Slug nicht mehr zum
 *    Betrieb, zaehlt der Treffer deutlich schwaecher (SUN-RQ #5).
 *  * **E-Mail** — Absenderadresse und jede Adresse im Text, exakt und ueber
 *    die Domain. Der staerkste Hinweis.
 *  * **Telefon** — auf Ziffern normalisiert verglichen. In den Profilen steht
 *    „0221 / 12 34 56" neben „+49 221 123456"; ohne Normalisierung findet
 *    man nichts. Verglichen werden die letzten Stellen, weil die Vorwahl
 *    in beiden Schreibweisen unterschiedlich gruppiert ist.
 *  * **Name** — Wortgruppen aus Betreff und erster Textzeile per LIKE, dazu
 *    die Signaturzeilen. Treffer werden mit `similar_text` bewertet, damit
 *    „Fliesen Mueller GmbH" nicht gleich gut passt wie „Fliesen Mueller".
 *  * **Website** — im Text genannte Domains gegen den Host von
 *    `companies.website` (ohne `www.`). Portal-Domains und Freemail-/
 *    Sammeldomains zaehlen nicht (SUN-RQ #7).
 *  * **PLZ und Strasse** — kein eigener Suchweg, sondern eine Aufwertung
 *    vorhandener Namenstreffer (`name+plz`, `name+strasse`). Damit trennt
 *    die Liste gleichnamige Betriebe in verschiedenen Orten.
 *
 * Die Bewertung ist absichtlich einfach und nachvollziehbar: sie sortiert nur
 * die Liste und entscheidet nichts. Die Zuordnung trifft die KI, und ob die
 * uebernommen wird, entscheidet `classification.min_confidence`.
 */
class CompanyCandidateFinder
{
    /** Hoechstzahl Zeilen, die je Suchweg aus der Tenant-DB geholt werden. */
    private const PER_STRATEGY_LIMIT = 25;

    /** So viele Endziffern einer Rufnummer muessen uebereinstimmen. */
    private const PHONE_SUFFIX_DIGITS = 7;

    /**
     * Punktwerte. Ein Namenstreffer liegt bei hoechstens 0.7; die Aufwertung
     * durch PLZ und Strasse hebt ihn darueber, bleibt aber mit
     * NAME_WITH_ADDRESS_MAX unter Telefon (0.8) und E-Mail (1.0).
     */
    private const SCORE_EMAIL = 1.0;

    private const SCORE_PROFILE_LINK = 0.95;

    /** Nummer stimmt, Slug nicht: umbenannt oder vertippt — nur ein Hinweis. */
    private const SCORE_PROFILE_LINK_ID_ONLY = 0.6;

    private const SCORE_PHONE = 0.8;

    private const SCORE_WEBSITE = 0.8;

    private const NAME_MAX = 0.7;

    private const BONUS_ZIPCODE = 0.05;

    private const BONUS_STREET = 0.04;

    private const NAME_WITH_ADDRESS_MAX = 0.79;

    /** Strassenendungen fuer die Erkennung im Fliesstext. */
    private const STREET_SUFFIXES = 'stra(?:ß|ss)e|str\\.|weg|allee|platz|gasse|ring|damm|ufer|chaussee|steig|pfad|markt|wall|graben|berg|hof|park|feld|garten|anger|kamp';

    /** Endungen, bei denen eine Domain ohne `www.` und ohne Schema zaehlt. */
    private const BARE_DOMAIN_TLDS = 'de|com|net|org|eu|info|biz|at|ch|io|shop|online|berlin|koeln|nrw|bayern|hamburg|ruhr|gmbh';

    /** @var list<string>|null */
    private ?array $portalDomains = null;

    /** @var array<string, int>|null  Host ohne `www.` => tenants.id */
    private ?array $tenantHosts = null;

    public function __construct(
        private readonly TenantCompanyResolver $resolver,
        private readonly SenderDomainMatcher $domainMatcher,
    ) {}

    /**
     * Kandidaten zu einer Anfrage. Leeres Ergebnis, wenn das Portal unbekannt
     * ist — ohne Portal gibt es keine Datenbank, in der zu suchen waere, und
     * eine Suche ueber 23 Portale haette ohnehin keinen Aussagewert. Ein
     * Profil-Link in der Mail macht das Portal bekannt ({@see self::tenantIdFor()}).
     *
     * @return list<array{id: int, tenant_id: int, name: string, address: string, city: string, tel: string, email: string, website: string, claimed: bool, score: float, matched_on: list<string>}>
     */
    public function forRequest(ProfileRequest $request): array
    {
        $signals = $this->signals($request);
        $tenantId = $this->tenantIdFromSignals($request, $signals);

        if ($tenantId === null) {
            return [];
        }

        // Nur Links in das Portal, in dem gesucht wird: dieselbe Nummer
        // gehoert in einem anderen Portal einem anderen Betrieb.
        $signals['profile_links'] = array_values(array_filter(
            $signals['profile_links'],
            fn (array $link): bool => $link['tenant_id'] === $tenantId,
        ));

        if ($signals['emails'] === [] && $signals['phones'] === [] && $signals['names'] === [] && $signals['websites'] === [] && $signals['profile_links'] === []) {
            return [];
        }

        $limit = max(1, (int) config('profile-requests.classification.max_candidates', 5));

        $candidates = $this->resolver->runFor($tenantId, function () use ($signals, $limit): array {
            return $this->search($signals, $limit);
        });

        return array_map(function (array $candidate) use ($tenantId): array {
            $candidate['tenant_id'] = $tenantId;

            return $candidate;
        }, $candidates ?? []);
    }

    /**
     * Das Portal, in dem zu dieser Anfrage gesucht wird: das aus der
     * Empfaengeradresse, sonst das aus dem Profil-Link der Mail. Verlinkt
     * die Mail Profile aus mehreren Portalen, bleibt es offen — raten waere
     * hier schlimmer als nichts eintragen.
     */
    public function tenantIdFor(ProfileRequest $request): ?int
    {
        if ($request->tenant_id !== null) {
            return (int) $request->tenant_id;
        }

        return $this->tenantIdFromSignals($request, $this->signals($request));
    }

    /**
     * @param  array{profile_links: list<array{tenant_id: int, company_id: int, slug: string}>}  $signals
     */
    private function tenantIdFromSignals(ProfileRequest $request, array $signals): ?int
    {
        if ($request->tenant_id !== null) {
            return (int) $request->tenant_id;
        }

        $tenantIds = array_values(array_unique(array_column($signals['profile_links'], 'tenant_id')));

        return count($tenantIds) === 1 ? (int) $tenantIds[0] : null;
    }

    /**
     * Die Suchsignale einer Anfrage: Adressen, Rufnummern, Namensbrocken,
     * Website-Domains, PLZ, Strassen und Profil-Links aus Absender, Betreff
     * und Text.
     *
     * @return array{emails: list<string>, phones: list<string>, names: list<string>, websites: list<string>, zipcodes: list<string>, streets: list<array{street: string, number: string}>, profile_links: list<array{tenant_id: int, company_id: int, slug: string}>}
     */
    public function signals(ProfileRequest $request): array
    {
        $text = (string) $request->message;

        $emails = $this->emails($text);

        if (filter_var((string) $request->requester_email, FILTER_VALIDATE_EMAIL) !== false) {
            array_unshift($emails, Str::lower((string) $request->requester_email));
        }

        $phones = $this->phones($text);

        if ($request->requester_phone !== null) {
            $digits = $this->digits($request->requester_phone);

            if (strlen($digits) >= self::PHONE_SUFFIX_DIGITS) {
                array_unshift($phones, $digits);
            }
        }

        $names = $this->names($text, $request->requester_name);

        return [
            'emails' => array_values(array_unique($emails)),
            'phones' => array_values(array_unique($phones)),
            'names' => array_values(array_unique($names)),
            'websites' => $this->websites($text),
            'zipcodes' => $this->zipcodes($text),
            'streets' => $this->streets($text),
            'profile_links' => $this->profileLinks($text),
        ];
    }

    /**
     * Die eigentliche Suche — laeuft im Tenant-Kontext.
     *
     * @param  array{emails: list<string>, phones: list<string>, names: list<string>, websites: list<string>, zipcodes: list<string>, streets: list<array{street: string, number: string}>, profile_links: list<array{tenant_id: int, company_id: int, slug: string}>}  $signals
     * @return list<array<string, mixed>>
     */
    private function search(array $signals, int $limit): array
    {
        /** @var array<int, array{company: Company, score: float, matched_on: list<string>}> $hits */
        $hits = [];

        $linkedSlugs = array_column($signals['profile_links'], 'slug', 'company_id');

        foreach ($this->byProfileLink(array_keys($linkedSlugs)) as $company) {
            $slugMatches = Str::lower((string) $company->slug) === $linkedSlugs[(int) $company->getKey()];

            $this->addHit(
                $hits,
                $company,
                $slugMatches ? self::SCORE_PROFILE_LINK : self::SCORE_PROFILE_LINK_ID_ONLY,
                $slugMatches ? 'profil-link' : 'profil-link (nur Nummer)',
            );
        }

        foreach ($this->byEmail($signals['emails']) as $company) {
            $this->addHit($hits, $company, self::SCORE_EMAIL, 'email');
        }

        foreach ($this->byPhone($signals['phones']) as $company) {
            $this->addHit($hits, $company, self::SCORE_PHONE, 'telefon');
        }

        foreach ($this->byWebsite($signals['websites']) as $company) {
            $this->addHit($hits, $company, self::SCORE_WEBSITE, 'website');
        }

        foreach ($this->byName($signals['names'], $signals['zipcodes']) as $company) {
            $score = $this->nameScore($company, $signals['names']);
            $reasons = ['name'];

            if ($this->zipcodeMatches($company, $signals['zipcodes'])) {
                $score += self::BONUS_ZIPCODE;
                $reasons[] = 'name+plz';
            }

            if ($this->streetMatches($company, $signals['streets'])) {
                $score += self::BONUS_STREET;
                $reasons[] = 'name+strasse';
            }

            $score = round(min(self::NAME_WITH_ADDRESS_MAX, $score), 3);

            foreach ($reasons as $index => $reason) {
                // Der Punktwert zaehlt einmal; die Aufwertungen stehen nur
                // als Treffergrund dabei.
                $this->addHit($hits, $company, $index === 0 ? $score : 0.0, $reason);
            }
        }

        $sorted = collect($hits)
            ->sortByDesc('score')
            ->take($limit)
            ->values();

        return $sorted
            ->map(fn (array $hit): array => $this->present($hit['company'], $hit['score'], $hit['matched_on']))
            ->all();
    }

    /**
     * @param  list<int>  $companyIds
     * @return Collection<int, Company>
     */
    private function byProfileLink(array $companyIds): Collection
    {
        if ($companyIds === []) {
            return collect();
        }

        return Company::query()
            ->withTrashed()
            ->whereKey($companyIds)
            ->limit(self::PER_STRATEGY_LIMIT)
            ->get();
    }

    /**
     * @param  list<string>  $emails
     * @return Collection<int, Company>
     */
    private function byEmail(array $emails): Collection
    {
        if ($emails === []) {
            return collect();
        }

        $domains = [];

        foreach ($emails as $email) {
            $at = strrpos($email, '@');

            if ($at !== false) {
                $domains[] = substr($email, $at + 1);
            }
        }

        $domains = array_values(array_unique(array_filter($domains)));

        return Company::query()
            ->withTrashed()
            ->where(function (Builder $query) use ($emails, $domains): void {
                $query->whereIn('email', $emails);

                foreach ($domains as $domain) {
                    // Nur das Ende der Adresse, damit der Index-freie LIKE
                    // nicht auch „…@firma.de.example.com" trifft.
                    $query->orWhere('email', 'like', '%@'.$this->escapeLike($domain));
                }
            })
            ->limit(self::PER_STRATEGY_LIMIT)
            ->get();
    }

    /**
     * Rufnummern vergleichen. `companies.tel` ist unnormalisiert, deshalb
     * wird in SQL auf Ziffern reduziert — die Tabelle eines Portals hat rund
     * 20 000 Zeilen, das ist ein Scan, den eine Mail alle paar Minuten
     * vertraegt.
     *
     * @param  list<string>  $phones
     * @return Collection<int, Company>
     */
    private function byPhone(array $phones): Collection
    {
        if ($phones === []) {
            return collect();
        }

        $expression = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(tel, ''), ' ', ''), '/', ''), '-', ''), '(', ''), ')', ''), '+', '')";

        return Company::query()
            ->withTrashed()
            ->whereNotNull('tel')
            ->where('tel', '!=', '')
            ->where(function (Builder $query) use ($phones, $expression): void {
                foreach ($phones as $phone) {
                    $suffix = substr($phone, -self::PHONE_SUFFIX_DIGITS);

                    $query->orWhereRaw("{$expression} LIKE ?", ['%'.$suffix]);
                }
            })
            ->limit(self::PER_STRATEGY_LIMIT)
            ->get();
    }

    /**
     * Website-Domains gegen `companies.website`. Die Spalte ist frei
     * geschrieben („www.firma.de", „https://firma.de/kontakt"), deshalb
     * holt der LIKE grob vor, und verglichen wird der Host in PHP — exakt,
     * damit `firma.de` nicht auch `meine-firma.de` trifft.
     *
     * @param  list<string>  $websites
     * @return Collection<int, Company>
     */
    private function byWebsite(array $websites): Collection
    {
        if ($websites === []) {
            return collect();
        }

        return Company::query()
            ->withTrashed()
            ->whereNotNull('website')
            ->where(function (Builder $query) use ($websites): void {
                foreach ($websites as $website) {
                    $query->orWhere('website', 'like', '%'.$this->escapeLike($website).'%');
                }
            })
            ->limit(self::PER_STRATEGY_LIMIT * 2)
            ->get()
            ->filter(fn (Company $company): bool => in_array($this->domainMatcher->hostOfWebsite($company->website), $websites, true))
            ->take(self::PER_STRATEGY_LIMIT)
            ->values();
    }

    /**
     * Namenstreffer. Nennt die Mail eine PLZ, kommen Betriebe mit dieser
     * PLZ zuerst — sonst faellt der richtige bei einem haeufigen Namen
     * hinter die Zeilengrenze. Die PLZ sucht dabei nichts Neues, sie
     * sortiert nur.
     *
     * @param  list<string>  $names
     * @param  list<string>  $zipcodes
     * @return Collection<int, Company>
     */
    private function byName(array $names, array $zipcodes = []): Collection
    {
        if ($names === []) {
            return collect();
        }

        $query = Company::query()
            ->withTrashed()
            ->where(function (Builder $query) use ($names): void {
                foreach ($names as $name) {
                    $query->orWhere('name', 'like', '%'.$this->escapeLike($name).'%');
                }
            });

        if ($zipcodes !== []) {
            $placeholders = implode(', ', array_fill(0, count($zipcodes), '?'));

            $query->orderByRaw("CASE WHEN zipcode IN ({$placeholders}) THEN 0 ELSE 1 END", $zipcodes);
        }

        return $query
            ->limit(self::PER_STRATEGY_LIMIT)
            ->get();
    }

    /**
     * @param  list<string>  $zipcodes
     */
    private function zipcodeMatches(Company $company, array $zipcodes): bool
    {
        $zipcode = trim((string) $company->zipcode);

        return $zipcode !== '' && in_array($zipcode, $zipcodes, true);
    }

    /**
     * Strasse und Hausnummer gegen das Profil. Die Strasse wird gefaltet
     * („Hauptstr." = „Hauptstraße" = „Hauptstrasse"), von der Hausnummer
     * zaehlen die Ziffern — „12a" und „12 A" sind dieselbe Nummer. Steht im
     * Profil keine Hausnummer, reicht die Strasse nicht: in einem Ort mit
     * zwei gleichnamigen Betrieben trennt sie sonst nichts.
     *
     * @param  list<array{street: string, number: string}>  $streets
     */
    private function streetMatches(Company $company, array $streets): bool
    {
        $street = $this->foldStreet((string) $company->street);
        $number = $this->digits((string) $company->house_no);

        if ($street === '' || $number === '') {
            return false;
        }

        foreach ($streets as $candidate) {
            if ($candidate['street'] === $street && $candidate['number'] === $number) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{company: Company, score: float, matched_on: list<string>}>  $hits
     */
    private function addHit(array &$hits, Company $company, float $score, string $reason): void
    {
        $id = (int) $company->getKey();

        if (! isset($hits[$id])) {
            $hits[$id] = ['company' => $company, 'score' => 0.0, 'matched_on' => []];
        }

        // Mehrere Treffer stuetzen sich gegenseitig, bleiben aber unter 1.
        $hits[$id]['score'] = min(1.0, round($hits[$id]['score'] + $score * (1 - $hits[$id]['score']), 3));
        $hits[$id]['matched_on'][] = $reason;
        $hits[$id]['matched_on'] = array_values(array_unique($hits[$id]['matched_on']));
    }

    /**
     * Namensaehnlichkeit — der beste Wert aller Namensbrocken.
     *
     * @param  list<string>  $names
     */
    private function nameScore(Company $company, array $names): float
    {
        $companyName = Str::lower((string) $company->name);
        $best = 0.0;

        foreach ($names as $name) {
            similar_text($companyName, Str::lower($name), $percent);
            $best = max($best, $percent / 100);
        }

        // Ein Namenstreffer allein ist nie so stark wie Adresse oder Nummer.
        return round(min(self::NAME_MAX, $best * self::NAME_MAX), 3);
    }

    /**
     * @param  list<string>  $matchedOn
     * @return array<string, mixed>
     */
    private function present(Company $company, float $score, array $matchedOn): array
    {
        return [
            'id' => (int) $company->getKey(),
            'name' => (string) $company->name,
            'address' => trim((string) $company->street.' '.(string) $company->house_no),
            'city' => trim((string) $company->zipcode.' '.(string) ($company->city->name ?? '')),
            'tel' => (string) ($company->tel ?? ''),
            'email' => (string) ($company->email ?? ''),
            'website' => (string) ($company->website ?? ''),
            'claimed' => $company->user_id !== null,
            'score' => $score,
            'matched_on' => $matchedOn,
        ];
    }

    /**
     * @return list<string>
     */
    private function emails(string $text): array
    {
        preg_match_all('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', $text, $matches);

        return array_values(array_unique(array_map(
            fn (string $email): string => Str::lower(rtrim($email, '.')),
            array_slice($matches[0], 0, 10),
        )));
    }

    /**
     * Rufnummern aus dem Text, auf Ziffern reduziert. Alles unter sieben
     * Ziffern ist keine Nummer, sondern eine Hausnummer oder ein Datum.
     *
     * @return list<string>
     */
    private function phones(string $text): array
    {
        preg_match_all('/(?:\+49|0049|0)[\d\s\/().-]{6,25}\d/u', $text, $matches);

        $phones = [];

        foreach (array_slice($matches[0], 0, 10) as $raw) {
            $digits = $this->digits($raw);

            if (strlen($digits) >= self::PHONE_SUFFIX_DIGITS) {
                $phones[] = $digits;
            }
        }

        return array_values(array_unique($phones));
    }

    /**
     * Namenskandidaten: der Absendername und die kurzen Zeilen des Texts.
     * Signaturen und Briefkoepfe stehen genau so da — eine Zeile, zwei bis
     * fuenf Woerter, oft mit Rechtsform.
     *
     * @return list<string>
     */
    private function names(string $text, ?string $senderName): array
    {
        $names = [];

        if ($senderName !== null && trim($senderName) !== '') {
            $names[] = trim($senderName);
        }

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/\s+/u', ' ', (string) $line));

            if ($line === '' || mb_strlen($line) < 4 || mb_strlen($line) > 60) {
                continue;
            }

            // Nur Zeilen, die nach einem Namen aussehen: keine Satzzeichen am
            // Ende, keine Adresse, nicht nur Zahlen.
            if (preg_match('/[.!?:;]$/u', $line) === 1) {
                continue;
            }

            if (preg_match('/^\d/u', $line) === 1 || str_contains($line, '@') || str_contains($line, 'http')) {
                continue;
            }

            $words = preg_split('/\s+/u', $line) ?: [];

            if (count($words) > 6) {
                continue;
            }

            $names[] = $line;
        }

        // Firmennamen stehen auch mitten im Satz („ich bin der Inhaber von
        // Mueller Haustechnik GmbH in Koeln"). Deshalb zusaetzlich jede
        // Gruppe aus zwei bis fuenf gross geschriebenen Woertern — mit
        // Rechtsform reicht schon eines.
        preg_match_all(
            '/\b(?:[A-ZÄÖÜ][\p{L}&.\'-]+(?:\s+(?:[A-ZÄÖÜ][\p{L}&.\'-]+|und|&|für|am|an|der|die|das))*)\b/u',
            $text,
            $gruppen,
        );

        foreach ($gruppen[0] as $gruppe) {
            $gruppe = trim($gruppe);
            $woerter = preg_split('/\s+/u', $gruppe) ?: [];

            if (mb_strlen($gruppe) < 6 || count($woerter) > 5) {
                continue;
            }

            $hatRechtsform = preg_match('/\b(GmbH|AG|KG|OHG|UG|e\.?K\.?|mbH|GbR|SE|Co)\b/u', $gruppe) === 1;

            if (count($woerter) >= 2 || $hatRechtsform) {
                $names[] = $gruppe;
            }
        }

        // Mehr als ein paar Brocken bringen nichts und kosten LIKE-Abfragen.
        // Die laengsten zuerst: sie sind die spezifischsten.
        $names = array_values(array_unique($names));

        usort($names, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return array_slice($names, 0, 6);
    }

    /**
     * Im Text genannte Website-Domains: mit Schema, mit `www.` oder als
     * nackte Domain mit gaengiger Endung. Adressen in E-Mails zaehlen nicht
     * — die laufen ueber den E-Mail-Weg. Portal-Domains (die Mail kommt oft
     * mit einem Profil-Link) und Freemail-/Sammeldomains fallen heraus.
     *
     * @return list<string>
     */
    private function websites(string $text): array
    {
        preg_match_all(
            '~(?<![@\w.-])(?:https?://)?((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,24})(?=[/:?#\s,;)"\'>]|\.(?:\s|$)|$)~iu',
            $text,
            $matches,
            PREG_SET_ORDER,
        );

        $websites = [];

        foreach ($matches as $match) {
            $hasPrefix = preg_match('~^(?:https?://|www\.)~i', $match[0]) === 1;

            if (! $hasPrefix && preg_match('~\.(?:'.self::BARE_DOMAIN_TLDS.')$~i', $match[1]) !== 1) {
                continue;
            }

            $host = $this->domainMatcher->hostOfWebsite($match[1]);

            if ($host === null || ! str_contains($host, '.')) {
                continue;
            }

            if ($this->domainMatcher->isGeneric($host) || $this->isPortalDomain($host)) {
                continue;
            }

            $websites[] = $host;
        }

        return array_slice(array_values(array_unique($websites)), 0, 5);
    }

    /**
     * Links auf Profile unserer Portale. Das Profil steht unter
     * `/{id}-{slug}` oder `/{stadt}/{id}-{slug}`; dieselbe Form tragen
     * `/bewerten/…` und `/firma/…/aenderung-vorschlagen`. Deshalb zaehlt
     * das letzte Pfadsegment, das mit einer Nummer und Bindestrich beginnt.
     *
     * @return list<array{tenant_id: int, company_id: int, slug: string}>
     */
    private function profileLinks(string $text): array
    {
        preg_match_all(
            '~(?<![@\w.-])(?:https?://)?((?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,24})(/[^\s<>"\'\])]*)~iu',
            $text,
            $matches,
            PREG_SET_ORDER,
        );

        $links = [];

        foreach ($matches as $match) {
            $host = $this->domainMatcher->hostOfWebsite($match[1]);
            $tenantId = $host === null ? null : $this->tenantIdForHost($host);

            if ($tenantId === null) {
                continue;
            }

            $path = (string) preg_replace('~[?#].*$~', '', $match[2]);
            $segments = array_reverse(array_filter(explode('/', $path), fn (string $segment): bool => $segment !== ''));

            foreach ($segments as $segment) {
                if (preg_match('~^(\d{1,10})-([a-z0-9][a-z0-9-]*)~i', rawurldecode($segment), $parts) !== 1) {
                    continue;
                }

                $companyId = (int) $parts[1];

                if ($companyId > 0) {
                    $links["{$tenantId}|{$companyId}"] = [
                        'tenant_id' => $tenantId,
                        'company_id' => $companyId,
                        'slug' => Str::lower(rtrim($parts[2], '-')),
                    ];
                }

                break;
            }
        }

        return array_slice(array_values($links), 0, 5);
    }

    /**
     * Portal zu einem Host, auch fuer eine Subdomain des Portals. Es gilt
     * die laengste passende Domain: `apotheke.firmenfreund.de` ist ein
     * eigenes Portal und nicht die Subdomain von `firmenfreund.de`.
     */
    private function tenantIdForHost(string $host): ?int
    {
        $this->portalDomains();

        $best = null;
        $bestLength = 0;

        foreach ($this->tenantHosts ?? [] as $domain => $tenantId) {
            if ($host !== $domain && ! str_ends_with($host, '.'.$domain)) {
                continue;
            }

            if (strlen($domain) > $bestLength) {
                $best = $tenantId;
                $bestLength = strlen($domain);
            }
        }

        return $best;
    }

    /**
     * Domain eines Portals oder der zentralen Seite, auch als Subdomain.
     */
    private function isPortalDomain(string $host): bool
    {
        foreach ($this->portalDomains() as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function portalDomains(): array
    {
        if ($this->portalDomains !== null) {
            return $this->portalDomains;
        }

        $domains = [];
        $this->tenantHosts = [];

        foreach (Tenant::query()->get(Tenant::getCustomColumns()) as $tenant) {
            $host = $this->domainMatcher->hostOfWebsite((string) ($tenant->getAttribute('domain') ?? ''));

            if ($host === null) {
                continue;
            }

            $domains[] = $host;
            $this->tenantHosts[$host] = (int) $tenant->getKey();
        }

        foreach ((array) config('tenancy.central_domains', []) as $central) {
            $domains[] = $this->domainMatcher->hostOfWebsite((string) $central);
        }

        $this->portalDomains = array_values(array_unique(array_filter($domains)));

        return $this->portalDomains;
    }

    /**
     * Postleitzahlen: fuenf Ziffern, gefolgt vom Ortsnamen („50667 Köln",
     * „D-50667 Köln"). Ohne den Ort waere jede Ziffernfolge aus einer
     * Rufnummer oder Auftragsnummer eine PLZ.
     *
     * @return list<string>
     */
    private function zipcodes(string $text): array
    {
        preg_match_all('/(?<![\d+\/.-])(?:D-)?(\d{5})(?![\d.,\/-])\s+\p{Lu}/u', $text, $matches);

        return array_slice(array_values(array_unique($matches[1])), 0, 5);
    }

    /**
     * Strasse mit Hausnummer, gefaltet fuer den Vergleich. Erkannt werden
     * Strassen mit gaengiger Endung im Fliesstext („Hauptstr. 12a") und
     * Signaturzeilen, die nur aus Wort(en) und Nummer bestehen („Am Markt 5").
     *
     * @return list<array{street: string, number: string}>
     */
    private function streets(string $text): array
    {
        $raw = [];

        preg_match_all(
            '/([\p{Lu}][\p{L}.\'-]*(?:[\h-][\p{L}.\'-]+){0,3}?(?:'.self::STREET_SUFFIXES.'))\s*(\d{1,4})\s?[a-zA-Z]?\b/u',
            $text,
            $inline,
            PREG_SET_ORDER,
        );

        foreach ($inline as $match) {
            $raw[] = [$match[1], $match[2]];
        }

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim((string) $line);

            if (preg_match('/^(\p{Lu}[\p{L}.\'-]*(?:\s[\p{L}.\'-]+){0,3})\s+(\d{1,4})\s?[a-zA-Z]?(?:\s*[-\/]\s*\d{1,4}\s?[a-zA-Z]?)?,?$/u', $line, $match) === 1) {
                $raw[] = [$match[1], $match[2]];
            }
        }

        $streets = [];

        foreach ($raw as [$street, $number]) {
            // Der Ausdruck greift links oft zu weit („Inhaber der
            // Musterstraße"). Deshalb zaehlt jede hintere Wortfolge.
            $words = preg_split('/\s+/u', trim($street)) ?: [];

            for ($start = 0; $start < count($words); $start++) {
                $folded = $this->foldStreet(implode(' ', array_slice($words, $start)));

                if (strlen($folded) < 4) {
                    continue;
                }

                $streets[$folded.'|'.$number] = ['street' => $folded, 'number' => $number];
            }
        }

        return array_slice(array_values($streets), 0, 5);
    }

    /**
     * Strassenname vergleichbar machen: klein, `ß` und Umlaute aufgeloest,
     * „str." ausgeschrieben, ohne Leer- und Satzzeichen.
     */
    private function foldStreet(string $street): string
    {
        $street = Str::lower(trim($street));
        $street = strtr($street, ['ß' => 'ss', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue']);
        $street = (string) preg_replace('/str\.?(?=\s|-|$)/u', 'strasse', $street);

        return (string) preg_replace('/[^a-z0-9]+/', '', $street);
    }

    private function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
