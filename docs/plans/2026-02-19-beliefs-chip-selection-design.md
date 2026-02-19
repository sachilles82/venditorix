# Design: Beliefs Chip-Auswahl mit Dependent Dropdown

**Datum:** 19. Februar 2026
**Status:** Genehmigt

---

## Ziel

Die bisherigen Freitext-Kundenbedenken (`customer_concerns` JSON) durch eine strukturierte Belief-Auswahl ersetzen. Beliefs sind in drei Kategorien unterteilt:

1. **Allgemeine Verkaufer-Vorbehalte** (scope: general) — immer sichtbar
2. **Branchenspezifisch** (scope: industry) — dependent auf gewahlte Industry
3. **Produktspezifisch** (scope: product) — dependent auf gewaehltes Product

Darstellung als klickbare Chips/Tags, gruppiert nach Kategorie. User kann vordefinierte auswaehlen und eigene dauerhaft erstellen.

---

## 1. Datenmodell

### Neues Enum: BeliefScope

```php
enum BeliefScope: string {
    case General = 'general';
    case Industry = 'industry';
    case Product = 'product';
}
```

### Neue Tabelle: beliefs

| Spalte | Typ | Beschreibung |
|--------|-----|-------------|
| id | bigint | PK |
| text | string | Der Glaubenssatz-Text |
| scope | string | general / industry / product |
| industry_id | FK nullable | Nur bei scope=industry oder product |
| product_id | FK nullable | Nur bei scope=product |
| user_id | FK nullable | null = seeded/global, gesetzt = User-erstellt |
| timestamps | | |

**Unique-Constraint:** `(text, scope, industry_id, product_id, user_id)` — verhindert Duplikate.

### Pivot-Tabelle: belief_script

| Spalte | Typ |
|--------|-----|
| belief_id | FK -> beliefs |
| script_id | FK -> scripts |

### Model: Belief

- `scopeAvailableFor(User)` — global (null user_id) + eigene
- `scopeGeneral()` — scope=general
- `scopeForIndustry(int)` — scope=industry, industry_id=X
- `scopeForProduct(int)` — scope=product, product_id=X
- Relationships: belongsTo(Industry), belongsTo(Product), belongsTo(User), belongsToMany(Script)

### Script Model Update

- Neue Relation: `beliefs()` -> belongsToMany(Belief)
- `customer_concerns` JSON-Spalte wird per Migration entfernt

---

## 2. UI: Chip/Tag-Auswahl im Create-Formular

### Drei gruppierte Sektionen

**Gruppe 1: "Allgemeine Verkaufer-Vorbehalte"** (immer sichtbar)
- Chips mit vordefinierten allgemeinen Beliefs
- Klick togglet Auswahl (selected = accent-farbig, unselected = neutral)
- [+ Eigenen hinzufuegen] Button -> oeffnet Modal

**Gruppe 2: "Branchenspezifisch: {Industry-Name}"** (sichtbar wenn Industry gewaehlt)
- Chips filtern sich dependent auf gewaehlte Industry
- Bei Industry-Wechsel: Reset der Auswahl, neue Chips laden
- [+ Eigenen hinzufuegen] Button -> Modal mit Industry vorbefuellt

**Gruppe 3: "Produktspezifisch: {Product-Name}"** (sichtbar wenn Product gewaehlt)
- Chips filtern sich dependent auf gewaehltes Product
- [+ Eigenen hinzufuegen] Button -> Modal mit Industry+Product vorbefuellt

### "Eigenen hinzufuegen" Modal

- Textarea fuer den Glaubenssatz-Text
- Scope wird automatisch gesetzt (je nach geklicktem + Button)
- Speichert dauerhaft in DB -> sofort als ausgewaehlter Chip sichtbar

### Dependent-Verhalten

- `updatedIndustryId()`: Industry-Beliefs neu laden, Product-Beliefs reset
- `updatedProductId()`: Product-Beliefs neu laden
- Folgt dem bestehenden Industry->Product Dependent-Pattern

### Ersetzt

Die bisherigen customerConcerns Freitext-Textarea-Felder werden komplett durch die Chip-Auswahl ersetzt.

---

## 3. Seeder

### BeliefSeeder

Liefert vordefinierte Beliefs mit `user_id = null` (global verfuegbar).

**Umfang:** Allgemein (5-8 Stueck) + bestehende Industries (3-5 pro Branche) + bestehende Products (2-3 pro Produkt).

**Beispiele allgemein:**
- "Verkaufer wollen nur mein Bestes — mein Geld"
- "Die uebertreiben immer bei ihren Versprechen"
- "Ich werde ueber den Tisch gezogen"
- "Der will mir nur etwas andrehen"
- "Wenn ich Interesse zeige, werde ich bedraengt"

**Beispiele branchenspezifisch (Solar):**
- "Viele haben erlebt, dass 70% Ersparnis versprochen wurde und am Ende war es die Haelfte"

---

## 4. AI-Agent Integration

### Stage01WarmUpAgent Prompt-Aenderung

Statt `$script->customer_concerns` (JSON) werden `$script->beliefs` (Pivot) geladen und gruppiert uebergeben:

- **Allgemeine Vorbehalte:** Liste der general-Beliefs
- **Branchenspezifisch ({Industry}):** Liste der industry-Beliefs
- **Produktspezifisch ({Product}):** Liste der product-Beliefs

Gibt dem Agent besseren Kontext fuer den C-Baustein (Volksglaubenssatz).

---

## 5. Migration bestehender Daten

- `customer_concerns` JSON-Spalte wird per Migration von `scripts` entfernt
- Bestehende Scripts verlieren ihre Concerns (kein Produktions-Problem)

---

## 6. Betroffene Komponenten

| Komponente | Aenderung |
|------------|----------|
| **NEU: BeliefScope** | Enum (app/Enums/BeliefScope.php) |
| **NEU: Belief** | Model, Migration, Factory, Seeder |
| **NEU: belief_script** | Pivot-Migration |
| **Script** | Neue beliefs()-Relation, customer_concerns entfernen |
| **Create.php** | Belief-Auswahl statt customerConcerns, Dependent-Loading, Modal |
| **create.blade.php** | Chip/Tag-UI, 3 Gruppen, Modal |
| **Show.php** | Beliefs statt customer_concerns laden |
| **show.blade.php** | Beliefs-Anzeige aktualisieren |
| **Stage01WarmUpAgent** | Gruppierte Beliefs im Prompt |
| **Tests** | Alle betroffenen Komponenten |

---

## 7. Entscheidungen

| Entscheidung | Wahl | Begruendung |
|-------------|------|-----------|
| Datenhaltung | Einzelne Tabelle mit Scope-Enum | Einfach, wenig Code, klar verstaendlich |
| UI-Pattern | Chip/Tag-Auswahl | Kompakt, modern, visuell klar |
| Persistenz eigener Beliefs | Dauerhaft in DB | Waechst als persoenliche Bibliothek |
| customer_concerns | Komplett ersetzen | Pivot-Tabelle ist sauberer als JSON |
| Seed-Umfang | Umfangreich | Allgemein + Industries + Products |
