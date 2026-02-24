# Paket D: Die unbestechlichen Score-Caps

## Ziel

Deterministisches PHP-Immunsystem, das KI-Bewertungen nachtraeglich validiert und harte Score-Caps erzwingt. Die KI darf kreativ sein — der PHP-Sanitizer ist unbestechlich.

## 3-Phasen-Pipeline

```
Generation (Stage01WarmUpAgent)
    | blocks
Phase 1: AI-Evaluation (QualityEvaluatorAgent)
    | JSON mit scores, overall, reframe_level, dornen_vermieden
Phase 2: PHP-Sanitizer (BenchmarkQualityChecker::enforceHardCaps)
    | override: overall -> 1.5 wenn K.O., recommends_certification -> false
Phase 3: Feedback-Loop (wenn K.O.)
    | K.O.-Grund -> correctionFeedback -> ScriptOrchestratorAgent::generate()
    | Naechster Korrektur-Durchlauf (max 2 Versuche, wie bisher)
```

Zwei Einsatzorte, identische Logik:
1. **Script-Flow** (`GenerateScriptStage::certifyBlocks`) — Phase 2 laeuft NACH der AI-Evaluation, VOR der Correction-Entscheidung
2. **Benchmark-Flow** (`EvaluateBenchmarkRun::handleWithAgent`) — Phase 2 laeuft NACH dem Speichern der AI-Evaluation als Nachkorrektur auf `BenchmarkEvaluation`

## Neue Klasse: `App\Support\PsychologicalThornMap`

Zentrale Wissensdatenbank fuer psychologische Schmerz-Cluster. Wenn ein Wort eines Clusters im Belief vorkommt, wird der gesamte Cluster zur Sperrzone fuer Teil C.

### 5 Cluster

| Cluster | Sperrbegriffe | Fuchs-Strategie (C-Teil stattdessen) |
|---------|--------------|--------------------------------------|
| GELD | teuer, billig, Preis, Kosten, bezahlen, Geld, Budget, Euro, Finanzierung, Ausgabe, Betrag, Konditionen, Rabatt | Wirtschaftlichkeit, Substanz, langfristige Ruhe |
| ZEIT | langsam, dauert, Zeitaufwand, warten, verzoegern, muehsam, langwierig, Zeitfresser, Stunden, Prozessdauer, Geduld | Zeit-Souveraenitaet, Entlastung, Fokus auf Kerngeschaeft |
| VERTRAUEN | Provision, Courtage, Gebuehr, Makler, Vermittler, Honorar, verkaufen, aufschwatzen, Prozente, Abschluss, Vertrag, Berater | Interessensgleichlauf, Partnerschaft, Erfolgssicherung |
| RISIKO | Risiko, gefaehrlich, unsicher, Angst, Fehler, scheitern, probieren, Versuch, ungewiss, Problem, Gefahr, Schaden | Sicherheit, gepruefte Qualitaet, Referenz-Status |
| KOMPLEXITAET | kompliziert, schwer, verstehen, lernen, Schulung, umstellen, schwierig, Anleitung, komplex, Technik, Fachchinesisch | Intuitive Fuehrung, Klarheit, sofortige Erlebbarkeit |

### Cross-Match-Logik

1. Scanne `original_belief` — finde welche Cluster aktiv sind
2. Alle Woerter aller aktiven Cluster werden zur Sperrzone
3. Scanne C-Blocks (`block_type === 'C'`) — wenn Sperrwort gefunden → K.O.

### Methoden

```
activeClusters(string $beliefText): array<string>
blockedTerms(string $beliefText): array<string>
findViolation(string $beliefText, string $cBlockContent): ?ThornViolation
extractCoreKeywords(string $text): array<string>   // zentralisierte Stopword-Filterung
```

## Neues DTO: `App\Support\ThornViolation`

```php
class ThornViolation {
    public string $clusterName;     // z.B. "GELD"
    public string $triggerWord;     // Wort im Belief das den Cluster aktivierte
    public string $violatingWord;   // Wort im C-Teil das die Sperrzone verletzte
}
```

## `BenchmarkQualityChecker` Erweiterung

Neue Methode `enforceHardCaps()` — wird NACH der AI-Evaluation aufgerufen:

```php
public function enforceHardCaps(
    array $blocks,       // Die generierten StageBlocks
    array $beliefs,      // Die Original-Belief-Texte
    array $aiEvaluation  // Das JSON vom QualityEvaluatorAgent
): array
```

### Pruefkette (in Reihenfolge)

