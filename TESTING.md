# WSC Mengen-Zuschlag Plugin - Testanleitung

## Vorbereitung

### 1. Plugin-Konfiguration prüfen

Navigiere zu: **Erweiterungen → Meine Erweiterungen → WscMengenZuschlag → Konfigurieren**

#### Rollenzuschlag-Einstellungen:
- ✅ **Enable Roll Shipping Surcharge**: `true` (aktiviert)
- 📝 **Product Tag Name**: `rollenzuschlag`
- 💰 **Surcharge Amount**: `3.99`
- 🔢 **Apply Surcharge Once Per Cart**: `true`
- 🏷️ **Display Name**: `Rollenzuschlag`

#### Sperrgut-Einstellungen (für Test 6):
- ❌ **Enable Bulky Goods Surcharge**: `false` (vorerst deaktiviert)
- 📝 **Product Tag Name**: `sperrgut`
- 💰 **Surcharge Amount**: `9.99`
- 🔢 **Apply Surcharge Once Per Cart**: `true`
- 🏷️ **Display Name**: `Sperrgut-Zuschlag`

### 2. Tags erstellen

**Kataloge → Tags**

Erstelle folgende Tags:
- `rollenzuschlag`
- `sperrgut` (für Test 6)

### 3. Test-Produkte anlegen

Erstelle folgende Produkte:

#### Produkt A: Stoff Baumwolle Blau
- **Name**: Stoff Baumwolle Blau
- **Preis**: 10,00 € (als Beispiel)
- **Tags**: `rollenzuschlag`
- **Custom Field "Zuschlag ab Menge"**: `2`
- **Status**: Aktiv

#### Produkt B: Stoff Leinen Weiß
- **Name**: Stoff Leinen Weiß
- **Preis**: 15,00 € (als Beispiel)
- **Tags**: `rollenzuschlag`
- **Custom Field "Zuschlag ab Menge"**: `2`
- **Status**: Aktiv

#### Produkt C: Normaler Artikel (ohne Tag)
- **Name**: Normaler Artikel
- **Preis**: 5,00 €
- **Tags**: KEINE
- **Custom Field "Zuschlag ab Menge"**: leer oder 0
- **Status**: Aktiv

#### Produkt D: Sperrgut-Artikel (für Test 6)
- **Name**: Sperrgut-Artikel
- **Preis**: 20,00 €
- **Tags**: `sperrgut`
- **Custom Field "Zuschlag ab Menge"**: `1`
- **Status**: Aktiv

---

## Testfälle

### ✅ Test 1: Ein Artikel mit Tag, Menge ≥ Mindestmenge

**Ziel**: Zuschlag erscheint, wenn Mindestmenge erreicht wird

**Schritte**:
1. Warenkorb leeren
2. Produkt A (Stoff Baumwolle Blau) mit **Menge 3** in den Warenkorb legen
3. Warenkorb überprüfen

**Erwartetes Ergebnis**:
- ✅ Produkt A: Stoff Baumwolle Blau (3x) = 30,00 €
- ✅ **Rollenzuschlag** (1x) = 3,99 €
- ✅ **Gesamtsumme**: 33,99 € (+ MwSt.)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### ✅ Test 2: Ein Artikel mit Tag, Menge < Mindestmenge

**Ziel**: Kein Zuschlag, wenn Mindestmenge nicht erreicht wird

**Schritte**:
1. Warenkorb leeren
2. Produkt A (Stoff Baumwolle Blau) mit **Menge 1** in den Warenkorb legen
3. Warenkorb überprüfen

**Erwartetes Ergebnis**:
- ✅ Produkt A: Stoff Baumwolle Blau (1x) = 10,00 €
- ❌ **KEIN Rollenzuschlag**
- ✅ **Gesamtsumme**: 10,00 € (+ MwSt.)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### ✅ Test 3: Mehrere Artikel mit Tag, einmaliger Zuschlag

**Ziel**: Nur 1x Zuschlag bei mehreren Artikeln (surchargeOnce = true)

**Schritte**:
1. Warenkorb leeren
2. Produkt A (Stoff Baumwolle Blau) mit **Menge 2** in den Warenkorb legen
3. Produkt B (Stoff Leinen Weiß) mit **Menge 3** in den Warenkorb legen
4. Warenkorb überprüfen

