# Empathy Map Generator -- Design

**Datum:** 2026-02-26
**Status:** Genehmigt

## Zusammenfassung

Professioneller Empathy Map Generator als Livewire-Komponente, vollständig in die Venditorix-App integriert. Wizard-basierter Erstellungsprozess (7 Schritte), CRUD-Workflow mit Datenbank-Persistenz, vordefinierte + benutzerdefinierte Templates, klassische Empathy Map Visualisierung, deterministische Zusammenfassung + optionale AI-Analyse.

Basiert auf den Erkenntnissen aus `docs/empathie/Einschätzung.txt` und dem bestehenden `docs/empathie/Empathy Generator.html`.

## Entscheidungen

- **Integration:** Livewire-Komponente mit Flux UI, im App-Layout mit Sidebar-Navigation
- **Umfang:** Vollständig professionell (alle Verbesserungen aus Einschätzung)
- **Persistenz:** CRUD-Workflow mit DB (Index, Create, Edit, Show) -- wie Scripts/Benchmarks
- **Templates:** Vordefinierte Templates + User kann eigene Templates erstellen/speichern
- **AI:** Hybrid -- deterministische Basis-Zusammenfassung + optionaler AI-Button für tiefere Analyse
- **Wizard:** Mehrstufiger Wizard der methodisch korrekten Reihenfolge (außen → innen)

---

## 1. Datenmodell

### Tabelle `empathy_maps`

| Spalte | Typ | Beschreibung |
|---|---|---|
| id | ulid | Primary Key |
| user_id | FK (nullable) | Besitzer (null = vordefiniertes Template) |
| name | string | Titel der Map |
| persona_name | string | Name der Persona |
| age_range | string (nullable) | Alter/Phase |
| product | string (nullable) | Produkt/Angebot |
| market | string (nullable) | Markt/Branche |
| buying_stage | string | Enum: erstinformation, vergleich, evaluation, entscheidung, bestandskunde |
| data_sources | text (nullable) | Woher stammen die Daten |
| trust | tinyint | 1-5 |
| price_focus | tinyint | 1-5 |
| risk_aversion | tinyint | 1-5 |
| advice_need | tinyint | 1-5 |
| sees | json | Array von {text, evidence} |
| hears | json | Array von {text, evidence} |
| says_does | json | Array von {text, evidence} |
| thinks_feels | json | Array von {text, evidence} |
| pains | json | Array von {text, evidence, priority} |
| gains | json | Array von {text, evidence, priority} |
| barriers | json | Array von {text, evidence} |
| decision_criteria | json | Array von {text, weight} |
| custom_notes | text (nullable) | Freitext |
| generated_summary | text (nullable) | Deterministische Zusammenfassung |
| ai_analysis | text (nullable) | AI-generierte Ableitungen (JSON) |
| is_template | boolean | User-eigenes Template? |
| template_key | string (nullable) | Vordefiniertes Template (Seed) |
| timestamps | | |

### Enums

**BuyingStage:** erstinformation, vergleich, evaluation, entscheidung, bestandskunde

**EvidenceLevel** (in JSON-Feldern): beobachtet, wahrscheinlich, annahme

---

## 2. Routes & Components

### Routes (`routes/empathy-maps.php`)

| Method | URI | Component | Beschreibung |
|---|---|---|---|
| GET | /empathy-maps | EmpathyMaps\Index | Liste aller Maps |
| GET | /empathy-maps/create | EmpathyMaps\Create | Wizard (neu) |
| GET | /empathy-maps/{empathyMap}/edit | EmpathyMaps\Edit | Wizard (bearbeiten) |
| GET | /empathy-maps/{empathyMap} | EmpathyMaps\Show | Vollständige Map-Ansicht |

### Livewire Components

```
app/Livewire/EmpathyMaps/
├── Index.php          # Liste mit Tabs (Meine Maps / Templates)
├── Create.php         # Wizard-Logik, Step-State
├── Edit.php           # Wie Create, aber mit bestehender Map
└── Show.php           # Read-only Visualisierung + AI-Button
```

### Sidebar-Navigation

Neuer Eintrag zwischen "Benchmarks" und "Workflow":
```
Empathy Maps (heart icon)
```

---

## 3. Wizard-Flow (Create/Edit)

7 Schritte, methodisch korrekte Reihenfolge (außen → innen):