1. **Dornen-Cross-Match** via `PsychologicalThornMap::findViolation()` — nur C-Blocks
2. **Berater-Sprech** via `FuchsVokabular::forbiddenTermsPattern()` — alle Blocks
3. **Ebenen-Bruch** via `EbenenResonanz::forbiddenWordsPattern()` — pro Layer

### Override-Regeln

| K.O.-Kriterium | Max overall | Zertifizierung |
|----------------|-------------|----------------|
| Dornen-Verletzung (Cluster-Match) | 1.5 | false |
| Berater-Sprech (FuchsVokabular) | 2.0 | false |
| Ebenen-Bruch (EbenenResonanz) | 1.5 | false |

### Rueckgabe-Struktur

```php
[
    'hard_cap_applied' => bool,
    'hard_cap_reason' => ?string,  // z.B. 'Dornen-Verletzung: "Kosten" (Cluster GELD) in C-Teil'
    'hard_cap_max_score' => ?float,
    'thorn_violations' => array<ThornViolation>,
    'evaluation' => array,  // Bereinigtes AI-Evaluation-Array
]
```

## `QualityEvaluatorAgent` Schema-Erweiterung

### Neues Feld: `reframe_level` (pro Evaluation)

```
stagnant  = Dornen wiederholt (Schmerz gespiegelt) → Master-Reject
neutral   = Dornen vermieden, aber kein Ebenenwechsel
superior  = Abstraktions-Lift vollzogen (Problem -> Naturgesetz)
```

### Neues Feld: `dornen_vermieden` (pro Evaluation)

Boolean — true wenn C-Teil keine Schmerz-Woerter des Beliefs enthaelt.
Bei false: AI soll overall auf max 1.5 setzen (Vor-Erziehung).

### Prompt-Ergaenzung

Klare Anweisung dass `reframe_level: stagnant` automatisch `dornen_vermieden: false` und Score-Cap 1.5 bedeutet.

## Dornen-Extraktion zentralisieren

`StageAgent::extractDornen()` (private) wird nach `PsychologicalThornMap::extractCoreKeywords()` verlagert. `StageAgent` delegiert an die Map.

## Pipeline-Integration

### `GenerateScriptStage::certifyBlocks()`

```
1. AI-Evaluation (wie bisher)
2. NEU: $capResult = $checker->enforceHardCaps($blocks, $beliefs, $aiResult)
3. Wenn hard_cap_applied:
   - overallScore = min(overallScore, $capResult['hard_cap_max_score'])
   - isCertified = false
   - critique angereichert mit hard_cap_reason
4. CertificationResult enthaelt hard_cap_reason
5. Feedback-Loop: correctionFeedback enthaelt spezifischen K.O.-Grund
   z.B. "Dornen-Verletzung: Du hast 'Kosten' in C verwendet. Cluster GELD ist Sperrzone."
```

### `EvaluateBenchmarkRun::handleWithAgent()`

```
1. AI-Evaluation speichern (wie bisher)
2. NEU: enforceHardCaps() pro Result
3. Wenn hard_cap_applied: BenchmarkEvaluation.overall updaten
```

## Erweiterte `CertificationResult`

```php
class CertificationResult {
    public bool $passed;
    public float $score;
    public string $critique;
    public bool $isCertified;
    public array $vagueTerms;
    // NEU:
    public bool $hardCapApplied;
    public ?string $hardCapReason;
    public ?string $reframeLevel;  // 'stagnant' | 'neutral' | 'superior'
}
```

## Dateien (Uebersicht)

| Datei | Aenderung |
|-------|-----------|
| `app/Support/PsychologicalThornMap.php` | NEU — Cluster-Map + Cross-Match-Logik |
| `app/Support/ThornViolation.php` | NEU — DTO fuer Verletzungs-Details |
| `app/Services/BenchmarkQualityChecker.php` | Erweiterung um `enforceHardCaps()` |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Schema + Prompt: `reframe_level`, `dornen_vermieden` |
| `app/Ai/Support/CertificationResult.php` | 3 neue Properties |
| `app/Jobs/GenerateScriptStage.php` | Phase 2 in `certifyBlocks()` + Feedback-Spiegel |
| `app/Jobs/EvaluateBenchmarkRun.php` | Phase 2 nach AI-Evaluation |
| `app/Ai/Agents/StageAgent.php` | `extractDornen()` delegiert an ThornMap |
| `tests/Unit/Support/PsychologicalThornMapTest.php` | NEU — Cluster + Cross-Match Tests |
| `tests/Feature/Ai/HardRejectPackageDTest.php` | NEU — Pipeline-Integration Tests |
