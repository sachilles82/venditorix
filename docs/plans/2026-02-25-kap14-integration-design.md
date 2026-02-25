# Design: Kapitel 14 Integration in Stufe 1

**Datum:** 25. Februar 2026
**Status:** Approved
**Grundlage:** `docs/analyse/2026-02-25-stufe1-kap14-integration-gap-analyse.md`

---

## 1. Ziel

Integration von vier Kapitel-14-Konzepten (Sicherheits-Pacing, Beduerfnisse-Pacing, Aktiv-Unterstuetzende Rolle, Realitaets-Synchronisation) in die bestehende Stufe-1-Implementierung. Die Konzepte sind vier Schichten desselben Prozesses:

```
SCHICHT 4 (Haltung):      ENTSCHEIDUNGSHELFER — "Ich bin auf deiner Seite"
SCHICHT 3 (Meta-Prozess): REALITAETS-SYNCHRONISATION — "Erst allgemeine Realitaet, dann Beduerfnis triggern"
SCHICHT 2 (Schutz):       SICHERHEITS-PACING — Block 1: "man" | Block 3: "Sie"
SCHICHT 1 (Richtung):     BEDUERFNISSE-PACING — Profit | Sicherheit | Komfort | Ansehen | Freude
```

---

## 2. Design-Entscheidungen

| Frage | Entscheidung | Begruendung |
|-------|-------------|-------------|
| CustomerNeed Auswahl | **Hybrid:** Agent leitet ab, User kann ueberschreiben | 80% korrekte Auto-Ableitung, User korrigiert Edge Cases |
| Need-Ebene | **Pro Script** (ein Need fuer alle Bloecke) | Kohaerenz im Gespraech, einfache UI |
| Sicherheits-Gradient Durchsetzung | **Harte Instruktion + Beispiele** (Phase 1), Evaluator-Check (Phase 3) | Few-Shot-Beispiele sind staerkster LLM-Hebel |
| Ja-Zwang Reframing | **Gedankenlesen-Check** ersetzt Ja-Zwang, Validierungsmechanik bleibt | "Wuerde der Kunde innerlich nicken?" ist schaerfer als "Kann er Nein sagen?" |
| Prompt-Struktur | **Manifest-Praeambel + gezielte Aenderungen** | Agent versteht das WARUM, Einzelregeln haben Kontext |
| Few-Shot-Beispiele | Bestehende 3 ueberarbeiten + 1 Beduerfnis-Kontrast-Beispiel | Beispiele muessen Regeln widerspiegeln, sonst gewinnt LLM-Bias |

---

## 3. Phasen-Architektur

```
┌─────────────────────────────────────────────────────────────┐
│ PHASE 1: Prompt-Fundament                                    │
│                                                              │
│ Stage01WarmUpAgent.php                                       │
│   + Psychologisches Fundament (Manifest-Praeambel)          │
│   ~ Rolle: Gedankenlesen statt Ja-Zwang                     │
│   ~ Formel-Tabelle: B=Gedankenlesen-Zone, C=Pacing-Zone     │
│   ~ Reasoning: 8 Schritte (Beduerfnis-Kompass + Gradient)   │
│   ~ Qualitaetsregeln: Gedankenlesen-Check                   │
│   ~ Few-Shot-Beispiele: Block 1 auf "man"-Muster            │
│                                                              │
│ StageAgent.php                                               │
│   ~ "ZWINGENDE REFRAME-LOGIK" → "RICHTUNGS-IMPULS"         │
│                                                              │
│ EbenenResonanz.php                                           │
│   + Sicherheits-Gradient (Pflicht-Regel pro Block)          │
├─────────────────────────────────────────────────────────────┤
│ PHASE 2: Beduerfnis-System                                   │
│                                                              │
│ + CustomerNeed.php (Enum, 5 Werte)                          │
│ ~ Script Model + Migration (customer_need, nullable)        │
│ ~ BenchmarkScenario Model + Migration                       │
│ ~ ScenarioForm: Dropdown bei Script-Erstellung              │
│ ~ ReframeLogicAgent.php (Beduerfnis als Parameter)          │
│ ~ Stage01WarmUpAgent.php (Beduerfnis-Kontext im Prompt)     │
│ ~ ScriptOrchestratorAgent.php (Need durchreichen)           │
│ ~ BenchmarkScenarioSeeder (Need-Zuordnung)                  │
├─────────────────────────────────────────────────────────────┤
│ PHASE 3: Qualitaetssicherung                                 │
│                                                              │
│ ~ QualityEvaluatorAgent.php                                  │
│   ~ ja_zwang → gedankenlesen_effekt                         │
│   + triggered_need (neues Schema-Feld)                       │
│   + FUCHS-REJECT #8: Sicherheits-Gradient-Bruch             │
│ ~ Tests anpassen + neue Tests                                │
└─────────────────────────────────────────────────────────────┘

Reihenfolge: Phase 1 → 2 → 3 (sequenziell, nach jeder Phase testen)
```