| Step | Titel | Felder |
|---|---|---|
| 1 | Grundprofil | name, persona_name, age_range, product, market, buying_stage, data_sources + Template-Auswahl |
| 2 | Verhaltensregler | trust, price_focus, risk_aversion, advice_need (Slider) |
| 3 | Sieht & Hört | sees[], hears[] -- Chips + Custom-Input + Evidenzmarkierung |
| 4 | Sagt/Tut & Denkt/Fühlt | says_does[], thinks_feels[] -- gleiche Mechanik |
| 5 | Pain & Gain | pains[], gains[] -- mit Evidenz + Sortierung für Top 3 |
| 6 | Barrieren & Kriterien | barriers[], decision_criteria[] mit Gewichtung (1-5) |
| 7 | Review & Generieren | Zusammenfassung aller Eingaben, Speichern, optionale AI-Analyse, "Als Template speichern" Checkbox |

### Wizard UI

- Fortschrittsleiste oben (7 Steps, farbkodiert)
- Zurück/Weiter Buttons pro Step
- Validierung beim Weiterklicken (Step 1: name + persona_name required, Rest optional)
- Volle Breite im Main-Bereich, zentrierter Content

### Chip-Eingabe mit Evidenzmarkierung (Steps 3-6)

- Vordefinierte Optionen als klickbare Chips
- Custom-Input-Feld für eigene Einträge
- Jeder ausgewählte Eintrag bekommt Evidenz-Badge (Dropdown):
  - Beobachtet (grün)
  - Wahrscheinlich (gelb)
  - Annahme (orange)

### Pain/Gain Priorisierung (Step 5)

- Ausgewählte Items als sortierbare Liste
- Oberste 3 automatisch als "Top 3" markiert
- Hoch/Runter-Buttons für Reihenfolge

---

## 4. Show-Seite Visualisierung

### Profi-Header

Persona, Szenario/Produkt, Markt, Kaufphase, Datenquellen, Stand/Datum

### Statistik-Karten (4er Grid)

Vertrauen | Preisfokus | Risikoscheu | Beratungsbedarf (Label: sehr niedrig → sehr hoch)

### Klassische Empathy Map (Kreuz-Layout)

Visualisierung im klassischen Empathy Map Stil (wie Stephanie Davis Beispiel):

- Zentraler Persona-Avatar mit Initialen
- 4 Dreieck-Sektionen um das Zentrum:
  - Oben: "Denkt & Fühlt" (rot/rosa Badge)
  - Links: "Hört" (grün Badge)
  - Rechts: "Sieht" (blau Badge)
  - Unten: "Sagt & Tut" (blau Badge)
- Einträge als Text-Liste in jeder Sektion
- Farbkodiert nach Evidenz (grün/gelb/orange)
- Umsetzung mit CSS clip-path oder border-triangles

### Pain/Gain (unterhalb der Map)

Zwei Karten nebeneinander:
- Probleme (rot) -- Top 3 markiert
- Vorteile (grün) -- Top 3 markiert

### Kaufbarrieren & Entscheidungskriterien (2 Spalten)

- Barrieren als Liste mit Evidenz-Badges
- Kriterien als Balken mit Gewichtung

### Zusammenfassung & Ableitungen

- Deterministische Zusammenfassung (automatisch)
- "AI-Analyse generieren" Button
- AI-Ergebnis: 3 Karten (Marketing | Vertrieb | Produkt)

### Aktionen

Bearbeiten | JSON exportieren | Zurück zur Liste

---

## 5. Deterministische Zusammenfassung

### Service: `App\Services\EmpathyMapSummaryGenerator`

**Profiltext:** Generiert aus Slider-Werten + Eingaben (Logik übernommen + erweitert vom bestehenden HTML-Generator)

**Key Insights** (automatisch priorisiert):
- Hauptschmerz: Top-1 Pain
- Hauptziel: Top-1 Gain
- Innerer Treiber: Top-1 Thinks/Feels
- Sichtbares Verhalten: Top-1 Says/Does
- Wichtigster Einfluss: Top-1 Hears
- Marktsignal: Top-1 Sees

**Empfohlene Ansprache** (regelbasiert):
- trust ≤ 2 → "Vertrauen zuerst aufbauen: transparent, faktenbasiert"
- price ≥ 4 → "Gesamtnutzen und Folgekosten klar erklären"
- risk ≥ 4 → "Risiko reduzieren: Referenzen, Garantien"
- advice ≥ 4 → "Schritt-für-Schritt führen"
- advice ≤ 2 → "Kurz, klar, entscheidungsorientiert"
- Weitere Regeln basierend auf ausgewählten Chips