**Erwartetes Ergebnis**:
- ✅ Produkt A: Stoff Baumwolle Blau (2x) = 20,00 €
- ✅ Produkt B: Stoff Leinen Weiß (3x) = 45,00 €
- ✅ **Rollenzuschlag** (NUR 1x) = 3,99 €
- ✅ **Gesamtsumme**: 68,99 € (+ MwSt.)

**WICHTIG**: Der Zuschlag darf nur **EINMAL** erscheinen, nicht zweimal!

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### ✅ Test 4: Menge wird reduziert

**Ziel**: Zuschlag wird automatisch entfernt, wenn Menge unter Mindestmenge fällt

**Schritte**:
1. Warenkorb leeren
2. Produkt A (Stoff Baumwolle Blau) mit **Menge 2** in den Warenkorb legen
3. Warenkorb überprüfen → **Rollenzuschlag sollte erscheinen**
4. Menge von Produkt A auf **1** reduzieren
5. Warenkorb erneut überprüfen

**Erwartetes Ergebnis nach Schritt 3**:
- ✅ Produkt A: Stoff Baumwolle Blau (2x) = 20,00 €
- ✅ **Rollenzuschlag** (1x) = 3,99 €

**Erwartetes Ergebnis nach Schritt 5**:
- ✅ Produkt A: Stoff Baumwolle Blau (1x) = 10,00 €
- ❌ **Rollenzuschlag entfernt** (nicht mehr sichtbar)
- ✅ **Gesamtsumme**: 10,00 € (+ MwSt.)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### ✅ Test 5: Artikel ohne Tag

**Ziel**: Artikel ohne entsprechenden Tag lösen keinen Zuschlag aus

**Schritte**:
1. Warenkorb leeren
2. Produkt C (Normaler Artikel) mit beliebiger **Menge** (z.B. 5) in den Warenkorb legen
3. Warenkorb überprüfen

**Erwartetes Ergebnis**:
- ✅ Produkt C: Normaler Artikel (5x) = 25,00 €
- ❌ **KEIN Rollenzuschlag**
- ✅ **Gesamtsumme**: 25,00 € (+ MwSt.)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### ✅ Test 6: Mehrere Zuschlagstypen

**Ziel**: Verschiedene Zuschlagstypen können parallel existieren

**Vorbereitung**:
1. Plugin-Konfiguration öffnen
2. **Sperrgut-Zuschlag aktivieren**: `Enable Bulky Goods Surcharge` = `true`
3. Konfiguration speichern
4. Cache leeren: `bin/console cache:clear`

**Schritte**:
1. Warenkorb leeren
2. Produkt A (Stoff Baumwolle Blau) mit **Menge 2** in den Warenkorb legen
3. Produkt D (Sperrgut-Artikel) mit **Menge 1** in den Warenkorb legen
4. Warenkorb überprüfen

**Erwartetes Ergebnis**:
- ✅ Produkt A: Stoff Baumwolle Blau (2x) = 20,00 €
- ✅ Produkt D: Sperrgut-Artikel (1x) = 20,00 €
- ✅ **Rollenzuschlag** (1x) = 3,99 €
- ✅ **Sperrgut-Zuschlag** (1x) = 9,99 €
- ✅ **Gesamtsumme**: 53,98 € (+ MwSt.)

**WICHTIG**: Beide Zuschläge müssen gleichzeitig sichtbar sein!

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

## Zusätzliche Tests (Edge Cases)

### 🔧 Test 7: Zuschlag bei Menge genau auf Minimum

**Schritte**:
1. Warenkorb leeren
2. Produkt A mit **Menge 2** (genau die Mindestmenge) in den Warenkorb legen

**Erwartetes Ergebnis**:
- ✅ **Rollenzuschlag erscheint** (Menge >= Mindestmenge)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### 🔧 Test 8: Custom Field = 0 (kein Zuschlag)

**Vorbereitung**:
1. Neues Produkt E erstellen
2. Tag `rollenzuschlag` hinzufügen
3. **Custom Field "Zuschlag ab Menge"**: `0` oder leer lassen

**Schritte**:
1. Warenkorb leeren
2. Produkt E mit beliebiger Menge (z.B. 10) in den Warenkorb legen

