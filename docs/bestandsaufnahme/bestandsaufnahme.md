# Bestandsaufnahme SUN

Grundlage für einen Neubau. Erstellt am 09.12.2026 aus dem Repository (Code-Stand `2ed363df`) und der **lokalen** Datenbank. Kein Zugriff auf den Produktionsserver oder Drittanbieter. Wo der lokale Stand von der Produktion abweichen kann, steht es dabei. Unklares ist als **unklar** markiert.

Begleitdateien in diesem Ordner: `schema-central.sql`, `schema-tenant.sql`, `routes-central.txt`, `routes-tenant.txt`, `tenants.md`, `composer.json`, `package.json`.

---

## a) Überblick

| Thema | Stand |
|---|---|
| Framework | Laravel 12.51.0 (`laravel/framework ^12.0`), Grundlage ist der Starter-Kit SaaSykit Tenancy |
| PHP | `composer.json`: `^8.2`. Lokal läuft PHP 8.4. Version auf der Produktion: aus dem Repo nicht ablesbar (in `deploy.php` steht `php_version = '8.4'`) |
| Oberfläche | Livewire 4.1.4, Alpine.js, Tailwind CSS 4, DaisyUI 5 (Themes `default`/`starter`), Vite 7 |
| Admin | Filament 5.2.1 (drei Panels, siehe e) und eine eigene Livewire-Verwaltung je Portal unter `/verwaltung` |
| Datenbank | Treiber `mysql` (`config/database.php`, Verbindung `central`). Lokal MySQL 9.3.0. Produktion: aus dem Repo heraus unklar (Doku im Repo spricht von MariaDB) |
| Tenancy-Paket | `stancl/tenancy` v3.9.1 plus `saasykit/filament-tenancy-for-laravel` 2.1.0 |
| Queue | `QUEUE_CONNECTION` (Vorgabe `sync`), Horizon 5.44 mit vier Supervisoren: `default`; `guide-research`; `guide-write`, `guide-assets`; `guide-publish`, `guide-dispatch`, `content-metrics` (`config/horizon.php`) |
| Cache | `CACHE_DRIVER` (Vorgabe `file`). Der `CacheTenancyBootstrapper` ist **aus**kommentiert; Mandantentrennung im Cache über eigene Schlüssel (`App\Support\TenantCache::key()`) und den `TenantUrlBootstrapper` (setzt je Portal einen eigenen file-Cache-Pfad) |
| Session | `SESSION_DRIVER` (Vorgabe `file`) |
| Scheduler | `routes/console.php`, 34 Einträge (siehe f) |
| Dateispeicher | Disks `local`, `public`, `private`, `requests` (Anhänge der Anfragen-Inbox, wird nie je Tenant umgebogen), `livewire-tmp`, `s3`. Der `FilesystemTenancyBootstrapper` hängt an `local` und `public` je Tenant das Suffix `tenant<id>` an (`storage/tenant<id>/…`). Medien über Spatie Media Library (Tabelle `media` je Tenant) |
| Mail | `MAIL_MAILER` (Vorgabe `smtp`), dazu Mailgun, Postmark, Amazon SES, Resend als SaaSykit-E-Mail-Provider |

### Tenancy-Aufbau

- **Erkennung:** über die Domain. `TenancyServiceProvider::TENANCY_INITIALIZER = InitializeTenancyByDomain` (Saasykit-Variante), Spalte `tenants.domain`. Eine Tabelle `domains` gibt es nicht. Je Tenant ist genau eine Domain hinterlegt.
- **Zentrale Domains:** `CENTRAL_DOMAIN` und `CENTRAL_DOMAINS` (`config/tenancy.php`).
- **Routen-Arten:**
  - Routen aus `routes/tenant.php` laufen fast alle über die Middleware-Gruppe `universal` (Feature `UniversalRoutes`). Sie antworten auf Portal-Domains **und** auf der zentralen Domain.
  - Drei Routen tragen `PreventAccessFromCentralDomains` und gelten nur auf Portal-Domains (Bewertungs-Widget).
  - Das Filament-Panel `dashboard` bestimmt den Tenant über den Pfad (`/dashboard/{tenant}`, Schlüssel `domain`).
- **Bootstrapper** (`config/tenancy.php`): Database, Filesystem, Queue, `App\Support\Tenancy\TranslationBootstrapper`, `App\Support\Tenancy\TenantUrlBootstrapper` (setzt `app.url`, die public-Disk und den file-Cache je Portal).
- **Datenbank je Tenant:** Präfix `tenant_`, Name aus UUID oder `tenancy_db_name`, Manager `PermissionControlledMySQLDatabaseManager` (bei `TENANCY_DB_ISOLATION`).
- **Features:** `UniversalRoutes`, `CrossDomainRedirect`, `ViteBundler`.
- **Was zentral liegt:**
  - Konten (`users`) und Tenant-Zuordnung (`tenant_user`, `team_tenant_user`)
  - SaaSykit-Abrechnung: Produkte, Pläne, Abos, Bestellungen, Rechnungen, Transaktionen, Rabatte
  - Rollen und Rechte (spatie)
  - Anfragen-Inbox (`profile_requests`, `request_*`)
  - Werbeplätze Generation 2 (`ad_units`, `ad_placements`, `ad_placement_tenant`, `ad_impression_*`)
  - Ratgeber-Steuerung (`guide_topic_lists*`, `guide_run_state`, `guide_alerts`, `guide_daily_reports`, `llm_usage_logs`, `prompt_templates`, `provider_states`)
  - Vorschau-Links, CSP-Berichte, Turnstile-Einstellungen je Portal (`tenant_turnstile_settings`), Portaltexte (`tenant_texts`), Rechtstexte (`legal_texts`)
- **Was je Tenant liegt:**
  - Firmen mit Öffnungszeiten, Leistungen, Referenzen, Medien
  - Städte (`cities`, `ch_cities`), Kategorien, Bewertungen
  - Leads und Anfragen an Betriebe, Übernahmeanträge (`claim_requests`), Änderungsvorschläge (`company_edit_suggestions`)
  - Stellenanzeigen, Blog/Ratgeber (`posts`, `post_*`, `guide_*`)
  - Statistik (`tracking_*`, `company_events`, `company_stats_daily`)
  - Werbeplätze Generation 1 (`ad_slots`, `ad_settings`), FAQ, Newsletter-Abonnenten, Stadttexte
  - Löschprotokoll und 410-Liste (`deletion_log`, `gone_urls`)
- **Sonderfall Tenant 28 (sanitaerfinden.com):** Die Domain ist zugleich die zentrale Domain. Seine Tenant-DB enthält zusätzlich 29 Tabellen, die sonst nur zentral liegen (siehe Ende von `schema-tenant.sql`). Ob der Code sie dort benutzt: **unklar**.

---

## b) Module

Status-Stufen wie vorgegeben. Datengrundlage für „in Benutzung" ist die **lokale** Datenbank und der Zeitplan; die Nutzung auf der Produktion ist daraus nicht sicher ablesbar.

