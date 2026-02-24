# Paket C: Die kybernetische Kette (3-Ebenen-Resonanz)

**Datum:** 2026-02-24
**Status:** Genehmigt
**Ansatz:** Ansatz 2 — EbenenResonanz als zentrales Regelwerk

## Problem

Die KI-Generierung behandelt alle drei psychologischen Ebenen (Umwelt, Erfahrung, Werte) mit dem gleichen Tonfall. Ein Profi-Fuchs kalibriert seine Sprache je nach Tiefe: kuehl-distanziert bei Marktbeobachtungen, pragmatisch-aktiv bei Erfahrungen, warm-verbindend bei Werten. Ohne dieses Gefaelle klingt alles gleich — und der Kunde spuert den Verkaeufer.

## Kernidee: Psychologische Betriebstemperatur

| Ebene | System-Fokus | Tonfall (Fuchs-Sound) | Sprachliches Werkzeug |
|-------|-------------|----------------------|----------------------|
| 1. Umwelt | Das "Draussen" (Markt, Klischees) | Der distanzierte Beobachter. Sachlich, beilaeufig, kurze Saetze. | "Man sieht...", "Der Markt zeigt...", objektive Fakten |
| 2. Prozess | Das "Wie" (Ablaeufe, Erfahrungen) | Der pragmatische Macher. Narrativ, detailliert, bewegungsorientiert. | Handlungsverben: "laufen", "anpacken", "erledigen" |
| 3. Mensch | Das "Ich" (Werte, Identitaet, Stolz) | Der weise Verbuendete. Getragen, emotional verbindend, Wir-Form. | Werte-Begriffe: "Souveraenitaet", "Freiheit", "Vertrauen" |

Das Gefaelle muss spuerbar sein: eiskalt (Umwelt) → warm (Prozess) → feurig (Werte). Ein Ebenen-Mismatch (z.B. "Herzblut" in Block 1) entlarvt den Verkaeufer sofort.

## Architektur-Entscheidung

**Single-Prompt-Ansatz:** Alle 3 Layer-Profile werden im System-Prompt eingebettet. Die AI generiert alle 3 Wirklichkeiten in einem API-Call. Kein Umbau der Orchestrierung.

**Zentrale Klasse statt Enum-Erweiterung:** `EbenenResonanz` als eigene Support-Klasse (analog zu `FuchsVokabular`). Haelt Prompt-Engineering getrennt von Domain-Logik im Enum.

## Aenderungen

### 1. Neue Klasse: `App\Support\EbenenResonanz`

Zentrale Support-Klasse — Single Source of Truth fuer StageAgent, QualityEvaluatorAgent und Tests.

**Datenstruktur pro `PsychologicalLayer`:**

- `tonalitaet` — Beschreibung des Klangs (z.B. "Kuehl, beobachtend, unbeteiligt")
- `leitImpuls` — Fokus-Frage als interner Kompass fuer die AI:
  - Environment: "Was ist im Markt fuer jeden sichtbar?"
  - Experience: "Was passiert konkret im Arbeitsalltag?"
  - Values: "Was bedeutet das fuer die Identitaet/Souveraenitaet des Kunden?"
- `maxWordsPerSentence` — Satzbau-Leitplanke:
  - Environment: ~12 (Staccato)
  - Experience: ~20 (Mittellang, erzaehlend)
  - Values: ~25 (Fliessend, verbindend)
- `markerWords` — Erwartete Anker-Begriffe:
  - Environment: "Man sieht", "Der Markt", "Branche", "zeigt sich", "Trend", "Man kennt das", "Es ist kein Geheimnis", "Beobachtungen"
  - Experience: "anpacken", "laufen", "erledigen", "machen", "greifen", "bauen", "Ablauf"
  - Values: "Souveraenitaet", "Freiheit", "Vertrauen", "Sicherheit", "gemeinsam"
- `forbiddenWords` — Woerter die auf DIESER Ebene fehl am Platz sind:
  - Environment: "Herzblut", "Verbundenheit", "gemeinsam", "wir", "Partnerschaft", "Seele"
  - Experience: "Der Markt zeigt", "Statistisch", "Trend" (zu distanziert)
  - Values: "Man sieht", "sachlich", "nuechterner Blick" (zu kalt)

