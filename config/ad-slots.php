<?php

declare(strict_types=1);

use App\Ads\Enums\AdDevice;
use App\Ads\Enums\AdPageType;
use App\Ads\Enums\AdProviderType;
use App\Ads\Providers\AdSenseProvider;
use App\Ads\Providers\HtmlProvider;

/*
|--------------------------------------------------------------------------
| Werbeplatz-Katalog v1 (Theme sun-v2)
|--------------------------------------------------------------------------
|
| Der Katalog ist die einzige Quelle fuer die Frage, WO Werbung erscheinen
| darf. Welche Werbung dort laeuft, steht in der Central-DB (ad_units,
| ad_placements, Pivot je Portal) — nie hier. Beschreibung der Regeln,
| des Datenmodells und des Editor-Modus: docs/ad-slots.md.
|
| Ein Anker ist nur dann zulaessig, wenn er zwischen zwei abgeschlossenen
| Sektionen oder zwischen zwei Elementen einer Liste sitzt. Nie innerhalb
| einer Karte, eines Grids mit mehreren Spalten oder eines Flex-Containers
| mit Geschwistern in derselben Zeile.
|
| Schluessel sind stabil: sie landen in der Datenbank. Ein Anker wird nie
| umbenannt, nur aufgenommen oder (mit Migration) entfernt; `version` wird
| bei jeder inhaltlichen Aenderung hochgezaehlt.
|
| Routen-Dimension: ein Seitentyp buendelt alle Routen mit demselben
| Seitenaufbau (AdPageType::routes()). Steht ein Anker nur in einem Teil
| dieser Routen, fuehrt der Slot `routes` — die Liste der Routennamen, auf
| denen er gerendert wird. Fehlt der Schluessel, gilt er fuer alle Routen des
| Seitentyps. Beschriftungen der Routen stehen in `route_labels` (Ticket #27).
|
| Theme-Dimension: ein Anker existiert nur in dem Theme, in dessen Views er
| eingebaut ist. Jeder Slot fuehrt darum `themes` — die Liste der Theme-Slugs,
| in denen sein Anker steht. Fehlt der Schluessel, gilt `defaults.themes`.
| Ein Portal bekommt nur die Anker seines aktiven Themes angeboten
| (`theme.active` am Tenant, Vorgabe `default`), nie den ganzen Katalog;
| sonst waere eine Position waehlbar und stumm (Ticket #14).
| Baut ein Ticket den Anker in ein weiteres Theme ein, gehoert der Slug hier
| in `themes` dazu — und `version` wird hochgezaehlt.
|
| Inhaltsbedingung: ein Anker sitzt zwischen zwei abgeschlossenen Sektionen —
| steht die Sektion darueber unter einer Bedingung (keine Leistungen, kein
| Ratgeber-Beitrag, kein Beschreibungstext), dann gibt es den Anker auf dieser
| Seite nicht. Er wird deswegen **nicht** aus der Bedingung herausgezogen:
| sonst stuenden auf einer inhaltsarmen Startseite bis zu vier Banner
| unmittelbar hintereinander — layoutfremd, und bei AdSense sind Anzeigen ohne
| Inhalt dazwischen ein Richtlinienverstoss. Stattdessen fuehrt der Slot
| `requires`: einen Satz, der sagt, woran der Anker haengt. Das Panel zeigt ihn
| an der Ankerliste und im Hinweis „im Katalog, aber nicht in der geladenen
| Seite" (Ticket #22), damit keine Belegung entsteht, die niemand nachpruefen
| kann. Ohne `requires` gilt: der Anker steht auf jeder Seite seines
| Seitentyps.
|
| Mindesthoehen: die Reservierung steht schon im HTML — sonst springt das
| Layout beim Nachladen (CLS). Reserviert wird `min-height` und nicht
| `height`, damit ein fluides Format (`in_feed`, `in_article`) nicht
| abgeschnitten wird. Bei `responsive` haengt die Hoehe des Werbemittels
| selbst an dieser Zahl: der AdSenseProvider setzt sie in den `style` des
| <ins> (Ticket #32).
|
*/