| Modul | Zweck | Code | Tabellen | Routen | Status |
|---|---|---|---|---|---|
| Firmenprofile | Öffentliche Profilseite je Betrieb | `app/Models/Portal/Company.php`, `app/Http/Controllers/Portal/CompanyController.php`, `app/Services/CompanyUrlService.php` | `companies`, `company_opening_hours`, `company_services`, `company_references`, `media` | `/{companySlug}`, `/{citySlug}/{companySlug}` | fertig und in Benutzung |
| Suche / Firmenliste | Firmenliste mit Ort-, Umkreis- und Filtersuche | `CompanyController@index`, `app/Services/CompanyListingFilters.php`, `app/Services/CompanyLocationSearch.php` (Umkreis per Haversine) | `companies` (Volltext-Index auf `name`, `description`), `cities` | `/firmen` | fertig und in Benutzung. Eigene Suchseite außerhalb `/firmen`: keine gefunden |
| Stadtseiten | Seite je Stadt mit Firmenliste und Stadttext | `app/Http/Controllers/Portal/PublicCityController.php`, Dashboard `CityResource`, `CityContentResource`, Seite `CityContentTemplates` | `cities`, `ch_cities`, `city_contents`, `city_content_templates` | `/staedte`, `/staedte/{slug}` | fertig und in Benutzung (Stadttexte lokal nur in 1 Tenant) |
| Kategorien | Branchen-Kategorien und Zuordnung zu Firmen | `app/Http/Controllers/Portal/CategoryController.php`, `app/Categories/CategoryGenerator.php`, `config/category-mapping.php`, Verwaltung `CategoryTable`/`CategoryForm`, Dashboard `CategoryResource` | `categories`, `category_company` | `/kategorien`, `/kategorien/{slug}` | fertig. Lokal 147 Kategorien in 6 Tenants. Auf der Produktion am 07.12.2026 vollständig gelöscht (laut Arbeitsverlauf, nicht im Repo prüfbar) |
| KI-Kategorien | Kategorien je Tenant per Claude erzeugen | `app/Categories/`, `app/Console/Commands/TenantsCategoriesGenerate.php`, `config/category-generator.php` | `categories` | — | fertig, nicht in Benutzung (Befehl nicht ausgeführt) |
| Places-Import | Firmen aus Google Places (New) importieren | `app/Console/Commands/GetCompanies.php` (`tenants:import-google`), `PlacesKeysAudit.php` | `companies`, `reviews`, `company_opening_hours`, `media`, `cities.checked`, `categories` (über `source_key`) | — | fertig. 488.615 von 488.712 Firmen tragen eine Place-ID, der Import wurde also benutzt. Aktuelle Nutzung: **unklar** |
| PLZ-Nachtrag | Fehlende PLZ über Place Details nachtragen | `app/Console/Commands/CompanyZipcodeBackfillCommand.php` | `companies.zipcode` | — | fertig. Ob er gelaufen ist: **unklar** |
| Tenant-Import | Tenant samt Daten aus einer Datei anlegen | `app/Services/TenantImport/`, `app/Jobs/ProcessTenantImportJob.php`, `ProcessTenantPreviewJob.php`, Admin-Seite `TenantImportPage`, Befehl `import:cleanup` | Tenant-DB gesamt | Admin-Seite | fertig. Nutzung: **unklar** |
| Ratgeber (neu) | Themengetriebenes Ratgebersystem mit KI-Recherche, -Schreiben und täglicher Aktualisierung | `app/Guide/`, `config/guide.php`, `config/guide_lint.php`, Content-Panel `/content` | je Tenant `guide_topics`, `guide_topic_runs`, `guide_article_details`, `guide_article_versions`, `guide_categories`, `guide_facts`, `guide_sources`, `guide_redirects`, `guide_legacy_articles`, `posts`, `tenant_guide_settings`; zentral `guide_topic_lists*`, `guide_run_state`, `guide_alerts`, `guide_daily_reports`, `llm_usage_logs`, `prompt_templates`, `provider_states` | `/ratgeber`, `/ratgeber/kategorie/{slug}`, `/ratgeber/{slug}`, `/ratgeber/fassung/{version}`, `/sitemap-ratgeber.xml` | fertig. Lokal 3 Themen und 1 Artikel (Tenant 30). Nutzung auf der Produktion: **unklar** |
| Blog (alt) | Blog-Beiträge mit Kategorien und Tags | `app/Http/Controllers/Portal/PublicBlogController.php`, `BlogFeedController.php`, Verwaltung `PostTable`/`PostForm`, `app/Services/BlogService.php` | `posts` (ohne `guide_topic_id`), `post_categories`, `post_tags`, `post_tag` | `/ratgeber/suche`, `/ratgeber/tag/{slug}`, `/ratgeber/feed`, `/ratgeber/redaktion` | fertig. Lokal 50 Beiträge in 5 Tenants. Liegt unter demselben Pfad `/ratgeber` wie der neue Ratgeber |
| Content-Pipeline (Rest) | Panel, Budgetgrenze, Search-Console- und AdSense-Metriken | `app/Content/`, `config/content.php` | `article_metrics`, `article_metrics_raw`, `tenant_content_settings`; zentral `content_alerts`, `content_daily_reports` | Panel `/content` | teilweise zurückgebaut (`config/content.php`: „Rest der alten Content-Pipeline (Rückbau #23, Reduktion #35)"). `content_daily_reports`: kein Modell und keine Nennung im Code außer der Migration |
| Stellenanzeigen | Stellenanzeigen der Betriebe mit Bewerbungen | `PublicJobController`, `OwnerJobController`, Verwaltung `JobTable`, Befehl `app:expire-jobs` | `jobs`, `job_applications`, `job_tracking_daily_stats` | `/jobs`, `/jobs/{slug}`, `/firmenprofil/stellenanzeigen…` | fertig. Lokal 0 Anzeigen, aber 23 Bewerbungen in 3 Tenants (**unklar**, wie das zusammenpasst) |
| Bewertungen | Bewertungen abgeben, moderieren, als Widget einbinden, Einladungslink | `app/Livewire/Portal/SubmitReviewForm.php`, `ReviewWidgetController`, `ReviewInviteController`, `app/Services/Moderation/`, `config/moderation.php`, Dashboard `ReviewResource`, Verwaltung `ReviewTable` | `reviews` | `/bewerten/{companySlug}`, `/widget/{companySlug}`, `/widget/{companySlug}.js` | fertig und in Benutzung (lokal 1.729.166 Bewertungen, überwiegend aus dem Places-Import) |
| Registrierung und Login | Konten, Login, Passwort, E-Mail-Bestätigung, 2FA, Social Login | `app/Http/Controllers/Auth/`, `app/Livewire/Auth/`, Filament Breezy, `laragear/two-factor`, Laravel Socialite, Spatie One-Time-Passwords | zentral `users`, `password_reset_tokens`, `two_factor_authentications`, `one_time_passwords`, `oauth_login_providers`, `user_parameters` | `/login`, `/register`, `/password/*`, `/email/verify*`, `/auth/{provider}/*` | fertig und in Benutzung |
| Firmeneintragung | Selbsteintragung neuer Betriebe | `app/Livewire/Portal/CompanySignup.php`, `CompanyRegistrationWizard.php`, `CompanyRegistrationController`, `app/Services/NewCompanyNotifier.php`, `app/ProfileRequests/Actions/RecordCompanyListing.php` | `companies`; zentral `profile_requests` (Typ `listing`) | `/eintragen` | fertig und in Benutzung. Es gibt zwei Formulare für denselben Zweck (Signup und Wizard) |
| Claim-Flow | Übernahme eines Eintrags durch den Inhaber | `app/Services/ClaimService.php`, `app/Claims/`, `app/Livewire/Portal/ClaimForm.php`, `ClaimModal.php`, `ClaimVerification.php`, Verwaltung `ClaimTable` | `claim_requests`, `media` (Nachweise); zentral `profile_requests` (Typ `claim`) | `/firma/{slug}/verifizierung` | fertig und in Benutzung (lokal 136 Anträge in 20 Tenants) |
| Anfragen-Inbox und Löschpipeline | Zentrale Inbox für Änderungs-, Lösch-, Übernahme- und Neueintrags-Anfragen; Mail-Poller; KI-Klassifikation; Löschung mit 410 | `app/ProfileRequests/`, `app/Companies/Deletion/`, `config/profile-requests.php`, Admin-Resource `ProfileRequestResource` | zentral `profile_requests`, `request_changes`, `request_events`, `request_attachments`, `request_mail_log`; je Tenant `deletion_log`, `gone_urls`, `company_edit_suggestions` | `/anfrage/{request}/…`, `/firma/{slug}/aenderung-vorschlagen`, Admin `/admin/anfragen` | fertig und in Benutzung. Lokal sind `deletion_log` und `gone_urls` nur in Tenant 47 angelegt |
| Leads und Anfrage-Dialog | Anfragen von Interessenten an Betriebe, exklusive Leads, Kontingente, Funnels des externen Leadsystems | `app/Services/Leads/`, `app/Services/Premium/LeadRoutingService.php`, `app/Jobs/StoreCompanyInquiry.php`, `ExclusiveLeadController`, `OwnerInquiryController`, `config/leads.php`, `resources/views/themes/sun-v2/js/modules/lead-dialog.js` | `company_leads`, `company_inquiries`, `lead_quota_usages` | `/anfrage/{company}/weg`, `/funnel`, `/firmenprofil/anfragen…` | fertig. Lokal 1 Lead, 912 Anfragen |
| Premium / Abos (SaaSykit) | Bezahlte Pakete für Betriebe über Stripe; SaaSykit-Abrechnung; Statistik für Betriebe | SaaSykit-Kern (`app/Services/SubscriptionService.php`, `CheckoutService`, `app/Services/PaymentProviders/`), `app/Services/Premium/`, `config/premium.php`, Admin-Resources `Plan`, `Product`, `Subscription`, `Order`, `Transaction`, `Discount` | zentral `products`, `plans`, `plan_*`, `subscriptions`, `subscription_*`, `orders`, `order_*`, `transactions`, `invoices`, `discounts`, `discount_*`, `currencies`, `intervals`, `payment_providers`, `user_stripe_data`; je Tenant `featured_placements`, `company_stats_daily`, `company_events` | `/premium`, `/checkout/*`, `/subscription/*`, `/firmenprofil/premium`, `/firmenprofil/abo`, `/firmenprofil/mein-plan` | fertig. Nutzung: **unklar** (lokal `featured_placements` = 0) |
| Werbeplatz-System und AdSense | Werbeplätze, Belegungen, AdSense, Auto Ads, ads.txt, eigene Impressionszählung, Lazy Loading | `app/Ads/`, `config/ad-slots.php`, `config/ad-positions.php`, Admin-Resources `AdUnitResource`, `AdPlacementResource`, Seiten `AdPlacementEditor`, `AdSettings`, `AdSlotDistribution` | Generation 2 zentral: `ad_units`, `ad_placements`, `ad_placement_tenant`, `ad_impression_buffer`, `ad_impression_daily`. Generation 1 je Tenant: `ad_slots`, `ad_settings` | `/ads.txt`, `/_ads/html/{adUnit}`, `/werbemittel/{adUnit}/vorschau` | zwei Generationen parallel. Generation 2 hat Anker nur im Theme `sun-v2`; Generation 1 liefert in den anderen Themes aus (lokal 118 `ad_slots` in 17 Tenants) |
| Consent-Banner | Einwilligung für Statistik und Werbung | `resources/views/components/cookie-consent-dialog.blade.php`, `resources/views/themes/default/views/partials/cookie-consent.blade.php`, `resources/views/themes/sun-v2/js/modules/cookie-consent.js`, Paket `spatie/laravel-cookie-consent` (`config/cookie-consent.php`, Schalter `COOKIE_CONSENT_ENABLED`) | — (Cookies) | — | fertig. Je Theme eine eigene Umsetzung. Welche Teile des Spatie-Pakets aktiv sind: **unklar** |
| Analytics | GA4/GTM nach Einwilligung, Consent Mode v2 | `app/Analytics/`, `resources/views/components/analytics-meta.blade.php`, `resources/js/analytics.js`, je Theme `partials/analytics` | — | — | fertig |
| Turnstile und Bot-Schutz | Captcha (Cloudflare Turnstile), Honeypot, Mindest-Ausfüllzeit, Ratengrenzen, Wegwerf-Adressen, Bot-Erkennung für die Statistik | `app/Turnstile/`, `app/AntiSpam/`, `config/turnstile.php`, `config/antispam.php`, Admin-Seiten `BotProtectionSettings`, `SuspectedBots` | zentral `tenant_turnstile_settings`; je Tenant `turnstile_verifications`; Spalten `suspected_bot*` an `companies`/`users` | `/bot` | fertig. Turnstile je Portal schaltbar; lokaler Schaltzustand: **unklar** |
| CSP | Content-Security-Policy mit Sammelstelle für Verstöße | `app/Csp/`, `app/Http/Middleware/ContentSecurityPolicy.php`, `config/csp.php` | zentral `csp_reports` | Route der Sammelstelle (siehe `routes-central.txt`) | fertig |
| Vorschau-Link | Theme `sun-v2` ohne Werbung und Tracking für eingeladene Besucher | `app/Preview/`, `app/Http/Middleware/ResolvePreview.php`, `PreviewController`, Admin-Resource `PreviewLinkResource` | zentral `preview_links`, `preview_link_tenant` | `/vorschau/{token}`, `/vorschau/beenden` | fertig und ausgerollt (laut Arbeitsverlauf vom 26.11.2026) |
| DB-Pull | Produktion lesend auf den Rechner holen | `app/Services/DbPull/`, Befehl `sun:db:pull`, `config/db-pull.php` | alle | — | fertig, Entwicklungswerkzeug |
| Sitemap | XML-Sitemaps je Portal | `app/Jobs/GenerateTenantSitemapJob.php`, Befehl `tenants:generate-sitemap`, Paket `spatie/laravel-sitemap`, Middleware `sitemapped` | — (Dateien) | `/sitemap.xml`, `/sitemap-{name}.xml`, `/sitemap-ratgeber.xml` | fertig und geplant (`everyOddHour`) |
| IndexNow | URLs an IndexNow melden | `app/Guide/Publishing/IndexNowClient.php`, `app/Http/Controllers/IndexNowKeyController.php`; Aufrufe aus Ratgeber-Veröffentlichung, Löschpipeline und Verwaltung | — | `/{key}.txt` | fertig. Meldet aus Ratgeber, Löschung und Verwaltung |
| SEO-Texte | Stadttexte, SEO-Vorlagen, strukturierte Daten, llms.txt, KI-Profilbeschreibungen | `app/Services/Seo/` (u. a. `StructuredDataService`, `AiFootprintDetector`), `config/seo.php`, `config/tenant-schema-types.php`, Dashboard-Seiten `SeoTemplates`, `CityContentTemplates`, `LlmsTxtController`, `app/Services/ProfileDescriptions/` (Claude-CLI), `app/Services/Ai/CompanyDescriptionGenerator.php`, `config/profile_descriptions.php` | `city_contents`, `city_content_templates`, `company_description_backups`, `profile_description_rewrites` | `/llms.txt`, `/llms-full.txt` | teilweise in Benutzung. KI-Profilbeschreibungen: lokal 0 Zeilen in den zugehörigen Tabellen, Nutzung **unklar** |
| E-Mail-Versand | Transaktionsmails, Portal-Absender, Antworten der Inbox | `app/Mail/`, `app/ProfileRequests/Mail/`, `app/Listeners/Mail/SetPortalSender.php`, `app/Support/Tenancy/TenantMailBranding.php`, SaaSykit `EmailProviderResource` | zentral `email_providers` | — | fertig und in Benutzung (32 Mailables) |
| Newsletter | Anmeldung zum Newsletter | `app/Livewire/Portal/NewsletterSubscribeForm.php`, `app/Models/Portal/NewsletterSubscriber.php` | `newsletter_subscribers` | — (Livewire) | angefangen: Anmeldungen werden gespeichert (lokal 153 in 20 Tenants), ein Versand ist im Code nicht vorhanden |
| Statistik / Tracking | Seitenabrufe, Kontaktklicks und Ereignisse je Firma, Tages-Aggregate | `app/Services/TrackingService.php`, `StatisticsService.php`, `app/Services/Premium/CompanyStatisticsService.php`, `app/Http/Middleware/TrackCompanyPageView.php`, `TrackingController`, Befehle `app:aggregate-tracking-stats`, `stats:aggregate-daily` | `tracking_events`, `tracking_daily_stats`, `company_events`, `company_stats_daily` | `/firmenprofil/statistiken`, Tracking-Beacon (siehe Routen) | fertig und in Benutzung. Zwei Statistik-Wege nebeneinander (`tracking_*` und `company_*`) |
| Verwaltung je Portal | Portal-Administration in Livewire (Firmen, Städte, Kategorien, Blog, Bewertungen, Übernahmen, Nutzer, Rollen, Abos …) | `app/Livewire/Verwaltung/`, `resources/views/themes/*/views/pages/verwaltung/` | je Tenant fast alle | `/verwaltung/*` (57 Routen) | fertig. Überschneidet sich inhaltlich mit dem Filament-Panel `dashboard` |
| Firmen-Dashboard | Bereich des Firmeninhabers: Profil, Bewertungen, Statistik, Stellen, Anfragen, Abo | `OwnerDashboardController`, `OwnerJobController`, `OwnerInquiryController`, `app/Livewire/Portal/Company/` | `companies`, `reviews`, `jobs`, `company_inquiries` | `/firmenprofil/*` | fertig |
| FAQ | Häufige Fragen je Portal | `PublicFaqController`, Verwaltung `FaqManager` | `faqs` | `/faq` | fertig (lokal 148 Einträge in 8 Tenants) |
| Rechtstexte | Impressum, Datenschutz, Redaktion je Portal | `StaticPageController`, `app/Services/LegalTextService.php`, `TenantLegalProvisioningService.php`, Admin-Seite `LegalTexts`, Dashboard-Seite `LegalPages` | zentral `legal_texts`; Tenant-Attribute `branding.impressum`, `branding.datenschutz` | `/impressum`, `/datenschutz`, `/ratgeber/redaktion` | fertig. Zwei Ablageorte (Tabelle `legal_texts` und Tenant-Attribute); welcher gewinnt: **unklar** |
| Portaltexte / Branchenbegriffe | Branchenwörter und Texte je Portal | `app/Support/Tenancy/TenantTerms.php`, `TenantVertical.php`, Admin-Resource `TenantTextResource`, `config/portal-texts.php` | zentral `tenant_texts`; Tenant-Attribute `terms`, `vertical` | — | fertig |
| SaaSykit-Reste | Roadmap, Ankündigungen, Empfehlungen, Teams, Einladungen, Einmalprodukte, Kennzahlen | SaaSykit-Code (`RoadmapService`, `AnnouncementService`, `ReferralService`, `TeamService`, `OneTimeProductService`, `MetricsService`), Admin- und Dashboard-Resources | zentral `roadmap_items`, `roadmap_item_user_upvotes`, `announcements`, `referral*`, `teams`, `team_tenant_user`, `invitations`, `one_time_products*`, `metrics`, `metric_data` | Roadmap- und Einladungs-Routen (siehe `routes-central.txt`) | vorhanden. Nutzung für die Portale: **unklar** |
| Telescope / Horizon | Debugging und Queue-Überwachung | Pakete | zentral `telescope_*` | `/telescope`, `/horizon` | vorhanden (Telescope für die Entwicklung) |

---

## c) Öffentliche URL-Muster

Alle Muster gelten je Portal-Domain. Die meisten Routen sind „universal" und antworten auch auf der zentralen Domain.

| Seitentyp | Muster | Beispiel | Route / Controller |
|---|---|---|---|
| Startseite | `/` | `https://elektrikerportal.com/` | `home`, `PortalHomeController@index` |
| Firmenliste / Suche | `/firmen` (Filter per Query-Parameter) | `/firmen?city=Berlin&sort=newest` | `portal.companies.index` |
| Firmenprofil (Standard) | `/{id}-{firmen-slug}` | `/123-malerbetrieb-mueller` | `portal.companies.show` |
| Firmenprofil (Muster mit Stadt) | `/{stadt-slug}/{id}-{firmen-slug}` | `/berlin/123-malerbetrieb-mueller` | `portal.companies.show.city` |
| Änderung vorschlagen | `/firma/{slug}/aenderung-vorschlagen` | `/firma/malerbetrieb-mueller/aenderung-vorschlagen` | `companies.suggest-edit` |
| Übernahme-Nachweis | `/firma/{slug}/verifizierung` | `/firma/malerbetrieb-mueller/verifizierung` | `companies.claim-verification` |
| Stadtübersicht | `/staedte` | `/staedte` | `portal.cities.index` |
| Stadtseite | `/staedte/{slug}` | `/staedte/berlin` | `portal.cities.show` |
| Kategorienübersicht | `/kategorien` | `/kategorien` | `portal.categories.index` |
| Kategorie | `/kategorien/{slug}` | `/kategorien/elektroinstallation` | `portal.categories.show` |
| Ratgeber-Übersicht | `/ratgeber` | `/ratgeber` | `guide.index` |
| Ratgeber-Kategorie | `/ratgeber/kategorie/{slug}` | `/ratgeber/kategorie/heizung` | `guide.category` |
| Ratgeber-Artikel | `/ratgeber/{slug}` | `/ratgeber/waermepumpe-kosten` | `guide.show` |
| Ratgeber-Fassung | `/ratgeber/fassung/{version}` | — | `guide.preview` |
| Blog-Suche, -Tag, -Feed | `/ratgeber/suche`, `/ratgeber/tag/{slug}`, `/ratgeber/feed` | `/ratgeber/tag/sanierung` | `portal.blog.*` |
| Redaktion | `/ratgeber/redaktion` | — | `portal.blog.editorial` |
| Autor | `/autor/{slug}` | — | `portal.author.show` |
| Stellenanzeigen | `/jobs`, `/jobs/{slug}` | `/jobs/elektriker-m-w-d-berlin` | `portal.jobs.*` |
| Eintragen | `/eintragen` | `/eintragen` | `portal.companies.create` |
| Login | `/login` (zentrale Route aus `Auth::routes()`, universal) | `/login` | `login` |
| Registrierung | `/register` | `/register` | `register` |
| Passwort | `/password/reset`, `/password/reset/{token}` | — | `password.*` |
| Firmen-Dashboard | `/firmenprofil`, `/firmenprofil/*` | `/firmenprofil/statistiken` | `portal.owner.*` |
| Verwaltung | `/verwaltung`, `/verwaltung/*` | `/verwaltung/firmen` | `verwaltung.*` |
| Premium-Preise | `/premium` | — | `portal.premium.pricing` |
| Bewertung abgeben (Einladung) | `/bewerten/{companySlug}` | — | `portal.reviews.invite` |
| Bewertungs-Widget | `/widget/{companySlug}`, `/widget/{companySlug}.js` | — | `portal.reviews.widget*` (nur Portal-Domains) |
| Anfrage-Status (öffentlich, signiert) | `/anfrage/{request}/status` | — | `portal.requests.status` |
| Anfrage bestätigen / ablehnen | `/anfrage/{request}/bestaetigen/{token}`, `/anfrage/{request}/ablehnen/{token}` | — | `profile-requests.*` |
| Exklusiver Lead | `/anfrage/{company}/weg` | — | `portal.leads.route` |
| Funnel | `/funnel` | — | `funnel` |
| FAQ | `/faq` | — | `portal.faqs.index` |
| Impressum | `/impressum` | — | `portal.impressum` |
| Datenschutz | `/datenschutz` | — | `portal.datenschutz` |
| Sitemap | `/sitemap.xml`, `/sitemap-{name}.xml`, `/sitemap-ratgeber.xml` | `/sitemap-companies-1.xml` (Beispielname **unklar**) | `portal.sitemap*`, `guide.sitemap` |
| ads.txt | `/ads.txt` | — | `portal.ads-txt` |
| robots.txt | `/robots.txt` | — | `portal.robots` (Closure, `App\Services\RobotsTxtBuilder`) |
| llms.txt | `/llms.txt`, `/llms-full.txt` | — | `portal.llms*` |
| IndexNow-Schlüssel | `/{key}.txt` | — | `portal.indexnow-key` |
| Bot-Info | `/bot` | — | `portal.bot-info` |
| Vorschau | `/vorschau/{token}`, `/vorschau/beenden` | — | `preview.*` |
| Checkout / Abo | `/checkout/plan/{planSlug}`, `/checkout/subscription/success`, `/subscription/…` | — | `tenant.checkout.*`, `tenant.subscription.*` |

### Profil-Slug

- `companies.slug` wird beim Anlegen aus dem Firmennamen gebildet (`Str::slug`), bei Kollision mit Zähler-Suffix. Die Prüfung schließt soft-gelöschte Firmen ein. Das passiert im Places-Import, in der Selbsteintragung (Suffix ab `-2`) und im Wizard (Zähler ab 1) je eigens (drei Stellen).
- Die öffentliche Adresse setzt die **ID** davor: `{id}-{slug}`. Aufgelöst wird über die ID vor dem ersten Bindestrich (`Company::findByUrlSlug`). Der Slug-Teil dient nur der Lesbarkeit.
- Muster je Tenant über das Attribut `settings.company_url_pattern`: `id-slug` (Vorgabe) oder `city-id-slug`. Lokal ist `id-slug` bei den Tenants 29, 50, 51, 52 und 53 ausdrücklich gesetzt; `city-id-slug` setzt lokal kein Tenant. Ohne Stadt-Slug fällt `city-id-slug` auf `id-slug` zurück.
- Für Links: `portal_path` liefert den Pfad, `portal_url` die URL (`CompanyUrlService`).

### Weiterleitungen und Statuscodes

| Was | Code | Wo definiert |
|---|---|---|
| `www.` → ohne `www.` | 301 | `app/Http/Middleware/RedirectWwwToNonWww.php` (global vorangestellt in `bootstrap/app.php`) |
| Falsches Profil-Muster, falscher Slug oder falsche Stadt | 301 auf die kanonische Adresse | `CompanyController@show` / `@showWithCity` über `CompanyUrlService::canonicalRedirect()` |
| Alte Ratgeber-Adressen | 301 | `app/Guide/Http/Middleware/HandleGuideRedirects.php`, Tabelle `guide_redirects` |
| Gelöschte Profile | 410 | `app/Http/Middleware/GoneUrls.php`, Tabelle `gone_urls` |
| Domainwechsel | — | Stancl-Feature `CrossDomainRedirect` (aktiviert) |
| Altdomains und `www1.`-Namen | **unklar** | Nicht im Repo; vermutlich Webserver- oder Cloudflare-Konfiguration |

---

## d) Themes

| Theme | Ort | Beschreibung (`theme.json`) | Seitentypen |
|---|---|---|---|
| `default` | `resources/views/themes/default/` | „Default Portal" 1.0.0: kompaktes Listen-Layout mit Suchleiste und Kategorienavigation (DaisyUI) | Startseite, Firmenliste, Firmenprofil, Eintragen, Änderung vorschlagen, Übernahme-Nachweis, Städte, Kategorien, Blog (Übersicht, Kategorie, Tag, Suche, Artikel, Redaktion), Stellen, FAQ, Impressum, Datenschutz, Firmen-Dashboard, **vollständige Verwaltung** (`pages/verwaltung/*`). 115 Blade-Dateien |
| `starter` | `resources/views/themes/starter/` | „Starter Portal" 1.0.0: Kopie des Default-Themes für Anpassungen | wie `default` (112 Blade-Dateien) |
| `sun-v2` | `resources/views/themes/sun-v2/` | „sun v2" 2.0.0: Figtree, Markenfarbe als `--brand`, ohne DaisyUI | wie oben, zusätzlich **Ratgeber neu** (`guide/*`), eigene Auth-Seiten (`auth/*`), Checkout-Seiten (`checkout/*`), Firmen-Dashboard mit Anfragen, Plan und Abo. **Keine** Verwaltungsseiten: die kommen über die Fallback-Kette aus `default`. 131 Blade-Dateien, eigene JS-Module (`js/modules/`, u. a. `cookie-consent.js`, `lead-dialog.js`) |

**Wahl je Tenant:**
- Tenant-Attribut `theme.active` (`App\Themes\ThemeManager::TENANT_THEME_KEY`), Vorgabe `default`; gesetzt in der Middleware `App\Http\Middleware\ResolveTheme`.
- Ein gültiger Vorschau-Link erzwingt `sun-v2` (`App\Preview\PreviewContext`).
- View-Auflösung: aktives Theme → `default` → `resources/views` (`App\Themes\ThemeViewFinder`).
- Pflege: Admin `TenantResource`, Dashboard-Seite `ThemeSettings`, Verwaltung `ThemeSettingsForm`.

**Branchenpakete für `sun-v2`:** `config/themes/sun-v2.php` (Vorgabe Elektriker) plus `config/branches/<slug>.php` (20 Pakete). Die Zuordnung je Tenant regelt `config/themes/sun-v2-branches.php` (Attribut `sun_v2_branch`, sonst Domain, sonst Stichwort, sonst Vorgabe).

**Nutzung:** Lokal stehen alle 23 Tenants auf `default`. Laut Arbeitsverlauf stand die Produktion zuletzt (09.11.2026) ebenfalls bei allen 23 auf `default`; der heutige Stand der Produktion: **unklar**. `starter` nutzt lokal kein Tenant.

---

## e) Admin-Panels

### Filament-Panel `admin`

- **Pfad** `/admin`, Standard-Panel, **Guard** `web` (Vorgabe, nicht ausdrücklich gesetzt), Zugang nur für `users.is_admin` (`User::canAccessPanel`).
- **Zweck:** zentrale Verwaltung der Installation, Abrechnung, Werbung, Bot-Schutz, Anfragen-Inbox.
- **Resources** aus `app/Filament/Admin/Resources`: AdPlacementResource, AdUnitResource, AnnouncementResource, BlogPostCategoryResource, BlogPostResource, DiscountResource, EmailProviderResource, OauthLoginProviderResource, OneTimeProductResource, OrderResource, PaymentProviderResource, PlanResource, ProductResource, ReferralResource, RoadmapItemResource, RoleResource, SubscriptionResource, TenantResource, TenantTextResource, TransactionResource, TurnstileVerificationResource, UserResource, VerificationProviderResource.
- **Resources** aus `app/Filament/Central/Resources`: PreviewLinkResource, ProfileRequestResource (Anfragen-Inbox, `/admin/anfragen`).
- **Pages:** AdPlacementEditor, AdSettings, AdSlotDistribution, BotProtectionSettings, Dashboard, GeneralSettings, InvoiceSettings, LegalTexts, OpenGraphImageSettings, ReferralSettings, SuspectedBots, TenancySettings, TenantImportPage.
- **Widgets:** AdImpressionsWidget, AverageRevenuePerUserChart, AverageUserSubscriptionConversionChart, BotProtectionStatsWidget, ChurnChart, MetricsOverview, MonthlyRecurringRevenueChart, PremiumRevenueWidget, SuspectedAccountsTable, SuspectedListingsTable, TotalRevenueChart. `InteractsWithQuarantine` liegt im Widgets-Ordner, ist aber ein Trait (**unklar**, ob als Widget gedacht).

### Filament-Panel `dashboard`

- **Pfad** `/dashboard/{tenant}`, **Guard** `web` (Vorgabe), Tenancy über `->tenant(Tenant::class, 'domain')`, Middleware `EnsureTenantDashboardAccess`, `IdentifyTenant`.
- **Zweck:** SaaSykit-Arbeitsbereich je Portal (Workspace).
- **Resources:** CategoryResource, CityContentResource, CityResource, CompanyResource, CompanyVerificationResource, FeaturedPlacementResource, InvitationResource, OrderResource, ReferralResource, ReferralRewardResource, ReviewResource, RoleResource, SubscriptionResource, TeamResource, TransactionResource.
- **Pages:** CityContentTemplates, ConfirmTwoFactorAuth, CreateWorkspace, EnableTwoFactorAuth, LegalPages, RecoveryCodes, SeoTemplates, TenantSettings, ThemeSettings, TwoFactorAuth, Users; ausdrücklich registriert: Dashboard, CreateWorkspace.
- **Widgets:** ReferralLinkWidget, ReferralStatsWidget, ausdrücklich AccountWidget.

### Filament-Panel `content`

- **Pfad** `/content` (`CONTENT_PANEL_PATH`), **Guard** `web` (`config/content.php`), Zugang über Ratgeber-Rollen (`guide_role`).
- **Zweck:** Ratgebersystem steuern.
- **Resources:** CategoryResource, TopicResource, ReviewRunResource, PromptTemplateResource (aus `app/Guide/Filament`); PromptTemplateResource (aus `app/Filament/Content/Resources`). Zwei Klassen mit demselben Namen in verschiedenen Namespaces.
- **Pages:** ImportWizard, ConfirmOutlines, LegacyOverlaps, DailyRunMonitor (Startseite), RunHistory, DailyRunSettings, ArticleVersions, Costs, TenantGuideSettings (aus `app/Guide/Filament`); ContentPage, Performance, Settings (aus `app/Filament/Content/Pages`).
- **Widgets:** ClicksByRegionChart, CostVsRevenueChart, PerformanceChartWidget.

### Verwaltung je Portal (kein Filament)

- **Pfad** `/verwaltung` auf der Portal-Domain, Guard `web`, Middleware `auth` und `EnsureTenantDashboardAccess`.
- **Umsetzung:** Livewire-Komponenten in `app/Livewire/Verwaltung/` (u. a. CompanyTable/Form, CityTable/Form, CategoryTable/Form, PostTable/Form, ReviewTable, ClaimTable, EditSuggestionsTable, UserTable, RoleTable/Form, TeamTable/Form, InvitationTable/Form, JobTable, OrderTable, SubscriptionList/Detail, TransactionTable, FaqManager, BlogCategoryManager, BlogTagManager, GeneralSettingsForm, LegalSettingsForm, ThemeSettingsForm, StatsOverview, ReferralDashboard).
- **Umfang:** 57 Routen.

---

## f) Artisan-Befehle und Zeitplan

### Eigene Artisan-Befehle (115)

Ermittelt aus allen Klassen unter `app/` mit `$signature`.

| Befehl | Optionen/Argumente | Zweck (aus `$description`) | Datei |
|---|---|---|---|
| `ads:adsense-konto` | {--report} {--ab=} {--bis=} {--konto=*} {--json} | Liest Konten, Site-Status und den Report je Anzeigenblock aus der AdSense Management API (lesend) | `app/Console/Commands/AdsAdSenseAccountCommand.php` |
| `ads:aggregate-impressions` | — | Verdichtet die gemeldeten Werbeplatz-Impressionen in ad_impression_daily | `app/Console/Commands/AdsAggregateImpressionsCommand.php` |
| `ads:anker-bericht` | {--stumm} {--theme=} | Zeigt je Portal, welche aktiven Ad-Slots im aktiven Theme keinen Anker haben | `app/Console/Commands/AdsAnchorReportCommand.php` |
| `ads:export` | {tenant} {--output=} | Exportiert Ad-Slots eines Tenants als JSON-Datei | `app/Console/Commands/AdsExportCommand.php` |
| `ads:golive:check` | {--tenant=} {--ohne-alt} | Prueft die Go-Live-Vorbedingungen der Werbeplaetze je Portal (Exit 1 bei FAIL) | `app/Console/Commands/AdsGoLiveCheck.php` |
| `ads:import` | {file} {tenant?} {--all-tenants} {--mode=} {--conflict=} {--force} | Importiert Ad-Slots aus einer JSON-Datei in einen oder mehrere Tenants | `app/Console/Commands/AdsImportCommand.php` |
| `ads:impressionen-abnahme` | {--tage=} {--ab=} {--tenant=} {--adsense=} | Zeigt die Abnahmezahlen des Impression-Widgets je Anker, Geraet und Portal | `app/Console/Commands/AdsImpressionAbnahmeCommand.php` |
| `ads:legacy-takeover` | {--dry-run} {--tenants=*} {--keep-disabled} {--force} | Bildet die alten Ad-Slots (Tenant-DB) auf ad_units/ad_placements ab und zieht Publisher-ID, Auto Ads und ads.txt nach | `app/Console/Commands/AdsLegacyTakeoverCommand.php` |
| `ads:resolve` | {tenant} {slot} {device} {--no-consent} {--editor} {--fresh} | Loest einen Werbeplatz fuer ein Portal auf und zeigt das gerenderte Fragment | `app/Console/Commands/AdsResolve.php` |
| `antispam:backup` | {--tenant=*} {--date=} | Sichert die zentrale users und die companies jedes Portals als NDJSON vor dem ersten antispam:scan | `app/Console/Commands/AntispamBackup.php` |
| `antispam:bot-traffic` | {--tenant=*} {--days=} {--top=} {--min=} | Zeigt den maschinellen Anteil der Seitenaufrufe je Portal und die noch unbekannten User-Agents und Netze | `app/Console/Commands/AntispamBotTraffic.php` |
| `antispam:dedupe-companies` | {--tenant=*} {--apply} | Findet mehrfach eingetragene Betriebe desselben Nutzers (Name + PLZ) und soft-löscht die jüngeren | `app/Console/Commands/AntispamDedupeCompanies.php` |
| `antispam:expire-quarantine` | {--tenant=*} {--dry-run} {--days=} | Soft-löscht Datensätze, die länger als die Frist in Quarantäne stehen und nicht freigegeben wurden | `app/Console/Commands/AntispamExpireQuarantine.php` |
| `antispam:refresh-domains` | {--dry-run} {--limit=} | Holt die Wegwerf-E-Mail-Sperrliste und schreibt resources/antispam/disposable-domains.txt neu | `app/Console/Commands/AntispamRefreshDomains.php` |
| `antispam:scan` | {--tenant=*} {--dry-run} {--threshold=} {--details} | Bewertet Konten und Firmeneinträge gegen die Bot-Erkennungsregeln und markiert Treffer in Quarantäne | `app/Console/Commands/AntispamScan.php` |
| `app:aggregate-tracking-stats` | {--date=} {--from=} {--to=} {--tenant=} {--cleanup} {--retention-days=} | Aggregate tracking_events into tracking_daily_stats per tenant | `app/Console/Commands/AggregateTrackingStats.php` |
| `app:cleanup-local-subscription-statuses` | — | Update local subscription statuses to inactive if they are expired | `app/Console/Commands/Subscriptions/CleanupLocalSubscriptionStatuses.php` |
| `app:create-admin-user` | {--email=} {--password=} | Creates an admin user to be used for logging into the app. | `app/Console/Commands/CreateAdminUser.php` |
| `app:encrypt-configs` | — | Encrypt the app configs stored in the database. | `app/Console/Commands/Configs/EncryptConfigs.php` |
| `app:expire-jobs` | {--tenant=} {--dry-run} | Deaktiviert abgelaufene Stellenanzeigen und benachrichtigt die Firmeninhaber per E-Mail | `app/Console/Commands/ExpireJobs.php` |
| `app:export-configs` | — | Export the app configs from database to cache. | `app/Console/Commands/Configs/ExportConfigs.php` |
| `app:fix-user-admin-roles` | {--tenant=} {--dry-run} | Findet Portal-User mit fälschlich zugewiesener Admin-Rolle und korrigiert sie auf company_owner | `app/Console/Commands/FixUserAdminRoles.php` |
| `app:generate-city-content` | {--tenant=} {--city=} {--overwrite} {--dry-run} {--provider=} {--batch-size=} {--skip-existing} | Generate city intro texts using AI (Claude/OpenAI) | `app/Console/Commands/GenerateCityContent.php` |
| `app:generate-sitemap` | — | Generate a sitemap.xml file and add it to robots.txt | `app/Console/Commands/GenerateSitemap.php` |
| `app:local-subscription-expiring-soon-reminder` | — | Send a reminder to local subscriptions that are expiring soon. | `app/Console/Commands/Subscriptions/LocalSubscriptionExpiringSoonReminder.php` |
| `app:metrics-beat` | — | Calculate and store metrics for the app | `app/Console/Commands/MetricsBeat.php` |
| `app:sync-seat-based-subscription-quantities` | — | Sync seat based subscription quantities with provider to make sure that they are correct & up to date. | `app/Console/Commands/SyncSeatBasedSubscriptionQuantities.php` |
| `cities:placeholder:cleanup` | {--write} {--tenant=*} | Entfernt Importreste wie den Ort "None" und loest die Firmen davon | `app/Console/Commands/CityPlaceholderCleanupCommand.php` |
| `cities:state:repair` | {--write} {--tenant=*} {--details} | Korrigiert Orte mit fremden Regionen (US/FR/IT) als Bundesland anhand der PLZ | `app/Console/Commands/CityStateRepairCommand.php` |
| `companies:foreign:cleanup` | {--write} {--tenant=*} {--details} | Findet und deaktiviert ausländische Betriebe (US/CH/FR/AT …) in deutschen Portalen | `app/Console/Commands/ForeignCompanyCleanupCommand.php` |
| `companies:hard-delete-due` | {--dry-run} {--limit=} | Löscht soft-deletete Profile endgültig, deren Rückholfrist abgelaufen ist (im Tenant-Kontext) | `app/Console/Commands/CompanyHardDeleteDue.php` |
| `company:delete` | {tenant} {company} {--request=} {--reason=} {--sitemap=} {--notify} {--dry-run} | Löscht ein Firmenprofil vollständig über die Löschpipeline (Profil, Bilder, Bewertungen, Leads, 410, Sitemap, IndexNow, Caches) | `app/Console/Commands/CompanyDelete.php` |
| `content:golive:backup` | {--tenant=} {--date=} | Sichert posts, Weiterleitungen und die Ratgeber-Tabellen jedes Portals als NDJSON vor dem ersten Lauf | `app/Console/Commands/ContentGoLiveBackup.php` |
| `content:gsc:property` | {--tenant=} {--set=} {--fill} {--force} {--check} {--dry-run} | Pflegt tenant_content_settings.gsc_property je Portal und zeigt den Zugriffsstand | `app/Console/Commands/ContentGscProperty.php` |
| `content:metrics:collect` | {--tenant=} {--sync} | Sammelt Search-Console- und AdSense-Werte je veroeffentlichtem Ratgeber | `app/Console/Commands/ContentMetricsCollect.php` |
| `content:metrics:preflight` | {--tenant=} {--offline} | Prueft vor der Metrik-Abnahme, ob Dienstkonto, Property-Freigabe und AdSense-Zugang wirklich tragen | `app/Console/Commands/ContentMetricsPreflight.php` |
| `content:rollout` | {--activate=*} {--deactivate=*} {--activate-all} {--deactivate-all} {--threshold=} | Wirkt nicht mehr – verwende guide:rollout | `app/Console/Commands/ContentRollout.php` |
| `csp:berichte` | {--hours=} {--portal=} {--directive=} {--details} {--limit=} | Zeigt gesammelte CSP-Verstoesse je Portal und Direktive (#51) | `app/Console/Commands/CspReports.php` |
| `csp:prune` | {--days=} {--chunk=} {--dry-run} | Loescht CSP-Berichte, deren letzter Treffer aelter als die Aufbewahrungsfrist ist (#51) | `app/Console/Commands/CspPrune.php` |
| `guide:daily` | {--tenant=} {--date=} {--stage=} {--sync} {--now} {--mail-to=*} {--no-mail} {--json} | Startet den Tageslauf des Ratgebersystems, den Watchdog oder den Tagesbericht | `app/Console/Commands/Guide/GuideDaily.php` |
| `guide:golive:check` | — | Prueft die Go-Live-Vorbedingungen des Ratgebersystems (Exit 1 bei FAIL) | `app/Console/Commands/Guide/GuideGoLiveCheck.php` |
| `guide:imports:prune` | — | Loescht hochgeladene Themenlisten des Ratgeber-Imports, die aelter als 7 Tage sind | `app/Console/Commands/Guide/GuideImportsPrune.php` |
| `guide:legacy:backup` | {--tenant=} {--central} {--restore=} {--tables=} | Sichert die Tabellen der alten Content-Pipeline als NDJSON (oder spielt sie zurueck) | `app/Console/Commands/Guide/GuideLegacyBackup.php` |
| `guide:legacy:categorize` | {--tenant=*} {--smart} | Ordnet die Bestandsartikel des Ratgebers einer Kategorie zu | `app/Console/Commands/Guide/GuideLegacyCategorize.php` |
| `guide:legacy:overlaps` | {--tenant=*} {--threshold=} {--reopen-dismissed=*} | Listet Ratgeber-Themen, die einen Bestandsartikel abdecken, und meldet sie im Dashboard | `app/Console/Commands/Guide/GuideLegacyOverlaps.php` |
| `guide:llm:ping` | {--question=} {--tenant=} {--max-searches=} {--allowed-domain=*} {--blocked-domain=*} {--driver=} | Fuehrt einen research()-Aufruf des Ratgebersystems aus und zeigt Daten, Quellen und Kosten | `app/Console/Commands/Guide/GuideLlmPing.php` |
| `guide:research` | {topic} {--tenant=} {--deep} {--replace} | Fuehrt die Aktualitaetsprobe oder die Tiefenrecherche eines Ratgeber-Themas aus und zeigt Fakten und Quellen | `app/Console/Commands/Guide/GuideResearch.php` |
| `guide:rollout` | {--activate=*} {--deactivate=*} {--threshold=} {--ymyl} {--activate-all} {--deactivate-all} {--force} | Zeigt und setzt den Rollout-Schalter des Ratgebersystems je Portal | `app/Console/Commands/Guide/GuideRollout.php` |
| `guide:run` | {topic?} {--tenant=} {--topic=*} {--force} {--json} | Startet den Lauf einzelner Ratgeber-Themen ausserhalb des Tageslaufs | `app/Console/Commands/Guide/GuideRun.php` |
| `guide:topics:assign` | {list} {--tenant=*} | Weist eine Themenliste des Ratgebersystems Portalen zu und legt die Themen an | `app/Console/Commands/Guide/GuideTopicsAssign.php` |
| `guide:topics:import` | {file} {--list=} {--branch=} | Importiert eine Themenliste des Ratgebersystems aus CSV, XLSX oder Text | `app/Console/Commands/Guide/GuideTopicsImport.php` |
| `guide:user:create` | {email?} {--name=} {--role=} {--password=} | Legt ein Konto fuer das Ratgeber-Dashboard an oder setzt dessen Rolle (owner/editor) | `app/Console/Commands/Guide/GuideUserCreate.php` |
| `guide:versions:prune` | {--tenant=*} {--keep=} {--dry-run} | Loescht alte Fassungen der Ratgeber-Artikel ueber der Hoechstzahl je Artikel | `app/Console/Commands/Guide/GuideVersionsPrune.php` |
| `import:cleanup` | {--hours=} | Bereinigt verwaiste temporäre Import-Datenbanken (temp_import_*) | `app/Console/Commands/CleanupTempImportDatabases.php` |
| `import:sanitaer` | {--step=} {--fresh} {--force} {--chunk=} {--skip-photos} | Importiert Daten aus der sanitaer-Quelldatenbank in den aktuellen Tenant | `app/Console/Commands/ImportSanitaerDataCommand.php` |
| `leads:funnel:refresh` | {--tenant=*} {--token=} | Leert den Funnel-Cache der Portale und laedt die Funnels neu aus dem Leadsystem | `app/Console/Commands/RefreshLeadFunnel.php` |
| `leads:inquiries:purge-contacts` | {--months=} {--dry-run} | Loescht Kontaktdaten der Webhook-Anfragen nach Ablauf der Aufbewahrung (im Tenant-Kontext) | `app/Console/Commands/PurgeOldCompanyInquiries.php` |
| `leads:inquiries:replay` | {file} {--tenant=} {--apply} | Speichert eine Anfrage aus einer Webhook-Nutzlast des Leadsystems nachtraeglich am Betrieb | `app/Console/Commands/ReplayCompanyInquiry.php` |
| `leads:purge-contacts` | {--months=} {--dry-run} | Loescht Kontaktdaten exklusiver Anfragen nach Ablauf der Aufbewahrung (im Tenant-Kontext) | `app/Console/Commands/Premium/PurgeOldCompanyLeads.php` |
| `moderation:scan-existing-reviews` | {--dry-run} {--apply} {--tenants=*} | Prueft vorhandene Bewertungen mit der Keyword-Heuristik und setzt Verdachtsfaelle auf needs_review | `app/Console/Commands/Moderation/ScanExistingReviews.php` |
| `places:keys:audit` | {--json} {--markdown} | Prueft, ob die im Git-Verlauf offengelegten Places-Schluessel geloescht sind | `app/Console/Commands/PlacesKeysAudit.php` |
| `portal:find-hardcoded-texts` | {--path=*} | Findet feste, nicht uebersetzte Texte in den Portal-Views | `app/Console/Commands/FindHardcodedPortalTexts.php` |
| `premium:pricing:seed` | {--tenant=*} {--dry-run} {--live} | Setzt die Premium-Preise je Portal und legt die Stripe-Preise an | `app/Console/Commands/Premium/SeedPremiumPricing.php` |
| `premium:process-expirations` | {--dry-run} | Setzt Betriebe mit abgelaufenem Plan bzw. abgelaufener Grace Period auf Free | `app/Console/Commands/Premium/ProcessPlanExpirations.php` |
| `premium:purge-verification-documents` | {--days=} {--dry-run} | Loescht Verifizierungsnachweise nach Ablauf der Aufbewahrungsfrist (im Tenant-Kontext) | `app/Console/Commands/Premium/PurgeVerificationDocuments.php` |
| `premium:send-monthly-reports` | {--month=} {--dry-run} | Verschickt den Monatsreport an Pro/Premium-Betriebe (im Tenant-Kontext) | `app/Console/Commands/Premium/SendMonthlyReports.php` |
| `profiles:apply-descriptions` | {--tenant=} {--ids=} {--limit=} {--force} {--dry-run} | Uebernimmt neu geschriebene Beschreibungen in die Firmenprofile | `app/Console/Commands/ProfileDescriptions/ApplyProfileDescriptions.php` |
| `profiles:restore-descriptions` | {--tenant=} {--ids=} {--all} {--dry-run} | Stellt die Originalbeschreibungen der Firmenprofile wieder her | `app/Console/Commands/ProfileDescriptions/RestoreProfileDescriptions.php` |
| `profiles:rewrite-descriptions` | {--tenant=} {--batch-size=} {--limit=} {--ids=} {--model=} {--retry-failed} {--include-owned} {--dry-run} {--apply} {--sleep=} | Schreibt Firmenprofil-Beschreibungen eines Portals ueber die Claude-CLI neu | `app/Console/Commands/ProfileDescriptions/RewriteProfileDescriptions.php` |
| `requests:anonymize-closed` | {--dry-run} {--limit=} | Entfernt den Personenbezug geschlossener Anfragen nach Ablauf der Aufbewahrungsfrist | `app/Console/Commands/RequestsAnonymizeClosed.php` |
| `requests:daily-digest` | {--date=} {--show} | Tagesdigest der Anfragen-Inbox an die Administratoren (#9) | `app/Console/Commands/RequestsDailyDigest.php` |
| `requests:expire` | {--dry-run} | Setzt Anfragen ohne Fortschritt auf abgelaufen (Magic-Link verfallen) | `app/Console/Commands/RequestsExpire.php` |
| `requests:fetch-mail` | {--limit=} | Liest das zentrale Anfragen-Postfach und legt je Mail eine Anfrage an | `app/Console/Commands/RequestsFetchMail.php` |
| `requests:import-altbestand` | {--tenant=*} {--trockenlauf} {--limit=} | Übernimmt offene Änderungswünsche und Übernahmeanträge aus den Tenant-Tabellen in die Anfragen-Inbox | `app/Console/Commands/RequestsImportAltbestand.php` |
| `requests:import-mailbox` | {--folder=} {--since=} {--limit=} {--verify} {--no-classify} {--dry-run} | Importiert den bestehenden Rueckstand offener Anfrage-Mails aus dem Sammelpostfach in das Panel | `app/Console/Commands/RequestsImportMailbox.php` |
| `requests:pilot-report` | {--since=} {--until=} {--tenant=*} {--json} | Wertet den Anfragen-Pilot aus: Anzahl, Verifikationsquote, Automatikquote, KI-Fehlzuordnungen, Bearbeitungszeit | `app/Console/Commands/RequestsPilotReport.php` |
| `requests:purge-raw-mail` | — | Loescht Rohmails und Anhaenge, deren Aufbewahrungsfrist abgelaufen ist | `app/Console/Commands/RequestsPurgeRawMail.php` |
| `requests:run-grace-deletions` | {--dry-run} | Führt verifizierte Löschungen nach Ablauf der Karenzfrist aus (#9) | `app/Console/Commands/RequestsRunGraceDeletions.php` |
| `reviews:approve-all` | {--tenant=} {--dry-run} | Genehmigt ausstehende Bewertungen (pending) ohne Heuristik-Treffer; Treffer gehen in die Pruefung | `app/Console/Commands/ApproveAllReviews.php` |
| `seo:clean-ai-footprints` | {--dry-run} {--apply} {--tenants=*} | Entfernt KI-Footprints (SEO-Keywords, Prompt-Kommentare) aus Firmenbeschreibungen | `app/Console/Commands/Seo/CleanAiFootprints.php` |
| `seo:restore-ai-footprints` | {--apply} {--tenants=*} {--company=*} {--since=} {--force} | Stellt mit seo:clean-ai-footprints bereinigte Firmenbeschreibungen aus der Sicherung wieder her | `app/Console/Commands/Seo/RestoreAiFootprints.php` |
| `stats:aggregate-daily` | {--date=} {--no-cleanup} | Aggregiert die Betriebsstatistik des Vortags je Betrieb und loescht alte Rohevents (im Tenant-Kontext) | `app/Console/Commands/Premium/AggregateDailyStats.php` |
| `sun:branches:status` | {--bereit} | Zeigt je Portal Theme, Branchenpaket und ob die Texte des Pakets vollstaendig sind | `app/Console/Commands/BranchStatusCommand.php` |
| `sun:db:pull` | {--central-only} {--tenant=*} {--tables=} {--only-tables=} {--skip-data=} {--parallel=} {--no-migrate} {--no-anonymize} {--no-local-backup} {--force} {--storage} {--storage-only} {--storage-path=} {--max-size=} {--dry-run} | Spiegelt die Live-Datenbanken (zentral + alle Portale) lesend auf den lokalen Rechner, anonymisiert | `app/Console/Commands/DbPullCommand.php` |
| `tenant:create` | {name} {--domain=} {--owner=} {--uuid=} {--dry-run} {--force} | Erstellt einen neuen Tenant mit Datenbank, Storage und optionaler Domain | `app/Console/Commands/CreateTenantCommand.php` |
| `tenant:import-watch` | {tenant} {--poll=} {--timeout=} | Verfolgt den Fortschritt eines laufenden Queue-basierten Tenant-Imports live | `app/Console/Commands/WatchTenantImportCommand.php` |
| `tenants:address:backfill` | {--force} | Uebertraegt settings.contact_address der Bestandstenants in den Adressdatensatz | `app/Console/Commands/TenantAddressBackfillCommand.php` |
| `tenants:address:seed` | {--write} {--tenant=*} | Setzt die Betreiberanschrift bei Tenants ohne eigene Anschrift | `app/Console/Commands/TenantAddressSeedCommand.php` |
| `tenants:categories:generate` | {--tenant=} {--dry-run} {--force} {--count=} | Erzeugt per KI Kategorien fuer Tenants ohne Kategorien | `app/Console/Commands/TenantsCategoriesGenerate.php` |
| `tenants:clear-db-credentials` | {--dry-run} {--tenant=} | Entfernt gespeicherte DB-User-Credentials aus Tenant-Records (für Shared-Hosting) | `app/Console/Commands/ClearTenantDatabaseCredentials.php` |
| `tenants:companies:zipcode-backfill` | {--tenant=} {--execute} {--limit=} {--max-cost=} {--rate=} | Zieht die fehlende PLZ importierter Betriebe über Place Details nach | `app/Console/Commands/CompanyZipcodeBackfillCommand.php` |
| `tenants:contact:seed` | {--write} {--tenant=*} | Setzt Kontakt-E-Mail, Telefon und verantwortliche Person bei Tenants ohne eigene Angaben | `app/Console/Commands/TenantContactSeedCommand.php` |
| `tenants:create-db-users` | {--dry-run} {--tenant=} {--sync} {--force} | Erstellt dedizierte MySQL-User für Tenants (DB-User-Isolation) | `app/Console/Commands/CreateTenantDatabaseUsers.php` |
| `tenants:datenschutz:consent-mode-backfill` | {--write} | Ergaenzt bei Bestandstenants den Consent-Mode-Absatz im Analyse-Abschnitt der Datenschutzerklaerung (#5) | `app/Console/Commands/TenantDatenschutzConsentModeBackfillCommand.php` |
| `tenants:datenschutz:cookie-names-backfill` | {--write} | Korrigiert bei Bestandstenants die Cookie-Namen in der Datenschutz-Tabelle (#30) | `app/Console/Commands/TenantDatenschutzCookieNamesBackfillCommand.php` |
| `tenants:datenschutz:exclusive-leads-backfill` | {--write} | Ergaenzt bei Bestandstenants den Datenschutz-Abschnitt zu Direktanfragen an Premium-Betriebe (#22) | `app/Console/Commands/TenantDatenschutzExclusiveLeadsBackfillCommand.php` |
| `tenants:datenschutz:inquiries-backfill` | {--dry-run} | Ergaenzt bei Bestandstenants den Datenschutz-Abschnitt zu Anfragen ueber den Anfrage-Dialog (#35) | `app/Console/Commands/TenantDatenschutzInquiriesBackfillCommand.php` |
| `tenants:datenschutz:turnstile-backfill` | {--write} | Ergaenzt bei Bestandstenants den Datenschutz-Abschnitt zu Cloudflare Turnstile (#11) | `app/Console/Commands/TenantDatenschutzTurnstileBackfillCommand.php` |
| `tenants:generate-descriptions` | {--limit=} {--offset=} {--dry-run} {--force} | Generiert Firmenbeschreibungen via Claude Code CLI (mit KI-Footprint-Guard) für Firmen ohne Website und ohne Beschreibung | `app/Console/Commands/GenerateCompanyDescriptions.php` |
| `tenants:generate-sitemap` | {--tenant=} | Generate sitemap index with split sitemaps (max 45k URLs each) for each tenant portal | `app/Console/Commands/GenerateTenantSitemap.php` |
| `tenants:import-google` | {--tenant=} {--query=*} {--city=} {--state=} {--country=} {--limit=} {--skip-photos} {--skip-reviews} {--max-photos=} {--recheck} {--dry-run} | Importiert Firmen aus der Google Places API in den aktuellen Tenant | `app/Console/Commands/GetCompanies.php` |
| `tenants:impressum:backfill` | {--dry-run} | Ergaenzt bei Bestandstenants den Abschnitt "Redaktionell verantwortlich" (§ 18 Abs. 2 MStV) und den KI-Hinweis im Impressum | `app/Console/Commands/TenantImpressumBackfillCommand.php` |
| `tenants:legal:depersonalize` | {--dry-run} | Ersetzt den festen Betreiber-Adressblock in Impressum und Datenschutz durch Platzhalter | `app/Console/Commands/TenantLegalDepersonalizeCommand.php` |
| `tenants:legal:restore-placeholders` | {--dry-run} | Schreibt prozentkodierte Platzhalter (%5BNAME%5D) in den Rechtstexten zurueck auf [NAME] | `app/Console/Commands/TenantLegalRestorePlaceholdersCommand.php` |
| `tenants:legal:seed` | {--write} {--tenant=*} | Setzt den Standardtext fuer Impressum und Datenschutz bei Tenants ohne Text — nur wenn Betreiberangaben vollstaendig sind | `app/Console/Commands/TenantLegalSeedCommand.php` |
| `tenants:move-lead-funnel-token` | {--tenant=} {--token=} {--apply} {--force} | Haengt den bisherigen LEADS_ELEKTRIKER_FUNNEL_TOKEN einmalig an den Elektriker-Tenant (#24) | `app/Console/Commands/MoveLeadFunnelTokenToTenant.php` |
| `tenants:seed-terms` | {--dry-run} {--apply} {--force} {--tenant=*} | Setzt die Branchenbegriffe aller Tenants aus database/data/tenant_terms.php | `app/Console/Commands/SeedTenantTerms.php` |
| `tenants:storage-link` | {--dry-run} {--tenant=} {--relative} | Erstellt Storage-Symlinks für Tenant public-Verzeichnisse | `app/Console/Commands/LinkTenantStorage.php` |
| `turnstile:acceptance` | {--portal=} {--siteverify} {--force} {--json} | Maschinenanteil der Bot-Schutz-Abnahme eines Portals (#20) | `app/Console/Commands/TurnstileAcceptance.php` |
| `turnstile:keys:check` | {--siteverify} {--json} | Prueft Schluessel und Hostnames der Turnstile-Widget-Gruppen (#14) | `app/Console/Commands/TurnstileKeysCheck.php` |
| `turnstile:monitor` | {--no-mail} | Prueft je Portal die letzte Stunde des Verifikations-Logs und alarmiert (#12) | `app/Console/Commands/TurnstileMonitor.php` |
| `turnstile:prune` | {--days=} {--chunk=} {--dry-run} | Loescht Turnstile-Log-Zeilen aelter als die Aufbewahrungsfrist (#12) | `app/Console/Commands/TurnstilePrune.php` |
| `turnstile:report` | {--date=} {--no-mail} {--json} | Tagesbericht je Portal: Registrierungen, Eintraege, blockiert, Quarantaene (#12) | `app/Console/Commands/TurnstileReport.php` |
| `turnstile:rollout` | {--wave=} {--activate=*} {--deactivate=*} {--activate-all} {--deactivate-all} {--mode=} {--force} | Zeigt und setzt den Rollout-Schalter des Bot-Schutzes je Portal (#13) | `app/Console/Commands/TurnstileRollout.php` |
| `turnstile:verify` | {token} {--action=} {--tenant=} | Prueft ein Turnstile-Token gegen Siteverify und zeigt das Ergebnis der TurnstileRule | `app/Console/Commands/TurnstileVerify.php` |

### Zeitplan (`routes/console.php`, 34 Einträge)

Uhrzeiten in Serverzeit. Die drei `guide:daily`-Stufen laufen in `$guideTimezone` (aus `config/guide.php`).

| Aufgabe | Rhythmus | Zusätze |
|---|---|---|
| `tenants:generate-sitemap` | jede ungerade Stunde | — |
| `app:metrics-beat` | täglich 00:01 | — |
| `app:local-subscription-expiring-soon-reminder` | täglich 00:01 | — |
| `app:cleanup-local-subscription-statuses` | stündlich | — |
| `app:sync-seat-based-subscription-quantities` | stündlich | — |
| `app:aggregate-tracking-stats` | täglich 00:30 | — |
| `app:aggregate-tracking-stats --cleanup` | montags 03:00 | — |
| `tenants:run stats:aggregate-daily` | täglich 00:45 | withoutOverlapping, onOneServer |
| `app:expire-jobs` | täglich 01:00 | — |
| `tenants:run premium:process-expirations` | täglich 01:15 | withoutOverlapping, onOneServer |
| `tenants:run premium:purge-verification-documents` | täglich 01:30 | withoutOverlapping, onOneServer |
| `tenants:run leads:purge-contacts` | täglich 01:30 | withoutOverlapping, onOneServer |
| `tenants:run leads:inquiries:purge-contacts` | täglich 01:45 | withoutOverlapping, onOneServer |
| `guide:versions:prune` | täglich 01:50 | withoutOverlapping, onOneServer |
| `import:cleanup` | täglich 02:00 | — |
| `guide:daily --stage=dispatch` | täglich `guide.run_window_start` (Vorgabe 02:00) | withoutOverlapping, onOneServer |
| `guide:imports:prune` | täglich 02:15 | onOneServer |
| `tenants:run companies:hard-delete-due` | täglich 02:30 | withoutOverlapping, onOneServer |
| `antispam:expire-quarantine` | täglich 03:20 | withoutOverlapping, onOneServer |
| `turnstile:prune` | täglich 03:40 | withoutOverlapping, onOneServer |
| `csp:prune` | täglich 03:50 | withoutOverlapping, onOneServer |
| `requests:purge-raw-mail` | täglich 03:55 | withoutOverlapping, onOneServer |
| `requests:anonymize-closed` | täglich 04:00 | withoutOverlapping, onOneServer |
| `content:metrics:collect` | täglich 06:30 | withoutOverlapping |
| `tenants:run premium:send-monthly-reports` | monatlich am 1., 07:00 | withoutOverlapping, onOneServer |
| `turnstile:report` | täglich 07:10 | withoutOverlapping, onOneServer |
| `requests:daily-digest` | täglich 08:00 | withoutOverlapping, onOneServer |
| `guide:daily --stage=report` | täglich `guide.orchestrator.report_at` (Vorgabe 20:00) | withoutOverlapping, onOneServer |
| `guide:daily --stage=watchdog` | alle `guide.orchestrator.watchdog.every_minutes` Minuten (Vorgabe 10, mindestens 5) | withoutOverlapping, onOneServer |
| `requests:fetch-mail` | alle 5 Minuten | withoutOverlapping, onOneServer |
| `turnstile:monitor` | stündlich, Minute 5 | withoutOverlapping, onOneServer |
| Job `App\Ads\Jobs\AggregateAdImpressions` | stündlich, Minute 7 | onOneServer |
| `requests:expire` | stündlich, Minute 20 | withoutOverlapping, onOneServer |
| `requests:run-grace-deletions` | stündlich, Minute 40 | withoutOverlapping, onOneServer |

### Queue-Jobs, Listener und Mails (71 Klassen mit `ShouldQueue`)

Ohne eigene Angabe läuft eine Klasse auf `default`. Die Guide-Queues stammen aus `config/guide.php → queues`, `content-metrics` aus `config/content.php`.

| Art | Klasse | Queue |
|---|---|---|
| Job | `app/Ads/Jobs/AggregateAdImpressions.php` | `default` (keine eigene Angabe) |
| Job | `app/Ads/Jobs/FlushAdCache.php` | `default` (keine eigene Angabe) |
| Job | `app/Content/Jobs/CollectArticleMetricsJob.php` | `content-metrics` (aus config content.pipeline.queues.metrics) |
| Job | `app/Guide/Jobs/DeepResearchJob.php` | `guide-research` (aus config guide.queues.research) |
| Job | `app/Guide/Jobs/DispatchDueTopicsJob.php` | `guide-dispatch` (aus config guide.queues.dispatch) |
| Job | `app/Guide/Jobs/FixSectionsJob.php` | `guide-write` (aus config guide.queues.write) |
| Job | `app/Guide/Jobs/FreshnessProbeJob.php` | `guide-research` (aus config guide.queues.research) |
| Job | `app/Guide/Jobs/GenerateTopicImageJob.php` | `guide-assets` (aus config guide.queues.assets) |
| Job | `app/Guide/Jobs/ProposeOutlineJob.php` | `guide-write` (aus config guide.queues.write) |
| Job | `app/Guide/Jobs/PublishArticleJob.php` | `guide-publish` (aus config guide.queues.publish) |
| Job | `app/Guide/Jobs/QualityCheckJob.php` | `guide-write` (aus config guide.queues.write) |
| Job | `app/Guide/Jobs/UpdateSectionsJob.php` | `guide-write` (aus config guide.queues.write) |
| Job | `app/Guide/Jobs/WriteArticleJob.php` | `guide-write` (aus config guide.queues.write) |
| Job | `app/Jobs/BulkAdSlotImportJob.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/GenerateTenantSitemapJob.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/Premium/RecordCompanyEvents.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/Premium/SendMonthlyReportBatch.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/ProcessTenantImportJob.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/ProcessTenantPreviewJob.php` | `default` (keine eigene Angabe) |
| Job | `app/Jobs/StoreCompanyInquiry.php` | `default` (keine eigene Angabe) |
| Job | `app/ProfileRequests/Jobs/ClassifyRequest.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Company/SendCompanyActivatedMail.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/GenerateSitemap.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Order/ProcessReferralOnOrder.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Order/SendOrderNotification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Premium/SyncCompanyPlanFromSubscription.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/ProcessReferralOnSubscription.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/ProcessReferralOnSubscriptionRenewal.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/RevokeCompanyPremiumStatus.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/SendInvoicePaymentFailedNotification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/SendSubscribedNotification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/SendSubscriptionCancellationNotification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Subscription/SyncCompanyPremiumStatus.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/Tenant/SendUserInvitationNotification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/User/ActivateSubscriptionsPendingUserVerification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/User/ProcessReferralOnVerification.php` | `default` (keine eigene Angabe) |
| Listener | `app/Listeners/User/UpdateUserLastSeen.php` | `default` (keine eigene Angabe) |
| Listener | `app/ProfileRequests/Listeners/SendNewRequestAlert.php` | `default` (keine eigene Angabe) |
| Mail | `app/Guide/Mail/ContentAlertRaised.php` | `default` (keine eigene Angabe) |
| Mail | `app/Guide/Mail/DailyGuideReport.php` | `default` (keine eigene Angabe) |
| Mail | `app/Guide/Mail/GuideAlertRaised.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/ClaimApproved.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/ClaimRejected.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/ClaimRequestNotification.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Company/CompanyActivatedMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Company/NewExclusiveLeadMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/EditSuggestionNotification.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Job/JobExpired.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/NewCompanyNotification.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/NewRegistrationNotification.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/NewReviewNotification.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Order/Ordered.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Premium/CompanyPaymentFailed.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Premium/VerificationRejectedMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Referral/ReferralRewardEarned.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Subscription/InvoicePaymentFailed.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Subscription/LocalSubscriptionExpiringSoon.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Subscription/Subscribed.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Subscription/SubscriptionCancelled.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Subscription/TrialExpired.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/Tenant/UserInvitation.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/TestEmail.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/User/ResetPassword.php` | `default` (keine eigene Angabe) |
| Mail | `app/Mail/User/VerifyEmail.php` | `default` (keine eigene Angabe) |
| Mail | `app/ProfileRequests/Mail/DailyDigestMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/ProfileRequests/Mail/NewRequestAlertMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/ProfileRequests/Mail/RequestMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/ProfileRequests/Mail/RequestReplyMail.php` | `default` (keine eigene Angabe) |
| Mail | `app/Turnstile/Mail/BotProtectionAlert.php` | `default` (keine eigene Angabe) |
| Mail | `app/Turnstile/Mail/BotProtectionDailyReport.php` | `default` (keine eigene Angabe) |
| Notification | `app/Notifications/Auth/QueuedVerifyEmail.php` | `default` (keine eigene Angabe) |

---

## g) Externe Dienste

Nur Namen der Schlüssel, keine Werte.

| Dienst | Wofür | `.env`-Schlüssel |
|---|---|---|
| Anthropic (Claude, API) | Klassifikation der Anfragen, Antworttexte, KI-Kategorien, Ratgeber-Schreiben | `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL`, `ANTHROPIC_BASE_URL`, `ANTHROPIC_VERSION`, `REQUESTS_CLAUDE_MODEL`, `CATEGORY_GENERATOR_MODEL` |
| Claude-CLI | Profilbeschreibungen, Ratgeber-Treiber | `CLAUDE_CLI_BINARY`, `CLAUDE_CLI_MODEL`, `CLAUDE_CODE_OAUTH_TOKEN` |
| Google Places API (New) | Firmenimport, PLZ-Nachtrag | `GOOGLE_PLACES_API_KEY`, `GOOGLE_PLACES_DETAILS_RATE_USD` |
| Google Search Console | Kennzahlen der Ratgeberartikel | `GOOGLE_SERVICE_ACCOUNT_JSON`, `GSC_BASE_URL`, `GSC_MAX_ROWS`, `GOOGLE_OAUTH_TOKEN_URL` |
| Google AdSense (Anzeigen) und AdSense Management API | Anzeigen; Auslesen von Konten und Reports | `ADSENSE_ACCOUNT_ID`, `ADSENSE_PUBLISHER_ID`, `ADSENSE_SERVICE_ACCOUNT_JSON`, `ADSENSE_BASE_URL`, `ADSENSE_CURRENCY`, `ADSENSE_MAX_ROWS`, dazu `ADS_*` (Liste unten). Die OAuth-Variante (Client-ID, Secret, Refresh-Token) steht in der Liste unten nicht als eigener `ADSENSE_OAUTH_*`-Schlüssel; wie sie gelesen wird: **unklar** |
| Google Analytics 4 / Tag Manager | Statistik nach Einwilligung | global `GOOGLE_TRACKING_ID`, `TRACKING_SCRIPTS`, `TRACKING_SCRIPTS_CONSENT`; je Tenant die Attribute `settings.google_analytics_id`, `settings.google_tag_manager_id` |
| Google / Facebook / GitHub / LinkedIn / X Login | Social Login (Socialite) | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_CALLBACK` und je Anbieter entsprechend (Liste unten) |
| Cloudflare Turnstile | Captcha | `TURNSTILE_*` (Liste unten) |
| Stripe, Paddle, Lemon Squeezy | Zahlungen, Abos (SaaSykit) | `STRIPE_PUBLISHABLE_KEY`, `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SIGNING_SECRET`, `PADDLE_*`, `LEMON_SQUEEZY_*`; zusätzlich Einstellungen in der Datenbank (`payment_providers`, SaaSykit-Einstellungsseiten) |
| Mailversand | SMTP, Mailgun, Postmark, Amazon SES, Resend | `MAIL_*`, `MAILGUN_DOMAIN`, `MAILGUN_SECRET`, `MAILGUN_ENDPOINT`, `POSTMARK_TOKEN`, `AWS_*`, `RESEND_KEY` |
| Gmail (IMAP) | Sammelpostfach der Anfragen-Inbox | `REQUESTS_IMAP_*`, `REQUESTS_MAILBOX_ADDRESS` |
| Externes Leadsystem | Funnels je Portal | keine `.env`-Schlüssel in `config/leads.php`; der Token hängt je Portal am Tenant |
| IndexNow | URL-Meldungen an Suchmaschinen | `GUIDE_INDEXNOW_ENABLED`; der Schlüssel selbst wird über `/{key}.txt` ausgeliefert, woher er stammt: **unklar** |
| Twilio | SMS-Verifizierung | `TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM` |
| Google reCAPTCHA (SaaSykit) | Captcha im SaaSykit-Teil | `RECAPTCHA_ENABLED`; weitere Werte über SaaSykit-Einstellungen (**unklar**) |
| Amazon S3 | Disk `s3` | `AWS_*` |
| Produktionsserver (DB-Pull) | Lesender Abgleich auf den Rechner | `SYNC_SSH_HOST`, `SYNC_SSH_PORT`, `SYNC_SSH_USER`, `SYNC_SSH_KEY_PATH`, `SYNC_DB_USER`, `SYNC_DB_PASSWORD` und weitere `SYNC_*` (Liste unten) |

### Alle `.env`-Schlüssel, die der Code liest (402)

Ermittelt aus `env('…')`-Aufrufen in `app/`, `config/`, `routes/`, `bootstrap/`, `database/`, `resources/views/`. Nur Namen. 208 davon stehen nicht in `.env.example`; 2 Schlüssel aus `.env.example` werden im Code nicht gelesen.

- **ADMIN_…**: `ADMIN_SETTINGS_ENABLED`
- **ADS_…**: `ADS_CONSENT_ON_DENIED`, `ADS_CONSENT_SERVER_GATE`, `ADS_EDITOR_ORIGIN`, `ADS_IMPRESSION_TRACKING`, `ADS_LAZY_LOAD_SINCE`
- **ADSENSE_…**: `ADSENSE_ACCOUNT_ID`, `ADSENSE_BASE_URL`, `ADSENSE_CURRENCY`, `ADSENSE_MAX_ROWS`, `ADSENSE_PUBLISHER_ID`, `ADSENSE_SERVICE_ACCOUNT_JSON`
- **AI_…**: `AI_DELAY_MS`, `AI_PROVIDER`, `AI_RATE_LIMIT_RPM`
- **ALLOW_…**: `ALLOW_USER_TO_CREATE_TENANTS_FROM_DASHBOARD`
- **ANONYMIZATION_…**: `ANONYMIZATION_ENABLED`
- **ANTHROPIC_…**: `ANTHROPIC_API_KEY`, `ANTHROPIC_BASE_URL`, `ANTHROPIC_MODEL`, `ANTHROPIC_VERSION`
- **ANTISPAM_…**: `ANTISPAM_BOT_THRESHOLD`, `ANTISPAM_ENABLED`, `ANTISPAM_MX_CHECK`
- **APP_…**: `APP_DEBUG`, `APP_DESCRIPTION`, `APP_ENV`, `APP_KEY`, `APP_NAME`, `APP_PLATFORM_NAME`, `APP_TIMEZONE`, `APP_URL`
- **ASSET_…**: `ASSET_URL`
- **AWS_…**: `AWS_ACCESS_KEY_ID`, `AWS_BUCKET`, `AWS_DEFAULT_REGION`, `AWS_ENDPOINT`, `AWS_SECRET_ACCESS_KEY`, `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT`
- **BITBUCKET_…**: `BITBUCKET_CALLBACK`, `BITBUCKET_CLIENT_ID`, `BITBUCKET_CLIENT_SECRET`
- **CACHE_…**: `CACHE_DRIVER`, `CACHE_PREFIX`
- **CAN_…**: `CAN_ADD_TENANT_SPECIFIC_ROLES_FROM_TENANT_DASHBOARD`
- **CATEGORY_…**: `CATEGORY_GENERATOR_MODEL`
- **CENTRAL_…**: `CENTRAL_DOMAIN`, `CENTRAL_DOMAINS`
- **CLAUDE_…**: `CLAUDE_CLI_BINARY`, `CLAUDE_CLI_MODEL`, `CLAUDE_CODE_OAUTH_TOKEN`
- **CONTENT_…**: `CONTENT_ADSENSE_ENABLED`, `CONTENT_ALERT_MAIL`, `CONTENT_ARTICLES_PER_TENANT_PER_DAY`, `CONTENT_AUTHOR_USER_ID`, `CONTENT_AUTO_APPROVE_SCORE`, `CONTENT_BUDGET_DAILY_USD`, `CONTENT_BUDGET_DAILY_USD_PER_TENANT`, `CONTENT_BUDGET_MAX_USD_PER_ARTICLE`, `CONTENT_BUDGET_MONTHLY_USD`, `CONTENT_METRICS_RETENTION_DAYS`, `CONTENT_PANEL_PATH`, `CONTENT_PIPELINE_ENABLED`, `CONTENT_RATGEBER_PREFIX`, `CONTENT_SOURCES_HTTP_TIMEOUT`, `CONTENT_YMYL_AUTO_APPROVE_SCORE`
- **COOKIE_…**: `COOKIE_CONSENT_ENABLED`
- **CREATE_…**: `CREATE_TENANT_ON_USER_REGISTRATION`
- **CSP_…**: `CSP_EXTRA_CONNECT_SRC`, `CSP_EXTRA_FRAME_SRC`, `CSP_EXTRA_SCRIPT_SRC`, `CSP_MODE`, `CSP_REPORT_ENABLED`, `CSP_REPORT_MAX_BODY_BYTES`, `CSP_REPORT_MAX_NEW_ROWS_PER_HOUR`, `CSP_REPORT_PRUNE_CHUNK`, `CSP_REPORT_RETENTION_DAYS`
- **DATABASE_…**: `DATABASE_URL`
- **DB_…**: `DB_CONNECTION`, `DB_DATABASE`, `DB_ENCRYPT`, `DB_FOREIGN_KEYS`, `DB_HOST`, `DB_PASSWORD`, `DB_PORT`, `DB_SOCKET`, `DB_TRUST_SERVER_CERTIFICATE`, `DB_USERNAME`
- **DEFAULT_…**: `DEFAULT_CURRENCY`
- **DYNAMODB_…**: `DYNAMODB_CACHE_TABLE`, `DYNAMODB_ENDPOINT`
- **EMAIL_…**: `EMAIL_COLOR_TINT`
- **ENABLE_…**: `ENABLE_MEDIA_LIBRARY_VAPOR_UPLOADS`
- **FACEBOOK_…**: `FACEBOOK_CALLBACK`, `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`
- **FAL_…**: `FAL_API_KEY`, `FAL_BASE_URL`
- **FFMPEG_…**: `FFMPEG_PATH`, `FFMPEG_THREADS`, `FFMPEG_TIMEOUT`
- **FFPROBE_…**: `FFPROBE_PATH`
- **FILAMENT_…**: `FILAMENT_FILESYSTEM_DISK`
- **FILESYSTEM_…**: `FILESYSTEM_DISK`
- **FORCE_…**: `FORCE_MEDIA_LIBRARY_LAZY_LOADING`
- **GITHUB_…**: `GITHUB_CALLBACK`, `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`
- **GITLAB_…**: `GITLAB_CALLBACK`, `GITLAB_CLIENT_ID`, `GITLAB_CLIENT_SECRET`
- **GOOGLE_…**: `GOOGLE_CALLBACK`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_OAUTH_TOKEN_URL`, `GOOGLE_PLACES_API_KEY`, `GOOGLE_PLACES_DETAILS_RATE_USD`, `GOOGLE_SERVICE_ACCOUNT_JSON`, `GOOGLE_TRACKING_ID`
- **GSC_…**: `GSC_BASE_URL`, `GSC_MAX_ROWS`
- **GUIDE_…**: `GUIDE_AUTO_LOCK_OUTLINE`, `GUIDE_BUDGET_DAILY_USD_PER_TENANT`, `GUIDE_BUDGET_DAILY_USD_TOTAL`, `GUIDE_BUDGET_MAX_USD_PER_RUN`, `GUIDE_CLI_HOME`, `GUIDE_CLI_TIMEOUT`, `GUIDE_CONCURRENCY_ENABLED`, `GUIDE_CONCURRENCY_PER_TENANT`, `GUIDE_CONCURRENCY_REDIS`, `GUIDE_CONCURRENCY_TOTAL`, `GUIDE_FORCE_REWRITE`, `GUIDE_IMAGE_MODEL`, `GUIDE_IMAGE_PRICE_USD`, `GUIDE_INDEXNOW_ENABLED`, `GUIDE_LLM_DRIVER`, `GUIDE_LLM_EFFORT`, `GUIDE_LLM_MAX_TOKENS`, `GUIDE_LLM_MODEL`, `GUIDE_LLM_PROMPT_CACHE`, `GUIDE_LLM_THINKING`, `GUIDE_LLM_TIMEOUT`, `GUIDE_MAX_CREATES_PER_TENANT_PER_DAY`, `GUIDE_MIN_PROBE_INTERVAL_DAYS`, `GUIDE_PROBE_INTERVAL_DAYS`, `GUIDE_REPORT_AT`, `GUIDE_RUN_WINDOW_END`, `GUIDE_RUN_WINDOW_START`, `GUIDE_STUCK_AFTER_MINUTES`, `GUIDE_TIMEZONE`, `GUIDE_WATCHDOG_EVERY_MINUTES`, `GUIDE_WATCHDOG_MAX_RESTARTS`, `GUIDE_WEB_SEARCH_MAX_USES_DEEP`, `GUIDE_WEB_SEARCH_MAX_USES_PROBE`, `GUIDE_WEB_SEARCH_TOOL`
- **HOME_…**: `HOME`
- **HORIZON_…**: `HORIZON_DOMAIN`, `HORIZON_PATH`
- **IMAGE_…**: `IMAGE_DRIVER`
- **IMPORT_…**: `IMPORT_DB_DATABASE`, `IMPORT_DB_HOST`, `IMPORT_DB_PASSWORD`, `IMPORT_DB_PORT`, `IMPORT_DB_USERNAME`
- **LEGACY_…**: `LEGACY_PHOTOS_PATH`
- **LEMON_…**: `LEMON_SQUEEZY_API_KEY`, `LEMON_SQUEEZY_IS_TEST_MODE`, `LEMON_SQUEEZY_SIGNING_SECRET`, `LEMON_SQUEEZY_STORE_ID`
- **LIMIT_…**: `LIMIT_USER_TRIALS_ENABLED`, `LIMIT_USER_TRIALS_MAX_COUNT`
- **LINKEDIN_…**: `LINKEDIN_CALLBACK`, `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET`
- **LIVEWIRE_…**: `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK`
- **LOG_…**: `LOG_CHANNEL`, `LOG_DAILY_DAYS`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL`, `LOG_PAPERTRAIL_HANDLER`, `LOG_SLACK_WEBHOOK_URL`, `LOG_STACK`, `LOG_STDERR_FORMATTER`
- **MAIL_…**: `MAIL_EHLO_DOMAIN`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_HOST`, `MAIL_LOG_CHANNEL`, `MAIL_MAILER`, `MAIL_PASSWORD`, `MAIL_PORT`, `MAIL_SENDMAIL_PATH`, `MAIL_URL`, `MAIL_USERNAME`
- **MAILGUN_…**: `MAILGUN_DOMAIN`, `MAILGUN_ENDPOINT`, `MAILGUN_SECRET`
- **MAKLER_…**: `MAKLER_DATABASE_URL`, `MAKLER_DB_DATABASE`, `MAKLER_DB_HOST`, `MAKLER_DB_PASSWORD`, `MAKLER_DB_PORT`, `MAKLER_DB_USERNAME`
- **MEDIA_…**: `MEDIA_DISK`, `MEDIA_DOWNLOADER_SSL`, `MEDIA_PREFIX`, `MEDIA_QUEUE`, `MEDIA_TEMPORARY_URL_DEFAULT_LIFETIME`
- **MEMCACHED_…**: `MEMCACHED_HOST`, `MEMCACHED_PASSWORD`, `MEMCACHED_PERSISTENT_ID`, `MEMCACHED_PORT`, `MEMCACHED_USERNAME`
- **MYSQL_…**: `MYSQL_ATTR_SSL_CA`, `MYSQL_BINARY_PATH`
- **OPENAI_…**: `OPENAI_API_KEY`, `OPENAI_BASE_URL`, `OPENAI_MODEL`
- **OTP_…**: `OTP_LOGIN_ENABLED`, `OTP_TOTP_ISSUER`
- **PADDLE_…**: `PADDLE_CLIENT_SIDE_TOKEN`, `PADDLE_IS_SANDBOX`, `PADDLE_PUBLIC_KEY`, `PADDLE_VENDOR_AUTH_CODE`, `PADDLE_VENDOR_ID`, `PADDLE_WEBHOOK_SECRET`
- **PAPERTRAIL_…**: `PAPERTRAIL_PORT`, `PAPERTRAIL_URL`
- **PAYMENT_…**: `PAYMENT_PRORATION_ENABLED`
- **POSTMARK_…**: `POSTMARK_TOKEN`
- **PREMIUM_…**: `PREMIUM_ENTITLEMENT_CACHE_STORE`
- **QUEUE_…**: `QUEUE_CONNECTION`, `QUEUE_CONVERSIONS_AFTER_DB_COMMIT`, `QUEUE_CONVERSIONS_BY_DEFAULT`, `QUEUE_FAILED_DRIVER`
- **RECAPTCHA_…**: `RECAPTCHA_ENABLED`
- **REDIS_…**: `REDIS_CACHE_DB`, `REDIS_CLIENT`, `REDIS_CLUSTER`, `REDIS_DB`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `REDIS_PREFIX`, `REDIS_QUEUE`, `REDIS_URL`, `REDIS_USERNAME`
- **REFERRAL_…**: `REFERRAL_DISCOUNT_ID`, `REFERRAL_ENABLED`, `REFERRAL_REWARD_TYPE`, `REFERRAL_TRIGGER`
- **REQUESTS_…**: `REQUESTS_ALERT_CACHE_STORE`, `REQUESTS_ALERT_RECIPIENTS`, `REQUESTS_AUTO_DISABLED`, `REQUESTS_BLOCKED_SENDERS`, `REQUESTS_CLAUDE_MODEL`, `REQUESTS_DELETION_SITEMAP`, `REQUESTS_DIGEST_RECIPIENTS`, `REQUESTS_IMAP_ENCRYPTION`, `REQUESTS_IMAP_FOLDER`, `REQUESTS_IMAP_HOST`, `REQUESTS_IMAP_PASSWORD`, `REQUESTS_IMAP_PORT`, `REQUESTS_IMAP_PROCESSED_FOLDER`, `REQUESTS_IMAP_USERNAME`, `REQUESTS_IMAP_VALIDATE_CERT`, `REQUESTS_MAILBOX_ADDRESS`, `REQUESTS_PILOT_SELF_SERVICE_TENANTS`
- **RESEND_…**: `RESEND_KEY`
- **ROADMAP_…**: `ROADMAP_ENABLED`
- **SANCTUM_…**: `SANCTUM_STATEFUL_DOMAINS`
- **SESSION_…**: `SESSION_CONNECTION`, `SESSION_DOMAIN`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE`, `SESSION_STORE`
- **SETTINGS_…**: `SETTINGS_CACHE_ENABLED`, `SETTINGS_CACHE_MEMO`
- **SOCIAL_…**: `SOCIAL_DISCORD_URL`, `SOCIAL_FACEBOOK_URL`, `SOCIAL_GITHUB_URL`, `SOCIAL_INSTAGRAM_URL`, `SOCIAL_LINKEDIN_URL`, `SOCIAL_X_URL`, `SOCIAL_YOUTUBE_URL`
- **SOLAR_…**: `SOLAR_DATABASE_URL`, `SOLAR_DB_DATABASE`, `SOLAR_DB_HOST`, `SOLAR_DB_PASSWORD`, `SOLAR_DB_PORT`, `SOLAR_DB_USERNAME`
- **SQS_…**: `SQS_PREFIX`, `SQS_QUEUE`, `SQS_SUFFIX`
- **STRIPE_…**: `STRIPE_PUBLISHABLE_KEY`, `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SIGNING_SECRET`
- **SYNC_…**: `SYNC_BWLIMIT`, `SYNC_DB_PASSWORD`, `SYNC_DB_USER`, `SYNC_LOCAL_ADMIN_EMAIL`, `SYNC_LOCAL_ADMIN_NAME`, `SYNC_LOCAL_ADMIN_PASSWORD`, `SYNC_LOCAL_MYSQLDUMP_CMD`, `SYNC_LOCAL_MYSQL_CMD`, `SYNC_LOCAL_PASSWORD`, `SYNC_REMOTE_STORAGE_PATH`, `SYNC_SSH_HOST`, `SYNC_SSH_KEY_PATH`, `SYNC_SSH_PORT`, `SYNC_SSH_USER`, `SYNC_STORAGE_MAX_SIZE`, `SYNC_STORAGE_PATH`
- **TEAMS_…**: `TEAMS_ENABLED`
- **TELESCOPE_…**: `TELESCOPE_BATCH_WATCHER`, `TELESCOPE_CACHE_WATCHER`, `TELESCOPE_CLIENT_REQUEST_WATCHER`, `TELESCOPE_COMMAND_WATCHER`, `TELESCOPE_DOMAIN`, `TELESCOPE_DRIVER`, `TELESCOPE_DUMP_WATCHER`, `TELESCOPE_DUMP_WATCHER_ALWAYS`, `TELESCOPE_ENABLED`, `TELESCOPE_EVENT_WATCHER`, `TELESCOPE_EXCEPTION_WATCHER`, `TELESCOPE_GATE_WATCHER`, `TELESCOPE_JOB_WATCHER`, `TELESCOPE_LOG_WATCHER`, `TELESCOPE_MAIL_WATCHER`, `TELESCOPE_MODEL_WATCHER`, `TELESCOPE_NOTIFICATION_WATCHER`, `TELESCOPE_PATH`, `TELESCOPE_QUERY_WATCHER`, `TELESCOPE_REDIS_WATCHER`, `TELESCOPE_REQUEST_WATCHER`, `TELESCOPE_RESPONSE_SIZE_LIMIT`, `TELESCOPE_SCHEDULE_WATCHER`, `TELESCOPE_VIEW_WATCHER`
- **TENANCY_…**: `TENANCY_DB_ISOLATION`
- **TENANT_…**: `TENANT_MULTIPLE_SUBSCRIPTIONS_ENABLED`
- **TRACKING_…**: `TRACKING_SCRIPTS`, `TRACKING_SCRIPTS_CONSENT`
- **TRIAL_…**: `TRIAL_WITHOUT_PAYMENT_ENABLED`, `TRIAL_WITHOUT_PAYMENT_FIRST_REMINDER_DAYS`, `TRIAL_WITHOUT_PAYMENT_FIRST_REMINDER_ENABLED`, `TRIAL_WITHOUT_PAYMENT_SECOND_REMINDER_DAYS`, `TRIAL_WITHOUT_PAYMENT_SECOND_REMINDER_ENABLED`, `TRIAL_WITHOUT_PAYMENT_SMS_VERIFICATION_ENABLED`
- **TURNSTILE_…**: `TURNSTILE_ALERTS_ENABLED`, `TURNSTILE_ALERT_BLOCK_MIN_REGISTRATIONS`, `TURNSTILE_ALERT_BLOCK_SHARE_HIGH`, `TURNSTILE_ALERT_BLOCK_SHARE_LOW`, `TURNSTILE_ALERT_CACHE_STORE`, `TURNSTILE_ALERT_ERROR_COUNT`, `TURNSTILE_ALERT_ERROR_SHARE`, `TURNSTILE_ALERT_ERROR_SHARE_MIN_CHECKS`, `TURNSTILE_ALERT_OUTAGE_COOLDOWN_SECONDS`, `TURNSTILE_ALERT_OUTAGE_STORE`, `TURNSTILE_ALERT_OUTAGE_THRESHOLD`, `TURNSTILE_ALERT_OUTAGE_WINDOW_SECONDS`, `TURNSTILE_ALERT_RECIPIENTS`, `TURNSTILE_ALLOW_OAUTH_REGISTRATION`, `TURNSTILE_BREAKER_COOLDOWN_SECONDS`, `TURNSTILE_BREAKER_ENABLED`, `TURNSTILE_BREAKER_STORE`, `TURNSTILE_BREAKER_THRESHOLD`, `TURNSTILE_BREAKER_WINDOW_SECONDS`, `TURNSTILE_ENABLED`, `TURNSTILE_FAIL_MODE`, `TURNSTILE_LOG_ENABLED`, `TURNSTILE_LOG_RETENTION_DAYS`, `TURNSTILE_MODE_COMPANY_LISTING`, `TURNSTILE_MODE_CONTACT`, `TURNSTILE_MODE_LEAD_REQUEST`, `TURNSTILE_MODE_PROFILE_REQUEST`, `TURNSTILE_MODE_REGISTRATION`, `TURNSTILE_PRUNE_CHUNK`, `TURNSTILE_REPORT_MAIL`, `TURNSTILE_SCRIPT_URL`, `TURNSTILE_SECRET_KEY`, `TURNSTILE_SECRET_KEY_B`, `TURNSTILE_SECRET_KEY_C`, `TURNSTILE_SITEVERIFY_URL`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SITE_KEY_B`, `TURNSTILE_SITE_KEY_C`, `TURNSTILE_TIMEOUT_SECONDS`, `TURNSTILE_VERIFY_ACTION`, `TURNSTILE_VERIFY_HOSTNAME`
- **TWILIO_…**: `TWILIO_FROM`, `TWILIO_SID`, `TWILIO_TOKEN`
- **TWITTER_…**: `TWITTER_CALLBACK`, `TWITTER_CLIENT_ID`, `TWITTER_CLIENT_SECRET`
- **TWO_…**: `TWO_FACTOR_AUTH_ENABLED`
- **VERIFICATION_…**: `VERIFICATION_DEFAULT_PROVIDER`
- **VITE_…**: `VITE_PUSHER_APP_CLUSTER`, `VITE_PUSHER_APP_KEY`

---

## h) Konfiguration (eigene Dateien unter `config/`)

| Datei | Inhalt |
|---|---|
| `ad-positions.php` | Liste der Werbepositionen der Generation 1 mit Beschriftung (z. B. `header_below`, `sidebar_sticky`) |
| `ad-slots.php` | Werbeplatz-Katalog der Generation 2 (Anker je Seitentyp im Theme `sun-v2`), Lazy Loading, Impressionszählung, Einwilligung |
| `ai.php` | KI-Anbieter (Anthropic): Schlüssel, Modell, Basis-URL |
| `antispam.php` | Honeypot, Mindest-Ausfüllzeit, Ratengrenzen je Vorgang, Wegwerf-Adressen, Bot-Erkennung für die Statistik |
| `branches/*.php` | 20 Branchenpakete (Texte, Kacheln) für `sun-v2` |
| `category-generator.php` | KI-Kategorien: Modell, Anzahl, Auffang-Kategorien, Gesundheitsportale |
| `category-mapping.php` | Abbildung Google-Places-Typen → deutsche Kategorien mit Icons |
| `content.php` | Rest der Content-Pipeline: Panel, Budgetgrenze, Search Console, AdSense-Metriken |
| `cookie-consent.php` | Spatie-Cookie-Consent (Schalter `COOKIE_CONSENT_ENABLED`) |
| `csp.php` | Content-Security-Policy für alle Portale |
| `db-pull.php` | `sun:db:pull`: Verbindung, Tabellenfilter, Anonymisierung |
| `guide.php` | Ratgebersystem: Themen, Läufe, Queues, Modelle, Zeitfenster, Kosten |
| `guide_lint.php` | Qualitätsregeln für Ratgeberartikel |
| `invoices.php` | SaaSykit-Rechnungen (abgeschaltet: `enabled = false`) |
| `leads.php` | Funnel-API des externen Leadsystems |
| `moderation.php` | Moderation von Bewertungen (fail-closed, Spam-Erkennung) |
| `open-graphy.php` | Open-Graph-Bilder (abgeschaltet: `enabled = false`) |
| `portal-texts.php` | Erlaubte feste Texte für `portal:find-hardcoded-texts` |
| `premium.php` | Premium-Pläne, Feature-Schlüssel, Limits |
| `profile-requests.php` | Anfragen-Inbox: Postfach, KI, Automatik, Fristen |
| `profile_descriptions.php` | KI-Profilbeschreibungen über die Claude-CLI |
| `seo.php` | Muster für KI-Spuren in Firmenbeschreibungen |
| `services.php` | Drittdienste (u. a. Google Places, Socialite, Mail) |
| `settings.php` | Spatie-Settings-Klassen |
| `tenancy.php` | Tenancy: zentrale Domains, Bootstrapper, DB-Präfix, Features |
| `tenant-schema-types.php` | Schema.org-Typ der Firmenprofile je Portal |
| `themes/sun-v2.php` | Startseiten-Inhalte des Themes `sun-v2` (Vorgabe Elektriker) |
| `themes/sun-v2-branches.php` | Zuordnung Tenant → Branchenpaket |
| `turnstile.php` | Cloudflare Turnstile: Gruppen, fail_mode, Schwellen |

Laravel- und Paket-Standarddateien (app, auth, cache, database, filament, filesystems, horizon, livewire, logging, mail, media-library, one-time-passwords, permission, queue, sanctum, session, telescope, two-factor, blade-icons) sind teils angepasst. Eigene Abschnitte darin: `auth.passwords.users.connection = central`, eigene Disk `requests` in `filesystems.php`, vier Supervisoren in `horizon.php`.

---

## i) Datenmengen (lokal, alle 23 Tenants)

| Größe | Anzahl |
|---|---|
| Firmen (ohne soft-gelöschte) | 488.712 |
| davon mit Google-Places-ID | 488.615 |
| davon mit Website | 337.349 |
| davon ohne Website | 151.363 |
| Städte (Zeilen `cities`, je Tenant eigene Kopie) | 214.449 |
| Städte Schweiz (`ch_cities`) | 0 |
| Kategorien | 147 |
| Bewertungen | 1.729.166 |
| Nutzer (zentrale Tabelle `users`) | 645 |
| Zuordnungen Nutzer ↔ Tenant (`tenant_user`) | 625 |
| Leads (`company_leads`) | 1 |
| Anfragen an Betriebe (`company_inquiries`) | 912 |
| Ratgeber-Artikel (`posts` mit `guide_topic_id`) | 1 |
| Ratgeber-Themen (`guide_topics`) | 3 |
| Blog-Beiträge (`posts` ohne `guide_topic_id`) | 50 |
| Medien-Einträge (`media`, alle Tenants) | 873.438 |
| Medien laut Spalte `media.size` | 266.841.190.669 Byte (rund 249 GiB) |
| Ordner `storage/` lokal auf der Platte | 97 GB |
| Ereignisse `company_events` | 5.752.257 |
| Tagessummen `tracking_daily_stats` | 1.781.427 |
| Vorgänge der Anfragen-Inbox (`profile_requests`, lokal) | 5 |

Die Mediengröße laut Datenbank übersteigt den lokalen `storage/`-Ordner. Lokal fehlen also Dateien, oder die Größen stammen aus einem anderen Stand (**unklar**).

---

## j) Auffälligkeiten

**Doppelte Umsetzungen**
- Zwei Werbeplatz-Systeme: Generation 1 je Tenant (`ad_slots`, `ad_settings`, `config/ad-positions.php`, Verwaltung `pages/verwaltung/ads`) und Generation 2 zentral (`app/Ads`, `ad_units`, `ad_placements`). Generation 2 nur mit Ankern in `sun-v2`.
- Zwei Inhaltswege unter `/ratgeber`: neues Ratgebersystem (`GuideController`, `guide_*`) und alter Blog (`PublicBlogController`, `posts`, `post_tags`) mit eigener Suche, Tags und Feed. Dazu Blog-Resources zentral im Admin-Panel (`BlogPostResource`, `BlogPostCategoryResource`, zentrale Tabellen `blog_posts`, `blog_post_categories` aus SaaSykit).
- Zwei Eintragsformulare: `CompanySignup` und `CompanyRegistrationWizard`.
- Zwei Verwaltungsoberflächen je Portal: Livewire-Verwaltung `/verwaltung` und Filament-Panel `dashboard` (Kategorien, Städte, Firmen, Bewertungen, Rollen, Teams, Einladungen, Abos in beiden).
- Zwei Statistik-Wege: `tracking_events`/`tracking_daily_stats` (`TrackingService`) und `company_events`/`company_stats_daily` (Premium-Statistik).
- Zwei Ablagen für Rechtstexte: Tabelle `legal_texts` und Tenant-Attribute `branding.impressum`/`branding.datenschutz`.
- Zwei Wege für Übernahmen: Altpanel `/verwaltung/claim-antraege` (`ClaimTable`) und Anfragen-Inbox (Typ `claim`).
- Zwei Wege für Änderungswünsche: `company_edit_suggestions` (Verwaltung `EditSuggestionsTable`) und Anfragen-Inbox (Typ `change`).
- Drei Stellen bilden Firmen-Slugs (Places-Import, Signup, Wizard).
- Zwei Klassen `PromptTemplateResource` (`app/Guide/Filament` und `app/Filament/Content/Resources`).
- Zwei Anthropic-Aufrufe mit fast gleichem HTTP-Code (`RequestClassifier::call`, `ReplyComposer::call`), dazu weitere KI-Clients unter `app/Guide/Llm`, `app/Services/Ai` und `app/Services/ProfileDescriptions` (Claude-CLI).
- Consent je Theme eigens umgesetzt (Blade-Partial in `default`/`starter`, JS-Modul in `sun-v2`) plus Spatie-Paket.
- Zwei Themes mit nahezu gleichem Inhalt (`default` und `starter`).
- Startseite `/`: in `routes/web.php` (`view('home')`, zentral) und in `routes/tenant.php` (`PortalHomeController`, universal). In `route:list` erscheint nur die Tenant-Fassung.
- `suggest-edit-v4-backup.blade.php` liegt in `default` und `starter` neben `suggest-edit.blade.php`.

**Tabellen ohne Verwendung im Code** (kein Modell, keine Nennung außer Migrationen)
- `content_daily_reports` (zentral)
- `discount_plan`, `discount_one_time_product` (zentral): vermutlich Pivot-Tabellen nach Laravel-Namenskonvention (**unklar**)
- In der Tenant-DB von Tenant 28: 29 Tabellen, die sonst zentral liegen (Nutzung dort **unklar**)

**Code ohne Route oder Einbindung**
- `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/Auth/VerificationController.php`: in keiner Route.
- `app/Livewire/Forms/RoadmapItemForm.php` und `app/Livewire/Verwaltung/ClaimStatusBanner.php`: keine erkennbare Einbindung in Views oder Routen (**unklar**, ob dynamisch eingebunden).
- `app/Livewire/Checkout/CheckoutForm.php`: Basisklasse anderer Checkout-Formulare, selbst nicht eingebunden.

**Module oder Regeln nur für einzelne Tenants**
- Tenant 28 (sanitaerfinden.com) ist zugleich die zentrale Domain (Admin-Panel, Content-Panel und Portal auf demselben Host).
- `settings.company_url_pattern` ist lokal nur bei den Tenants 29, 50, 51, 52 und 53 gesetzt.
- `not_delivered` bei 2 Tenants (43, 51): von Auslieferungsthemen ausgenommen.
- Branchenpakete für `sun-v2` je Branche (`config/branches/`), Zuordnung über Domain oder Stichwort.
- Gesundheitsportale (Stichwortliste in `config/category-generator.php`) bekommen andere KI-Vorgaben.
- Schema.org-Typ je Portal über `config/tenant-schema-types.php` (exakte Domains, Produktionsstand 14.09.2026).
- `seo.*`-Attribute nur bei einem Tenant gesetzt; `premium_pricing` bei 5 Tenants; `branding.editorial_principles` bei 1 Tenant.
- Tabelle `ch_cities` fehlt in Tenant 58.

**Stellen, an denen Tenants unterschiedlich behandelt werden**
- Theme je Tenant (`theme.active`) und Vorschau-Link (`sun-v2` erzwungen).
- Werbung: Generation 1 oder 2 je nach Theme; `ads_enabled` je Portal.
- Turnstile je Portal schaltbar (`tenant_turnstile_settings`), Ratengrenzen und Sperrlisten je Portal (`rate_limits_json`, `blocklist_domains_json`).
- Analytics-ID je Tenant (`settings.google_analytics_id`, `settings.google_tag_manager_id`), sonst global.
- Branchenbegriffe (`terms`) und Vertikale (`vertical`) je Tenant.
- Premium-Preise je Tenant (`premium_pricing`, `TenantPremiumPricing`).
- Funnel-Token des Leadsystems je Tenant.

**Lokaler Stand gegenüber Migrationen**
- In allen 23 lokalen Tenant-DBs fehlt `2026_10_22_000002_add_notification_status_to_claim_requests_table`; die Migrationen `2026_10_22_000005` bis `_000007` sind lokal nur in Tenant 47 gelaufen.
- In der lokalen Central-DB stehen zwei Migrationen ohne Datei (`2026_03_21_092737_create_sessions_table`, `2026_03_21_092742_create_cache_table`).
- Lokal 890 Datenbanken mit Präfix `tenant_`, davon 867 ohne zugehörigen Tenant.
- `storage/` enthält 1.506 Ordner `tenant*`, deutlich mehr als 23 Tenants. Stichproben waren leer; Herkunft und Inhalt der übrigen: **unklar**.