**Methoden:**

| Methode | Zweck | Konsument |
|---------|-------|-----------|
| `forLayer(PsychologicalLayer): EbenenProfil` | DTO mit allen Daten pro Ebene | Tests |
| `promptFragment(PsychologicalLayer): string` | Fertiger Prompt-Block fuer eine Ebene | StageAgent |
| `allLayersPrompt(): string` | Alle 3 Profile + Kontrast-Pflicht als ein String | StageAgent, Evaluator |
| `forbiddenWordsPattern(PsychologicalLayer): string` | Regex fuer programmatische Pruefung | Tests |

**Kontrast-Pflicht in `allLayersPrompt()`:**
Der Prompt muss die AI explizit anweisen, den Kontrast zu wahren. Die AI neigt zur Homogenisierung — wir brauchen die Kaskade: von eiskalt (Umwelt) zu feurig warm (Werte). Der Prompt enthaelt eine explizite Warnung gegen Tonfall-Vermischung.

**DTO `EbenenProfil`:**
Kleines Value-Object mit den oben genannten Feldern. Typsicher und erweiterbar.

### 2. Integration in `StageAgent`

Neue `protected` Methode `psychologicalLayerInstruction(): string` in der abstrakten `StageAgent`-Klasse.

**Position neben bestehenden Methoden:**

```
StageAgent.php
├── cameraRuleInstruction()         — Kamera-Regel fuer B-Teil (existiert)
├── abstractionLiftInstruction()    — Abstraktions-Lift fuer C-Teil (existiert)
├── logicBridgeInstruction()        — Logik-Bruecke B→C (existiert)
├── antiAkademikFilterInstruction() — FuchsVokabular-Filter (existiert)
└── psychologicalLayerInstruction() — NEU: Ebenen-Kalibrierung
```

**Einbindung in `Stage01WarmUpAgent::instructions()`:**

Position im System-Prompt: NACH der Kybernetischen Kette (Dramaturgie-Tabelle), VOR dem Denkschritt. So weiss die AI erst die Reihenfolge (Umwelt→Erfahrung→Werte), dann die Kalibrierung pro Ebene.

```
## Kybernetische Kette — Dramaturgie der Wirklichkeiten  (existiert)
{$this->psychologicalLayerInstruction()}    ← NEU
## Denkschritt vor der Generierung (PFLICHT)  (existiert)
```

**Erweiterung des Reasoning-Pflicht-Blocks (6. Punkt):**

```
6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK:
   "Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer?
    (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz)."
   "Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3
    emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch
    Erickson'sche Nominalisierungen vs. Marktfakten)."
```

### 3. Scharfschaltung im `QualityEvaluatorAgent`

#### 3a: Neues 9. Kriterium `ebenen_kalibrierung`

Abgrenzung zu `kybernetische_reihenfolge`:
- `kybernetische_reihenfolge` = Sind die Bloecke in der richtigen REIHENFOLGE? (Struktur)
- `ebenen_kalibrierung` = Klingt jeder Block wie er SOLL? (Tonfall/Vokabular/Gefaelle)

Score-Beschreibungen:
- 1 Punkt: Alle Bloecke klingen identisch. Kein hoerbares Gefaelle. Umwelt nutzt Werte-Sprache oder umgekehrt.
- 5 Punkte: Klares 3-Stufen-Gefaelle. Umwelt = kuehler Beobachter (Staccato, Marktfakten). Prozess = pragmatischer Macher (Handlungsverben). Werte = weiser Verbuendeter (Nominalisierungen, Wir-Form). Temperatur-Gefaelle spuerbar.

Schema-Aenderung: `scores`-Objekt bekommt `ebenen_kalibrierung` als Integer (1-5). `overall` wird Durchschnitt von 9 statt 8 Kriterien.

#### 3b: FUCHS-REJECT #7 — Ebenen-Bruch

Neuer Paragraph nach REJECT #6 (Berater-Sprech):