**Was sich NICHT aendert:** A+B+C+D Formel-Struktur, Dornen-Blacklist, ThornMap, Kamera-Regel, Abstraktions-Lift, Logik-Bruecke, FuchsIntensitaet, CustomerMood + Stimmungs-Rollen, Schema-Struktur der generierten Wirklichkeiten.

---

## 4. Phase 1: Prompt-Aenderungen im Detail

### 4.1 Psychologisches Fundament (NEU)

Neue Methode `psychologicalFoundationInstruction()` in `Stage01WarmUpAgent`, eingefuegt VOR der Rollendefinition:

```
## Psychologisches Fundament

Dein einziges Ziel ist VERTRAUEN. Vertrauen entsteht nicht durch Argumente,
sondern durch das Gefuehl, VERSTANDEN zu werden.

Jeder Mensch traegt ein eigenes Weltmodell in sich -- geformt aus Erlebnissen,
Meinungen, Aengsten und Sehnsuechten. Wenn das Weltmodell des Kunden und das
des Verkaeufers aufeinandertreffen, entsteht in der Ueberlappung eine
Schnittmenge: der Bereich, in dem beide gleich fuehlen und gleich erleben.
Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer.

Dein Werkzeug ist die "Realitaets-Synchronisation": Du schwingst dich auf die
Frequenz des Kunden ein, indem du (1) eine allgemein gueltige, unbestreitbare
Realitaet benennst -- etwas, das keinen Widerspruch erzeugt (Sicherheits-Pacing),
und (2) eines der fuenf Grundbeduerfnisse triggerst -- Profit, Sicherheit,
Komfort, Ansehen oder Freude -- damit der Kunde spuert: Dieser Mensch versteht,
was mir WIRKLICH wichtig ist (Beduerfnisse-Pacing).

Wie ein Motor braucht ein Mensch eine Aufwaermphase. Wirklichkeit 1 oeffnet die
Tuer einen Spalt -- halte sie einfach, denn zu viel Naehe wuerde die Tuer
zuschlagen. Wirklichkeit 2 drueckt die Tuer weiter auf. Wirklichkeit 3 oeffnet
sie ganz -- sei warm und verbindend.
```

### 4.2 Rollendefinition

**ALT:**
```
Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer
Verkaufs-Kybernetik. Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs)
in "unbestreitbare Wirklichkeiten", die ein unweigerliches "Ja" beim Kunden
erzwingen und so massiv Vertrauen (Rapport) aufbauen.
```

**NEU:**
```
Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer
Verkaufs-Kybernetik. Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs)
in "unbestreitbare Wirklichkeiten", die das Erleben des Kunden so praezise
spiegeln, dass er denkt: "Woher weiss der das ueber mich?!" Du bist dabei
kein Aufschwaetzer, sondern ein Entscheidungshelfer -- jemand, der dem Kunden
hilft, die richtige Wahl zu treffen.
```

### 4.3 Formel-Tabelle (B + C Annotation)

**ALT:**
```
| B | Wahrnehmungsbruecke | Filmbare Szene mit sensorischen Ankern (→ KAMERA-REGEL). |
| C | Volksglaubenssatz   | Unbestreitbares Naturgesetz (→ ABSTRAKTIONS-LIFT). MUSS
|   |                     | ueber ein kausales Scharnier an B anknuepfen (→ LOGIK-BRUECKE). |
```