return [

    /*
     * Katalogversion. Steht im Cache-Schluessel des Resolvers und in der
     * Antwort von slots:ready an den Editor; eine Erhoehung macht alle
     * zwischengespeicherten Aufloesungen ungueltig.
     *
     * v2: Theme-Dimension (`themes`) je Slot ergaenzt (Ticket #14).
     * v3: zweiter Seitenspalten-Anker auf dem Firmenprofil
     *     (`company_sidebar_top`, Ticket #19).
     * v4: Routen-Dimension (`routes`) je Slot ergaenzt (Ticket #27).
     * v5: Inhaltsbedingung (`requires`) an den fuenf Ankern, die im Markup
     *     innerhalb einer Sektions-Bedingung stehen (Ticket #22).
     */
    'version' => 5,

    /*
     * AdSense-Vorgabe des Netzes. Ein Portal darf eine eigene Publisher-ID
     * hinterlegen (Tabelle `ad_settings`, Ticket #3/#10); ist sie leer, gilt
     * dieser Wert. Ohne beides wird kein AdSense-Werbemittel ausgespielt.
     */
    'adsense' => [
        'publisher_id' => env('ADSENSE_PUBLISHER_ID'),

        /*
         * AdSense Auto Ads (Ticket #18). Kein Anker im Katalog: das Skript
         * platziert selbst, ausserhalb jeder Reservierung (docs/ad-slots.md 1).
         * Eingeschaltet wird je Portal in `ad_settings.adsense_auto_ads`,
         * ausgespielt von App\View\Components\Sun\AutoAds.
         */
        'auto_ads' => [
            /*
             * Routen ohne Auto Ads. Uebernommen aus dem Altsystem
             * (App\View\Components\AdSlot::AUTO_ADS_BLOCKED_ROUTES): der
             * untere Anker-Banner setzt ein padding-bottom auf das <body> und
             * treibt CLS auf den Ratgeber-Seiten ueber 0,1
             * (docs/messungen/auto-ads-cls-messung-2026-09-09.md, Vorgabe #100).
             */
            'blocked_routes' => [
                'guide.index',
                'guide.category',
                'guide.show',
                'guide.preview',
                'portal.blog.search',
                'portal.blog.editorial',
                'portal.blog.tag',
            ],
        ],
    ],

    /*
     * Editor-Modus (Ticket #6, docs/ad-slots.md 6).
     *
     * `editor_origin` ist die Herkunft, mit der die postMessage-Bruecke
     * spricht — die zentrale Domain, auf der das Filament-Panel laeuft.
     * Beide Seiten geben sie als `targetOrigin` an und pruefen `event.origin`
     * dagegen; `'*'` kommt nicht vor. Ohne Eintrag gilt APP_URL, weil das
     * Panel dort liegt.
     *
     * `editor_token_minutes` ist die Gueltigkeit des signierten Tokens
     * ({@see App\Ads\EditorToken}). Kurz, weil eine signierte URL nicht
     * geheim ist: sie steht in der iframe-Adresse und im Verlauf.
     */
    'editor_origin' => env('ADS_EDITOR_ORIGIN', env('APP_URL')),

    'editor_token_minutes' => 30,

    /*
     * Dauer, die eine aufgeloeste Seitentyp-Karte im Cache liegt (Sekunden).
     * Steht hier und nicht im Resolver, damit der Rollout (#11) sie auf einem
     * Pilot-Portal kurz stellen kann. Geleert wird ohnehin bei jeder
     * Aenderung (App\Ads\Observers\AdCacheInvalidator).
     */
    'cache_ttl' => 3600,

    /*
     * Einwilligung (SUN-AD-009, Ticket #9, docs/ad-slots.md 9).
     *
     * Ein Werbemittel, dessen Provider `requiresConsent()` mit true
     * beantwortet (AdSense immer, eigenes HTML je nach
     * `config_json->third_party` — Vorgabe true, #36), laedt erst nach der
     * Einwilligung in Marketing-Cookies. Bis dahin steht der reservierte Container in
     * Katalog-Hoehe mit der Zeile "Anzeige" — und nichts darin: das Fragment
     * liegt in einem <template>, der Loader in einem zweiten. Beides ist
     * inert, es geht kein Request an Google (Akzeptanz 1).
     *
     * `cookie` ist der Name, den beide Einwilligungs-Hinweise im Browser
     * setzen (resources/js/app.js und themes/sun-v2/js/modules/cookie-consent.js).
     * Er steht in der Ausnahmeliste von EncryptCookies (bootstrap/app.php, #21) —
     * ohne die liefert request()->cookie() immer null.
     *
     * `event` ist das Ereignis, mit dem resources/js/consent-adapter.js die
     * Entscheidung im laufenden Besuch meldet. Daran haengt das Nachziehen
     * ohne Reload (Akzeptanz 2). Ein Wechsel des Einwilligungs-Werkzeugs
     * betrifft nur den Adapter und diesen Schluessel.
     *
     * `on_denied` entscheidet, was mit dem reservierten Platz passiert, wenn
     * die Einwilligung ausdruecklich VERWEIGERT wurde (Cookie = '0'):
     *
     *   reserve   Der Container bleibt in Katalog-Hoehe stehen.
     *   collapse  Der Container klappt ein (Vorgabe): wer Werbung ablehnt,
     *             soll keine dauerhaft leere graue Flaeche sehen. Die
     *             Entscheidung ist endgueltig bis zum Widerruf, es gibt also
     *             nichts mehr, wofuer Platz zu halten waere.
     *
     * Ohne Entscheidung (kein Cookie) gilt `on_denied` nicht — da wird
     * immer reserviert, denn die Einwilligung kann noch im selben Besuch
     * kommen und der Platz darf dann nicht wachsen (CLS).
     */
    'consent' => [
        /*
         * Trifft der Server eine Einwilligungsentscheidung, bevor eine
         * Anzeige ausgeliefert wird?
         *
         * false (Vorgabe seit 27.10.2026): nein. Die Einwilligung holt allein
         * Googles zertifiziertes CMP, das mit dem AdSense-Tag kommt. Zwei
         * Abfragen hintereinander haben die Zustimmung halbiert — Google
         * meldet 88 %, bei den Portalen kamen rund 50 % an.
         *
         * true auf Portalen ohne AdSense: dort laedt kein Google-Tag, also
         * erscheint kein CMP, und ohne eigenes Gate liefe Werbung ohne jede
         * Abfrage.
         */
        'server_gate' => (bool) env('ADS_CONSENT_SERVER_GATE', false),

        'cookie' => 'cookie_consent_marketing',
        'event' => 'consent:marketing',
        'on_denied' => env('ADS_CONSENT_ON_DENIED', 'collapse'),
    ],

    /*
     * Eigenes Impression-/Viewability-Zaehlen (Ticket #12, docs/ad-slots.md 14).
     *
     * `false` schaltet es vollstaendig ab: die Komponente gibt dann kein
     * `data-ad-placement` aus, resources/js/ads.js richtet keinen Beobachter
     * ein, es geht kein Beacon los und der stuendliche Job verdichtet nichts.
     * Die Tabellen bleiben stehen — Abschalten ist kein Datenverlust.
     *
     * Gezaehlt wird provider-unabhaengig und damit auch fuer
     * Direktbuchungen ueber den HtmlProvider, fuer die es kein
     * AdSense-Reporting gibt. Gezaehlt werden zwei Groessen je Anker: das
     * ausgelieferte Fragment (`deliveries`) und der Sichtkontakt
     * (`impressions`) — erst beide ergeben die Viewability-Quote, an der die
     * Entscheidungsregel aus docs/ad-slots.md 13.3 haengt (Ticket #47).
     */
    'impression_tracking' => env('ADS_IMPRESSION_TRACKING', true),

    /*
     * Feineinstellungen des Zaehlens. Stehen bewusst nicht im JavaScript:
     * die Schwelle ist eine Messentscheidung und muss ohne Neubau der Assets
     * aenderbar sein (die Werte gehen als data-Attribute ins Markup).
     *
     * `threshold`/`dwell_ms` sind die MRC-Vorgabe fuer Display-Werbung:
     * 50 % der Flaeche, 1 Sekunde zusammenhaengend. Genauso zaehlt AdSense,
     * damit beide Zahlen vergleichbar bleiben.
     *
     * `max_entries` ist die Obergrenze der Meldungen in EINEM Beacon. Ein
     * Seitenaufruf hat hoechstens eine Handvoll belegte Anker; alles darueber
     * ist Muell und wird abgeschnitten, nicht abgelehnt. Seit Ticket #47
     * meldet jeder Anker ZWEI Ereignisse (`delivered` und `viewable`), darum
     * das doppelte Budget — sonst wuerde ein Seitenaufruf mit vielen Ankern
     * abgeschnitten und die Quote waere je nach Reihenfolge verfaelscht.
     *
     * `retention_days` gilt fuer `ad_impression_daily`. 400 Tage, damit ein
     * Jahresvergleich moeglich bleibt — es sind Aggregate ohne Personenbezug,
     * Rohdaten entstehen ohnehin nie.
     *
     * `placement_cache_ttl` ist die Dauer der Liste gueltiger Belegungs-Ids je
     * Portal, gegen die der Beacon seine `placement_id` prueft (#42). Kurz
     * gehalten: eine gerade pausierte oder geloeschte Belegung soll nicht
     * stundenlang weiter als gueltig durchgehen, und die Abfrage ist ein
     * Index-Lookup.
     *
     * `pageview_ttl` (Sekunden) haelt fest, welche Anker eines Seitenaufrufs
     * schon `delivered` gemeldet haben (SUN-LZ-004). Ein `viewable` ohne
     * vorheriges `delivered` desselben Aufrufs wird verworfen und geloggt;
     * kommt es spaeter als diese Frist (Tab stundenlang offen), gilt es
     * ebenfalls als ohne Auslieferung. Gehalten in Redis
     * (`pageview_redis_connection`), nicht im Cache-Store: der ist auf der
     * Produktion `file` und je Portal umgelenkt.
     */
    'impressions' => [
        'threshold' => 0.5,
        'dwell_ms' => 1000,
        'max_entries' => 40,
        'retention_days' => 400,
        'placement_cache_ttl' => 300,
        'pageview_ttl' => 14400,
        'pageview_redis_connection' => 'default',
    ],

    /*
     * Lazy Loading der festen Anker (SUN-LZ-002, docs/ad-slots.md 7.5).
     *
     * Betrifft nur die Anker dieses Katalogs, nie Auto Ads und nie den
     * Page-Level-Tag. Die Werte gehen als data-Attribute an den aeusseren
     * Container (`data-ad-lazy`, `data-ad-root-margin`); resources/js/ads.js
     * liest ausschliesslich diese Attribute und hat keine eigene Vorgabe.
     *
     * `enabled` ist der globale Notschalter: false rendert an jedem Container
     * `data-ad-lazy="0"` — ohne Aenderung an ads.js, nur Config.
     *
     * `root_margin_*_px` ist der Vorlauf, mit dem ein Container vor dem
     * Viewport angefordert wird. Getrennt je Geraet, weil mobiler und
     * Desktop-Container als Zwillinge im DOM stehen.
     *
     * `threshold` ist der Sichtanteil fuer den IntersectionObserver.
     *
     * `since` ist der Umstellungstag (Datum, Y-m-d, ADS_LAZY_LOAD_SINCE), an
     * dem ads.js mit `delivered` erst nach dem push ausgeliefert wurde
     * (SUN-LZ-004) — beim Deploy auf den Deploytag setzen. Das Panel-Widget
     * weist Tage davor und danach getrennt aus; der Tag selbst ist gemischt
     * und steht in keiner der beiden Spalten. Leer = keine Trennung.
     *
     * Einzelne Anker nehmen sich mit `'eager' => true` aus; fehlt das Flag,
     * gilt lazy.
     */
    /*
     * Werbung aus im Theme sun-v2 fuer diese Portale (Vorgabe von Enes,
     * 09.12.2026). Greift nur, solange das Portal mit sun-v2 laeuft
     * (App\Ads\Support\SunV2AdBlock); im Theme `default` gilt die Liste
     * nicht. Domain ohne `www.`, wie in `tenants.domain`.
     */
    'sun_v2_disabled_domains' => [
        'fliesenleger.io',
        'kfzwerkstatt.io',
        'elektrikerportal.com',
        'fahrschulefinder.de',
        'malerfinder.de',
        'mjet.net',
        'metallbauer.io',
        'tierarztportal.com',
    ],

    'lazy_load' => [
        'enabled' => true,
        'root_margin_mobile_px' => 200,
        'root_margin_desktop_px' => 300,
        'threshold' => 0.01,
        'since' => env('ADS_LAZY_LOAD_SINCE'),
    ],

    /*
     * Registrierte Provider: Schluessel = Wert in `ad_units.provider`,
     * Wert = Klasse, die App\Ads\Contracts\AdProvider implementiert.
     *
     * Ein neuer Provider ist eine Klasse plus eine Zeile hier — Models,
     * Resolver, Komponente und Editor fassen ihn nie an, sie fragen
     * ausschliesslich die AdProviderRegistry. Beispiel in docs/ad-slots.md 5.3.
     */
    'providers' => [
        AdProviderType::ADSENSE->value => AdSenseProvider::class,
        AdProviderType::HTML->value => HtmlProvider::class,
    ],

    /*
     * Vorgaben fuer Inhalts-Anker. Ein Slot ueberschreibt sie nur, wenn er
     * eine andere Form hat (Banner, Seitenspalte).
     */
    'defaults' => [
        'min_height_mobile' => 280,
        'min_height_desktop' => 250,

        /*
         * Themes, in denen die Anker von Katalog v1 eingebaut werden (#5).
         * Die 32 Anker sind gegen das Markup von sun-v2 geschnitten; in
         * `default` und `starter` gibt es sie nicht. Welches Portal auf
         * sun-v2 umgestellt wird bzw. wo die Anker nachgezogen werden, ist
         * eine Produktentscheidung (siehe Ticket #14) — bis sie faellt
         * bleibt die Liste hier die Wahrheit, und Portale mit anderem Theme
         * bekommen keine Anker angeboten statt stummer Positionen.
         */
        'themes' => ['sun-v2'],
    ],

    /*
     * Beschriftungen der Routen (Ticket #27). Gebraucht, wo eine einzelne
     * Route benannt werden muss: die Routenwahl der Vorschau (#7) und der
     * Zusatz "nur auf …" an einem Anker, der nicht auf jeder Route des
     * Seitentyps steht. Fehlt ein Eintrag, zeigt die Oberflaeche den
     * Routennamen.
     */
    'route_labels' => [
        'home' => 'Startseite',
        'portal.companies.index' => 'Firmensuche',
        'portal.companies.show' => 'Firmenprofil',
        'portal.companies.show.city' => 'Firmenprofil mit Stadt im Pfad',
        'portal.cities.show' => 'Stadtseite',
        'guide.show' => 'Ratgeber-Artikel',
        'guide.index' => 'Ratgeber-Übersicht /ratgeber',
        'guide.category' => 'Ratgeber-Kategorie /ratgeber/kategorie/…',
    ],

    /*
     * Erlaubte Formate. `responsive` ist das AdSense-Standardformat,
     * `in_feed` und `in_article` sind die AdSense-Varianten fuer Listen
     * bzw. Textfluss; die festen Groessen gelten auch fuer eigenes HTML.
     *
     * `responsive` bleibt auf **jedem** Anker zulaessig, auch auf den
     * Bannern mit 90/100 px (Ticket #32, Weg 2): der AdSenseProvider gibt
     * dem <ins> die Hoehe der Reservierung mit und keine Format-Angabe,
     * damit AdSense die Hoehe nicht selbst bestimmt. Vorher sprengte
     * `data-ad-format="auto"` die Reservierung eines Banner-Ankers — CLS
     * 0,136 (docs/messungen/ads-cls-responsive-2026-10-16.md).
     */
    'formats' => [
        'responsive' => ['label' => 'Responsiv', 'width' => null, 'height' => null],
        'rectangle_300x250' => ['label' => 'Rechteck 300×250', 'width' => 300, 'height' => 250],
        'leaderboard_728x90' => ['label' => 'Banner 728×90', 'width' => 728, 'height' => 90],
        'in_feed' => ['label' => 'In-Feed (Listenanzeige)', 'width' => null, 'height' => null],
        'in_article' => ['label' => 'In-Article (Textanzeige)', 'width' => null, 'height' => null],
    ],

    /*
     * Der Katalog. Die Reihenfolge im Editor ergibt sich aus page_type und
     * `sort`, nicht aus der Reihenfolge in diesem Array.
     */
    'slots' => [

        // ---------------------------------------------------------------
        // Startseite — pages/home.blade.php
        // ---------------------------------------------------------------
        [
            'key' => 'home_after_hero',
            'label' => 'Startseite · unter dem Suchbereich',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 10,
        ],
        [
            'key' => 'home_after_services',
            // Inhaltsbedingung (#22): der Anker steht im Markup innerhalb der
            // Sektion und fehlt mit ihr.
            'requires' => 'Die Startseite führt Leistungen.',
            'label' => 'Startseite · nach den Leistungen',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        [
            'key' => 'home_after_top_rated',
            // Inhaltsbedingung (#22): der Anker steht im Markup innerhalb der
            // Sektion und fehlt mit ihr.
            'requires' => 'Das Portal hat bestbewertete Betriebe.',
            'label' => 'Startseite · nach den Top-Betrieben',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 30,
        ],
        [
            'key' => 'home_after_guide',
            // Inhaltsbedingung (#22): der Anker steht im Markup innerhalb der
            // Sektion und fehlt mit ihr.
            'requires' => 'Es gibt Ratgeber-Beiträge und der Ratgeber steht im Menü.',
            'label' => 'Startseite · nach den Ratgeber-Artikeln',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 40,
        ],
        [
            'key' => 'home_after_cities',
            // Inhaltsbedingung (#22): der Anker steht im Markup innerhalb der
            // Sektion und fehlt mit ihr.
            'requires' => 'Das Portal führt Städte mit Betrieben.',
            'label' => 'Startseite · nach den Städten',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 50,
        ],
        [
            'key' => 'home_before_footer',
            'label' => 'Startseite · über der Fußzeile',
            'page_type' => AdPageType::HOME->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 60,
        ],

        // ---------------------------------------------------------------
        // Firmensuche — pages/companies/index.blade.php
        // ---------------------------------------------------------------
        [
            'key' => 'search_above_results',
            'label' => 'Suche · über der Ergebnisliste',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 10,
        ],
        [
            'key' => 'search_in_feed_3',
            'label' => 'Suche · nach dem 3. Ergebnis',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_feed', 'responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        [
            'key' => 'search_in_feed_8',
            'label' => 'Suche · nach dem 8. Ergebnis',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_feed', 'responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 30,
        ],
        [
            'key' => 'search_sidebar_sticky',
            'label' => 'Suche · Seitenspalte, klebend',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 600,
            'sort' => 40,
        ],
        [
            'key' => 'search_after_pagination',
            'label' => 'Suche · unter der Blätterleiste',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 50,
        ],
        [
            'key' => 'search_before_footer',
            'label' => 'Suche · über der Fußzeile',
            'page_type' => AdPageType::SEARCH->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 60,
        ],

        // ---------------------------------------------------------------
        // Firmenprofil — pages/companies/show.blade.php
        // ---------------------------------------------------------------
        [
            // Ueber dem ersten Inhalt der Seite (#68). `responsive` ist seit
            // dem 08.11.2026 zugelassen (Ansage von Enes: jede Anzeige soll
            // auf responsive stellbar sein). Die urspruengliche Sorge — ein
            // hoeheres Format als reserviert verschiebt hier die ganze Seite —
            // ist seit #32 behoben: `responsive` bekommt kein
            // `data-ad-format="auto"` mehr, sondern die feste Hoehe der
            // Reservierung (280 px mobil, 250 px Desktop) bei voller Breite.
            'key' => 'company_before_header_card',
            'label' => 'Profil · ueber der Kopf-Karte',
            'page_type' => AdPageType::COMPANY->value,
            // Ansage von Enes am 18.10.2026: auch am Desktop ausspielen.
            // Die Desktop-Reservierung ist die des gleichformatigen Ankers
            // home_after_services (250 px) — uebernommen, nicht gemessen.
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 5,
        ],
        [
            'key' => 'company_after_header_card',
            'label' => 'Profil · unter der Kopf-Karte',
            'page_type' => AdPageType::COMPANY->value,
            // Seit 08.11.2026 auch am Desktop (Ansage von Enes: unter der
            // Kopf-Karte muss immer Werbung stehen). Vorher nur mobil, weil
            // der Desktop die rechte Spalte hat. Desktop-Reservierung wie bei
            // den uebrigen 300x250-Ankern des Profils: 250 px.
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 10,
            // Oberhalb der Falte mobil: laedt ohne Observer (SUN-LZ-002).
            'eager' => true,
        ],
        [
            'key' => 'company_after_about',
            // Steht seit 08.11.2026 AUSSERHALB der Sektion "Über die Firma",
            // direkt vor den Öffnungszeiten — Ansage von Enes: an dieser
            // Stelle muss immer Werbung stehen. Vorher (#22) fehlte der Anker
            // mit der Sektion, und die gibt es auf den meisten Portalen kaum
            // (fahrschulefinder 2 von 16.395 Betrieben, sanitaerfinden 34 von
            // 19.645). Folge auf einem Profil ohne Text, Fotos und Leistungen:
            // mobil steht er dicht unter company_after_header_card.
            'label' => 'Profil · nach "Über uns"',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        [
            // Ueber den Bewertungen, ohne Bedingung (Ansage von Enes,
            // 08.11.2026). Die Bewertungs-Sektion wird immer gerendert, auch
            // ohne Bewertung — der Anker steht also auf jedem Profil. Fehlen
            // Oeffnungszeiten und Adresse, steht er direkt unter
            // company_after_about.
            'key' => 'company_before_reviews',
            'label' => 'Profil · über den Bewertungen',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 25,
        ],
        [
            'key' => 'company_after_reviews',
            'label' => 'Profil · nach den Bewertungen',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 30,
        ],
        [
            /*
             * Zweiter Anker in der Seitenspalte (Ticket #19). Das Altsystem
             * pflegt auf dem Profil zwei Seitenspalten-Positionen
             * (`sidebar_top` und `sidebar_after_claim`, je 16 aktive Slots);
             * mit nur einem Anker im Katalog waeren 16 Plaetze beim Umstieg
             * weggefallen, weil der Resolver je Anker und Geraet nur eine
             * Belegung ausspielt. Vorbild ist der Ratgeber, der mit
             * `guide_sidebar_top` + `guide_sidebar_sticky` dieselbe Form hat.
             */
            'key' => 'company_sidebar_top',
            'label' => 'Profil · Seitenspalte, oben',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 250,
            'sort' => 35,
            // Oberster Desktop-Anker des Profils: laedt ohne Observer (SUN-LZ-002).
            'eager' => true,
        ],
        [
            'key' => 'company_sidebar_sticky',
            'label' => 'Profil · Seitenspalte, klebend',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 600,
            'sort' => 40,
        ],
        [
            'key' => 'company_before_footer',
            'label' => 'Profil · über der Fußzeile',
            'page_type' => AdPageType::COMPANY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 50,
        ],

        // ---------------------------------------------------------------
        // Stadtseite — pages/cities/show.blade.php
        // ---------------------------------------------------------------
        [
            'key' => 'city_above_results',
            'label' => 'Stadtseite · über der Ergebnisliste',
            'page_type' => AdPageType::CITY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 10,
        ],
        [
            'key' => 'city_in_feed_3',
            'label' => 'Stadtseite · nach dem 3. Ergebnis',
            'page_type' => AdPageType::CITY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_feed', 'responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        [
            'key' => 'city_after_pagination',
            'label' => 'Stadtseite · unter der Blätterleiste',
            'page_type' => AdPageType::CITY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 30,
        ],
        [
            'key' => 'city_before_footer',
            'label' => 'Stadtseite · über der Fußzeile',
            'page_type' => AdPageType::CITY->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 40,
        ],

        // ---------------------------------------------------------------
        // Ratgeber-Artikel — guide/show.blade.php
        // Vor Block 5 (Key-Facts) nie eine Anzeige, und nie direkt vor
        // oder nach der Verweisleiste Firmensuche (Block 7).
        // ---------------------------------------------------------------
        [
            'key' => 'guide_after_key_facts',
            'label' => 'Ratgeber · nach den Kernaussagen',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 10,
        ],
        [
            'key' => 'guide_in_article_1',
            'label' => 'Ratgeber · im Text, nach dem 3. Absatz',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_article', 'responsive'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        [
            'key' => 'guide_in_article_2',
            'label' => 'Ratgeber · im Text, nach dem 8. Absatz',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_article', 'responsive'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 30,
        ],
        [
            'key' => 'guide_sidebar_top',
            'label' => 'Ratgeber · Seitenspalte, oben',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 250,
            'sort' => 40,
        ],
        [
            'key' => 'guide_sidebar_sticky',
            'label' => 'Ratgeber · Seitenspalte, klebend',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 600,
            'sort' => 50,
        ],
        [
            'key' => 'guide_before_footer',
            'label' => 'Ratgeber · über der Fußzeile',
            'page_type' => AdPageType::GUIDE->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 60,
        ],

        // ---------------------------------------------------------------
        // Ratgeber-Übersicht und -Kategorie
        // guide/index.blade.php, guide/category.blade.php
        // und die beiden Rückfall-Views pages/blog/index.blade.php und
        // pages/blog/category.blade.php: GuideController gibt an den
        // PublicBlogController ab, solange ein Portal keine Ratgeber-
        // Kategorien veröffentlicht hat. Der Routenname bleibt
        // `guide.index`/`guide.category`, der Seitentyp also `guide_index` —
        // die Anker stehen deshalb in allen vier Views (Ticket #23).
        //
        // Nicht jeder Anker dieses Seitentyps steht in jeder der vier Views.
        // Was sich an der Route festmachen lässt, steht seit #27 als `routes`
        // am Slot; der Rückfall auf die Blog-Views ist keine Route, sondern
        // eine Entscheidung im Controller und bleibt darum ungedeckt.
        // Stand #27:
        //
        //   after_first_block  alle vier Views            → alle Routen
        //   in_feed_5          guide/category + beide
        //                      Rückfall-Views             → alle Routen
        //                      (die Rückfall-Übersicht läuft auf
        //                      `guide.index`, eine Einschränkung auf
        //                      `guide.category` wäre dort falsch)
        //   sidebar_sticky     nur guide/category         → `guide.category`
        //   before_footer      alle vier Views            → alle Routen
        // ---------------------------------------------------------------
        [
            'key' => 'guide_index_after_first_block',
            'label' => 'Ratgeber-Übersicht · nach dem ersten Themenblock',
            'page_type' => AdPageType::GUIDE_INDEX->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 10,
        ],
        /*
         * Steht in guide/category.blade.php (einspaltige Themenliste) und in
         * den beiden Rückfall-Views am Schnitt zwischen den beiden
         * Kartenblöcken. Auf guide/index.blade.php entfällt der Anker: die
         * Kacheln liegen dort in einem mehrspaltigen Raster, in dem kein
         * Anker sitzen darf (Anker-Regel 3.2).
         */
        [
            'key' => 'guide_index_in_feed_5',
            'label' => 'Ratgeber-Übersicht · nach der 5. Themenkarte',
            'page_type' => AdPageType::GUIDE_INDEX->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['in_feed', 'responsive', 'rectangle_300x250'],
            'min_height_mobile' => 280,
            'min_height_desktop' => 250,
            'sort' => 20,
        ],
        /*
         * Nur guide/category.blade.php hat eine Seitenspalte (ab xl). Die
         * Übersicht /ratgeber ist einspaltig — in guide/index.blade.php wie
         * in der Rückfall-View pages/blog/index.blade.php. Der Anker bleibt
         * im Katalog, weil die Kategorieseite denselben Seitentyp trägt und
         * ihn rendert; auf /ratgeber ist er bewusst stumm, statt dort eine
         * Spalte allein für Werbung einzuziehen (Ticket #23). Seit #27 sagt
         * `routes` das auch dem Panel: auf /ratgeber wird der Anker nicht
         * mehr als belegbare Position dieser Seite angeboten.
         */
        [
            'key' => 'guide_index_sidebar_sticky',
            'label' => 'Ratgeber-Übersicht · Seitenspalte, klebend',
            'page_type' => AdPageType::GUIDE_INDEX->value,
            // Routen-Dimension (#27): auf `guide.index` gibt es keine
            // Seitenspalte, dort bleibt der Anker stumm.
            'routes' => ['guide.category'],
            'devices' => AdDevice::DESKTOP->value,
            'formats' => ['responsive', 'rectangle_300x250'],
            'min_height_mobile' => 0,
            'min_height_desktop' => 600,
            'sort' => 30,
        ],
        [
            'key' => 'guide_index_before_footer',
            'label' => 'Ratgeber-Übersicht · über der Fußzeile',
            'page_type' => AdPageType::GUIDE_INDEX->value,
            'devices' => AdDevice::ALL->value,
            'formats' => ['responsive', 'leaderboard_728x90'],
            'min_height_mobile' => 100,
            'min_height_desktop' => 90,
            'sort' => 40,
        ],

    ],

];