**Vermeidungen** (regelbasiert aus Slider-Werten)

---

## 6. AI-Integration

**Trigger:** Button "AI-Analyse generieren" auf Show-Seite

**Input an Prism/Gemini:**
- Alle Map-Daten als strukturierter Kontext
- Deterministische Zusammenfassung als Basis
- Auftrag: Operative Ableitungen in 3 Sektionen

**Output** (gespeichert als JSON in `ai_analysis`):
```json
{
  "marketing": ["Botschaft 1...", "Botschaft 2..."],
  "vertrieb": ["Ansatz 1...", "Ansatz 2..."],
  "produkt": ["Empfehlung 1...", "Empfehlung 2..."]
}
```

**Kosten-Hinweis** vor dem Generieren.

---

## 7. Templates

### Vordefinierte Templates (Seeder)

6 Templates mit `user_id = null`, `is_template = true`:

| template_key | Persona | Markt |
|---|---|---|
| skeptisch-privat | Skeptischer Privatkunde | B2C / Automobil |
| preisfokus-privat | Preisfokussierter Käufer | B2C |
| qualitaet-privat | Qualitätsorientierter Käufer | B2C |
| b2b-einkauf | B2B Einkaufsleiter | B2B |
| geschaeftsfuehrer-kmu | Geschäftsführer KMU | B2B |
| early-adopter | Early Adopter / Innovator | B2C / B2B |

### User-eigene Templates

- Checkbox "Als eigenes Template speichern" auf Step 7
- Erstellt Kopie mit `is_template = true`, `user_id = auth()->id()`

### Template-Auswahl (Step 1)

- Dropdown gruppiert: Leer starten | Vordefinierte | Meine Templates
- Bei Auswahl: Alle Felder vorausgefüllt, unabhängige Kopie

### Index-Seite Tabs

- **Meine Maps:** `is_template = false`, `user_id = auth`
- **Templates:** Vordefinierte (`user_id = null`) + eigene (`user_id = auth, is_template = true`)

---

## 8. Testing

### Feature Tests (`tests/Feature/EmpathyMaps/`)

| Test | Prüft |
|---|---|
| IndexTest | Liste, Tabs, nur eigene Maps sichtbar |
| CreateTest | Wizard durchlaufen, Validierung, Template vorladen, Speichern |
| EditTest | Map laden, ändern, speichern |
| ShowTest | Map anzeigen, Zusammenfassung korrekt |
| DeleteTest | Map löschen, nur eigene löschbar |
| TemplateTest | Eigenes Template erstellen, aus Template neue Map, vordefinierte nicht löschbar |

### Unit Tests (`tests/Unit/`)

| Test | Prüft |
|---|---|
| EmpathyMapSummaryGeneratorTest | Regelbasierte Zusammenfassung bei verschiedenen Slider-Kombinationen |
| EmpathyMapTest | Model-Casts, Enum-Werte, Scopes |

---

## 9. JSON-Export

- Button auf Show-Seite
- Server-generierter Download
- Enthält: Input-Daten + Zusammenfassung + AI-Analyse (falls vorhanden)
- Dateiname: `{slugified-persona-name}-empathy-map.json`

---

## 10. Dateiübersicht

```
database/
├── migrations/xxxx_create_empathy_maps_table.php
├── seeders/EmpathyMapSeeder.php

app/
├── Models/EmpathyMap.php
├── Enums/BuyingStage.php
├── Enums/EvidenceLevel.php
├── Services/EmpathyMapSummaryGenerator.php
├── Livewire/EmpathyMaps/
│   ├── Index.php
│   ├── Create.php
│   ├── Edit.php
│   └── Show.php

resources/views/livewire/empathy-maps/
├── index.blade.php
├── create.blade.php
├── edit.blade.php
└── show.blade.php

routes/empathy-maps.php

tests/
├── Feature/EmpathyMaps/
│   ├── IndexTest.php
│   ├── CreateTest.php
│   ├── EditTest.php
│   ├── ShowTest.php
│   ├── DeleteTest.php
│   └── TemplateTest.php
└── Unit/
    ├── EmpathyMapSummaryGeneratorTest.php
    └── EmpathyMapTest.php
```