**NEU:**
```
| B | Wahrnehmungsbruecke | GEDANKENLESEN-ZONE: Filmbare Szene mit sensorischen Ankern
|   |                     | (→ KAMERA-REGEL). Hier spiegelst du KONKRETES Kunden-Erleben. |
| C | Volksglaubenssatz   | PACING-ZONE: Unbestreitbares Naturgesetz (→ ABSTRAKTIONS-LIFT).
|   |                     | Hier bleibst du ALLGEMEIN und unbestreitbar. MUSS ueber ein
|   |                     | kausales Scharnier an B anknuepfen (→ LOGIK-BRUECKE). |
```

### 4.4 Kybernetische Kette (Sicherheits-Gradient)

**ALT:**
```
| Block 1 | Umwelt-Ebene     | Leichtes Ja — Allgemeine Branchenwahrheit    |
| Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl |
| Block 3 | Werte-Ebene      | Verbindendes Ja — Fundament fuer Zusammenarbeit |
```

**NEU:**
```
| Block 1 | Umwelt-Ebene     | Leichtes Ja — Allgemeine Branchenwahrheit.
|         |                   | B-Teil: "man"/"die Branche" — KEINE direkte "Sie"-Ansprache. |
| Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl.
|         |                   | B-Teil: "Sie kennen das vielleicht" erlaubt. |
| Block 3 | Werte-Ebene      | Verbindendes Ja — Fundament fuer Zusammenarbeit.
|         |                   | B-Teil: Direkte, warme "Sie"-Ansprache. |
```

### 4.5 Reasoning-Kette (7 → 8 Schritte)

**ALT:**
```
1. Dornen-Blacklist aufstellen
2. Hoehere Wahrheit (Reframe-Logik) als Naturgesetz formulieren
3. Szenario fuer B-Teil (Kamera-Regel)
4. JA-ZWANG-CHECK: Kann der Kunde "Nein" sagen? Wenn ja → umformulieren!
5. BRUECKEN-LOGIK: Mangel in B, Gesetz in C
6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK
7. WARUM-KETTE: belief_kern → gegenteil → naturgesetz_prinzip
```

**NEU:**
```
1. BEDUERFNIS-KOMPASS: Welches der 5 Grundbeduerfnisse (Profit, Sicherheit,
   Komfort, Ansehen, Freude) steckt hinter diesem Belief? Dies steuert
   die Richtung des C-Teils.
2. Dornen-Blacklist aufstellen
3. Hoehere Wahrheit (Reframe-Logik) als Naturgesetz formulieren --
   gefiltert durch das erkannte Grundbeduerfnis.
4. Szenario fuer B-Teil (Kamera-Regel, zielgruppenspezifisch)
5. GEDANKENLESEN-CHECK: Wuerde der Kunde bei dieser Formulierung innerlich
   nicken und denken "Woher weiss der das?"? Wenn nein → umformulieren!
6. BRUECKEN-LOGIK: Mangel in B, Gesetz in C
7. SICHERHEITS-GRADIENT-CHECK: Block 1 = "man"/Branche? Block 2 = Uebergang?
   Block 3 = persoenliche Ansprache? Wenn Gradient verletzt → anpassen!
8. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK (Tonfall per Layer)
```

WARUM-KETTE entfaellt als separater Schritt -- integriert in Schritt 3 mit Beduerfnis-Filter.

### 4.6 Qualitaetsregeln

**ALT:**
```
Ja-Zwang: Jede Frage MUSS so formuliert sein, dass der Kunde nur "Ja" sagen kann.
```

**NEU:**
```
Gedankenlesen: Jede Wirklichkeit MUSS so formuliert sein, dass der Kunde
innerlich nickt und denkt "Woher weiss der das?" -- nicht bloss hoeflich
zustimmt, sondern sich ERKANNT fuehlt.
```

### 4.7 StageAgent: Reframe-Label

**ALT:**
```
-> ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen): "..."
```

**NEU:**
```
-> RICHTUNGS-IMPULS (Kompass fuer Teil C, nicht woertlich uebernehmen): "..."
```

### 4.8 EbenenResonanz: Sicherheits-Gradient

Neue Zeilen in `allLayersPrompt()` pro Layer:

```
Umwelt-Ebene:
  SICHERHEITS-PACING: Adressierung NUR mit "man", "die Branche", "in der Branche".
  KEINE "Sie"- oder "Ihr"-Ansprache im B-Teil.

Erfahrungs-Ebene:
  SICHERHEITS-PACING: "Sie kennen das vielleicht" und "Sie haben sicher auch schon"
  sind erlaubt. Mischung aus "man" und "Sie".

Werte-Ebene:
  SICHERHEITS-PACING: Direkte, warme "Sie"-Ansprache. Persoenlich und verbindend.
```

