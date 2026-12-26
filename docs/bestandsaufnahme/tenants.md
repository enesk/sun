# Tenants

Quelle: lokale Datenbank (Central-Tabelle `tenants` und je Tenant die eigene Datenbank), Code-Stand 2ed363df, erzeugt am 2026-12-09. **Lokaler Stand, nicht die Produktion** — Domains und Zahlen können abweichen (Beispiel: Tenant 47 heißt lokal `sun.test`).

Nur Zählungen, keine Datensätze.

## Spalten

- **Domain**: Je Tenant gibt es in der Datenbank genau eine Domain (Spalte `tenants.domain`, fett = Hauptdomain). Eine Tabelle `domains` existiert nicht. Weitere Namen (www, Altdomains) werden nicht in der Datenbank geführt; wo sie konfiguriert sind, ist aus dem Repo heraus unklar (Webserver-Konfiguration liegt nicht im Repo).
- **Branche**: Tenant-Attribut `terms.branche` (`App\Support\Tenancy\TenantTerms`).
- **Vertikale**: Tenant-Attribut `vertical` (`App\Support\Tenancy\TenantVertical`).
- **Theme**: Tenant-Attribut `theme.active`.
- **Ausgeliefert**: Tenant-Attribut `not_delivered` (nein = als nicht ausgeliefert markiert).
- **Sprache/Land**: Es gibt kein Tenant-Attribut für Sprache oder Land. Global gilt `config('app.locale') = 'en'`, `fallback_locale = 'de'`; eine Stelle, die die Sprache je Request setzt (`setLocale`), gibt es im Code nicht. Die Texte der Portale sind deutsch. Städtequelle: Tabelle `cities` (Deutschland); Tabelle `ch_cities` (Schweiz) ist lokal überall leer. Sprache je Tenant: **unklar**.
- **Firmen**: `companies` ohne soft-gelöschte.
- **Kategorien**: `categories`. Lokaler Stand; auf der Produktion wurden am 07.12.2026 alle Kategorien gelöscht.
- **Ratgeber-Artikel**: `posts` mit `guide_topic_id` (veröffentlicht / gesamt). Daneben gibt es Blog-Beiträge (`posts` ohne `guide_topic_id`), Ratgeber-Themen (`guide_topics`) und Altartikel (`guide_legacy_articles`), siehe unten.
- **Nutzer**: Zeilen in der Central-Tabelle `tenant_user` (Konten, die dem Tenant zugeordnet sind).

## Tabelle

| ID | Name | Domain | Branche | Vertikale | Theme | Ausgeliefert | Firmen | Städte | Kategorien | Ratgeber-Artikel | Nutzer |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 24 | Hoch-  und Tiefbauunternehmen | **firmenfreund.de** | Bauunternehmen | handwerk | default | ja | 60921 | 14148 | 13 | 0 / 0 | 30 |
| 27 | BodenlegerFinden | **bodenlegerfinden.com** | Bodenleger | handwerk | default | ja | 26940 | 14399 | 5 | 0 / 0 | 23 |
| 28 | SanitärFinden | **sanitaerfinden.com** | Sanitärinstallateur | handwerk | default | ja | 19646 | 13616 | 69 | 0 / 0 | 27 |
| 29 | FahrschuleFinder | **fahrschulefinder.de** | Fahrschule | handwerk | default | ja | 16408 | 4616 | 0 | 0 / 0 | 127 |
| 30 | ElektrikerPortal | **elektrikerportal.com** | Elektriker | handwerk | default | ja | 29443 | 5503 | 39 | 1 / 1 | 89 |
| 33 | Malerfinder.de | **malerfinder.de** | Maler | handwerk | default | ja | 23193 | 5820 | 0 | 0 / 0 | 50 |
| 37 | Gerüstabauer.GmbH | **geruestbauer.gmbh** | Gerüstbauer | handwerk | default | ja | 4444 | 2192 | 0 | 0 / 0 | 9 |
| 38 | Metallbauer.io | **metallbauer.io** | Metallbauer | handwerk | default | ja | 18613 | 5045 | 0 | 0 / 0 | 16 |
| 43 | Tierarztportal.com | **tierarztportal.com** | Tierarzt | gesundheit | default | nein | 13003 | 5120 | 0 | 0 / 0 | 20 |
| 44 | kfzwerkstatt | **kfzwerkstatt.io** | Kfz-Werkstatt | handwerk | default | ja | 48257 | 378 | 1 | 0 / 0 | 23 |
| 45 | FindeGutachter | **findegutachter.de** | Gutachter | handwerk | default | ja | 14063 | 4004 | 20 | 0 / 0 | 42 |
| 46 | Fliesenleger | **fliesenleger.io** | Fliesenleger | handwerk | default | ja | 14233 | 4360 | 0 | 0 / 0 | 20 |
| 47 | Gartenbauer | **sun.test** | Gartenbauer | handwerk | default | ja | 33066 | 6360 | 0 | 0 / 0 | 18 |
| 49 | SanitaerFinder | **sanitaerfinder.com** | Sanitärinstallateur | handwerk | default | ja | 7159 | 1918 | 0 | 0 / 0 | 2 |
| 50 | ApothekeFinden | **apotheke.firmenfreund.de** | Apotheke | gesundheit | default | ja | 17054 | 13996 | 0 | 0 / 0 | 32 |
| 51 | Solar - Photovoltaik | **firmenfreund.net** | Solarteur | handwerk | default | nein | 19225 | 14020 | 0 | 0 / 0 | 6 |
| 52 | Unfallchirurgie in der Nähe | **unfallarzt.firmenfreund.de** | Unfallchirurg | gesundheit | default | ja | 17236 | 14122 | 0 | 0 / 0 | 32 |
| 53 | Zahnarzt in der Nähe | **zahnarzt.firmenfreund.de** | Zahnarzt | gesundheit | default | ja | 30153 | 14214 | 0 | 0 / 0 | 32 |
| 54 | Klempner | **klempner.firmenfreund.de** | Klempner | handwerk | default | ja | 5609 | 14192 | 0 | 0 / 0 | 0 |
| 55 | Energieberater | **energieberaterportal.net** | Energieberater | handwerk | default | ja | 14995 | 14219 | 0 | 0 / 0 | 10 |
| 56 | ArztFinder | **arztfinder.firmenfreund.de** | Arzt | gesundheit | default | ja | 27738 | 14200 | 0 | 0 / 0 | 13 |
| 57 | SpeditionPortal | **speditionportal.com** | Spedition | handwerk | default | ja | 25408 | 13943 | 0 | 0 / 0 | 3 |
| 58 | Schlüsseldienst | **schluesseldienstportal.com** | Schlüsseldienst | handwerk | default | ja | 1905 | 14064 (keine ch_cities-Tabelle) | 0 | 0 / 0 | 1 |

**Summen:** 488.712 Firmen · 214.449 Städte (Zeilen in `cities`, je Tenant eigene Kopie) · 147 Kategorien · 1 Ratgeber-Artikel · 625 Zuordnungen in `tenant_user`.

## Weitere Ratgeber- und Blog-Bestände (lokal)

| Tenant | `guide_topics` | `guide_legacy_articles` | Blog-Beiträge (`posts` ohne `guide_topic_id`) |
|---|---|---|---|
| 24 | 0 | 0 | 8 |
| 27 | 0 | 0 | 10 |
| 28 | 0 | 0 | 10 |
| 30 | 3 | 2 | 2 |
| 49 | 0 | 0 | 10 |
| 50 | 0 | 0 | 10 |
| übrige | 0 | 0 | 0 |