```
7. **Ebenen-Bruch:** Das Temperatur-Gefaelle ist gebrochen:
   - Block 1 (Umwelt) enthaelt bereits Wir-Botschaften oder tiefe
     emotionale Anker ("Herzblut", "Verbundenheit")
     → Zu frueh zu nah. Der Kunde riecht den Verkaeufer.
   - Block 3 (Werte) nutzt kuehle Marktsprache oder technische
     Fakten ("Der Markt zeigt", "Statistisch")
     → Zu sachlich am Herz. Keine Resonanz moeglich.
   - Das Gefaelle kehrt sich um: Der Text wird zum Ende hin
     KAELTER statt waermer.
   → overall_score GEDECKELT auf maximal 1.5.
   → Wird gleichwertig zu einer Dornen-Verletzung (REJECT #1) behandelt.
```

Die verbotenen Woerter pro Ebene werden aus `EbenenResonanz::allLayersPrompt()` in den Evaluator-Prompt eingebettet — gleiche Quelle wie der Generator.

#### 3c: Reasoning-Glaubwuerdigkeit

Zusaetzliche Evaluator-Anweisung:

"Pruefe, ob der Generator seinen eigenen Kontrast-Beweis aus dem Denkschritt im Text auch wirklich eingeloest hat. Wenn er im Reasoning schreibt, er nutzt Staccato-Saetze in Block 1, aber der Text besteht aus 30-Wort-Schachtelsaetzen, ist das ein Punktabzug bei `formeltreue`."

#### 3d: Zertifizierung

Keine Code-Aenderung noetig — die bestehende Regel "kein Einzelscore unter 4.0" greift automatisch fuer das neue 9. Kriterium `ebenen_kalibrierung`.

### 4. Tests

#### 4a: `tests/Unit/EbenenResonanzTest.php` (neu)

1. "returns profil for each psychological layer" — forLayer() gibt fuer alle 3 Layer ein gueltiges EbenenProfil zurueck
2. "environment has strictest sentence length" — maxWordsPerSentence: Environment < Experience < Values
3. "marker words of one layer appear in forbidden words of others" — Kreuzvalidierung
4. "each layer has a leit_impuls" — leitImpuls ist nicht-leerer String pro Layer
5. "forbidden words pattern builds valid regex per layer" — Regex matched korrekt
6. "prompt fragment contains tonality and rules" — Schluesselbegriffe pro Layer vorhanden
7. "allLayersPrompt contains contrast instruction" — Homogenisierungs-Verbot vorhanden

#### 4b: `tests/Unit/QualityEvaluatorAgentTest.php` (erweitert)

8. "schema includes ebenen_kalibrierung score" — Integer(1-5) im scores-Objekt
9. "criteria includes ebenen_kalibrierung with descriptions" — Key + label + descriptions vorhanden
10. "instructions contain FUCHS-REJECT #7 ebenen-bruch" — Ebenen-Bruch + Score-Cap 1.5
11. "instructions contain reasoning-glaubwuerdigkeit check" — Kontrast-Beweis-Pruefung vorhanden

#### 4c: `tests/Unit/StageAgentTest.php` (erweitert)

12. "psychologicalLayerInstruction returns all three profiles" — DISTANZ-MODUS, AKTIV-MODUS, RESONANZ-MODUS
13. "psychologicalLayerInstruction includes forbidden words from EbenenResonanz" — Verbotene Woerter eingebettet
14. "stage01 instructions include psychological layer instruction" — EBENEN-KALIBRIERUNG im Output
15. "stage01 reasoning block includes gefaelle-check" — Kontrast-Beweis im Reasoning-Pflicht-Block

## Betroffene Dateien

| Datei | Aenderung |
|-------|-----------|
| `app/Support/EbenenResonanz.php` | NEU: Zentrale Konfigurations-Klasse |
| `app/Support/EbenenProfil.php` | NEU: DTO fuer Layer-Profil |
| `app/Ai/Agents/StageAgent.php` | NEU: `psychologicalLayerInstruction()` Methode |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Einbindung der Ebenen-Kalibrierung im System-Prompt + Reasoning-Punkt 6 |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | 9. Kriterium `ebenen_kalibrierung`, FUCHS-REJECT #7, Reasoning-Glaubwuerdigkeit |
| `tests/Unit/EbenenResonanzTest.php` | NEU: 7 Testfaelle |
| `tests/Unit/QualityEvaluatorAgentTest.php` | Erweitert: 4 Testfaelle |
| `tests/Unit/StageAgentTest.php` | Erweitert: 4 Testfaelle |