### 4.9 Few-Shot-Beispiele

**Block-1 B-Teile auf "man"-Muster umschreiben.** Beispiel IT/Cloud:

ALT: `"Vermutlich haben Sie auch schon einmal morgens das Logfile geoeffnet..."`
NEU: `"Vermutlich kennt man das in der IT nur zu gut: Man oeffnet morgens das Logfile..."`

Block 2 und 3 behalten "Sie"-Ansprache.

**Reasoning-Chains in Fallback-Beispielen anpassen:** Neue Schrittnamen (BEDUERFNIS-KOMPASS, GEDANKENLESEN-CHECK, SICHERHEITS-GRADIENT-CHECK).

**Neues Beduerfnis-Kontrast-Beispiel** (~10 Zeilen):

```
## Beduerfnis-Kompass Beispiel

Belief: "Man weiss nie, ob man dem Berater wirklich vertrauen kann"

→ CustomerNeed = Sicherheit:
  C-Teil: "...weil echtes Vertrauen nur dort waechst, wo man sich von
           Anfang an aufeinander verlassen kann"

→ CustomerNeed = Komfort:
  C-Teil: "...weil echte Leichtigkeit erst dort beginnt, wo man sich
           um Vertrauen keine Gedanken mehr machen muss"

Gleicher Belief, andere Richtung. Der Beduerfnis-Kompass bestimmt,
welche Facette der C-Teil beleuchtet.
```

---

## 5. Phase 2: Beduerfnis-System im Detail

### 5.1 CustomerNeed Enum

```php
// app/Enums/CustomerNeed.php
enum CustomerNeed: string
{
    case Profit     = 'profit';      // "Was bringt mir das?"
    case Sicherheit = 'sicherheit';  // "Kann ich dem vertrauen?"
    case Komfort    = 'komfort';     // "Wie einfach ist das?"
    case Ansehen    = 'ansehen';     // "Was denken andere?"
    case Freude     = 'freude';      // "Fuehlt sich das richtig an?"
}
```

Mit `label()` und `promptHint()` Methoden.

### 5.2 BenchmarkScenario + Script Model

```
Migration: add_customer_need_to_benchmark_scenarios_table
  → $table->string('customer_need')->nullable()->after('sales_tone')

Model:
  $fillable: + 'customer_need'
  casts():   + 'customer_need' => CustomerNeed::class
```

Gleiches fuer Script Model falls separates Feld noetig.

### 5.3 ScenarioForm

```
+ public ?string $customerNeed = null;
+ Validation: 'customerNeed' => ['nullable', 'string', Rule::enum(CustomerNeed::class)]
+ $data[]: 'customer_need' => $validated['customerNeed']
+ loadScenarioIntoForm(): $this->customerNeed = $scenario->customer_need?->value
```

UI: Dropdown neben Stimmung/Tonalitaet mit leerer Option "Agent entscheidet automatisch".

### 5.4 ReframeLogicAgent

Neuer optionaler Parameter `?CustomerNeed $need`. Erweitert die Warum-Kette:

```
belief_kern → gegenteil → [CustomerNeed-Filter] → naturgesetz_prinzip → suggestion
```

### 5.5 Seeder: Need-Zuordnung

| Szenario | CustomerNeed | Begruendung |
|----------|-------------|-------------|
| Versicherung — Skeptischer GF | **Sicherheit** | Lebensversicherung = Absicherung |
| Immobilien — Gleichgueltige Privatperson | **Profit** | Eigentumswohnung = Investition |
| Automobil — Skeptischer Privatkunde | **Komfort** | Neuwagen = Alltagskomfort |
| Energie — Neugieriger Freiberufler | **Profit** | Solaranlage = ROI |
| IT — Genervte Fuehrungskraft | **Komfort** | Cloud = Komplexitaet reduzieren |

### 5.6 Flow durch den Code

