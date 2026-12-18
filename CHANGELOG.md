# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden in dieser Datei dokumentiert.

Das Format basiert auf [Keep a Changelog](https://keepachangelog.com/de/1.0.0/),
und dieses Projekt folgt [Semantic Versioning](https://semver.org/lang/de/).

## [2026.12.3] - 2026-12

### Fixed

- Die Paketprüfung meldete gelegentlich fälschlich fehlende Dateien.
- Der Ordner im Release-ZIP heißt wie das Repository.

## [Unreleased]

## [2026.12.2] - 2026-12

### Changed

- Der Ordner im Release-ZIP ist kleingeschrieben, passend zu vorhandenen Installationen.

## [2026.12.1] - 2026-12

### Changed

- Versionierung und Tags: ab dem nächsten Release gilt Tag = Version (`v2026-12-1` = `2026.12.1`).
- Lizenz auf AGPL-3.0-or-later umgestellt, AGPL-Header in allen Quelldateien.
- Code an PHPStan Level 8 und die Shopware-Store-Prüfung angepasst (Container-Zugriff typsicher, Generics, ein Repository-Zugriff statt Schleife, Admin-Snippets ohne Import, Beschreibung 150–185 Zeichen, Plugin-Icon).

## [1.9.0] - 2026-07-16

### Added

- Jeder Zuschlagstyp kann jetzt ein eigenes Icon (Bild aus der Medienbibliothek) hinterlegen. Es wird im Warenkorb, im Checkout und in der Bestellübersicht anstelle des generischen Platzhalter-Symbolbilds angezeigt (`LineItem::setCover()`).

## [1.8.2] - 2026-06-17

### Fixed

- Mengenschwellen (Custom Fields `wsc_items_per_large_quantity` / `wsc_items_per_small_quantity`) werden jetzt sprachneutral aus der System-Standardsprache gelesen. Zuvor griff die Berechnung in zweisprachigen Shops nur in der Storefront-Sprache, in der die Werte gepflegt waren.
- Große und kleine Menge funktionieren nun unabhängig voneinander: Es genügt, nur eine der beiden Stufen zu pflegen. Zuvor brach die Berechnung ab, wenn die große Menge nicht gesetzt war.
- Mengen desselben Produkts werden über alle Warenkorb-Zeilen zusammengezählt, bevor der Zuschlag berechnet wird. Zuvor wurde jede Zeile einzeln gerechnet, wodurch ein mehrfach hinzugefügtes Produkt zu viele Zuschläge erzeugte.

### Changed

- Rundungsregel vereinheitlicht: Bei zwei definierten Stufen wird der Rest stets auf die nächste kleine Menge aufgerundet; ist nur eine Stufe definiert, wird auf volle Einheiten dieser Stufe aufgerundet.
- Neue Helfer in `SurchargeService`: `aggregateQuantitiesByProduct()` summiert die Mengen je Produkt, `splitQuantityIntoRanges()` kapselt die Mengen-Verteilung, `divideRoundingUp()` die Aufrundung. Der Sonderfall „1× pro Warenkorb" fällt auf die große Menge zurück, wenn keine kleine Menge definiert ist.

## [1.8.1] - 2026-06-16

### Performance

- Zuschlagstypen und Warenkorb-Produkte werden nun einmalig in `collect()` geladen und in der `CartDataCollection` gecacht, statt pro Zuschlagstyp und pro Neuberechnungs-Durchlauf erneut abgefragt zu werden. `process()` arbeitet ohne Datenbankzugriffe.

### Changed

- `SurchargeService` trennt Datenladen (`loadEnabledSurchargeTypes()`, `loadCartProducts()`) von der reinen Berechnung (`calculateSurcharges()`).
- Produkt-Lookup nutzt wieder den Sales-Channel-Context statt `Context::createDefaultContext()`.

### Fixed

- Debug-`error_log()` aus dem Steuer-Fallback der `SurchargeLineItemFactory` entfernt; inline voll qualifizierte Klassennamen durch `use`-Imports ersetzt.

## [1.8.0] - 2026-06-16

### Added

- Übersetzbare Felder pro Zuschlagstyp: `name` und `customer_description` sind jetzt sprachabhängig (neue Tabelle `wsc_surcharge_type_translation`).
- Eigener Steuersatz pro Zuschlagstyp (`tax_id`, Verknüpfung zur `tax`-Tabelle) – Zuschläge werden mit dem konfigurierten Steuersatz berechnet statt fest mit 19 %.
- Admin: Sprachumschalter (`sw-language-switch`) und Steuersatz-Auswahl im Detailformular der Zuschlagstypen.

### Changed

- Preisberechnung der Zuschlags-Line-Items läuft nun über den `QuantityPriceCalculator` (kontextkorrekte Steuer) statt manueller 19-%-Berechnung.
- Versionsnummer auf `1.8.0` angehoben.

### Migration

- Update-Lifecycle migriert bestehende `name`/`customer_description` aus der Haupttabelle in die Übersetzungstabelle (System-Sprache) und entfernt anschließend die Altspalten. `tax_id`-Spalte wird bei Bestandsinstallationen nachgezogen.

## [1.5.0] - 2026-05-26

### Added

- Forgejo-CI Workflow unter `.forgejo/workflows/tests.yml` mit `composer validate` und PHP-Syntaxcheck.
- Migrationsfreies Tabellenhandling direkt im Plugin-Lifecycle (`install()`/`update()`).

### Changed

- Versionsnummer auf `1.5.0` angehoben.
- Zuschlagslogik auf konsistente Mengenbereiche `gross/klein` vereinheitlicht.
- Produktdaten-Lookup in der Berechnung optimiert (Batch-Load statt N+1 pro Line-Item).
- Warenkorb-Label für Zuschläge nutzt nun primär `customerDescription` (Admin-Notiz) statt fester Paletten-Texte.
- Begriffe in Doku und Code-Kommentaren vereinheitlicht.

### Fixed

- Recalculation-Verhalten stabilisiert, sodass Zuschläge bei Warenkorb-Neuberechnungen korrekt gesetzt/aktualisiert werden.
- Fehler beim Entfernen nicht vorhandener Zuschlags-Line-Items behoben.
- Grenzwert-Logik korrigiert: `rest <= kleinerWert` zählt als `klein` (z. B. bei 3/6 ist Menge 3 = klein).
- Deinstallation bereinigt jetzt Plugin-Tabelle `wsc_surcharge_type` (Custom Fields bleiben erhalten).

### Removed

- Datenbankmigrationen entfernt; Tabellenanlage erfolgt vollständig lifecycle-basiert.
- Legacy-Feld `wsc_surcharge_min_quantity` aus aktiver Logik/Setup entfernt.

## [1.0.0] - 2026-01-04

### Added

#### Features
- Automatische Zuschlagsberechnung im Warenkorb basierend auf Produktmengen und Tags
- Unterstützung für mehrere Zuschlagstypen (Rollenzuschlag, Sperrgut)
- Tag-basierte Produktidentifikation
- Custom Field `wsc_surcharge_min_quantity` zur Definition der Mindestmenge pro Produkt
- Flexible Konfiguration: Einmaliger oder mehrfacher Zuschlag pro Warenkorb
- Automatische Hinzufügung/Entfernung von Zuschlägen bei Warenkorb-Änderungen

#### Services
- `SurchargeService`: Kern-Logik für Zuschlagsberechnung
- `SurchargeLineItemFactory`: Factory für Zuschlag-Line-Items
- `CartSubscriber`: Event-Handling für Warenkorb-Änderungen

#### Konfiguration
- Plugin-Konfiguration mit zwei Standard-Zuschlagstypen:
  - **Rollenzuschlag**: 3,99 € (Standard aktiviert)
  - **Sperrgut-Zuschlag**: 9,99 € (Standard deaktiviert)
- Konfigurierbare Felder pro Zuschlagstyp:
  - Aktivierung/Deaktivierung
  - Tag-Name
  - Zuschlagsbetrag
  - Einmalig/Mehrfach-Modus
  - Anzeigename (mehrsprachig)

#### Custom Fields
- Custom Field Set: `wsc_mengen_zuschlag_set`
- Custom Field: `wsc_surcharge_min_quantity` (Integer)
  - Label DE: "Zuschlag ab Menge"
  - Label EN: "Surcharge from Quantity"
  - Minimum: 0 (kein Zuschlag)

#### Mehrsprachigkeit
- Deutsche Übersetzungen (de-DE)
- Englische Übersetzungen (en-GB)
- Mehrsprachige Labels für Konfiguration und Custom Fields

#### Dokumentation
- README.md mit Installationsanweisungen
- Anwendungsbeispiele und Testfälle
- Erweiterungshinweise für neue Zuschlagstypen
- Troubleshooting-Sektion
- CHANGELOG.md zur Versionsverwaltung

### Technical Details

#### Plugin-Struktur
- Shopware 6.5.x - 6.7.x Kompatibilität
- PHP 8.1+ Unterstützung (entwickelt mit PHP 8.3)
- PSR-4 Autoloading
- Symfony Event Dispatcher Integration
- Shopware DataAbstractionLayer Integration

#### Events
Plugin reagiert auf folgende Cart-Events:
- `BeforeLineItemAddedEvent`
- `BeforeLineItemRemovedEvent`
- `AfterLineItemQuantityChangedEvent`
- `CartVerifyPersistEvent`

#### Line Item Handling
- Custom Line Item Type: `wsc_surcharge`
- Nicht entfernbar durch Kunden (removable: false)
- Stackable für Mengenänderungen
- Automatische Steuerberechnung

### Installation
- Custom Field wird bei Plugin-Installation erstellt
- Custom Field wird bei Plugin-Aktivierung mit Produkt-Entity verknüpft
- Optional: Custom Field Entfernung bei Deinstallation (abhängig von keepUserData)

---

## Versionierungsschema

- **MAJOR** (1.x.x): Inkompatible API-Änderungen
- **MINOR** (x.1.x): Neue Funktionen, abwärtskompatibel
- **PATCH** (x.x.1): Bugfixes, abwärtskompatibel

[Unreleased]: https://github.com/csaeum/WSCPluginSWMengenZuschlag/compare/v1.8.1...HEAD
[1.8.1]: https://github.com/csaeum/WSCPluginSWMengenZuschlag/compare/v1.8.0...v1.8.1
[1.8.0]: https://github.com/csaeum/WSCPluginSWMengenZuschlag/compare/v1.5.0...v1.8.0
[1.5.0]: https://github.com/csaeum/WSCPluginSWMengenZuschlag/compare/v1.0.0...v1.5.0
[1.0.0]: https://github.com/csaeum/WSCPluginSWMengenZuschlag/releases/tag/v1.0.0
