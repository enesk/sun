# Kategorien-Vorschlag je SUN-Tenant (SUN-KAT, Abnahme #3)

Trockenlauf von `tenants:categories:generate` über alle Tenants, lokal am 07.12.2026.

```
php artisan tenants:categories:generate --dry-run
```

Ergebnis: **23 Tenants, 17 mit Vorschlag (je 20 Kategorien), 6 übersprungen, 0 fehlgeschlagen**, Exit-Code 0. Gespeichert wurde nichts.

> **Wichtig für den Produktionslauf:** Die Vorschläge stammen von der KI und sind nicht reproduzierbar. Ein erneuter Lauf, lokal wie auf der Produktion, liefert andere Listen. Außerdem kann der Kategorienstand der Produktions-Tenants vom lokalen Stand abweichen, sodass dort andere Tenants übersprungen werden. Dieses Dokument zeigt also, **was der Befehl typischerweise erzeugt**, und ist keine verbindliche Liste. Verbindlich ist die Ausgabe des `--dry-run` auf der Produktion (siehe Ende).

## Übersicht

| Tenant | Portal | Branche (`terms.branche`) | Status | Anzahl |
|---|---|---|---|---|
| 24 | Hoch-  und Tiefbauunternehmen | Bauunternehmen | übersprungen (12 Kategorien vorhanden) | 0 |
| 27 | BodenlegerFinden | Bodenleger | übersprungen (5 Kategorien vorhanden) | 0 |
| 28 | SanitärFinden | Sanitärinstallateur | übersprungen (68 Kategorien vorhanden) | 0 |
| 29 | FahrschuleFinder | Fahrschule | vorgeschlagen | 20 |
| 30 | ElektrikerPortal | Elektriker | übersprungen (39 Kategorien vorhanden) | 0 |
| 33 | Malerfinder.de | Maler | vorgeschlagen | 20 |
| 37 | Gerüstabauer.GmbH | Gerüstbauer | vorgeschlagen | 20 |
| 38 | Metallbauer.io | Metallbauer | vorgeschlagen | 20 |
| 43 | Tierarztportal.com | Tierarzt | vorgeschlagen (Gesundheitsportal) | 20 |
| 44 | kfzwerkstatt | Kfz-Werkstatt | übersprungen (1 Kategorie vorhanden) | 0 |
| 45 | FindeGutachter | Gutachter | übersprungen (20 Kategorien vorhanden, angelegt in #2) | 0 |
| 46 | Fliesenleger | Fliesenleger | vorgeschlagen | 20 |
| 47 | Gartenbauer | Gartenbauer | vorgeschlagen | 20 |
| 49 | SanitaerFinder | Sanitärinstallateur | vorgeschlagen | 20 |
| 50 | ApothekeFinden | Apotheke | vorgeschlagen (Gesundheitsportal) | 20 |
| 51 | Solar - Photovoltaik | Solarteur | vorgeschlagen | 20 |
| 52 | Unfallchirurgie in der Nähe | Unfallchirurg | vorgeschlagen (Gesundheitsportal) | 20 |
| 53 | Zahnarzt in der Nähe | Zahnarzt | vorgeschlagen (Gesundheitsportal) | 20 |
| 54 | Klempner | Klempner | vorgeschlagen | 20 |
| 55 | Energieberater | Energieberater | vorgeschlagen | 20 |
| 56 | ArztFinder | Arzt | vorgeschlagen (Gesundheitsportal) | 20 |
| 57 | SpeditionPortal | Spedition | vorgeschlagen | 20 |
| 58 | Schlüsseldienst | Schlüsseldienst | vorgeschlagen | 20 |

Fehlgeschlagen ist kein Tenant. Jeder der 17 Vorschläge hat die Prüfung des Befehls beim ersten oder zweiten Versuch bestanden: gültiges JSON, 15 bis 30 Einträge, Slugs nur `a-z`, `0-9` und `-`, keine Dubletten, Längen eingehalten.

## Übersprungene Tenants

Diese Tenants haben schon mindestens eine echte Kategorie und werden ohne `--force` nicht angefasst. Die Auffang-Kategorie *Sonstiges* zählt nicht mit.

| Tenant | Portal | Vorhandene Kategorien | Anmerkung |
|---|---|---|---|
| 24 | Hoch-  und Tiefbauunternehmen | 12 (+ *Sonstiges*) | Gepflegte Struktur unter *Handwerk & Bau*, 61 Zuordnungen. Unverändert lassen. |
| 27 | BodenlegerFinden | 5 | **Auffällig:** Die vorhandenen Kategorien (*Heizungstechnik, Rohrreinigung, Sanitär-Notdienst, Kanalsanierung, Solar & Wärmepumpen*) gehören zur Sanitär-Branche, nicht zu Bodenlegern, und haben 12 Zuordnungen. Der Befehl ändert daran nichts und soll es nach Vorgabe 5 auch nicht. Eine Korrektur ist redaktionelle Handarbeit außerhalb dieses Vorhabens. |
| 28 | SanitärFinden | 68 | Gepflegt, unverändert lassen. |
| 30 | ElektrikerPortal | 39 | Gepflegt, unverändert lassen. |
| 44 | kfzwerkstatt | 1 (*Reifen*) | **Auffällig:** Mit nur einer Kategorie ist das Portal praktisch leer, wird aber übersprungen. Ergänzen ginge gezielt mit `--force --tenant=<id>`; bestehende Kategorie und Zuordnungen (lokal 3) bleiben dabei erhalten. Ob das gewollt ist, entscheidet Enes beim Produktionslauf. |
| 45 | FindeGutachter | 20 | Lokal schon in #2 mit diesem Befehl angelegt (Prüflauf), deshalb hier übersprungen. Die Liste steht unten. |

## Vorschläge je Portal

Spalten: laufende Nummer, Name, Slug, Beschreibung. Unter jeder Tabelle steht die Durchsicht. Geprüft wurde, ob die Kategorien zur Branche passen, ob sie sich überschneiden und bei Gesundheitsportalen, ob die Bezeichnungen offiziell sind. Die Vermerke sind Hinweise für die Durchsicht vor dem Produktionslauf. Der Code wird in diesem Ticket nicht geändert.

### FindeGutachter (ID 45), Anlass des Tickets

Lokal übersprungen, weil der Tenant seit dem Prüflauf in #2 genau diese 20 Kategorien hat. Sie stammen aus demselben Befehl, es ist also der Vorschlag des Generators für dieses Portal. Keine davon ist einer Firma zugeordnet (`category_company` leer).

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Kfz-Gutachter | `kfz-gutachter` | Kfz-Gutachter erstellen Schadengutachten, Wertgutachten und Beweissicherungen für Unfallfahrzeuge und Gebrauchtwagen. |
| 2 | Immobiliengutachter | `immobiliengutachter` | Immobiliengutachter ermitteln den Verkehrswert von Häusern, Wohnungen und Grundstücken für Kauf, Verkauf, Erbe oder Scheidung. |
| 3 | Bausachverständiger | `bausachverstaendiger` | Bausachverständige begutachten Bauausführung, Baumängel und Bauabnahmen und unterstützen Bauherren bei der Qualitätskontrolle. |
| 4 | Bauschadensgutachter | `bauschadensgutachter` | Bauschadensgutachter klären Ursachen und Umfang von Schäden an Gebäuden und bewerten notwendige Sanierungsmaßnahmen. |
| 5 | Schimmelgutachter | `schimmelgutachter` | Schimmelgutachter untersuchen Feuchtigkeits- und Schimmelbefall in Gebäuden und ermitteln Ursachen sowie Sanierungsbedarf. |
| 6 | Brandschutzgutachter | `brandschutzgutachter` | Brandschutzgutachter bewerten Brandschutzkonzepte, bauliche Maßnahmen und die Einhaltung gesetzlicher Vorgaben. |
| 7 | Brandschadengutachter | `brandschadengutachter` | Brandschadengutachter ermitteln Brandursache und Schadenhöhe nach Feuerschäden für Versicherungen und Eigentümer. |
| 8 | Wasserschadengutachter | `wasserschadengutachter` | Wasserschadengutachter dokumentieren Leitungswasser- und Feuchteschäden und bewerten Trocknung und Instandsetzung. |
| 9 | Energieberater-Gutachter | `energieberater-gutachter` | Gutachter für Energieeffizienz bewerten den energetischen Zustand von Gebäuden und erstellen Nachweise für Förderungen. |
| 10 | Medizinischer Gutachter | `medizinischer-gutachter` | Medizinische Gutachter beurteilen Gesundheitszustand, Arbeitsfähigkeit und Behandlungsfehler für Gerichte, Versicherungen und Behörden. |
| 11 | Psychologischer Gutachter | `psychologischer-gutachter` | Psychologische Gutachter erstellen Gutachten zu Persönlichkeit, Erziehungsfähigkeit und Glaubhaftigkeit für Gerichte und Behörden. |
| 12 | Verkehrsgutachter | `verkehrsgutachter` | Verkehrsgutachter rekonstruieren Unfallhergänge und analysieren Geschwindigkeiten, Kollisionsabläufe und Verkehrssituationen. |
| 13 | Gutachter für Unternehmensbewertung | `unternehmensbewertung-gutachter` | Gutachter für Unternehmensbewertung ermitteln den Wert von Firmen und Beteiligungen bei Verkauf, Nachfolge oder Streitfällen. |
| 14 | Kunstgutachter | `kunstgutachter` | Kunstgutachter prüfen Echtheit, Herkunft und Wert von Gemälden, Skulpturen und anderen Kunstobjekten. |
| 15 | Schmuck- und Edelsteingutachter | `schmuck-edelsteingutachter` | Schmuck- und Edelsteingutachter bestimmen Echtheit, Qualität und Wiederbeschaffungswert von Juwelen, Uhren und Edelsteinen. |
| 16 | Maschinengutachter | `maschinengutachter` | Maschinengutachter bewerten Zustand, Schäden und Wert von Industriemaschinen, Anlagen und Produktionsausrüstung. |
| 17 | Landwirtschaftlicher Gutachter | `landwirtschaftlicher-gutachter` | Landwirtschaftliche Gutachter bewerten Agrarflächen, Ernteschäden, Pachtverhältnisse und landwirtschaftliche Betriebe. |
| 18 | Baumgutachter | `baumgutachter` | Baumgutachter beurteilen Vitalität und Standsicherheit von Bäumen und erstellen Gutachten zu Baumschäden und Fällungen. |
| 19 | Schallschutzgutachter | `schallschutzgutachter` | Schallschutzgutachter messen und beurteilen Lärm- und Schallbelastungen sowie den baulichen Schallschutz in Gebäuden. |
| 20 | Schadstoffgutachter | `schadstoffgutachter` | Schadstoffgutachter untersuchen Gebäude auf Asbest, Schimmel, PCB und weitere Schadstoffe und empfehlen Sanierungsschritte. |

**Durchsicht:** Enthält **Kfz-Gutachter** (`kfz-gutachter`, Nr. 1), wie vom Ticket verlangt. Der Prompt nennt für Gutachter-Portale ausdrücklich das Beispiel *Kfz-Gutachter, Immobiliengutachter, Bausachverständiger*, deshalb ist der Eintrag auch beim Produktionslauf zu erwarten; im `--dry-run` dort bitte gegenprüfen. Gering: *Verkehrsgutachter* überschneidet sich teilweise mit *Kfz-Gutachter*, *Energieberater-Gutachter* ist eine ungewöhnliche Bezeichnung.

### FahrschuleFinder (ID 29)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Führerschein Klasse B | `fuehrerschein-klasse-b` | Komplette Pkw-Ausbildung mit Theorie, Fahrstunden und Prüfungsvorbereitung für den Führerschein der Klasse B. |
| 2 | Begleitetes Fahren ab 17 | `begleitetes-fahren-ab-17` | Fahrausbildung für Jugendliche, die mit 17 Jahren in Begleitung einer eingetragenen Person selbstständig Auto fahren möchten. |
| 3 | Automatik-Führerschein | `automatik-fuehrerschein` | Ausbildung auf Fahrzeugen mit Automatikgetriebe für alle, die ohne Schaltwagen die Prüfung ablegen möchten. |
| 4 | Intensivkurs und Ferienkurs | `intensivkurs-ferienkurs` | Kompakte Führerscheinausbildung in wenigen Wochen mit gebündeltem Theorieunterricht und täglichen Fahrstunden. |
| 5 | Mofa und Moped Klasse AM | `mofa-moped-klasse-am` | Ausbildung für die Klasse AM zum Fahren von Mopeds und Kleinkrafträdern bis 45 km/h. |
| 6 | Motorrad Klasse A1 und A2 | `motorrad-klasse-a1-a2` | Motorradausbildung für Leichtkrafträder und Maschinen mit begrenzter Leistung als Einstieg ins Motorradfahren. |
| 7 | Motorrad Klasse A | `motorrad-klasse-a` | Ausbildung für den unbeschränkten Motorradführerschein per Direkteinstieg oder Aufstieg von der Klasse A2. |
| 8 | Anhänger Klasse BE und B96 | `anhaenger-klasse-be-b96` | Fahrausbildung für das Fahren von Pkw mit schwerem Anhänger, Wohnwagen oder Pferdeanhänger. |
| 9 | Lkw Klasse C und CE | `lkw-klasse-c-ce` | Ausbildung für Lastkraftwagen und Lkw-Züge, auch als Grundlage für den Beruf des Kraftfahrers. |
| 10 | Bus Klasse D und DE | `bus-klasse-d-de` | Fahrausbildung für Omnibusse mit mehr als acht Fahrgastplätzen sowie Busse mit Anhänger. |
| 11 | Traktor Klasse L und T | `traktor-klasse-l-t` | Führerscheinausbildung für land- und forstwirtschaftliche Zugmaschinen und Arbeitsmaschinen. |
| 12 | Berufskraftfahrer-Qualifikation | `berufskraftfahrer-qualifikation` | Grundqualifikation und Weiterbildung nach Code 95 für Lkw- und Busfahrer im gewerblichen Güter- und Personenverkehr. |
| 13 | Online-Theorieunterricht | `online-theorieunterricht` | Digitaler Theorieunterricht per Videokonferenz oder Lern-App für flexibles Lernen von zu Hause. |
| 14 | Sonderfahrten | `sonderfahrten` | Pflichtfahrten auf Überlandstraßen, Autobahnen und bei Dunkelheit zur Vorbereitung auf die praktische Prüfung. |
| 15 | Auffrischungsstunden | `auffrischungsstunden` | Fahrstunden für Wiedereinsteiger, Senioren und Verkehrsteilnehmer, die nach langer Pause wieder sicher fahren möchten. |
| 16 | Barrierefreie Fahrausbildung | `barrierefreie-fahrausbildung` | Fahrschulausbildung für Menschen mit körperlicher Einschränkung auf Fahrzeugen mit behindertengerechten Umbauten. |
| 17 | Fremdsprachige Fahrausbildung | `fremdsprachige-fahrausbildung` | Theorieunterricht und Prüfungsvorbereitung in Fremdsprachen für Fahrschüler mit geringen Deutschkenntnissen. |
| 18 | MPU-Vorbereitung | `mpu-vorbereitung` | Beratung und Vorbereitung auf die Medizinisch-Psychologische Untersuchung zur Wiedererlangung der Fahrerlaubnis. |
| 19 | Aufbauseminar für Fahranfänger | `aufbauseminar-fahranfaenger` | Seminare für Fahranfänger in der Probezeit nach Verkehrsverstößen zur Verbesserung des Fahrverhaltens. |
| 20 | Fahrsicherheitstraining | `fahrsicherheitstraining` | Praxistraining zum Beherrschen kritischer Fahrsituationen wie Notbremsung, Ausweichen und Fahren auf rutschiger Fahrbahn. |


**Durchsicht:** Passt zur Branche. Gering: *MPU-Vorbereitung* (Nr. 18) bieten meist Verkehrspsychologen an, nicht Fahrschulen; streichen oder so stehen lassen, wenn das Portal Fahrschulen mit diesem Angebot listen soll.

### Malerfinder.de (ID 33)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Innenanstrich | `innenanstrich` | Malerarbeiten an Wänden und Decken in Wohnräumen, Büros und Gewerbeflächen mit Dispersions-, Silikat- und Spezialfarben. |
| 2 | Fassadenanstrich | `fassadenanstrich` | Anstrich und Renovierung von Außenfassaden mit wetterbeständigen Farben zum Schutz und zur optischen Aufwertung des Gebäudes. |
| 3 | Tapezierarbeiten | `tapezierarbeiten` | Fachgerechtes Anbringen von Raufaser-, Vlies-, Mustertapeten und Fototapeten inklusive Untergrundvorbereitung. |
| 4 | Fenster- und Türenlackierung | `fenster-und-tuerenlackierung` | Lackieren und Streichen von Holzfenstern, Haustüren und Zimmertüren für dauerhaften Wetter- und Verschleißschutz. |
| 5 | Möbellackierung | `moebellackierung` | Neulackierung und Aufarbeitung von Möbeln, Küchenfronten und Einbauschränken in Wunschfarbe und Oberflächenstruktur. |
| 6 | Heizkörperlackierung | `heizkoerperlackierung` | Professionelles Lackieren von Heizkörpern und Rohren mit hitzebeständigen Speziallacken. |
| 7 | Wärmedämmverbundsystem | `waermedaemmverbundsystem` | Planung und Ausführung von Fassadendämmung mit Dämmplatten, Armierung und Oberputz zur Senkung der Heizkosten. |
| 8 | Putz- und Stuckarbeiten | `putz-und-stuckarbeiten` | Innen- und Außenputz, Ausbesserungen sowie Anbringen und Restaurieren von Stuckleisten und Rosetten. |
| 9 | Spachtel- und Kreativtechniken | `spachtel-und-kreativtechniken` | Dekorative Wandgestaltung mit Wischtechnik, Lasur, Marmorputz, Betonoptik und Venezianischem Spachtel. |
| 10 | Wandmalerei | `wandmalerei` | Künstlerische Wandbilder, Motivmalerei und großformatige Murals für Wohnräume, Kinderzimmer, Gastronomie und Fassaden. |
| 11 | Trockenbau | `trockenbau` | Einbau von Ständerwänden, abgehängten Decken und Verkleidungen aus Gipskarton einschließlich Verspachtelung. |
| 12 | Bodenbeschichtung | `bodenbeschichtung` | Fugenlose Beschichtungen aus Epoxidharz oder Polyurethan für Garagen, Werkstätten, Industriehallen und Keller. |
| 13 | Bodenbelagsverlegung | `bodenbelagsverlegung` | Verlegen von Laminat, Vinyl, Parkett, Teppich und Linoleum samt Untergrundvorbereitung und Sockelleisten. |
| 14 | Schimmelsanierung | `schimmelsanierung` | Entfernung von Schimmelbefall, Behandlung der Ursachen und anschließender Schutzanstrich von Wänden und Decken. |
| 15 | Brand- und Wasserschadensanierung | `brand-und-wasserschadensanierung` | Instandsetzung von Wänden und Decken nach Feuer-, Rauch- oder Wasserschäden bis zur fertigen Oberfläche. |
| 16 | Brandschutzbeschichtung | `brandschutzbeschichtung` | Auftragen von Brandschutzanstrichen auf Stahl, Holz und Wänden zur Erfüllung baurechtlicher Brandschutzanforderungen. |
| 17 | Korrosionsschutz | `korrosionsschutz` | Entrosten, Grundieren und Beschichten von Stahlkonstruktionen, Geländern und Metallbauteilen gegen Rostbildung. |
| 18 | Betonsanierung | `betonsanierung` | Instandsetzung beschädigter Betonflächen mit Rissverfüllung, Reprofilierung und schützender Oberflächenbeschichtung. |
| 19 | Graffitientfernung | `graffitientfernung` | Rückstandslose Entfernung von Graffiti und Schmierereien sowie vorbeugende Anti-Graffiti-Beschichtung von Fassaden. |
| 20 | Denkmalpflege und Restaurierung | `denkmalpflege-und-restaurierung` | Restauratorische Malerarbeiten an historischen Gebäuden, Wandmalereien und Fassaden nach denkmalpflegerischen Vorgaben. |


**Durchsicht:** Passt zur Branche, keine echten Überschneidungen. Gering: *Trockenbau* (Nr. 11) und *Bodenbelagsverlegung* (Nr. 13) sind Nebengewerke, die viele Malerbetriebe aber anbieten.

### Gerüstabauer.GmbH (ID 37)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Fassadengerüst | `fassadengeruest` | Aufbau und Vermietung von Fassadengerüsten für Neubau, Sanierung, Putz- und Malerarbeiten an Gebäudefronten. |
| 2 | Modulgerüst | `modulgeruest` | Schneller und flexibler Aufbau von Modulgerüsten für komplexe Gebäudeformen und hohe Lasten. |
| 3 | Rahmengerüst | `rahmengeruest` | Montage von Rahmengerüsten als wirtschaftliche Standardlösung für regelmäßige Fassaden. |
| 4 | Rollgerüst | `rollgeruest` | Bereitstellung und Aufbau fahrbarer Rollgerüste für Arbeiten im Innen- und Außenbereich. |
| 5 | Fahrbares Arbeitsgerüst | `fahrbares-arbeitsgeruest` | Mobile Arbeitsgerüste für kurzfristige Einsätze in Hallen, Treppenhäusern und auf ebenen Flächen. |
| 6 | Dachgerüst | `dachgeruest` | Dachfanggerüste und Dachdeckergerüste zur Absturzsicherung bei Dacharbeiten. |
| 7 | Schutzgerüst | `schutzgeruest` | Schutzgerüste mit Fangnetzen und Schutzdächern zur Sicherung von Personen und Verkehrsflächen. |
| 8 | Raumgerüst | `raumgeruest` | Flächendeckende Raumgerüste für Arbeiten in Hallen, Kirchen und großen Innenräumen. |
| 9 | Traggerüst | `traggeruest` | Planung und Aufbau von Traggerüsten zur Abstützung von Schalungen und Bauteilen im Betonbau. |
| 10 | Hängegerüst | `haengegeruest` | Abgehängte Gerüste für Arbeiten an Brücken, Decken und schwer zugänglichen Bauwerken. |
| 11 | Treppenturm | `treppenturm` | Treppentürme als sichere Zugänge und Fluchtwege für Baustellen und Veranstaltungen. |
| 12 | Wetterschutzdach | `wetterschutzdach` | Einhausungen und Wetterschutzdächer, die Baustellen witterungsunabhängig und trocken halten. |
| 13 | Gerüstverkleidung und Planen | `geruestverkleidung-planen` | Montage von Gerüstplanen, Netzen und Werbebannern zum Schutz vor Staub, Wind und Blicken. |
| 14 | Industriegerüst | `industriegeruest` | Spezialgerüste für Kraftwerke, Raffinerien, Anlagenbau und Revisionen in der Industrie. |
| 15 | Schiffsgerüst | `schiffsgeruest` | Gerüstbau an Schiffsrümpfen und in Werften für Wartung, Schweiß- und Lackierarbeiten. |
| 16 | Tribünen- und Bühnengerüst | `tribuenen-buehnengeruest` | Auf- und Abbau von Tribünen, Bühnen und Event-Konstruktionen für Veranstaltungen. |
| 17 | Gerüstvermietung | `geruestvermietung` | Zeitlich begrenzte Vermietung von Gerüstmaterial und Zubehör für Bauprojekte jeder Größe. |
| 18 | Gerüstplanung und Statik | `geruestplanung-statik` | Planung, statische Berechnung und Genehmigungsunterlagen für Sonder- und Regelgerüste. |
| 19 | Gerüstprüfung und Abnahme | `geruestpruefung-abnahme` | Sicherheitsprüfung, Abnahme und Dokumentation von Gerüsten durch befähigte Personen. |
| 20 | Gerüstbau für Denkmalpflege | `geruestbau-denkmalpflege` | Schonender Gerüstbau an denkmalgeschützten Gebäuden, Kirchen und historischen Fassaden. |


**Durchsicht:** **Überschneidung:** *Rollgerüst* (Nr. 4) und *Fahrbares Arbeitsgerüst* (Nr. 5) meinen dasselbe; eine der beiden streichen. Die Liste mischt außerdem Gerüstsysteme (Modul-, Rahmengerüst) mit Einsatzzwecken (Fassaden-, Dachgerüst). Das ist vertretbar, sollte aber bewusst so gewollt sein.

### Metallbauer.io (ID 38)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Treppenbau | `treppenbau` | Planung, Fertigung und Montage von Stahl-, Edelstahl- und Aluminiumtreppen für Innen- und Außenbereiche. |
| 2 | Geländerbau | `gelaenderbau` | Anfertigung und Montage von Geländern und Handläufen aus Metall für Treppen, Terrassen und Gebäude. |
| 3 | Balkonbau | `balkonbau` | Herstellung und Anbau von Stahl- und Aluminiumbalkonen, Vorstellbalkonen und Austritten. |
| 4 | Toranlagen | `toranlagen` | Fertigung und Einbau von Einfahrtstoren, Schiebetoren und automatischen Toranlagen aus Metall. |
| 5 | Zaunbau | `zaunbau` | Metallzäune, Gitterzäune und Sichtschutzelemente für Privatgrundstücke, Gewerbe und Industrie. |
| 6 | Stahlbau | `stahlbau` | Tragende Stahlkonstruktionen für Hallen, Bühnen, Anbauten und Gewerbebauten. |
| 7 | Edelstahlverarbeitung | `edelstahlverarbeitung` | Fertigung von Bauteilen und Sonderanfertigungen aus Edelstahl für Gewerbe, Gastronomie und Architektur. |
| 8 | Aluminiumbau | `aluminiumbau` | Konstruktionen und Bauteile aus Aluminium, leicht und korrosionsbeständig gefertigt. |
| 9 | Metall-Fassadenbau | `metall-fassadenbau` | Metall-Glas-Fassaden, Pfosten-Riegel-Konstruktionen und Fassadenverkleidungen aus Metall. |
| 10 | Vordächer und Überdachungen | `vordaecher-ueberdachungen` | Vordächer, Carports und Überdachungen aus Stahl, Edelstahl oder Aluminium mit Glas- oder Blecheindeckung. |
| 11 | Schweißarbeiten | `schweissarbeiten` | Fachgerechte Schweißarbeiten in der Werkstatt und auf der Baustelle, auch nach Zertifizierungsvorgaben. |
| 12 | Kunstschmiede | `kunstschmiede` | Handgeschmiedete Zierelemente, Gitter und individuelle Schmiedearbeiten nach Kundenwunsch. |
| 13 | Metallrestaurierung | `metallrestaurierung` | Aufarbeitung und Instandsetzung historischer Metallobjekte, Gitter und Bauteile im Denkmalbereich. |
| 14 | Brandschutzelemente | `brandschutzelemente` | Brandschutztüren, Feuerschutzabschlüsse und Brandschutzverglasungen aus Stahl und Aluminium. |
| 15 | Metalltüren | `metalltueren` | Stahltüren, Aluminiumtüren und Glas-Metall-Türen für Haus, Gewerbe und Industrie. |
| 16 | Einbruchschutz | `einbruchschutz` | Metallische Sicherungen wie Fenstergitter, Sicherheitstüren und Panzerriegel gegen Einbruch. |
| 17 | Laserschneiden | `laserschneiden` | Präzise Zuschnitte von Blechen und Profilen mittels Laser nach Zeichnung oder Muster. |
| 18 | Blechumformung | `blechumformung` | Abkanten, Biegen und Umformen von Blechen zu Gehäusen, Verkleidungen und Bauteilen. |
| 19 | Oberflächenbeschichtung | `oberflaechenbeschichtung` | Pulverbeschichten, Verzinken und Lackieren von Metallteilen als dauerhafter Korrosionsschutz. |
| 20 | Metallmöbel | `metallmoebel` | Individuell gefertigte Möbel und Einrichtungsgegenstände aus Stahl, Edelstahl und Aluminium. |


**Durchsicht:** Passt zur Branche. Gering: *Einbruchschutz* und *Metalltüren* überschneiden sich teilweise mit *Brandschutzelemente* bzw. *Toranlagen*.

### Tierarztportal.com (ID 43)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Fachtierarzt für Kleintiere | `fachtierarzt-kleintiere` | Tierärzte mit der Fachtierarztanerkennung für Kleintiere betreuen Hunde, Katzen und andere Heimtiere medizinisch. |
| 2 | Fachtierarzt für Pferde | `fachtierarzt-pferde` | Fachtierärzte für Pferde bieten Diagnostik, Behandlung und Vorsorge für Sport-, Freizeit- und Zuchtpferde an. |
| 3 | Fachtierarzt für Rinder | `fachtierarzt-rinder` | Fachtierärzte für Rinder betreuen Milch- und Fleischrinderbestände bei Bestandsbetreuung, Fruchtbarkeit und Krankheiten. |
| 4 | Fachtierarzt für Schweine | `fachtierarzt-schweine` | Fachtierärzte für Schweine unterstützen Zucht- und Mastbetriebe bei Tiergesundheit, Hygiene und Bestandsbetreuung. |
| 5 | Fachtierarzt für Geflügel | `fachtierarzt-gefluegel` | Fachtierärzte für Geflügel betreuen Hühner, Puten, Enten und Gänse in Betrieben und in der Hobbyhaltung. |
| 6 | Fachtierarzt für Reptilien | `fachtierarzt-reptilien` | Fachtierärzte für Reptilien behandeln Schildkröten, Echsen und Schlangen und beraten zu Haltung und Ernährung. |
| 7 | Zier-, Zoo- und Wildvögel | `zier-zoo-und-wildvoegel` | Fachtierärzte für Zier-, Zoo- und Wildvögel versorgen Ziervögel, Zoovögel und verletzte Wildvögel. |
| 8 | Fachtierarzt für Fische | `fachtierarzt-fische` | Fachtierärzte für Fische betreuen Teichanlagen, Aquakulturen und Zierfischbestände bei Krankheiten und Haltungsfragen. |
| 9 | Tierärztliche Chirurgie | `tieraerztliche-chirurgie` | Chirurgisch spezialisierte Tierärzte führen Weichteil- und Knochenoperationen bei verschiedenen Tierarten durch. |
| 10 | Innere Medizin | `innere-medizin` | Fachtierärzte für Innere Medizin diagnostizieren und behandeln Erkrankungen der inneren Organe bei Tieren. |
| 11 | Anästhesiologie | `anaesthesiologie` | Spezialisierte Tierärzte planen und überwachen Narkosen und Schmerztherapie bei Operationen und Untersuchungen. |
| 12 | Dermatologie | `dermatologie` | Tierärztliche Dermatologie befasst sich mit Haut-, Fell- und Ohrerkrankungen wie Allergien und Parasitenbefall. |
| 13 | Radiologie | `radiologie` | Tierärztliche Radiologie bietet Röntgen, Ultraschall und weitere bildgebende Verfahren zur Diagnose bei Tieren. |
| 14 | Verhaltenskunde | `verhaltenskunde` | Tierärzte für Verhaltenskunde beraten und behandeln bei Verhaltensauffälligkeiten wie Aggression, Angst und Unsauberkeit. |
| 15 | Zahnheilkunde | `zahnheilkunde` | Tierärztliche Zahnheilkunde umfasst Zahnbehandlung, Zahnsanierung und Kieferchirurgie bei Heim- und Nutztieren. |
| 16 | Akupunktur | `akupunktur` | Tierärzte mit Zusatzbezeichnung Akupunktur setzen Nadeln und Verfahren der Akupunktur zur Schmerz- und Funktionstherapie ein. |
| 17 | Homöopathie | `homoeopathie` | Tierärzte mit Zusatzbezeichnung Homöopathie behandeln Tiere ergänzend mit homöopathischen Arzneimitteln. |
| 18 | Physiotherapie | `physiotherapie` | Tierärztliche Physiotherapie unterstützt die Rehabilitation nach Verletzungen und Operationen sowie bei chronischen Leiden. |
| 19 | Labordiagnostik | `labordiagnostik` | Tierärzte für Labordiagnostik untersuchen Blut-, Gewebe- und Kotproben zur Abklärung von Krankheiten bei Tieren. |
| 20 | Tierernährung und Diätetik | `tierernaehrung-und-diaetetik` | Fachtierärzte für Tierernährung und Diätetik erstellen Fütterungspläne und beraten bei diätetischer Behandlung von Tieren. |


**Durchsicht:** Gesundheitsportal. Die Liste mischt zwei Achsen: Tierarten (*Fachtierarzt für Kleintiere, Pferde, Rinder …*) und Fachgebiete (*Innere Medizin, Chirurgie, Dermatologie …*). Ein Betrieb kann beides wählen, aber Besucher finden einen Kleintier-Internisten auf zwei Wegen. **Benennung uneinheitlich:** Nr. 7 *Zier-, Zoo- und Wildvögel* ohne das Präfix *Fachtierarzt für*. *Homöopathie* (Nr. 16) ist als Zusatzbezeichnung nicht mehr in allen Landestierärztekammern geführt. Ob jede Bezeichnung in der Weiterbildungsordnung der Kammer vorkommt, lässt sich im Repo nicht prüfen; das gehört vor dem Produktionslauf gegen die WBO abgeglichen.

### Fliesenleger (ID 46)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Bodenfliesen verlegen | `bodenfliesen-verlegen` | Fachgerechte Verlegung von Fliesen auf Boeden in Wohnraeumen, Fluren, Kuechen und Gewerbeflaechen. |
| 2 | Wandfliesen verlegen | `wandfliesen-verlegen` | Sauberes Anbringen von Wandfliesen in Bad, Kueche und anderen Raeumen mit exakten Fugenbildern. |
| 3 | Badezimmer-Komplettsanierung | `badezimmer-komplettsanierung` | Umbau und Modernisierung des gesamten Badezimmers inklusive Fliesenarbeiten und Koordination der Gewerke. |
| 4 | Barrierefreies Bad | `barrierefreies-bad` | Planung und Fliesenarbeiten fuer bodengleiche Duschen und altersgerechte, barrierefreie Badezimmer. |
| 5 | Natursteinverlegung | `natursteinverlegung` | Verlegung von Marmor, Granit, Schiefer und anderen Natursteinen im Innen- und Aussenbereich. |
| 6 | Mosaikverlegung | `mosaikverlegung` | Praezise Verlegung von Glas-, Stein- und Keramikmosaik fuer Waende, Boeden und Pools. |
| 7 | Grossformatfliesen | `grossformatfliesen` | Verlegung von grossformatigen Fliesen und Platten mit speziellen Verlegetechniken fuer ebene Ergebnisse. |
| 8 | Terrassenfliesen und Aussenbelaege | `terrassenfliesen-aussenbelaege` | Frostsichere Fliesen- und Plattenbelaege fuer Terrassen, Balkone, Treppen und Eingangsbereiche. |
| 9 | Balkonabdichtung und Balkonsanierung | `balkonabdichtung-balkonsanierung` | Sanierung und Abdichtung von Balkonen mit neuem Fliesenbelag und fachgerechtem Gefaelleaufbau. |
| 10 | Abdichtung im Verbund | `abdichtung-im-verbund` | Fachgerechte Verbundabdichtung unter Fliesen in Nassraeumen, Duschen und Feuchtbereichen. |
| 11 | Fliesen- und Fugensanierung | `fliesen-fugensanierung` | Erneuerung schadhafter Fugen, Austausch einzelner Fliesen und Aufarbeitung bestehender Fliesenflaechen. |
| 12 | Silikonfugen erneuern | `silikonfugen-erneuern` | Entfernen alter Silikonfugen und fachgerechtes Neuverfugen elastischer Anschluss- und Dehnungsfugen. |
| 13 | Estrich- und Untergrundvorbereitung | `estrich-untergrundvorbereitung` | Vorbereitung tragfaehiger Untergruende durch Spachteln, Grundieren und Ausgleichen vor dem Fliesenlegen. |
| 14 | Fliesen auf Fliesen verlegen | `fliesen-auf-fliesen-verlegen` | Neue Fliesen direkt auf vorhandenen Belag verlegen, ohne aufwendiges Entfernen der alten Fliesen. |
| 15 | Fussbodenheizung und Fliesen | `fussbodenheizung-fliesen` | Fliesenverlegung auf Fussbodenheizungen mit geeigneten flexiblen Klebern und passender Aufheizplanung. |
| 16 | Treppenverkleidung mit Fliesen | `treppenverkleidung-fliesen` | Belegen von Innen- und Aussentreppen mit rutschhemmenden Fliesen, Stufenplatten und Sockelleisten. |
| 17 | Kaminofen- und Kamin-Verkleidung | `kamin-verkleidung` | Verkleiden von Kaminen und Kaminoefen mit hitzebestaendigen Fliesen, Kacheln oder Natursteinplatten. |
| 18 | Schwimmbad- und Poolverfliesung | `schwimmbad-poolverfliesung` | Verfliesen von Schwimmbecken, Whirlpools und Wellnessbereichen mit wasserdichten Systemen. |
| 19 | Gewerbliche Fliesenarbeiten | `gewerbliche-fliesenarbeiten` | Fliesenarbeiten in Gastronomie, Hotels, Praxen und Industrie mit hohen Anforderungen an Belastbarkeit und Hygiene. |
| 20 | Fliesen-Demontage und Rueckbau | `fliesen-demontage-rueckbau` | Fachgerechtes Entfernen alter Wand- und Bodenfliesen samt Entsorgung des Bauschutts vor der Neuverlegung. |


**Durchsicht:** Passt zur Branche. **Schreibweise:** Mehrere Namen umschreiben Umlaute, obwohl nur der Slug das soll: *Grossformatfliesen, Terrassenfliesen und Aussenbelaege, Fussbodenheizung und Fliesen, Fliesen-Demontage und Rueckbau*. **Überschneidung:** *Fliesen- und Fugensanierung* gegenüber *Silikonfugen erneuern*.

### Gartenbauer (ID 47)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Gartengestaltung | `gartengestaltung` | Planung und Gestaltung privater Gärten nach individuellen Wünschen, von der ersten Skizze bis zur fertigen Bepflanzung. |
| 2 | Gartenplanung | `gartenplanung` | Erstellung von Entwurfs- und Ausführungsplänen für Gärten, Außenanlagen und Grünflächen mit Kosten- und Bauzeitplanung. |
| 3 | Gartenpflege | `gartenpflege` | Regelmäßige Pflege von Beeten, Sträuchern und Rasenflächen für einen dauerhaft gepflegten Garten. |
| 4 | Rasenpflege | `rasenpflege` | Mähen, Vertikutieren, Düngen und Nachsaat für einen dichten und gesunden Rasen. |
| 5 | Rasenanlage | `rasenanlage` | Neuanlage von Rasenflächen durch Ansaat oder Verlegen von Rollrasen inklusive Bodenvorbereitung. |
| 6 | Baumpflege | `baumpflege` | Fachgerechter Kronenschnitt, Kroneneinkürzung und Kronensicherung zur Erhaltung vitaler und verkehrssicherer Bäume. |
| 7 | Baumfällung | `baumfaellung` | Kontrollierte Fällung von Bäumen, auch an schwer zugänglichen Standorten, inklusive Abtransport des Schnittguts. |
| 8 | Heckenschnitt | `heckenschnitt` | Formgerechter Schnitt und Verjüngung von Hecken, Sträuchern und Gehölzen zur richtigen Jahreszeit. |
| 9 | Pflasterarbeiten | `pflasterarbeiten` | Verlegen von Pflastersteinen für Wege, Einfahrten und Hofflächen mit tragfähigem Unterbau. |
| 10 | Terrassenbau | `terrassenbau` | Bau von Terrassen aus Naturstein, Beton, Holz oder WPC mit fachgerechtem Unterbau und Entwässerung. |
| 11 | Zaunbau | `zaunbau` | Errichtung von Zäunen und Sichtschutzanlagen aus Holz, Metall oder Kunststoff samt Tor- und Fundamentarbeiten. |
| 12 | Natursteinmauer | `natursteinmauer` | Bau von Trockenmauern, Stützmauern und Gabionen aus Naturstein zur Hangbefestigung und Gartengestaltung. |
| 13 | Teichbau | `teichbau` | Anlage von Gartenteichen, Schwimmteichen und Bachläufen mit Folien- oder Tonabdichtung und passender Technik. |
| 14 | Bewässerungsanlage | `bewaesserungsanlage` | Planung und Einbau automatischer Bewässerungssysteme und Regenwassernutzung für Rasen, Beete und Pflanzungen. |
| 15 | Gartenbeleuchtung | `gartenbeleuchtung` | Planung und Installation stimmungsvoller und sicherer Außenbeleuchtung für Wege, Terrassen und Pflanzbereiche. |
| 16 | Bepflanzung | `bepflanzung` | Auswahl und Pflanzung von Stauden, Gehölzen und Blumen passend zu Standort, Boden und Gestaltungskonzept. |
| 17 | Dachbegrünung | `dachbegruenung` | Planung und Ausführung extensiver und intensiver Begrünungen für Flachdächer, Garagen und Carports. |
| 18 | Erdarbeiten und Geländemodellierung | `erdarbeiten-gelaendemodellierung` | Bodenaushub, Aufschüttungen, Planierung und Modellierung des Geländes als Grundlage für Gartenanlagen. |
| 19 | Naturgarten und Biotopgestaltung | `naturgarten-biotopgestaltung` | Anlage insektenfreundlicher und naturnaher Gärten mit heimischen Pflanzen, Wildblumenwiesen und Lebensräumen für Tiere. |
| 20 | Winterdienst und Laubentsorgung | `winterdienst-laubentsorgung` | Saisonale Dienste wie Schneeräumung, Streudienst und Laubbeseitigung auf privaten und gewerblichen Grundstücken. |


**Durchsicht:** Passt zur Branche. Gering: *Rasenpflege* gehört eigentlich zu *Gartenpflege*.

### SanitaerFinder (ID 49)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Badsanierung | `badsanierung` | Komplette Modernisierung und Umbau von Badezimmern inklusive Demontage, Leitungsverlegung und Montage aller Sanitärobjekte. |
| 2 | Barrierefreies Bad | `barrierefreies-bad` | Planung und Umbau altersgerechter Bäder mit bodengleichen Duschen, Haltegriffen und unterfahrbaren Waschtischen. |
| 3 | Duschkabinen-Einbau | `duschkabinen-einbau` | Montage und Abdichtung von Duschkabinen, Duschwannen und bodengleichen Duschen einschließlich Anschluss an Wasser und Abfluss. |
| 4 | Badewannen-Einbau | `badewannen-einbau` | Einbau, Austausch und Anschluss von Badewannen, Whirlwannen und freistehenden Wannen fachgerecht und dicht. |
| 5 | WC-Installation | `wc-installation` | Montage von Stand- und Wand-WCs, Dusch-WCs, Urinalen und Unterputzspülkästen sowie Reparatur defekter Spülungen. |
| 6 | Armaturenmontage | `armaturenmontage` | Einbau und Austausch von Wasserhähnen, Thermostatarmaturen und Mischbatterien in Bad und Küche. |
| 7 | Geräteanschluss Waschmaschine und Spüler | `geraeteanschluss-waschmaschine-spueler` | Fachgerechter Wasser- und Abwasseranschluss für Waschmaschinen, Geschirrspüler und Trockner mit Absperrventilen und Siphons. |
| 8 | Wasserleitungsinstallation | `wasserleitungsinstallation` | Neuverlegung, Erweiterung und Austausch von Trinkwasserleitungen aus Kupfer, Edelstahl oder Kunststoff im Haus. |
| 9 | Rohrreinigung | `rohrreinigung` | Beseitigung von Verstopfungen in Abflüssen, Siphons und Leitungen mit Spirale, Hochdruckspülung oder Kanalkamera. |
| 10 | Kanalsanierung | `kanalsanierung` | Reparatur und Erneuerung beschädigter Abwasserleitungen, auch grabenlos, mit vorheriger Kamerainspektion. |
| 11 | Leckortung | `leckortung` | Zerstörungsarme Ortung verdeckter Wasserleitungsschäden mit Thermografie, Gasprüfung und Feuchtemessung. |
| 12 | Sanitär-Notdienst | `sanitaer-notdienst` | Schnelle Hilfe rund um die Uhr bei Rohrbruch, Wasserschaden, überlaufenden Toiletten und akuten Leitungsproblemen. |
| 13 | Warmwasserbereiter | `warmwasserbereiter` | Installation und Austausch von Boilern, Durchlauferhitzern, Warmwasserspeichern und Untertischgeräten. |
| 14 | Wasseraufbereitung | `wasseraufbereitung` | Einbau von Enthärtungsanlagen, Wasserfiltern und Dosiergeräten zum Schutz von Leitungen und Geräten vor Kalk und Schmutz. |
| 15 | Trinkwasserhygiene | `trinkwasserhygiene` | Beprobung, Legionellenprüfung, Spülung und hygienische Sanierung von Trinkwasseranlagen nach Trinkwasserverordnung. |
| 16 | Regenwassernutzung | `regenwassernutzung` | Planung und Installation von Zisternen, Pumpen und Leitungen zur Nutzung von Regenwasser für Garten und Toilettenspülung. |
| 17 | Hebeanlagen und Pumpen | `hebeanlagen-und-pumpen` | Einbau und Wartung von Abwasserhebeanlagen, Schmutzwasserpumpen und Druckerhöhungsanlagen für Keller und Bäder. |
| 18 | Rückstauschutz | `rueckstauschutz` | Einbau und Prüfung von Rückstauklappen und Rückstausicherungen, die das Eindringen von Kanalabwasser in Gebäude verhindern. |
| 19 | Gasinstallation | `gasinstallation` | Verlegung, Anschluss und Dichtheitsprüfung von Gasleitungen und Gasgeräten durch zugelassene Installationsbetriebe. |
| 20 | Heizungsinstallation | `heizungsinstallation` | Einbau, Austausch und Wartung von Heizkörpern, Heizkesseln und Heizungsleitungen im Zusammenspiel mit der Sanitärtechnik. |


**Durchsicht:** Passt zur Branche (SHK). Keine Überschneidungen von Gewicht. Hinweis: Lokal gibt es mit ID 28 (SanitärFinden) ein zweites Sanitär-Portal, das schon Kategorien hat; die Listen beider Portale sind unabhängig voneinander entstanden.

### ApothekeFinden (ID 50)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Naturheilverfahren und Homöopathie | `naturheilverfahren-und-homoeopathie` | Apotheken mit Zusatzqualifikation für pflanzliche Arzneimittel, Naturheilverfahren und homöopathische Beratung. |
| 2 | Prävention und Gesundheitsförderung | `praevention-und-gesundheitsfoerderung` | Apotheken mit Weiterbildung in Vorsorge, Gesundheitsaufklärung und Programmen zur Förderung eines gesunden Lebensstils. |
| 3 | Ernährungsberatung | `ernaehrungsberatung` | Apotheken mit qualifizierter Beratung zu gesunder Ernährung, Nahrungsergänzung und ernährungsbedingten Beschwerden. |
| 4 | Geriatrische Pharmazie | `geriatrische-pharmazie` | Apotheken mit Weiterbildung zur Arzneimitteltherapie älterer Menschen, etwa bei Mehrfachmedikation und Verträglichkeitsfragen. |
| 5 | Onkologische Pharmazie | `onkologische-pharmazie` | Apotheken mit Weiterbildung zur Versorgung und Beratung von Krebspatienten, einschließlich Begleittherapie und Nebenwirkungsmanagement. |
| 6 | Klinische Pharmazie | `klinische-pharmazie` | Apotheken mit Weiterbildung in patientenorientierter Arzneimitteltherapie und der Optimierung von Medikationsplänen. |
| 7 | Krankenhauspharmazie | `krankenhauspharmazie` | Krankenhausapotheken, die Kliniken mit Arzneimitteln versorgen und Stationen pharmazeutisch betreuen. |
| 8 | Arzneimittelinformation | `arzneimittelinformation` | Apotheken mit Weiterbildung zur Recherche, Bewertung und Weitergabe unabhängiger Informationen über Arzneimittel. |
| 9 | Pharmazeutische Analytik und Technologie | `pharmazeutische-analytik-und-technologie` | Apotheken mit Weiterbildung in Arzneimittelprüfung, Qualitätssicherung und pharmazeutischer Herstellungstechnik. |
| 10 | Toxikologie und Ökologie | `toxikologie-und-oekologie` | Apotheken mit Weiterbildung zu Vergiftungen, Schadstoffen und den Umweltwirkungen von Arzneimitteln. |
| 11 | Medikationsanalyse | `medikationsanalyse` | Apotheken, die die gesamte Medikation von Patienten prüfen und Wechselwirkungen sowie Anwendungsprobleme erkennen. |
| 12 | Rezepturherstellung | `rezepturherstellung` | Apotheken, die individuelle Arzneimittel wie Salben, Kapseln und Lösungen nach ärztlicher Verordnung selbst anfertigen. |
| 13 | Impfen in der Apotheke | `impfen-in-der-apotheke` | Apotheken, die nach entsprechender Schulung Schutzimpfungen anbieten und zu Impfungen beraten. |
| 14 | Botendienst | `botendienst` | Apotheken, die Arzneimittel nach Hause liefern, etwa für mobilitätseingeschränkte oder kranke Menschen. |
| 15 | Versandapotheke | `versandapotheke` | Apotheken mit Versandhandelserlaubnis für den Vertrieb apothekenpflichtiger und rezeptpflichtiger Arzneimittel per Post. |
| 16 | Heimversorgung | `heimversorgung` | Apotheken, die Alten- und Pflegeheime mit Arzneimitteln beliefern und die Heimbewohner pharmazeutisch betreuen. |
| 17 | Notdienstapotheke | `notdienstapotheke` | Apotheken, die im Nacht-, Wochenend- und Feiertagsdienst die dringende Arzneimittelversorgung sicherstellen. |
| 18 | Reisemedizinische Beratung | `reisemedizinische-beratung` | Apotheken mit Beratung zu Reiseimpfungen, Malariaprophylaxe und der passenden Reiseapotheke. |
| 19 | Diabetesberatung | `diabetesberatung` | Apotheken mit Beratung für Menschen mit Diabetes, etwa zu Blutzuckermessung, Insulinanwendung und Medikation. |
| 20 | Hilfsmittelversorgung | `hilfsmittelversorgung` | Apotheken, die Hilfsmittel wie Inkontinenzprodukte, Kompressionsstrümpfe und Blutdruckmessgeräte abgeben und anpassen. |


**Durchsicht:** Gesundheitsportal. Die Liste mischt Fachapotheker-Gebiete (*Toxikologie und Ökologie, Klinische Pharmazie, Krankenhauspharmazie, Pharmazeutische Analytik und Technologie, Arzneimittelinformation*) mit Leistungen öffentlicher Apotheken (*Botendienst, Impfen, Heimversorgung*). **Passt nicht zur Branche:** *Krankenhauspharmazie* und *Pharmazeutische Analytik und Technologie* wählt eine öffentliche Apotheke nicht für sich, *Toxikologie und Ökologie* kaum. *Notdienstapotheke* ist kein Merkmal einer Apotheke, sondern ein Wechseldienst. Empfehlung: diese Einträge streichen.

### Solar - Photovoltaik (ID 51)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Photovoltaik-Dachanlage | `photovoltaik-dachanlage` | Planung und Montage von Photovoltaikanlagen auf Schraeg- und Flachdaechern fuer Privathaushalte und Unternehmen. |
| 2 | Freiflaechen-Solaranlage | `freiflaechen-solaranlage` | Errichtung von Solarparks und Freiflaechenanlagen auf Wiesen, Konversionsflaechen und landwirtschaftlichen Grundstuecken. |
| 3 | Balkonkraftwerk | `balkonkraftwerk` | Beratung, Lieferung und Installation von steckerfertigen Mini-Solaranlagen fuer Balkon, Terrasse und Fassade. |
| 4 | Stromspeicher | `stromspeicher` | Auslegung und Einbau von Batteriespeichern zur Steigerung des Eigenverbrauchs von Solarstrom. |
| 5 | Wallbox und Ladeinfrastruktur | `wallbox-ladeinfrastruktur` | Installation von Wallboxen und Ladepunkten fuer Elektrofahrzeuge, abgestimmt auf die Photovoltaikanlage. |
| 6 | Solarthermie | `solarthermie` | Planung und Installation von Solarkollektoren zur Warmwasserbereitung und Heizungsunterstuetzung. |
| 7 | Gewerbliche Photovoltaikanlage | `gewerbliche-photovoltaikanlage` | Solaranlagen fuer Gewerbe, Industrie und Gewerbehallen mit Fokus auf Eigenverbrauch und Wirtschaftlichkeit. |
| 8 | Landwirtschaftliche Solaranlage | `landwirtschaftliche-solaranlage` | Photovoltaiklösungen für Stallungen, Scheunen und Hofstellen sowie Agri-Photovoltaik für landwirtschaftliche Betriebe. |
| 9 | Agri-Photovoltaik | `agri-photovoltaik` | Planung von Solaranlagen, die Stromerzeugung und landwirtschaftliche Nutzung auf derselben Flaeche kombinieren. |
| 10 | Solarcarport | `solarcarport` | Bau von Carports und Ueberdachungen mit integrierten Solarmodulen fuer Stellplaetze und Firmenparkplaetze. |
| 11 | Indach-Photovoltaik | `indach-photovoltaik` | Dachintegrierte Solarsysteme, die die Dacheindeckung ersetzen und optisch geschlossen wirken. |
| 12 | Fassaden-Photovoltaik | `fassaden-photovoltaik` | Planung und Montage von Solarmodulen an Gebaeudefassaden zur Stromerzeugung auf vertikalen Flaechen. |
| 13 | Solaranlagen-Wartung | `solaranlagen-wartung` | Regelmaessige Inspektion, Wartung und Instandhaltung von Photovoltaikanlagen fuer dauerhaft hohe Ertraege. |
| 14 | Solaranlagen-Reparatur | `solaranlagen-reparatur` | Fehlersuche und Behebung von Stoerungen an Modulen, Wechselrichtern, Verkabelung und Speichersystemen. |
| 15 | Solarmodul-Reinigung | `solarmodul-reinigung` | Fachgerechte Reinigung von Solarmodulen zur Entfernung von Schmutz, Moos und Vogelkot fuer bessere Ertraege. |
| 16 | Anlagenerweiterung und Repowering | `anlagenerweiterung-repowering` | Erweiterung bestehender Photovoltaikanlagen sowie Austausch alter Module und Wechselrichter fuer mehr Leistung. |
| 17 | Monitoring und Anlagenueberwachung | `monitoring-anlagenueberwachung` | Einrichtung von Ertragsueberwachung und Fernueberwachung zur schnellen Erkennung von Leistungsabfaellen. |
| 18 | Energiemanagementsystem | `energiemanagementsystem` | Intelligente Steuerung von Solarstrom, Speicher, Waermepumpe und Verbrauchern zur Optimierung des Eigenverbrauchs. |
| 19 | Photovoltaik mit Waermepumpe | `photovoltaik-waermepumpe` | Kombinierte Planung von Solaranlage und Waermepumpe fuer ein effizientes, weitgehend strombasiertes Heizsystem. |
| 20 | Solarberatung und Foerdermittel | `solarberatung-foerdermittel` | Wirtschaftlichkeitsberechnung, Beratung zu Foerderprogrammen, Einspeiseverguetung und Anmeldung beim Netzbetreiber. |


**Durchsicht:** Passt zur Branche. **Schreibweise:** In den Namen fehlen Umlaute: *Freiflaechen-Solaranlage, Monitoring und Anlagenueberwachung, Photovoltaik mit Waermepumpe, Solarberatung und Foerdermittel*. Gering: *Monitoring und Anlagenueberwachung* und *Energiemanagementsystem* liegen nah beieinander.

### Unfallchirurgie in der Nähe (ID 52)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Spezielle Unfallchirurgie | `spezielle-unfallchirurgie` | Operative und konservative Behandlung von Knochenbrüchen, Gelenkverletzungen und Weichteilverletzungen nach Unfällen. |
| 2 | Durchgangsarzt (D-Arzt) | `durchgangsarzt-d-arzt` | Berufsgenossenschaftliche Erstversorgung und Steuerung des Heilverfahrens bei Arbeits-, Wege- und Schulunfällen. |
| 3 | Handchirurgie | `handchirurgie` | Behandlung von Verletzungen, Erkrankungen und Fehlbildungen an Hand und Handgelenk, etwa Sehnen-, Nerven- und Knochenverletzungen. |
| 4 | Schulterchirurgie | `schulterchirurgie` | Diagnostik und Therapie von Schulterverletzungen wie Schulterluxation, Rotatorenmanschettenriss und Schlüsselbeinbruch. |
| 5 | Ellenbogenchirurgie | `ellenbogenchirurgie` | Behandlung von Ellenbogenbrüchen, Bandverletzungen und Sehnenabrissen am Ellenbogengelenk. |
| 6 | Hüftchirurgie | `hueftchirurgie` | Versorgung von Hüftverletzungen und Hüfterkrankungen, etwa Oberschenkelhalsbruch, Beckenbruch und Gelenkersatz an der Hüfte. |
| 7 | Kniechirurgie | `kniechirurgie` | Behandlung von Kniegelenkverletzungen wie Kreuzband-, Meniskus- und Knorpelschäden sowie Kniescheibenverletzungen. |
| 8 | Fuß- und Sprunggelenkchirurgie | `fuss-und-sprunggelenkchirurgie` | Therapie von Verletzungen und Fehlstellungen an Fuß und Sprunggelenk, etwa Knöchelbrüchen, Bänderrissen und Achillessehnenrissen. |
| 9 | Wirbelsäulenchirurgie | `wirbelsaeulenchirurgie` | Versorgung unfallbedingter Wirbelsäulenverletzungen wie Wirbelkörperbrüche sowie operative Stabilisierung der Wirbelsäule. |
| 10 | Sportmedizin | `sportmedizin` | Betreuung und Behandlung von Sportverletzungen sowie Beratung zu Belastung, Prävention und Wiedereinstieg in den Sport. |
| 11 | Notfallmedizin | `notfallmedizin` | Akutversorgung von Schwerverletzten und Notfallpatienten, einschließlich Erstbehandlung in der Notaufnahme und im Rettungsdienst. |
| 12 | Chirotherapie | `chirotherapie` | Manuelle Diagnostik und Behandlung von Funktionsstörungen des Bewegungsapparates, insbesondere an Wirbelsäule und Gelenken. |
| 13 | Physikalische Therapie | `physikalische-therapie` | Anwendung von Wärme, Kälte, Elektrotherapie und Bewegungstherapie zur Behandlung von Verletzungsfolgen und Schmerzen. |
| 14 | Spezielle Schmerztherapie | `spezielle-schmerztherapie` | Behandlung akuter und chronischer Schmerzen nach Verletzungen und Operationen mit medikamentösen und interventionellen Verfahren. |
| 15 | Akupunktur | `akupunktur` | Ergänzende Schmerzbehandlung bei Beschwerden des Bewegungsapparates, etwa nach Verletzungen oder bei chronischen Gelenkschmerzen. |
| 16 | Osteologie | `osteologie` | Diagnostik und Therapie von Knochenerkrankungen wie Osteoporose, die das Risiko für Knochenbrüche erhöhen. |
| 17 | Röntgendiagnostik | `roentgendiagnostik` | Fachgebundene bildgebende Diagnostik des Skeletts zur Beurteilung von Knochenbrüchen, Gelenkschäden und Heilungsverlauf. |
| 18 | Chirurgische Wundbehandlung | `chirurgische-wundbehandlung` | Versorgung von Schnitt-, Platz- und Bisswunden sowie Behandlung chronischer und komplizierter Wunden nach Verletzungen. |
| 19 | Rehabilitationswesen | `rehabilitationswesen` | Planung und Begleitung der Rehabilitation nach Unfällen und Operationen zur Wiederherstellung von Beweglichkeit und Arbeitsfähigkeit. |
| 20 | Unfallchirurgische Begutachtung | `unfallchirurgische-begutachtung` | Erstellung ärztlicher Gutachten zu Unfallfolgen für Berufsgenossenschaften, Versicherungen und Gerichte. |


**Durchsicht:** Gesundheitsportal. **Keine offiziellen WBO-Bezeichnungen:** *Schulter-, Ellenbogen-, Hüft-, Knie-, Fuß- und Sprunggelenk- sowie Wirbelsäulenchirurgie* (Nr. 4–9), *Chirurgische Wundbehandlung* und *Unfallchirurgische Begutachtung*. Es sind Tätigkeitsschwerpunkte, keine Gebiete oder Zusatz-Weiterbildungen. *Osteologie* ist eine Fachgesellschafts-Qualifikation, keine ärztliche Zusatzbezeichnung. *Chirotherapie* heißt in der aktuellen Muster-WBO *Manuelle Medizin*. Die Vorgabe des Tickets („nur offizielle Bezeichnungen“) ist hier also **nicht** erfüllt. Ob die übrigen Einträge in der jeweiligen Landes-WBO stehen, lässt sich im Repo nicht prüfen.

### Zahnarzt in der Nähe (ID 53)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Kieferorthopädie | `kieferorthopaedie` | Fachzahnärzte für Kieferorthopädie korrigieren Zahn- und Kieferfehlstellungen bei Kindern, Jugendlichen und Erwachsenen, z. B. mit Zahnspangen. |
| 2 | Oralchirurgie | `oralchirurgie` | Fachzahnärzte für Oralchirurgie führen operative Eingriffe im Mund- und Kieferbereich durch, etwa Zahnentfernungen und Wurzelspitzenresektionen. |
| 3 | Parodontologie | `parodontologie` | Behandlung von Zahnfleischentzündungen und Parodontitis zum Erhalt des Zahnhalteapparates. |
| 4 | Endodontie | `endodontie` | Wurzelkanalbehandlung zum Erhalt entzündeter oder abgestorbener Zähne, oft unter dem Mikroskop. |
| 5 | Implantologie | `implantologie` | Versorgung mit Zahnimplantaten als festem Ersatz für fehlende Zähne. |
| 6 | Kinderzahnheilkunde | `kinderzahnheilkunde` | Zahnmedizinische Vorsorge und kindgerechte Behandlung von Milch- und bleibenden Zähnen bei Kindern und Jugendlichen. |
| 7 | Zahnärztliche Prothetik | `zahnaerztliche-prothetik` | Zahnersatz wie Kronen, Brücken und Prothesen zur Wiederherstellung von Kaufunktion und Ästhetik. |
| 8 | Professionelle Zahnreinigung | `professionelle-zahnreinigung` | Gründliche Entfernung von Belägen, Zahnstein und Verfärbungen durch geschultes Praxispersonal zur Vorbeugung von Karies und Zahnfleischerkrankungen. |
| 9 | Zahnerhaltung | `zahnerhaltung` | Konservierende Zahnheilkunde mit Kariesbehandlung und Füllungen zum langfristigen Erhalt der natürlichen Zahnsubstanz. |
| 10 | Ästhetische Zahnheilkunde | `aesthetische-zahnheilkunde` | Zahnmedizinische Behandlungen zur Verbesserung von Form, Farbe und Stellung der Zähne, z. B. mit Veneers. |
| 11 | Funktionsdiagnostik und -therapie | `funktionsdiagnostik-und-therapie` | Diagnose und Behandlung von Kiefergelenkbeschwerden und craniomandibulären Dysfunktionen, etwa bei Zähneknirschen. |
| 12 | Seniorenzahnmedizin | `seniorenzahnmedizin` | Zahnmedizinische Betreuung älterer und pflegebedürftiger Patienten, auch mit Besuchen in Pflegeeinrichtungen. |
| 13 | Zahnaufhellung | `zahnaufhellung` | Professionelles Bleaching in der Zahnarztpraxis zur schonenden Aufhellung verfärbter Zähne. |
| 14 | Zahnärztlicher Notdienst | `zahnaerztlicher-notdienst` | Akutversorgung bei starken Zahnschmerzen, Unfällen und Notfällen auch außerhalb der regulären Sprechzeiten. |
| 15 | Zahnbehandlung unter Narkose | `zahnbehandlung-unter-narkose` | Zahnärztliche Eingriffe in Vollnarkose, z. B. für Angstpatienten, Kinder oder bei umfangreichen Behandlungen. |
| 16 | Zahnbehandlung mit Lachgas | `zahnbehandlung-mit-lachgas` | Schonende Behandlung mit Lachgassedierung, die Angst und Anspannung während des Eingriffs deutlich verringert. |
| 17 | Zahnmedizin für Menschen mit Behinderung | `zahnmedizin-fuer-menschen-mit-behinderung` | Auf die besonderen Bedürfnisse von Menschen mit Behinderung ausgerichtete zahnärztliche Vorsorge und Behandlung. |
| 18 | Laserzahnheilkunde | `laserzahnheilkunde` | Einsatz zahnmedizinischer Laser zur schonenden Behandlung von Karies, Zahnfleisch und Weichgewebe. |
| 19 | Digitale Volumentomographie (DVT) | `digitale-volumentomographie` | Dreidimensionale Röntgendiagnostik zur präzisen Planung von Implantaten, Wurzelbehandlungen und chirurgischen Eingriffen. |
| 20 | Zahnärztliche Schlafmedizin | `zahnaerztliche-schlafmedizin` | Behandlung von Schnarchen und leichter bis mittlerer Schlafapnoe mit individuell angepassten Unterkieferprotrusionsschienen. |


**Durchsicht:** Gesundheitsportal. Offizielle Fachzahnarzt-Bezeichnungen sind nur *Kieferorthopädie, Oralchirurgie* und regional *Parodontologie*; der Rest sind Tätigkeitsschwerpunkte oder Leistungen. Das deckt die Vorgabe „Leistungsbezeichnungen“, **aber nicht erfunden zu sein** gilt nicht für alle: *Zahnärztliche Schlafmedizin* und *Digitale Volumentomographie (DVT)* (ein Gerät, keine Leistung) streichen. **Überschneidungen:** *Endodontie* liegt in *Zahnerhaltung*, *Zahnaufhellung* in *Ästhetische Zahnheilkunde*, *Zahnbehandlung unter Narkose* nah an *Zahnbehandlung mit Lachgas*.

### Klempner (ID 54)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Rohrreinigung | `rohrreinigung` | Beseitigung von Verstopfungen in Abfluss-, Toiletten- und Rohrleitungen mit Spiral-, Hochdruck- und Saugtechnik. |
| 2 | Rohrbruch und Leckortung | `rohrbruch-leckortung` | Zerstörungsarme Ortung und fachgerechte Reparatur von Rohrbrüchen und undichten Wasserleitungen. |
| 3 | Badsanierung | `badsanierung` | Komplette Planung und Umsetzung der Badmodernisierung von der Demontage bis zur Montage neuer Sanitärobjekte. |
| 4 | Sanitärinstallation | `sanitaerinstallation` | Montage und Erneuerung von Waschtischen, WCs, Duschen und Badewannen samt Anschlüssen. |
| 5 | Armaturenmontage | `armaturenmontage` | Austausch und Reparatur von Wasserhähnen, Thermostaten und Spülkästen in Bad und Küche. |
| 6 | Wasserinstallation | `wasserinstallation` | Verlegung und Erneuerung von Trinkwasserleitungen in Neubau und Bestand. |
| 7 | Gasinstallation | `gasinstallation` | Fachgerechte Installation, Prüfung und Wartung von Gasleitungen und Gasgeräten. |
| 8 | Heizungsbau | `heizungsbau` | Einbau und Austausch von Gas-, Öl- und Pelletheizungen einschließlich Heizkörpern und Hydraulik. |
| 9 | Heizungswartung und Reparatur | `heizungswartung-reparatur` | Regelmäßige Wartung, Störungsbehebung und Reparatur bestehender Heizungsanlagen. |
| 10 | Fußbodenheizung | `fussbodenheizung` | Planung, Verlegung und hydraulischer Abgleich von Warmwasser-Fußbodenheizungen. |
| 11 | Wärmepumpe | `waermepumpe` | Beratung, Einbau und Inbetriebnahme von Luft-, Erd- und Wasser-Wärmepumpen. |
| 12 | Solarthermie | `solarthermie` | Installation von Solarkollektoren zur Warmwasserbereitung und Heizungsunterstützung. |
| 13 | Warmwasserbereitung | `warmwasserbereitung` | Einbau und Austausch von Boilern, Durchlauferhitzern und Warmwasserspeichern. |
| 14 | Dachrinnen und Regenfallrohre | `dachrinnen-regenfallrohre` | Montage, Reparatur und Reinigung von Dachentwässerungssystemen aus Zink, Kupfer und Kunststoff. |
| 15 | Bauklempnerei | `bauklempnerei` | Blecharbeiten an Dach und Fassade wie Verwahrungen, Attikaabdeckungen, Kaminverkleidungen und Metalldächer. |
| 16 | Kanalinspektion und Kanalsanierung | `kanalinspektion-kanalsanierung` | Kamerabefahrung, Dichtheitsprüfung und Sanierung von Abwasserleitungen und Grundleitungen. |
| 17 | Rückstauschutz und Hebeanlagen | `rueckstauschutz-hebeanlagen` | Einbau von Rückstauklappen und Abwasserhebeanlagen zum Schutz vor eindringendem Abwasser. |
| 18 | Trinkwasseraufbereitung | `trinkwasseraufbereitung` | Installation von Enthärtungsanlagen, Filtern und Druckminderern für sauberes Trinkwasser. |
| 19 | Wasserschadensanierung | `wasserschadensanierung` | Schadensbegrenzung, Bautrocknung und Instandsetzung nach Leitungswasserschäden. |
| 20 | Klempner-Notdienst | `klempner-notdienst` | Schnelle Hilfe rund um die Uhr bei Rohrbruch, Heizungsausfall und verstopften Abflüssen. |


**Durchsicht:** Passt zur Branche. **Überschneidungen:** *Wasserinstallation* gegenüber *Sanitärinstallation*, *Heizungsbau* gegenüber *Fußbodenheizung* und *Wärmepumpe*.

### Energieberater (ID 55)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Energieausweis | `energieausweis` | Erstellung von Bedarfs- und Verbrauchsausweisen für Wohn- und Nichtwohngebäude nach dem Gebäudeenergiegesetz. |
| 2 | Individueller Sanierungsfahrplan | `individueller-sanierungsfahrplan` | Erstellung eines iSFP mit Maßnahmenreihenfolge, Kosten und Förderboni für die schrittweise Sanierung Ihres Gebäudes. |
| 3 | Fördermittelberatung | `foerdermittelberatung` | Beratung zu BEG, KfW und BAFA-Zuschüssen sowie Unterstützung bei der Antragstellung für Sanierung und Neubau. |
| 4 | Energieberatung für Wohngebäude | `energieberatung-wohngebaeude` | Vor-Ort-Beratung für Eigentümer von Ein- und Mehrfamilienhäusern zur energetischen Verbesserung ihrer Immobilie. |
| 5 | Energieberatung für Nichtwohngebäude | `energieberatung-nichtwohngebaeude` | Energetische Beratung für Büro-, Gewerbe-, Industrie- und Verwaltungsgebäude inklusive Sanierungskonzepten. |
| 6 | Energieeffizienz-Experte für Neubau | `energieeffizienz-experte-neubau` | Planungsbegleitung und Nachweise für Effizienzhaus- und Effizienzgebäude-Neubauten mit Förderung. |
| 7 | Baubegleitung | `baubegleitung` | Fachliche Begleitung und Qualitätssicherung während der Bauphase sowie Dokumentation für Förderanträge. |
| 8 | Heizungsberatung | `heizungsberatung` | Beratung zu Heizungstausch, Heizlastberechnung und Auswahl zukunftssicherer Heizsysteme nach GEG. |
| 9 | Wärmepumpen-Beratung | `waermepumpen-beratung` | Eignungsprüfung, Auslegung und Wirtschaftlichkeitsberechnung für Luft-, Erd- und Wasser-Wärmepumpen. |
| 10 | Photovoltaik-Beratung | `photovoltaik-beratung` | Beratung zu Planung, Wirtschaftlichkeit und Eigenverbrauch von Photovoltaikanlagen und Stromspeichern. |
| 11 | Solarthermie-Beratung | `solarthermie-beratung` | Beratung zur Warmwasserbereitung und Heizungsunterstützung mit Solarthermie-Anlagen. |
| 12 | Dämmung und Gebäudehülle | `daemmung-gebaeudehuelle` | Beratung zur Dämmung von Fassade, Dach, Keller und Geschossdecken sowie zum Austausch von Fenstern. |
| 13 | Thermografie | `thermografie` | Infrarotmessungen zur Aufdeckung von Wärmebrücken, Dämmmängeln und Feuchteschäden an Gebäuden. |
| 14 | Blower-Door-Test | `blower-door-test` | Luftdichtheitsmessung der Gebäudehülle zur Ortung von Leckagen und für den Nachweis im Neubau und bei Sanierungen. |
| 15 | Hydraulischer Abgleich | `hydraulischer-abgleich` | Berechnung und Einstellung von Heizungsanlagen für gleichmäßige Wärmeverteilung und geringeren Energieverbrauch. |
| 16 | Denkmal-Energieberatung | `denkmal-energieberatung` | Energetische Sanierungskonzepte für Baudenkmäler und erhaltenswerte Bausubstanz unter Wahrung des Denkmalschutzes. |
| 17 | Energieaudit nach DIN EN 16247 | `energieaudit-din-en-16247` | Energieaudits für Unternehmen zur Erfüllung der gesetzlichen Pflicht und zur Senkung von Energiekosten. |
| 18 | Energiemanagementsystem | `energiemanagementsystem` | Einführung und Betreuung von Energiemanagementsystemen nach ISO 50001 in Unternehmen. |
| 19 | Quartierskonzept | `quartierskonzept` | Energetische Quartierskonzepte für Kommunen und Wohnungsunternehmen mit Wärmeversorgung und Sanierungsstrategie. |
| 20 | Lüftungskonzept | `lueftungskonzept` | Erstellung von Lüftungskonzepten nach DIN 1946-6 und Beratung zu Lüftungsanlagen mit Wärmerückgewinnung. |


**Durchsicht:** Passt zur Branche. *Energieeffizienz-Experte für Neubau* ist die offizielle Bezeichnung der Energieeffizienz-Expertenliste. Keine Überschneidungen von Gewicht.

### ArztFinder (ID 56)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Hausarzt | `hausarzt` | Hausärzte sind die erste Anlaufstelle bei Beschwerden und übernehmen Vorsorge, Behandlung und Koordination der weiteren medizinischen Versorgung. |
| 2 | Kardiologie | `kardiologie` | Fachärzte für Kardiologie diagnostizieren und behandeln Erkrankungen des Herzens und des Kreislaufsystems. |
| 3 | Gastroenterologie | `gastroenterologie` | Gastroenterologen behandeln Erkrankungen von Magen, Darm, Leber, Gallenwegen und Bauchspeicheldrüse. |
| 4 | Orthopädie und Unfallchirurgie | `orthopaedie-und-unfallchirurgie` | Fachärzte für Orthopädie und Unfallchirurgie behandeln Erkrankungen und Verletzungen des Bewegungsapparates. |
| 5 | Dermatologie | `dermatologie` | Hautärzte erkennen und behandeln Haut-, Haar- und Nagelerkrankungen sowie Geschlechtskrankheiten und führen Hautkrebsvorsorge durch. |
| 6 | Frauenheilkunde und Geburtshilfe | `frauenheilkunde-und-geburtshilfe` | Gynäkologen betreuen Frauen bei Vorsorge, Verhütung, Schwangerschaft, Geburt und bei Erkrankungen der weiblichen Organe. |
| 7 | Kinder- und Jugendmedizin | `kinder-und-jugendmedizin` | Kinder- und Jugendärzte begleiten die gesundheitliche Entwicklung von Neugeborenen bis zu Jugendlichen und behandeln deren Erkrankungen. |
| 8 | Augenheilkunde | `augenheilkunde` | Augenärzte diagnostizieren und behandeln Sehstörungen sowie Erkrankungen des Auges und führen Vorsorgeuntersuchungen durch. |
| 9 | Hals-Nasen-Ohren-Heilkunde | `hals-nasen-ohren-heilkunde` | HNO-Ärzte behandeln Erkrankungen von Hals, Nase und Ohren sowie Störungen von Gehör, Gleichgewicht und Stimme. |
| 10 | Urologie | `urologie` | Urologen behandeln Erkrankungen der Harnwege und der männlichen Geschlechtsorgane und bieten Krebsvorsorge an. |
| 11 | Neurologie | `neurologie` | Neurologen diagnostizieren und behandeln Erkrankungen des Nervensystems, etwa Migräne, Epilepsie, Schlaganfall oder Multiple Sklerose. |
| 12 | Psychiatrie und Psychotherapie | `psychiatrie-und-psychotherapie` | Fachärzte für Psychiatrie und Psychotherapie behandeln psychische Erkrankungen wie Depressionen, Angst- und Suchterkrankungen. |
| 13 | Radiologie | `radiologie` | Radiologen führen bildgebende Diagnostik wie Röntgen, MRT und CT durch und werten die Befunde fachärztlich aus. |
| 14 | Anästhesiologie | `anaesthesiologie` | Anästhesisten sorgen für Narkose und Schmerzausschaltung bei Operationen und betreuen Patienten in der Schmerztherapie. |
| 15 | Chirurgie | `chirurgie` | Fachärzte für Chirurgie führen operative Eingriffe durch und behandeln chirurgische Erkrankungen und Verletzungen. |
| 16 | Pneumologie | `pneumologie` | Pneumologen behandeln Erkrankungen der Lunge und der Atemwege wie Asthma, COPD und Schlafapnoe. |
| 17 | Endokrinologie und Diabetologie | `endokrinologie-und-diabetologie` | Spezialisten für Hormon- und Stoffwechselerkrankungen behandeln unter anderem Diabetes mellitus und Schilddrüsenerkrankungen. |
| 18 | Rheumatologie | `rheumatologie` | Rheumatologen diagnostizieren und behandeln entzündlich-rheumatische Erkrankungen der Gelenke, Muskeln und Gefäße. |
| 19 | Hämatologie und Onkologie | `haematologie-und-onkologie` | Fachärzte für Hämatologie und Onkologie behandeln Bluterkrankungen sowie Krebserkrankungen und begleiten Patienten durch die Therapie. |
| 20 | Allergologie | `allergologie` | Allergologen testen und behandeln Allergien und Unverträglichkeiten, zum Beispiel Heuschnupfen, Nahrungsmittel- und Insektengiftallergien. |


**Durchsicht:** Gesundheitsportal. **Nicht offiziell:** *Hausarzt* (Nr. 1). In der WBO heißt das *Allgemeinmedizin*; das Gebiet fehlt in der Liste ganz, ebenso *Innere Medizin*. Empfehlung: *Hausarzt* durch *Allgemeinmedizin* ersetzen. *Hämatologie und Onkologie* und *Endokrinologie und Diabetologie* sind verkürzte Facharztbezeichnungen (offiziell *Innere Medizin und …*); für die Auswahl verständlich. *Allergologie* ist Zusatz-Weiterbildung, kein Gebiet. Gering: *Chirurgie* neben *Orthopädie und Unfallchirurgie*.

### SpeditionPortal (ID 57)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Stückgutspedition | `stueckgutspedition` | Transport von Stückgut und Paletten im Sammelladungsverkehr für kleinere und mittlere Sendungsmengen. |
| 2 | Komplettladung | `komplettladung` | Direkte Komplettladungen im Fahrzeugeinsatz von der Abholung bis zur Zustellung ohne Umladung. |
| 3 | Teilladung | `teilladung` | Teilladungstransporte für Sendungsmengen zwischen Stückgut und kompletter Fahrzeugladung. |
| 4 | Expressspedition | `expressspedition` | Zeitkritische Eil- und Direktfahrten mit festen Zustellterminen im In- und Ausland. |
| 5 | Internationale Spedition | `internationale-spedition` | Grenzüberschreitender Straßengüterverkehr innerhalb Europas einschließlich Zollabwicklung und Dokumentation. |
| 6 | Seefracht | `seefracht` | Organisation von Containerverkehren und Stückgutladungen über Seehäfen weltweit. |
| 7 | Luftfracht | `luftfracht` | Weltweiter Lufttransport für eilige, hochwertige oder empfindliche Güter inklusive Flughafenabfertigung. |
| 8 | Bahnfracht | `bahnfracht` | Güterbeförderung auf der Schiene für Massengüter, Container und Wechselbrücken. |
| 9 | Kombinierter Verkehr | `kombinierter-verkehr` | Verknüpfung von Straße, Schiene und Wasserstraße zu durchgehenden Transportketten. |
| 10 | Gefahrguttransport | `gefahrguttransport` | ADR-konforme Beförderung gefährlicher Güter durch geschulte Fahrer und zugelassene Fahrzeuge. |
| 11 | Schwertransport | `schwertransport` | Beförderung übergroßer und überschwerer Güter inklusive Genehmigungen und Begleitfahrzeugen. |
| 12 | Kühltransport | `kuehltransport` | Temperaturgeführte Transporte für Lebensmittel, Pharmazeutika und empfindliche Waren. |
| 13 | Tanktransport | `tanktransport` | Straßentransport flüssiger und pulverförmiger Güter in Tank- und Silofahrzeugen. |
| 14 | Möbelspedition | `moebelspedition` | Transport von Möbeln, Hausrat und Umzugsgut für Privatkunden und Unternehmen. |
| 15 | Lagerlogistik | `lagerlogistik` | Einlagerung, Bestandsführung und Kommissionierung von Waren in modernen Logistikzentren. |
| 16 | Kontraktlogistik | `kontraktlogistik` | Langfristige, individuell abgestimmte Logistikdienstleistungen für Industrie und Handel. |
| 17 | Zollabwicklung | `zollabwicklung` | Zollanmeldungen, Import- und Exportformalitäten sowie Verzollung für den internationalen Warenverkehr. |
| 18 | Containerlogistik | `containerlogistik` | Vor- und Nachlauf, Umschlag und Disposition von ISO-Containern zwischen Hafen und Empfänger. |
| 19 | Autotransport | `autotransport` | Überführung von Neu- und Gebrauchtfahrzeugen mit Autotransportern oder Spezialtransportern. |
| 20 | Projektlogistik | `projektlogistik` | Planung und Durchführung komplexer Transporte für Anlagenbau, Maschinen und Großprojekte. |


**Durchsicht:** Passt zur Branche, keine Überschneidungen von Gewicht.

### Schlüsseldienst (ID 58)

| # | Name | Slug | Beschreibung |
|---|---|---|---|
| 1 | Türnotöffnung | `tuernoeffnung` | Schnelle, möglichst zerstörungsfreie Öffnung zugefallener oder verschlossener Wohnungs-, Haus- und Zimmertüren im Notfall. |
| 2 | Autoöffnung | `autooeffnung` | Fachgerechte Öffnung von Fahrzeugen ohne Beschädigung, wenn der Schlüssel verloren, abgebrochen oder im Auto eingeschlossen ist. |
| 3 | Tresoröffnung | `tresoroeffnung` | Öffnung von Tresoren und Wertschutzschränken bei verlorenem Schlüssel, vergessenem Code oder defektem Schloss. |
| 4 | Schlossaustausch | `schlossaustausch` | Aus- und Einbau von Einsteck- und Kastenschlössern an Haus-, Wohnungs- und Zimmertüren inklusive Beratung zur passenden Sicherheitsklasse. |
| 5 | Schließzylinderwechsel | `schliesszylinderwechsel` | Austausch von Profilzylindern, etwa nach Schlüsselverlust, Umzug oder zur Aufrüstung auf Zylinder mit Aufbohr- und Ziehschutz. |
| 6 | Einbruchschutz | `einbruchschutz` | Mechanische Nachrüstung von Türen mit Querriegeln, Zusatzschlössern, Sicherheitsbeschlägen und Bändern zum Schutz vor Einbrechern. |
| 7 | Einbruchschaden-Reparatur | `einbruchschaden-reparatur` | Notreparatur und Instandsetzung von Türen, Rahmen und Schlössern nach einem Einbruch oder Einbruchsversuch. |
| 8 | Schließanlagen | `schliessanlagen` | Planung, Lieferung und Montage von Schließanlagen mit Hierarchien für Mehrfamilienhäuser, Firmen und öffentliche Gebäude. |
| 9 | Elektronische Zutrittskontrolle | `elektronische-zutrittskontrolle` | Installation von Zutrittssystemen mit Transponder, Chipkarte, Code oder Fingerabdruck für Firmen, Praxen und Wohnanlagen. |
| 10 | Smart-Lock-Montage | `smart-lock-montage` | Einbau und Einrichtung elektronischer Türschlösser, die sich per Smartphone, App oder Funk-Fernbedienung bedienen lassen. |
| 11 | Schlüsselnachfertigung | `schluesselnachfertigung` | Anfertigung von Zweitschlüsseln für Standard-, Sicherheits- und Wendeschlüssel, teils auch für gesicherte Schlüsselsysteme. |
| 12 | Autoschlüssel-Service | `autoschluessel-service` | Nachfertigung und Programmierung von Autoschlüsseln, Funkschlüsseln und Transpondern bei Verlust oder Defekt. |
| 13 | Tresorverkauf und Tresormontage | `tresorverkauf-tresormontage` | Beratung, Lieferung und fachgerechte Verankerung von Möbeltresoren, Wandtresoren und Waffenschränken. |
| 14 | Fenstersicherung | `fenstersicherung` | Nachrüstung von Fenstern und Fenstertüren mit Abschließgriffen, Zusatzverriegelungen und Aufhebelschutz. |
| 15 | Briefkastenschloss-Service | `briefkastenschloss-service` | Öffnung, Austausch und Nachrüstung von Briefkastenschlössern bei verlorenem Schlüssel oder defektem Zylinder. |
| 16 | Garagentor-Schließtechnik | `garagentor-schliesstechnik` | Reparatur, Austausch und Absicherung von Schlössern und Verriegelungen an Garagentoren und Nebengebäuden. |
| 17 | Panikschlösser und Fluchttürtechnik | `panikschloesser-fluchttuertechnik` | Lieferung, Montage und Wartung von Panikschlössern, Notausgangsverschlüssen und Beschlägen für Flucht- und Brandschutztüren. |
| 18 | Alarmanlagen | `alarmanlagen` | Planung und Installation von Einbruchmeldeanlagen mit Bewegungs-, Tür- und Fensterkontakten für Privat- und Gewerbeobjekte. |
| 19 | Videoüberwachung | `videoueberwachung` | Installation von Kamerasystemen und Türsprechanlagen mit Videofunktion zur Überwachung von Eingängen und Grundstücken. |
| 20 | Möbelschloss-Service | `moebelschloss-service` | Öffnung, Reparatur und Austausch von Schlössern an Schränken, Schreibtischen, Spinden und Rollcontainern. |


**Durchsicht:** Passt zur Branche. Gering: *Fenstersicherung* liegt in *Einbruchschutz*; *Alarmanlagen* und *Videoüberwachung* liegen am Rand der Branche.

## Zusammenfassung der Durchsicht

- **Branche passt** bei allen 17 Portalen. Abweichungen sind einzelne Randeinträge, siehe Vermerke.
- **Überschneidungen** von Gewicht: Gerüstbau (*Rollgerüst* = *Fahrbares Arbeitsgerüst*), Zahnarzt, Klempner und Fliesenleger. Bei den übrigen Portalen sind es Kleinigkeiten.
- **Gesundheitsportale**: Die Vorgabe „nur offizielle Bezeichnungen“ setzt der Prompt um (Erkennung über Branche/Name). Die KI hält sie aber nicht durchgehend ein. Am deutlichsten verfehlt ist sie bei *Unfallchirurgie in der Nähe* (ID 52), dazu kommen *Hausarzt* (ID 56) sowie Einzelfälle bei Zahnarzt (ID 53) und Apotheke (ID 50). Ein Abgleich mit der jeweiligen Weiterbildungsordnung ist im Repo nicht möglich. Die Vermerke beruhen auf der Muster-WBO und sind vor dem Produktionslauf fachlich zu bestätigen.
- **Schreibweise**: Bei Fliesenleger (ID 46) und Solar (ID 51) enthalten Namen umschriebene Umlaute (*ae/oe/ue/ss*). Die Vorgabe dafür gilt nur für Slugs.
- Weil der Produktionslauf neue Listen erzeugt, lassen sich diese Vermerke dort nicht eins zu eins übertragen. Sie zeigen, worauf beim `--dry-run` auf der Produktion zu achten ist. Wer eine Liste so nicht will, lässt den Tenant beim echten Lauf aus: einzeln mit `--tenant=<id>` laufen lassen statt über alle. Nach dem Anlegen lassen sich Kategorien redaktionell im Admin korrigieren.

## Code-Review SUN-KAT-001 (#2)

Geprüft wurden `app/Console/Commands/TenantsCategoriesGenerate.php`, `app/Categories/CategoryGenerator.php` und `config/category-generator.php` gegen die Akzeptanzkriterien von #2.

| Kriterium | Ergebnis | Beleg |
|---|---|---|
| `--dry-run` zeigt 15–30 Vorschläge mit Name, Slug, Beschreibung und schreibt nichts | erfüllt | `processTenant()` kehrt im Dry-Run vor `store()` zurück; `generate()` liest nur. Im Trockenlauf oben 17 × 20 Vorschläge, 0 angelegt. |
| Echter Lauf legt an, zweiter Lauf meldet „uebersprungen“, nichts doppelt | erfüllt | `realCategoryCount() > 0` ohne `--force` → `STATUS_SKIPPED`. In #2 an Tenant 45 geprüft, hier bestätigt (45 übersprungen, 20 Kategorien). |
| Kategorien im Profilformular auswählbar | erfüllt | Angelegt als Wurzelkategorien (`parent_id` leer), die das Formular über `Category::roots()` zeigt. In #2 lokal an Tenant 45 geprüft. |
| Tenant mit echten Kategorien bleibt ohne `--force` unverändert; mit `--force` bleibt Bestand erhalten | erfüllt | Kein `update`/`delete` im Code; `store()` speichert nur neue `Category`-Instanzen; `sort_order` beginnt nach dem bisherigen Maximum. Bestehende Namen und Slugs gehen als Ausschlussliste in Prompt und Prüfung. |
| Slugs nur `a-z`, `0-9`, `-` und je Tenant eindeutig | erfüllt | `SLUG_PATTERN` und die Dublettenprüfung gegen die Liste selbst und gegen den Bestand in `validate()`. |
| **Keine Firmenzuordnung**, keine Änderung bestehender Zuordnungen | erfüllt | Kein Zugriff auf `category_company`, kein `attach`/`sync`/`detach` in den neuen Dateien. Befüllt werden nur `name`, `slug`, `description`, `sort_order`. |
| **Keine Änderung bestehender Kategorien** | erfüllt | Siehe oben. Es gibt keine Schreiboperation auf vorhandene Datensätze. |
| **Keine Migration** | erfüllt | Keine neue Datei unter `database/`. `store()` liest die Spalten per `getColumnListing()` und befüllt nur vorhandene. |
| Ohne `--tenant` über alle Tenants; ein Fehlschlag stoppt die übrigen nicht, Exit ≠ 0 | erfüllt | `try/catch (Throwable)` je Tenant mit `report()`, `tenancy()->end()` im `finally`; Rückgabe `FAILURE`, sobald ein Tenant fehlschlägt. Lauf über alle 23 Tenants oben. |
| Vorhandene Anthropic-Anbindung, kein neuer HTTP-Client, kein Schlüssel im Code | erfüllt | Laravel-HTTP-Client wie in `RequestClassifier`, Schlüssel und Basis-URL aus `config/ai.php`. In `config/category-generator.php` steht als Vorgabe nur der Modellname, kein Schlüssel. `CATEGORY_GENERATOR_MODEL` steht ohne Wert in `.env.example`. |

**Ergebnis:** Alle Akzeptanzkriterien von SUN-KAT-001 sind erfüllt, im Code ist kein Punkt offen. Die Auffälligkeiten oben betreffen den Inhalt der KI-Vorschläge, nicht den Code.

## Produktionslauf (Enes)

Voraussetzungen auf dem Server: Der Code aus #2 ist deployt, `ANTHROPIC_API_KEY` ist in der `.env` gesetzt, `CATEGORY_GENERATOR_MODEL` ist optional (leer = Vorgabe aus der Config). Der Config-Cache ist nach dem Deploy erneuert.

Erst der Trockenlauf. Er speichert nichts, löst aber je Tenant ohne Kategorien einen KI-Aufruf aus:

```
php artisan tenants:categories:generate --dry-run
```

Nach Durchsicht der Ausgabe der echte Lauf:

```
php artisan tenants:categories:generate
```

Soll nur ein Teil der Tenants laufen, etwa um einzelne Gesundheitsportale auszulassen, wird der Befehl je Tenant mit `--tenant=<id>` aufgerufen, erst mit `--dry-run`, dann ohne.