**Erwartetes Ergebnis**:
- ❌ **KEIN Rollenzuschlag** (Custom Field = 0 bedeutet "kein Zuschlag")

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### 🔧 Test 9: Menge erhöhen (2 → 3)

**Schritte**:
1. Warenkorb leeren
2. Produkt A mit **Menge 2** in den Warenkorb legen → Zuschlag erscheint
3. Menge auf **3** erhöhen

**Erwartetes Ergebnis**:
- ✅ Zuschlag bleibt bestehen
- ✅ Keine Fehlermeldung
- ✅ Preis aktualisiert sich korrekt

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

### 🔧 Test 10: Artikel komplett aus Warenkorb entfernen

**Schritte**:
1. Warenkorb leeren
2. Produkt A mit **Menge 2** in den Warenkorb legen → Zuschlag erscheint
3. Produkt A komplett aus Warenkorb entfernen

**Erwartetes Ergebnis**:
- ✅ Warenkorb ist leer
- ❌ **Rollenzuschlag wurde automatisch entfernt**

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

## Bestellabschluss testen

### 🛒 Test 11: Bestellung mit Zuschlag abschließen

**Schritte**:
1. Warenkorb leeren
2. Produkt A mit **Menge 3** in den Warenkorb legen
3. Zum Checkout gehen
4. Bestellung abschließen (Testbestellung)
5. Bestellung im Admin-Backend öffnen

**Erwartetes Ergebnis**:
- ✅ Rollenzuschlag ist in der Bestellung sichtbar
- ✅ Preis wird korrekt berechnet (inkl. Zuschlag)
- ✅ Rechnung zeigt Zuschlag als separate Position

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

## Performance-Tests

### ⚡ Test 12: Großer Warenkorb

**Schritte**:
1. Warenkorb leeren
2. 10+ verschiedene Produkte in den Warenkorb legen (Mix aus Produkten mit/ohne Tag)
3. Mehrfach Mengen ändern

**Erwartetes Ergebnis**:
- ✅ Keine spürbaren Performance-Probleme
- ✅ Zuschläge werden korrekt berechnet
- ✅ Keine JavaScript-Fehler in der Browser-Console (F12)

**Status**: ☐ Bestanden / ☐ Fehlgeschlagen

---

## Debugging & Logs

### Fehlersuche bei Problemen

**1. Browser Developer Console (F12)**
```
→ Console Tab
→ Suche nach Fehlern (rot markiert)
```

**2. Shopware Logs**
```bash
# Development Log
tail -f var/log/dev.log

# Produktions Log
tail -f var/log/prod.log

# Plugin-spezifische Fehler suchen
grep "WSC Mengen Zuschlag" var/log/dev.log
```

**3. Cache leeren bei Problemen**
```bash
bin/console cache:clear
```

**4. Plugin neu laden**
```bash
bin/console plugin:refresh
bin/console cache:clear
```

---

## Checkliste für Go-Live

Vor dem Live-Gang des Plugins:

- [ ] Alle 6 Haupt-Testfälle bestanden
- [ ] Mindestens 3 Edge-Cases getestet
- [ ] Bestellabschluss funktioniert
- [ ] Performance ist akzeptabel
- [ ] Keine Fehler in den Logs
- [ ] Plugin-Konfiguration ist korrekt
- [ ] Tags sind angelegt
- [ ] Custom Fields sind bei allen relevanten Produkten gesetzt
- [ ] Zuschlagsbeträge sind korrekt konfiguriert
- [ ] Dokumentation für Shop-Betreiber erstellt

---

## Bekannte Einschränkungen

1. **Steuersatz fest auf 19%**: Wenn andere Steuersätze benötigt werden, muss `SurchargeLineItemFactory.php` angepasst werden
2. **Maximal 2 Zuschlagstypen vorkonfiguriert**: Weitere müssen in `config.xml` und `SurchargeService.php` hinzugefügt werden
3. **Tag-basierte Identifikation**: Produkte müssen manuell getaggt werden

---

## Support

Bei Problemen:
- GitHub Issues: https://github.com/csaeum/WSCPluginSWMengenZuschlag/issues
- Logs prüfen: `var/log/dev.log`
- Browser Console: F12 → Console

**Version**: 1.0.0
**Shopware Version**: 6.7.5.1
**PHP Version**: 8.3
