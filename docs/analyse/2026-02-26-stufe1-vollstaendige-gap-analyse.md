# Venditorix Stufe 1 — Vollständige Gap-Analyse: Theorie vs. Code

**Datum:** 26. Februar 2026
**Scope:** Stufe 1 (Aufwärmphase und Vertrauensaufbau)
**Methode:** Parallele Deep-Analysis durch 4 spezialisierte Analyse-Agenten
**Quellen:**
- Theorie: `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md`
- Code: `app/Ai/Agents/`, `app/Support/`, `app/Enums/`, `app/Jobs/`, Tests
- Voranalysen: `docs/analyse/2026-02-25-stufe1-*.md` (3 Dokumente)

---

## Inhaltsverzeichnis

1. [Executive Summary](#1-executive-summary)
2. [Architektur-Übersicht: Was existiert](#2-architektur-übersicht)
3. [Systematischer Theorie-Code-Abgleich](#3-systematischer-abgleich)
4. [Kritische Gaps (Severity: KRITISCH)](#4-kritische-gaps)
5. [Schwerwiegende Gaps (Severity: HOCH)](#5-schwerwiegende-gaps)
6. [Mittlere Gaps (Severity: MITTEL)](#6-mittlere-gaps)
7. [Code-Innovationen ohne Theorie-Basis](#7-code-innovationen)
8. [Widersprüche innerhalb des Codes](#8-widersprüche)
9. [Konsolidierte Gap-Matrix](#9-gap-matrix)
10. [Status der Voranalysen](#10-status-voranalysen)

---

## 1. Executive Summary

### Kernbefund

```
THEORIE:  Empathie → Gemeinsamkeiten → Gedankenlesen → Vertrauen
          "Die Theorie weiss WARUM die Technik wirkt"

CODE:     Belief → Analyse → Reframe → Naturgesetz → Wirklichkeit
          "Der Code weiss WIE man eine Wirklichkeit baut"

GAP:      Der Code hat die METHODE, aber nicht die SEELE
```

**Der Code ist technisch ausgereift** — 646 Zeilen Stage01WarmUpAgent, 398 Zeilen StageAgent-Basis, 285 Zeilen QualityEvaluator, ~3.500 Wörter Systemprompt, 9 Bewertungskriterien, 8 FUCHS-REJECT-Regeln, 70+ Tests.

**Der Code ist psychologisch unvollständig** — Kein Weltmodell-Fundament, keine Gedankenlesen-Optimierung (nur Formel-Korrektheit), kein Empathie-Schritt, keine explizite Vertrauens-Priorisierung als oberstes Ziel.

### Quantitative Zusammenfassung

| Kategorie | Anzahl | Details |
|-----------|--------|---------|
| Gaps identifiziert | 24 | 4 kritisch, 9 hoch, 11 mittel |
| Theorie-Konzepte geprüft | 42 | Aus allen 5 Theorie-Sektionen |
| Code-Dateien analysiert | 150+ | Agents, Support, Enums, Tests, Models, Jobs |
| Code-Innovationen ohne Theorie | 14 | Kamera-Regel, Dornen-Map, Ebenen-Resonanz u.a. |
| Interne Widersprüche | 4 | Im Code selbst |

---

## 2. Architektur-Übersicht

### 2.1 Vorhandene Code-Architektur

```
ScriptOrchestratorAgent.generate()
  ├── enrichBeliefsWithReframeLogic()
  │     └── ReframeLogicAgent (belief_kern → gegenteil → naturgesetz → suggestion)
  │           Speichert in Belief.positive_reframe_logic (DB-Cache)
  │
  ├── selectBeliefs(Script)
  │     └── 1 Belief pro Layer (environment/experience/values)
  │         Priorität: product > industry > general
  │
  ├── Stage01WarmUpAgent.prompt(model, provider)
  │     ├── instructions() — ~3.500 Wörter Systemprompt
  │     │     ├── Psychologisches Fundament
  │     │     ├── Fuchs-Filter (Dornen, Abstraktions-Lift, Reframe-Kompass)
  │     │     ├── Fuchs-Intensität (Level 1-5)
  │     │     ├── Mood-Amplification (7 Stimmungen)
  │     │     ├── Kybernetische Kette (3-Stufen-Progression)
  │     │     ├── Ebenen-Kalibrierung (Umwelt/Erfahrung/Werte)
  │     │     ├── A+B+C+D Syntax + Kamera-Regel + Abstraktions-Lift + Logik-Brücke
  │     │     └── Anti-Akademik-Filter
  │     │
  │     ├── messages() — Few-Shot-Beispiele
  │     │     ├── StageLibraryExample (DB, layer-aware)
  │     │     └── Fallback: 3 hardcodierte Szenarien
  │     │
  │     └── schema() — Strukturierter JSON-Output
  │           └── wirklichkeiten[{a, b, c, d, belief_reference, psychological_layer, is_deduced, dornen_vermieden}]
  │
  ├── transformResponse()
  │     └── Konvertiert Wirklichkeiten → flache StageBlocks (4 pro Wirklichkeit)
  │
  └── GenerateScriptStage (Job)
        ├── Bis zu 2 Korrektur-Versuche bei Score < 4.0
        ├── QualityEvaluatorAgent (9 Kriterien, 8 REJECT-Regeln)
        ├── BenchmarkQualityChecker (PHP-seitige Hard-Caps)
        └── Provider-Failover-Chain
```

### 2.2 Dateien-Inventar (Kernkomponenten)

| Komponente | Datei | Zeilen |
|------------|-------|--------|
| Stage Agent Base | `app/Ai/Agents/StageAgent.php` | 398 |
| Stage 1 Agent | `app/Ai/Agents/Stage01WarmUpAgent.php` | 646 |
| Quality Evaluator | `app/Ai/Agents/QualityEvaluatorAgent.php` | 285 |
| Reframe Logic | `app/Ai/Agents/ReframeLogicAgent.php` | 145 |
| Orchestrator | `app/Ai/Agents/ScriptOrchestratorAgent.php` | 119 |
| Fuchs-Vokabular | `app/Support/FuchsVokabular.php` | 98 |
| Fuchs-Intensität | `app/Support/FuchsIntensitaet.php` | 84 |
| Ebenen-Resonanz | `app/Support/EbenenResonanz.php` | 133 |
| Thorn-Map | `app/Support/PsychologicalThornMap.php` | 149 |
| Tests Stage01 | `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | 1.121 |
| Tests Mood/Int. | `tests/Feature/Ai/Stage01MoodIntensityTest.php` | 115 |

---

## 3. Systematischer Theorie-Code-Abgleich

### 3.1 Sektion 1: Beschreibung (Theorie Zeilen 12-25)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| "Wärme die Gesprächsatmosphäre an" | ⚠️ Implizit | Kein explizites "Aufwärmen"-Ziel im Prompt; Stage heißt "WarmUp", aber Zweck nicht erklärt |
| "Baue Vertrauen auf" | ⚠️ Implizit | Wort "Vertrauen" erscheint, aber nicht als OBERSTES und EINZIGES Ziel definiert |
| "Gezielte Offenlegung von Gemeinsamkeiten" | ❌ Fehlt | Kein "Gemeinsamkeiten"-Konzept; Code optimiert auf Formel-Korrektheit |
| "Menschen die ähnlich ticken fühlen sich zueinander hingezogen" | ❌ Fehlt | Psychologisches Prinzip nicht im Prompt |
| "Unbestreitbare Wirklichkeiten = Allgemeinplätze" | ✅ Implementiert | Abstraktion-Lift + Dritter-Person-Test |
| "Fragen die auf Ängste, Sehnsüchte, Zweifel abzielen" | ⚠️ Teilweise | Beliefs adressieren Ängste; Sehnsüchte und Zweifel nicht explizit |
| "Höhere Werte wie Sicherheit thematisieren" | ✅ Implementiert | CustomerNeed-Enum (profit/sicherheit/komfort/ansehen/freude) |
| "Startformulierung → Vermutung → Verb des Wahrnehmens → Volksglaubenssatz → Bestätigung" | ✅ Implementiert | A+B+C+D Syntax vollständig |
| "Kann letztlich nur mit Ja beantwortet werden" | ⚠️ Umbenannt | War "Ja-Zwang", jetzt "gedankenlesen_effekt" — Konzept verschoben |
| "Gemeinsame Schnittmenge vergrößern" | ❌ Fehlt | Kein Schnittmengen-Konzept im Code |
| "2 bis 4 unbestreitbare Wirklichkeiten" | ⚠️ Abweichung | Code generiert default 3 (exampleCount=3), konfigurierbar |
| "Binnen weniger Augenblicke freundschaftliche Atmosphäre" | ❌ Fehlt | Zeitaspekt nicht thematisiert |
| "Kunde fühlt sich verstanden und ernst genommen" | ⚠️ Teilweise | "Gedankenlesen"-Effekt zielt darauf, aber Framing ist invertiert (Formel statt Empathie) |

### 3.2 Sektion 1b: Theoretisches Fundament (Zeilen 28-82)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| **Weltmodell-Konzept**: Jeder Mensch hat eigenes Weltmodell | ❌ Fehlt | Zentrales Konzept komplett absent im Prompt |
| Weltmodell besteht aus: Worte, Geschichten, Beurteilungen, Meinungen, Erfahrungen | ❌ Fehlt | 5 Bestandteile nicht aufgeführt |
| Im Verkaufsgespräch treffen ZWEI Weltmodelle aufeinander | ❌ Fehlt | Duale Perspektive nicht modelliert |
| **Schnittmenge** als Venn-Diagramm | ❌ Fehlt | Visualisierungskonzept nicht erwähnt |
| "Je größer die Schnittmenge, desto vertrauter" | ❌ Fehlt | Kernprinzip nicht formuliert |
| A+B+C+D-Technik zielt auf Schnittmenge sichtbar machen | ❌ Fehlt | WARUM der Technik nicht erklärt |
| **Rapport** = vertrauensvolle Beziehung | ⚠️ 1x erwähnt | Wort "Rapport" erscheint 1x in Stage01, ohne Erklärung |
| Verbale und nonverbale Kommunikation passt sich an | ❌ Fehlt | Linguistische Anpassung nicht thematisiert |
| Verbale Ebene: ähnliche Wörter, Redewendungen, Geschichten | ❌ Fehlt | Sprachliche Spiegelung nicht implementiert — widerspricht sogar Anti-Akademik-Filter |
| Verkäufer kann GEZIELT positiv Einfluss nehmen | ⚠️ Implizit | Ist die Gesamtabsicht, aber nicht explizit als Prinzip benannt |
| Kunde bewertet Verkäufer positiver bei Vertrauen | ❌ Fehlt | Wirkung nicht als Motivation erklärt |
| Kunde öffnet sich und nimmt weniger kritisch auf | ❌ Fehlt | Ziel-Ergebnis nicht beschrieben |
| **Spiegelneurone** als neurophysiologische Basis | ❌ Fehlt | 0 Treffer im gesamten Code |
| Angeborene Fähigkeit, Vertrauen herzustellen | ❌ Fehlt | Neurophysiologische Legitimation fehlt |

### 3.3 Sektion 2: Syntax-Formel A+B+C+D (Zeilen 85-96)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| **A = Startsequenz (Vermutungsrahmen)** | ✅ Implementiert | 41 Sequenzen, tone-aware Filterung |
| **B = Wahrnehmung/Gefühl/Tätigkeit** | ✅✅ Erweitert | Theorie: 5 Verben. Code: Kamera-Regel mit Pflicht-Elementen (Ort/Handlung/Gegenstand), Symptom-Pflicht |
| **C = Volksglaubenssatz/Kundenbedenken** | ✅✅ Erweitert | Theorie: "branchenspezifisch, vom User geliefert". Code: Abstraktions-Lift + Dornen-Blacklist + Reframe-Logik |
| **D = Bestätigungstag** | ✅ Implementiert | 4 Tags (oder? / nicht wahr? / stimmt's? / sehe ich das richtig?) |
| Beispiel-Output mit klarer A+B+C+D-Struktur | ✅ Implementiert | Schema erzwingt strukturierten Output |

### 3.4 Sektion 3: Bausteinbibliothek (Zeilen 99-176)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| **41 Typ-A Eingangsformulierungen** | ✅ Implementiert | Alle 41 in `startSequencesForTone()`, gefiltert nach SalesTone |
| Typ A ist universell (gilt für alle Branchen) | ✅ Implementiert | Keine Branchenfilterung auf A-Ebene |
| **Typ B: gesehen, erlebt, gehört, gefühlt, Gedanken machen** | ⚠️ Transformiert | Theorie: 5 abstrakte Verben. Code verbietet diese via Kamera-Regel und fordert stattdessen filmbare Szenen. Fundamentale Neuinterpretation. |
| Typ B bezieht sich auf Wahrnehmung, Sinn, Tätigkeit | ✅✅ Erweitert | Kamera-Regel erzwingt konkrete Szenen mit Ort/Handlung/Gegenstand |
| **Typ C: Volksglaubenssätze** — branchenspezifisch, vom User | ✅ Implementiert | Beliefs werden vom User geliefert und in Script.beliefs gespeichert |
| Typ C: universelle Beispiele (Geld macht nicht glücklich etc.) | ⚠️ Nicht direkt | Universelle Beispiele nicht als Referenz im Code; stattdessen Reframe-Logik |
| "Jede Branche hat ihre unbestreitbaren Wirklichkeiten" | ✅ Implementiert | BeliefScope-Enum (general/industry/product) |
| **Typ D: 4 Bestätigungsschnipsel** | ✅ Implementiert | Exakt die 4 aus der Theorie |

### 3.5 Sektion 4: 34 Ausformulierte Beispiele (Zeilen 180-217)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| 34 vollständig ausformulierte Beispiele als Referenz | ⚠️ Reduziert | Code nutzt 9 Few-Shot-Beispiele (3 Szenarien × 3 Layer) + DB-Beispiele statt der 34 |
| Beispiele zeigen natürlichen deutschen Sprachstil | ⚠️ Stilbruch | Die 34 Theorie-Beispiele sind simpler, natürlicher. Die Code-Beispiele sind technisch dichter (Kamera-Regel, Layer-Kalibrierung) |
| Beispiele zeigen Variationsbreite (simpel bis komplex) | ⚠️ Homogen | Code-Beispiele folgen einheitlichem Muster; Theorie-Beispiele variieren stark |
| Mehrsatz-Variationen (Beispiele 32-34) | ⚠️ Nicht abgebildet | Code erzwingt strenge Einzel-Wirklichkeit pro A+B+C+D-Block |
| Implizite D-Tags (Beispiele 8, 9, 20) | ❌ Nicht erlaubt | Schema erfordert expliziten D-Teil; implizite Enden nicht möglich |

### 3.6 Sektion 5: Workflow (Zeilen 221-236)

| Theorie-Anforderung | Code-Status | Details |
|---------------------|-------------|---------|
| User-Input-Frage: "Was denken Ihre Kunden über Verkäufer?" | ✅ Implementiert | Beliefs werden über Livewire-Formular erfasst |
| Parameter: {industry} | ✅ Implementiert | Script.industry_id → Industry-Model |
| Parameter: {product} | ✅ Implementiert | Script.product_id → Product-Model |
| Parameter: {target_audience} | ✅ Implementiert | Script.target_audience_id → TargetAudience-Model (mit role + age_group) |
| Parameter: {user_input} (Kundenbedenken) | ✅ Implementiert | Beliefs-Tabelle, Many-to-Many mit Script |
| Speech-Typ: Neukundengewinnung POS | ✅✅ Erweitert | SpeechType-Enum mit 10 Varianten (7 Telefon + 3 POS) |
| Kanal: Vor Ort | ✅ Implementiert | SpeechType hat `.category()` (telefon/pos) |
| Output: 2-3 Wirklichkeiten in A+B+C+D | ✅ Implementiert | Default 3, konfigurierbar via exampleCount |
| KI-Prompt-Aufgabe: Generiere 3 Wirklichkeiten | ✅✅ Erweitert | ~3.500 Wörter statt des simplen 5-Zeilen-Prompts der Theorie |

---

## 4. Kritische Gaps (Severity: KRITISCH)

### GAP-K1: Weltmodell-Theorie fehlt komplett

**Theorie (Zeilen 28-62):**
Das gesamte theoretische Fundament basiert auf dem Konzept zweier sich überlappender Weltmodelle (Venn-Diagramm). Die Schnittmenge = Vertrauensbasis. Die A+B+C+D-Technik existiert NUR, um diese Schnittmenge sichtbar zu machen und zu vergrößern.

**Code:**
- 0 Treffer für "Weltmodell" im Systemprompt
- 0 Treffer für "Schnittmenge" im gesamten `app/`-Verzeichnis
- 0 Treffer für "Venn" im gesamten Projekt

**Auswirkung:**
Die KI kennt die MECHANIK (A+B+C+D bauen), aber nicht das ZIEL (Schnittmenge vergrößern). Sie optimiert auf formale Korrektheit statt auf psychologische Resonanz. Vergleichbar mit einem Architekten, der Statik berechnen kann, aber nicht weiß, dass das Haus bewohnbar sein soll.

**Empfehlung:**
Prompt-Präambel ergänzen: "Dein Ziel ist es, die Schnittmenge zwischen dem Weltmodell des Kunden und dem des Verkäufers sichtbar zu machen. Jede Wirklichkeit vergrößert diese Schnittmenge."

---

### GAP-K2: Gedankenlesen-Framing ist invertiert

**Theorie (Zeilen 14-22):**
"Fragen, die auf Ängste, verborgene Sehnsüchte und Zweifel abzielen und so höhere Werte thematisieren" — der Kunde soll denken: "Woher weiß er das über mich?"

**Code:**
- QualityEvaluator Dimension "gedankenlesen_effekt" (nach Phase-3-Umbenennung)
- ABER: Score-Definition optimiert auf "ERKANNT, nicht nur höflich angesprochen"
- Prompt-Rolle: "Weltklasse-Experte für Verkaufs-Kybernetik" (technischer Experte, nicht empathischer Versteher)
- Reasoning-Check fragt: "Kann der Kunde dem nur beipflichten?" (Unwiderlegbarkeit) statt: "Fühlt sich der Kunde verstanden?" (Treffgenauigkeit)

**Der fundamentale Unterschied:**
```
THEORIE:  Optimiere auf SPEZIFIK → "Woher kennt er MICH?"
CODE:     Optimiere auf ALLGEMEINHEIT → "Da kann KEINER Nein sagen"
```

**Auswirkung:**
Generierte Wirklichkeiten können alle Prüfungen bestehen und trotzdem emotionslos wirken, weil sie auf maximale Allgemeingültigkeit statt auf persönliche Treffgenauigkeit optimiert sind.

---

### GAP-K3: Empathie als Quelle fehlt

**Theorie (Zeilen 20-24):**
"Durch das Ansprechen von Ängsten, Sehnsüchten und Zweifeln fühlt sich der Kunde NICHT ÜBERGANGEN, sondern spürt, dass ihn der Verkäufer ERNST NIMMT."

**Code:**
Der Datenfluss ist Top-Down:
```
Script.beliefs (DB) → selectBeliefs() → ReframeLogic → Stage01WarmUp → Output
```
Es gibt keinen Empathie-Schritt: "Was sind die ECHTEN Ängste dieses spezifischen Kunden?" Die Beliefs kommen aus einer DB-Tabelle, nicht aus einem empathischen Verstehensprozess.

**Fehlender Schritt:**
Die Theorie impliziert einen Entdeckungsprozess: Der Verkäufer "hört in sich hinein", sucht Gemeinsamkeiten, entdeckt Überlappungen. Der Code überspringt diesen Schritt und beginnt direkt mit der Formulierung.

---

### GAP-K4: Vertrauen ist nicht als EINZIGES Oberziel definiert

**Theorie (Zeilen 12-25):**
Jeder Satz in Sektion 1 dreht sich um VERTRAUEN. Es ist unmissverständlich das einzige Ziel der Aufwärmphase.

**Code:**
- Rolle: "Weltklasse-Experte für Verkaufs-Kybernetik"
- QualityEvaluator: 9 gleichrangige Dimensionen (gedankenlesen, belief_stimmigkeit, natuerlichkeit, zielgruppen_passung, dramaturgie, formeltreue, kybernetische_reihenfolge, reframe_qualitaet, ebenen_kalibrierung)
- Kein einzelner Satz sagt: "Dein EINZIGES Ziel ist VERTRAUEN"

**Auswirkung:**
Vertrauen wird als eines von vielen Kriterien behandelt, nicht als das übergeordnete Ziel, dem alles andere dient.

---

## 5. Schwerwiegende Gaps (Severity: HOCH)

### GAP-H1: Typ B — Theorie vs. Code fundamental verschieden

**Theorie (Zeilen 147-155):**
Typ B sind abstrakte Wahrnehmungs-Verben: "gesehen, erlebt, gehört, gefühlt, Gedanken machen"

**Code:**
Kamera-Regel VERBIETET genau diese Verben:
> Verboten: "Gefühl", "bemerken", "spüren", "ahnen", "wissen", "denken", "erleben", "empfinden"

Stattdessen fordert der Code filmbare Szenen mit Pflicht-Elementen (Ort/Handlung/Gegenstand).

**Bewertung:**
Dies ist eine bewusste INNOVATION des Codes — die Kamera-Regel erzeugt lebendigere, konkretere B-Teile als die Theorie-Verben. ABER: Die Theorie-Verben werden nicht mal als Alternative angeboten. Der Code WIDERSPRICHT der Theorie aktiv, ohne dies zu dokumentieren.

**Empfehlung:**
Im Prompt dokumentieren: "Die Theorie nennt abstrakte Wahrnehmungsverben (erlebt, gefühlt). Wir nutzen stattdessen die Kamera-Regel, weil filmbare Szenen den Gedankenlesen-Effekt verstärken."

---

### GAP-H2: C-Teil — "Volksglaubenssatz" vs. "Naturgesetz"

**Theorie (Zeilen 156-169):**
Typ C ist ein "Volksglaubenssatz" — "Was die Masse glaubt über ein Thema." Einfach, volksnah, alltagssprachlich.

**Code:**
ReframeLogicAgent produziert akademische Sprache:
- "operative Souveränität", "beidseitiger wirtschaftlicher Mehrwert", "Prinzip der Handlungsfähigkeit durch Struktur"
- Anti-Akademik-Filter kämpft dann gegen genau diese Sprache

**Widerspruchs-Kette:**
```
ReframeLogicAgent → erzeugt "Naturgesetz"-Sprache
Stage01WarmUpAgent → nutzt Reframe als "Kompass"
Anti-Akademik-Filter → verbietet akademische Sprache
QualityEvaluator → prüft "natuerlichkeit"
```

**Auswirkung:**
Zweifach-Filterung: Der Reframe-Agent trainiert die KI auf akademische Sprache, dann muss der Anti-Akademik-Filter diese wieder bekämpfen. Ineffizient und widersprüchlich.

---

### GAP-H3: Rollenverständnis — "Experte" statt "Entscheidungshelfer"

**Theorie (implizit in Zeilen 20-24):**
Der Verkäufer ist jemand, der den Kunden versteht, ernst nimmt, und ihm hilft. Nicht jemand, der ihm etwas aufschwatzt.

**Code:**
- Rolle: "Venditorix Strategie-Fuchs" / "Weltklasse-Experte für Verkaufs-Kybernetik"
- Framing: Technische Meisterschaft, nicht empathische Begleitung

**Theorie-Rolle:** "Ich verstehe dich und helfe dir"
**Code-Rolle:** "Ich beherrsche die Technik und wende sie an"

---

### GAP-H4: Sicherheits-Pacing vs. Gedankenlesen — ungelöste Spannung

**Theorie:**
Die Fragen sollen ALLGEMEINGÜLTIG sein (jeder kann nur ja sagen) UND SPEZIFISCH (der Kunde fühlt sich persönlich angesprochen).

**Code:**
- Kamera-Regel (B-Teil): Erzwingt SPEZIFIK
- Abstraktions-Lift (C-Teil): Erzwingt ALLGEMEINHEIT
- Die Spannung ist implizit gelöst (B=spezifisch, C=allgemein), aber NIRGENDS als bewusstes Designprinzip erklärt

**Fehlend:**
```
MIKRO-EBENE: B-Teil = Gedankenlesen-Zone (spezifisch)
             C-Teil = Pacing-Zone (allgemein)
MAKRO-EBENE: Block 1 = 90% allgemein (sicher)
             Block 3 = 20% allgemein (verbindend)
```

---

### GAP-H5: 5 Grundbedürfnisse — unvollständig integriert

**Theorie (Fundament):**
5 Grundbedürfnisse: Profit, Sicherheit, Komfort, Ansehen, Freude

**Code (nach Phase 3):**
- ✅ CustomerNeed-Enum existiert mit allen 5 Werten
- ✅ Script.customer_need-Feld existiert
- ✅ QualityEvaluator hat `triggered_need`-Feld
- ⚠️ KEIN Reasoning-Schritt "Welches Grundbedürfnis triggert dieser Belief?"
- ⚠️ KEIN Beduerfnis-Belief-Mapping (GELD-Angst ↔ Profit-Bedürfnis)
- ⚠️ Im Denkschritt nur als optionaler Kompass, nicht als Pflicht-Analyse

---

### GAP-H6: Starre Belief-Kopplung vs. "aus ALLEN Fakten"

**Theorie (Zeile 22):**
"Diese Gesprächsmethode kann man zu jeder Zeit einsetzen" — impliziert Flexibilität in der Quellenwahl.

**Code:**
ScriptOrchestratorAgent.selectBeliefs() erzwingt exakt 1 Belief pro Layer. Nur 3 Beliefs aus DB möglich. Keine freien Assoziationen, keine universellen Erfahrungen außerhalb der Belief-Tabelle.

---

### GAP-H7: Rapport und Spiegelneurone

**Theorie (Zeilen 63-82):**
Ausführliche Erklärung von Rapport, Spiegelneuronen, verbaler/nonverbaler Anpassung, 5 Ebenen der verbalen Spiegelung.

**Code:**
- "Rapport" erscheint 1x ohne Erklärung
- "Spiegelneurone" erscheint 0x
- Verbale Spiegelung (gleiche Wörter wie der Kunde) wird nicht implementiert
- Widerspricht sogar Anti-Akademik-Filter (Abstraktion statt Spiegelung)

---

### GAP-H8: Betriebstemperatur-Metapher fehlt

**Theorie (implizit im Titel "Aufwärmphase"):**
Die Metapher eines Motors, der erst auf Betriebstemperatur kommen muss, bevor er Leistung bringen kann.

**Code:**
- Stage heißt "WarmUp"
- Layer-Progression (cool→pragmatisch→warm) implementiert die Idee
- ABER: Die Metapher selbst fehlt — die KI weiß nicht WARUM die Temperatur steigen muss
- Kybernetische Kette beschreibt WAS passiert, nicht WARUM

---

### GAP-H9: "Aus allen Fakten" vs. starre Belief-Kopplung

**Theorie (Zeile 22):**
"Diese Gesprächsmethode kann man zu jeder Zeit einsetzen" — Flexibilität in Quellenwahl

**Code:**
`ScriptOrchestratorAgent::selectBeliefs()` erzwingt exakt 1 Belief pro Layer. Nur aus DB-Tabelle. Keine freien Assoziationen möglich.

---

## 6. Mittlere Gaps (Severity: MITTEL)

### GAP-M1: 34 Beispiele auf 9 reduziert

**Theorie:** 34 voll ausformulierte Beispiele zeigen Variationsbreite, natürlichen Stil, verschiedene Komplexitätsstufen.
**Code:** 9 Few-Shot-Beispiele (3 Szenarien × 3 Layer) + optionale DB-Beispiele.
**Verlust:** Stilbreite, Natürlichkeit-Referenz, Variationsvielfalt.

### GAP-M2: Kumulative Ja-Wirkung nicht psychologisch erklärt

**Theorie:** Jedes "Ja" öffnet die Tür einen Spalt weiter. Zu viel Nähe zu früh würde sie wieder schließen.
**Code:** Labels "Leichtes Ja / Tieferes Ja / Verbindendes Ja" existieren, aber das WARUM (psychologische Erklärung) fehlt im Prompt.

### GAP-M3: Vermutungsrahmen — WARUM nicht erklärt

**Theorie:** Vermutungen schützen vor Gesichtsverlust. Sie laden ein statt zu fordern.
**Code:** 41 Startsequenzen sind vorhanden. Psychologische Funktion nicht erklärt. KI könnte assertive A-Teile generieren.

### GAP-M4: Progressive emotionale Tiefe vereinfacht

**Theorie:** Impliziert 5 Stufen (Beobachtung → Erfahrung → persönlicher Wunsch → Schmerz → Identifikation).
**Code:** Komprimiert auf 3 Layer (Umwelt → Erfahrung → Werte).
**Verlust:** "Persönlicher Wunsch", "Schmerz" und "Identifikation" werden in "Werte" zusammengefasst.

### GAP-M5: Authentizitätsprüfung fehlt als eigenständiges Konzept

**Theorie:** "Bleibe der Verkäufer, der du wirklich bist."
**Code:** Anti-Akademik-Filter vermeidet Falsches, prüft aber nicht auf Authentizität. Texte können alle Checks bestehen und trotzdem "nach KI klingen."

### GAP-M6: Realitäts-Synchronisation als Meta-Pattern nicht benannt

**Theorie:** Das übergeordnete Muster: (1) Allgemein gültige Realität aussprechen, (2) Grundbedürfnis triggern.
**Code:** Pattern existiert implizit, ist aber nicht als Meta-Konzept benannt oder erklärt.

### GAP-M7: Sicherheits-Pacing als Muster-Instruktion fehlt

**Theorie:** Vermeide direkte Ansprache ("SIE haben Problem") → nutze Generalisierung ("Man hat in der Branche...").
**Code:** Mechanismus via Abstraktions-Lift für C-Teil und EbenenResonanz (Umwelt = "man", Werte = "Sie"). Aber keine explizite Regel: "Block 1 = 90% allgemein, Block 3 = 20% allgemein."

### GAP-M8: Implizite D-Tags nicht möglich

**Theorie:** Beispiele 8, 9, 20 zeigen implizite Bestätigungs-Enden (Frage-Form ohne expliziten Tag).
**Code:** Schema erfordert expliziten D-Teil. Keine Flexibilität für implizite Enden.

### GAP-M9: Mehrsatz-Wirklichkeiten nicht unterstützt

**Theorie:** Beispiele 32-34 bestehen aus 2-3 Sätzen mit eingebetteten A+B+C+D-Strukturen.
**Code:** Schema erzwingt eine einzelne Wirklichkeit pro A+B+C+D-Block. Keine Mehrsatz-Varianten möglich.

### GAP-M10: Beduerfnis-Belief-Mapping

**Theorie:** Positive Motivation (Bedürfnisse) und negative Motivation (Ängste/Beliefs) sind komplementär.
**Code:** Kein automatisches Mapping: "Welches Grundbedürfnis steckt HINTER diesem Belief?"

### GAP-M11: Verbale Spiegelung vs. Abstraktion

**Theorie:** Rapport entsteht durch Nutzung GLEICHER Wörter und Redewendungen wie der Kunde.
**Code:** Anti-Akademik-Filter und Abstraktions-Lift fordern das Gegenteil: Abstraktion, Generalisierung, Nominalisierungen.
**Ungelöst:** Beide Prinzipien sind gleichzeitig richtig, aber der Code bietet keine Lösung für die Spannung.

---

## 7. Code-Innovationen ohne Theorie-Basis

Der Code enthält 14 signifikante Innovationen, die über die Theorie hinausgehen:

| # | Innovation | Bewertung | Begründung |
|---|-----------|-----------|------------|
| 1 | **Kamera-Regel** (filmbare B-Teil-Szenen) | Exzellent | Erzeugt lebendigere Szenen als Theorie-Verben |
| 2 | **Logik-Brücke** (kausale Scharniere weil/denn/da) | Exzellent | Verbindet B→C kausal, nicht nur sequenziell |
| 3 | **3-Ebenen-Architektur** (Umwelt/Erfahrung/Werte) | Sehr gut | Strukturiert die Dramaturgie, nicht in Theorie vorhanden |
| 4 | **Dornen-Blacklist** (PsychologicalThornMap, 5 Cluster) | Exzellent | Verhindert negative Trigger-Wörter im C-Teil |
| 5 | **Anti-Akademik-Filter** (16 verbotene Berater-Wörter) | Sehr gut | Verhindert Consultant-Sprech |
| 6 | **ReframeLogicAgent** (belief_kern → gegenteil → naturgesetz) | Gut* | *Aber C-Teil wird zu akademisch |
| 7 | **QualityEvaluatorAgent** (9 Kriterien, 8 REJECT-Regeln) | Sehr gut | Automatische Qualitätskontrolle |
| 8 | **Mood-Amplification** (7 Stimmungen mit harten Constraints) | Gut | Passt Satzlänge, Füllwörter, Fokus an |
| 9 | **Fuchs-Intensität** (5 Stufen psychologischer Verdichtung) | Akzeptabel* | *Potentiell Over-Engineering |
| 10 | **SalesTone mit RhythmMap** (4 Tonalitäten × 3 Ebenen) | Gut | Automatische Längensteuerung |
| 11 | **EbenenResonanz** (Tonfall-Profile mit Marker/Forbidden) | Sehr gut | Temperatur-Gradient der Ansprache |
| 12 | **Reasoning-Pflicht** (8-Punkt Chain-of-Thought) | Sehr gut | Nachvollziehbare KI-Entscheidungen |
| 13 | **Korrektur-Schleifen** (bis zu 2 Versuche bei Score < 4.0) | Gut | Selbst-Verbesserung |
| 14 | **Provider-Failover** (automatische Umschaltung) | Gut | Ausfallsicherheit |

---

## 8. Widersprüche innerhalb des Codes

### Widerspruch 1: "KOMPASS" vs. "ZWINGEND"

**Stelle 1 (Stage01WarmUpAgent):**
> "NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE"

**Stelle 2 (StageAgent):**
> "ZWINGENDE REFRAME-LOGIK (Nur dies für Teil C nutzen)"

**Auswirkung:** Mixed Signals an die KI — soll Reframe-Logik flexibel oder strikt genutzt werden?

### Widerspruch 2: ReframeLogic-Stil vs. Anti-Akademik

**ReframeLogicAgent Few-Shots:**
"operative Souveränität", "beidseitiger wirtschaftlicher Mehrwert", "Prinzip der Handlungsfähigkeit durch Struktur"

**Anti-Akademik-Filter verbotene Wörter:**
"optimieren", "implementieren", "Wertschöpfungskette", "Synergie", "ganzheitlich", "Expertise", "Mehrwert"

**Auswirkung:** ReframeLogic produziert denselben Stil, den der Anti-Akademik-Filter bekämpft. Zwei-Schritt-Filterung.

### Widerspruch 3: Sprachliche Spiegelung vs. Abstraktion

**Theorie:** Match die Wörter und Redewendungen des Kunden (Rapport).
**Code:** Erzwinge Abstraktion, Generalisierung, Nominalisierungen (Abstraktions-Lift).
**Auswirkung:** Theorie und Code ziehen in entgegengesetzte Richtungen.

### Widerspruch 4: "Entscheidungshelfer" vs. "Strategie-Fuchs"

**Theorie:** Verkäufer als empathischer Begleiter, der den Kunden versteht.
**Code:** Agent als taktischer Experte ("Fuchs"), der Techniken anwendet.
**Auswirkung:** Psychologisches Framing differiert fundamental.

---

## 9. Konsolidierte Gap-Matrix

| # | Gap | Severity | Status | Theorie-Zeile | Code-Ort |
|---|-----|----------|--------|---------------|----------|
| K1 | Weltmodell-Theorie fehlt | KRITISCH | ❌ Nicht impl. | 28-62 | Prompt-Präambel |
| K2 | Gedankenlesen invertiert | KRITISCH | ⚠️ Widerspruch | 14-22 | QualityEvaluator, Role Def |
| K3 | Empathie als Quelle fehlt | KRITISCH | ❌ Nicht impl. | 20-24 | Orchestrator-Pipeline |
| K4 | Vertrauen nicht als Oberziel | KRITISCH | ⚠️ Implizit | 12-25 | Role Definition |
| H1 | Typ B Theorie vs. Code | HOCH | ⚠️ Transformiert | 147-155 | Kamera-Regel |
| H2 | C-Teil akademisch vs. volksnah | HOCH | ⚠️ Mismatch | 156-169 | ReframeLogicAgent |
| H3 | Rollenverständnis invertiert | HOCH | ⚠️ Mismatch | 20-24 (implizit) | Role Definition |
| H4 | Sicherheits-Pacing ungelöst | HOCH | ⚠️ Implizit gelöst | 16-18 | Kamera-R./Abstrakt.-Lift |
| H5 | 5 Grundbedürfnisse unvollständig | HOCH | ⚠️ Teilweise | Fundament | CustomerNeed-Enum |
| H6 | Starre Belief-Kopplung | HOCH | ⚠️ Restriktion | 22 | selectBeliefs() |
| H7 | Rapport/Spiegelneurone fehlt | HOCH | ❌ Fehlt | 63-82 | Nirgends |
| H8 | Betriebstemperatur-Metapher | HOCH | ⚠️ Implizit | Titel | Stage-Name |
| H9 | Flexible Quellen fehlen | HOCH | ⚠️ Restriktion | 22 | selectBeliefs() |
| M1 | 34→9 Beispiele reduziert | MITTEL | ⚠️ Reduziert | 180-217 | Few-Shot-Messages |
| M2 | Kumulative Ja-Wirkung | MITTEL | ⚠️ Implizit | 22-24 | Kybernetische Kette |
| M3 | Vermutungsrahmen WARUM | MITTEL | ⚠️ Implizit | 85-92 | startSequencesForTone() |
| M4 | Emotionale Tiefe vereinfacht | MITTEL | ⚠️ 5→3 | 24 (implizit) | PsychologicalLayer |
| M5 | Authentizitätsprüfung fehlt | MITTEL | ❌ Fehlt | Gesamtkonzept | QualityEvaluator |
| M6 | Realitäts-Synchronisation | MITTEL | ⚠️ Implizit | 59-62 | Nirgends benannt |
| M7 | Sicherheits-Pacing Pattern | MITTEL | ⚠️ Implizit | 16-18 | EbenenResonanz |
| M8 | Implizite D-Tags | MITTEL | ❌ Nicht möglich | Bsp. 8,9,20 | Schema |
| M9 | Mehrsatz-Wirklichkeiten | MITTEL | ❌ Nicht möglich | Bsp. 32-34 | Schema |
| M10 | Bedürfnis-Belief-Mapping | MITTEL | ❌ Fehlt | Fundament | Reasoning |
| M11 | Spiegelung vs. Abstraktion | MITTEL | ⚠️ Ungelöst | 69-77 | Anti-Akademik vs. Theorie |

### Zusammenfassung nach Status

| Status | Anzahl | Prozent |
|--------|--------|---------|
| ❌ Nicht implementiert / Fehlt | 9 | 37,5% |
| ⚠️ Teilweise / Implizit / Widerspruch | 14 | 58,3% |
| ✅ Vollständig implementiert | 1* | 4,2% |

*Keine der 24 Gaps ist vollständig geschlossen; die ✅-Markierungen in Sektion 3 betreffen Theorie-Elemente die KEIN Gap haben.

---

## 10. Status der Voranalysen

### 10.1 Abgleich mit `2026-02-25-stufe1-deep-gap-analyse.md`

| Gap aus Deep-Analyse | Status in dieser Analyse | Änderung |
|---------------------|--------------------------|----------|
| #1 Weltmodell fehlt | K1 — weiterhin KRITISCH | Unverändert |
| #2 Empathie fehlt | K3 — weiterhin KRITISCH | Unverändert |
| #3 C-Teil akademisch | H2 — weiterhin HOCH | Unverändert |
| #6 Vertrauen nicht Oberziel | K4 — hochgestuft KRITISCH | ↑ Severity |
| #7 Betriebstemperatur | H8 — weiterhin HOCH | Unverändert |
| #8 Kumulative Ja-Wirkung | M2 — weiterhin MITTEL | Unverändert |
| #9 Vermutungsrahmen | M3 — weiterhin MITTEL | Unverändert |
| #10 Rapport/Spiegelneurone | H7 — hochgestuft HOCH | ↑ Severity |
| #11 Progressive Tiefe | M4 — weiterhin MITTEL | Unverändert |
| #12 Authentizitätsprüfung | M5 — weiterhin MITTEL | Unverändert |
| #13 34 Stil-Referenzen | M1 — weiterhin MITTEL | Unverändert |

### 10.2 Abgleich mit `2026-02-25-stufe1-kap14-integration-gap-analyse.md`

| Gap aus Kap14-Analyse | Status in dieser Analyse | Änderung |
|----------------------|--------------------------|----------|
| #15 Sicherheits-Pacing | H4 — weiterhin HOCH | Unverändert |
| #16 5 Grundbedürfnisse | H5 — teilweise durch Phase 3 | ⬇ Teilweise adressiert |
| #17 Entscheidungshelfer | H3 — weiterhin HOCH | Unverändert |
| #18 Realitäts-Sync | M6 — weiterhin MITTEL | Unverändert |
| #19 Bedürfnis-Belief-Map | M10 — weiterhin MITTEL | Unverändert |

### 10.3 Was Phase 3 adressiert hat

Aus Git-Log: `feat: complete Phase 3 — rename ja_zwang, add triggered_need, add FUCHS-REJECT #8`

| Phase-3-Maßnahme | Bewertung |
|-------------------|-----------|
| ✅ `ja_zwang` → `gedankenlesen_effekt` umbenannt | Feld umbenannt, aber KONZEPT noch nicht korrekt (Allgemeinheit statt Treffgenauigkeit) |
| ✅ `triggered_need` Feld hinzugefügt | Feld existiert im Schema, aber kein Reasoning-Schritt, kein Belief-Mapping |
| ✅ FUCHS-REJECT #8 hinzugefügt | Sicherheits-Gradient-Bruch als Reject-Kriterium |
| ❌ Weltmodell-Präambel | Nicht adressiert |
| ❌ Gedankenlesen-Reframing | Nur umbenannt, nicht inhaltlich korrigiert |
| ❌ Empathie-Schritt | Nicht adressiert |
| ❌ Entscheidungshelfer-Rolle | Nicht adressiert |
| ❌ Realitäts-Synchronisation | Nicht adressiert |

---

## Anhang A: Theorie-Elemente OHNE Gap (vollständig implementiert)

Diese Theorie-Elemente sind korrekt und vollständig im Code abgebildet:

| Theorie-Element | Code-Implementierung |
|-----------------|---------------------|
| A+B+C+D Syntax-Formel | Schema erzwingt Struktur, Prompt erklärt Teile |
| 41 Typ-A Startsequenzen | `startSequencesForTone()` mit tone-aware Filterung |
| 4 Typ-D Bestätigungstags | Im Schema und Prompt |
| Typ C branchenspezifisch, vom User | Beliefs-Tabelle, BeliefScope-Enum |
| Parameter: industry, product, target_audience | Models mit Relationships |
| Speech-Typ: POS + Telefon | SpeechType-Enum mit 10 Varianten |
| Output: 2-3 (default 3) Wirklichkeiten | exampleCount konfigurierbar |
| Jede Branche hat eigene Vorurteile | BeliefScope (general/industry/product) |

## Anhang B: Datei-Referenzen

| Datei | Relevanz |
|-------|----------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Haupt-Agent, 646 Zeilen |
| `app/Ai/Agents/StageAgent.php` | Basis-Klasse, 398 Zeilen |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Qualitätsbewertung, 285 Zeilen |
| `app/Ai/Agents/ReframeLogicAgent.php` | Belief-Transformation, 145 Zeilen |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Orchestrierung, 119 Zeilen |
| `app/Support/EbenenResonanz.php` | Ebenen-Profile, 133 Zeilen |
| `app/Support/FuchsIntensitaet.php` | Intensitätsstufen, 84 Zeilen |
| `app/Support/FuchsVokabular.php` | Verbotene/bevorzugte Begriffe, 98 Zeilen |
| `app/Support/PsychologicalThornMap.php` | Dornen-Cluster, 149 Zeilen |
| `app/Enums/CustomerNeed.php` | 5 Grundbedürfnisse |
| `app/Enums/PsychologicalLayer.php` | 3 psychologische Ebenen |
| `app/Enums/SalesTone.php` | 4 Tonalitäten |
| `app/Enums/CustomerMood.php` | 7 Kundenstimmungen |
| `app/Jobs/GenerateScriptStage.php` | Generierungs-Job mit Korrektur-Schleifen |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | 65 Tests, 1.121 Zeilen |
| `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` | Theorie-Dokument |