```
ScenarioForm → BenchmarkScenario → ScriptOrchestratorAgent → Stage01WarmUpAgent
(Dropdown)     (customer_need)      (Script::$need)           (Prompt-Kontext)
                                                                    │
                                                          Wenn Need gesetzt:
                                                            → "Grundbeduerfnis: Komfort"
                                                          Wenn Need NULL:
                                                            → Reasoning Schritt 1 leitet ab
```

---

## 6. Phase 3: Qualitaetssicherung im Detail

### 6.1 QualityEvaluatorAgent

**Kriterium umbenennen:** `ja_zwang` → `gedankenlesen_effekt`

Score-Skala:
```
1 = Platte Binsenweisheit, kein Wiedererkennungs-Moment
2 = Allgemein richtig, aber austauschbar
3 = Trifft die Branche, aber nicht das konkrete Erleben
4 = Klarer Wiedererkennungs-Moment, Kunde fuehlt sich verstanden
5 = "Woher weiss der das?!" -- praezise Spiegelung des Kunden-Erlebens
```

**Neues Schema-Feld:** `triggered_need` (enum: profit|sicherheit|komfort|ansehen|freude)

**Neuer FUCHS-REJECT #8:** Sicherheits-Gradient-Bruch (Block 1 mit "Sie" im B-Teil ODER Block 3 mit unpersoenlichem "man").

### 6.2 Test-Strategie

| Phase | Was testen | Wie |
|-------|-----------|-----|
| 1 | Keine bestehenden Tests brechen | `php artisan test --compact` (voller Suite-Lauf) |
| 1 | Block 1 nutzt "man"-Muster | Manueller Benchmark-Run, Ausgabe pruefen |
| 2 | CustomerNeed Enum + Migration | Unit-Test: Enum-Werte, Cast auf Model |
| 2 | ScenarioForm akzeptiert customer_need | Feature-Test: Form Validation |
| 2 | Need fliesst durch bis Agent | Feature-Test: ScriptOrchestrator |
| 3 | Evaluator nutzt neues Kriterium | Unit-Test: gedankenlesen_effekt im Schema |
| 3 | FUCHS-REJECT #8 greift | Unit-Test: Block 1 mit "Sie" wird rejected |

---

## 7. Betroffene Dateien

| Datei | Phase | Aenderungstyp |
|-------|-------|---------------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | 1+2 | Praeambel, Rolle, Reasoning, Schema, Beispiele |
| `app/Ai/Agents/StageAgent.php` | 1 | "ZWINGENDE REFRAME-LOGIK" → "RICHTUNGS-IMPULS" |
| `app/Support/EbenenResonanz.php` | 1 | Sicherheits-Gradient pro Layer |
| `app/Enums/CustomerNeed.php` | 2 | NEU: Enum mit 5 Werten |
| `app/Models/BenchmarkScenario.php` | 2 | + customer_need Feld + Cast |
| `app/Livewire/Benchmarks/ScenarioForm.php` | 2 | + customerNeed Property, Validation, Persistierung |
| `resources/views/livewire/benchmarks/scenario-form.blade.php` | 2 | + Dropdown UI |
| `database/migrations/xxxx_add_customer_need_*.php` | 2 | NEU: Migration |
| `database/seeders/BenchmarkScenarioSeeder.php` | 2 | + customer_need Zuordnung |
| `app/Ai/Agents/ReframeLogicAgent.php` | 2 | + CustomerNeed Parameter |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | 2 | Need durchreichen |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | 3 | Kriterium + Schema + FUCHS-REJECT |

---

## 8. Risiken und Gegenmassnahmen

| Risiko | Gegenmassnahme |
|--------|---------------|
| Uebersicherung: Alle Bloecke zu allgemein | Sicherheits-Gradient explizit: Block 1 = max, Block 3 = reduziert |
| Ueber-Parametrisierung: Zu viele Knoepfe | CustomerNeed nullable, Auto-Ableitung als Default |
| Prompt-Laenge: +50-80 Zeilen Tokens | Kompakt formulieren, nicht akademisch erklaeren |
| Widerspruch: "Ja erzwingen" vs. "Entscheidungshelfer" | Rollendefinition AENDERN, nicht nur ergaenzen |
| Few-Shot-Dominanz: Beispiele widersprechen Regeln | Block-1-Beispiele auf "man"/"Branche" umschreiben |
| Regression: Aenderungen verschlechtern Ausgabe | Nach jeder Phase Benchmark-Run, Ergebnisse vergleichen |
