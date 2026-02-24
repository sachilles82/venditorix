# Anti-Akademik-Filter: Fuchs-Wörter vs Berater-Sprech

**Date:** 2026-02-24
**Status:** Approved
**Scope:** Paket B — Wortwahl-Enforcement für natürliche Verkaufssprache

## Problem

KI-generierte Texte klingen häufig nach "Junior-Berater" statt nach erfahrenem Praktiker. Wörter wie "optimieren", "implementieren" oder "Wertschöpfungskette" aktivieren das Sales-Radar des Kunden am POS — sie signalisieren: "Hier will mir jemand professionell etwas verkaufen." Echte Profis sprechen einfach. Die Faustregel: Ein Satz, den ein 12-Jähriger nicht versteht, hat im Script nichts verloren.

## Ansatz

Eigene Support-Klasse `FuchsVokabular` als Single Source of Truth für Forbidden/Preferred-Listen. Dreifache Absicherung: Prompt-Instruktion (Generierung) + AI-Evaluator (Bewertung) + Programmatischer Regex-Check (Validierung).

## Design

### 1. `App\Support\FuchsVokabular` (NEU)

Zentrale Klasse mit statischen Listen und Helper:

**FORBIDDEN_TERMS (16 Wörter):**
residieren, implementieren, optimieren, Wertschöpfungskette, proaktiv, zielführend, Synergie, ganzheitlich, lösungsorientiert, Expertise, Lösungsansatz, Schnittstelle, Fokus, individuell, innovativ, Mehrwert

**PREFERRED_TERMS:**
liegen, machen, schauen, klappen, sicher sein, wissen, erledigen, anpacken, zeigen

**getRefinedTerm(string $forbiddenTerm): ?string — Mapping:**

| Berater-Sprech | Fuchs-Sprache |
|---------------|---------------|
| residieren | liegen |
| implementieren | einbauen / machen |
| optimieren | verbessern / besser machen |
| proaktiv | vorausschauend |
| zielführend | bringt weiter |
| Synergie | Zusammenspiel |
| ganzheitlich | von A bis Z |
| lösungsorientiert | anpackend |
| Expertise | Erfahrung / Wissen |
| Lösungsansatz | Weg / Plan |
| Schnittstelle | Zusammenarbeit |
| Wertschöpfungskette | Kern-Geschäft |
| individuell | passend / genau auf Sie |
| innovativ | neu / frisch |
| Mehrwert | Nutzen / Vorteil |
| Fokus | Augenmerk / Blick |

### 2. `StageAgent::antiAkademikFilterInstruction()` (NEU)

Protected Methode, baut Prompt dynamisch aus `FuchsVokabular`:

- Identitäts-Framing: "Klinge wie ein erfahrener Praktiker, nicht wie ein Theoretiker"
- K.O.-Kriterium: Jedes verbotene Wort ist ein sofortiger Reject
- Stammtisch-Formel: "Klingt es nach Unternehmensberatung? → Umschreiben wie am Stammtisch!"
- 12-Jährigen-Test: "Würde ein 12-Jähriger diesen Satz verstehen?"
- Kontrasttabelle (4 Beispiele):
  - "Wir optimieren Ihre Prozesse." → "Wir schauen, dass es bei Ihnen runder läuft."
  - "Die Implementierung erfolgt zeitnah." → "Wir machen das in den nächsten Tagen fertig."
  - "Das ist für Sie zielführend." → "Das bringt Sie wirklich weiter."
  - "Innerhalb der Wertschöpfungskette..." → "Da, wo bei Ihnen das Geld verdient wird..."

### 3. Integration in `Stage01WarmUpAgent`

Aufruf in `instructions()` nach den 3 bestehenden Methoden:

```
{$this->cameraRuleInstruction()}       // B-Teil filmbar
{$this->abstractionLiftInstruction()}  // C-Teil Naturgesetz
{$this->logicBridgeInstruction()}      // B→C Kopplung
{$this->antiAkademikFilterInstruction()} // NEU: Wortwahl
```

### 4. `QualityEvaluatorAgent` Verschärfung

- Neues FUCHS-REJECT #6: "Berater-Sprech" — verbotene Wörter → Score-Cap auf max 2.0
- Evaluations-Schritt 2c: Prüfe auf BERATER-SPRECH-BLACKLIST
- `natuerlichkeit` description_1 erweitern: "Nutzt akademische Berater-Sprache (implementieren, optimieren, Wertschöpfungskette) statt einfacher Fuchs-Sprache."

### 5. `BenchmarkQualityChecker::checkForbiddenTerms()` (NEU)

- Regex-Check: `/\b(residieren|implementieren|optimieren|...)\b/ui`
- Pattern dynamisch aus `FuchsVokabular::FORBIDDEN_TERMS`
- Prüft alle Blöcke
- Return: bool (true = clean)
- Score: 6→7, neues Feld `has_no_berater_sprech`

### 6. Tests

**Neue Datei:** `tests/Unit/Support/FuchsVokabularTest.php`
- FORBIDDEN_TERMS enthält alle 16 Wörter
- PREFERRED_TERMS enthält alle Fuchs-Wörter
- getRefinedTerm() gibt korrektes Mapping zurück
- getRefinedTerm() gibt null für unbekannte Wörter

**Update:** `tests/Feature/Ai/Stage01WarmUpAgentTest.php`
- Neuer Test: Instructions enthalten Anti-Akademik-Filter mit Verbotsliste

**Update:** `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php`
- Neuer Test: FUCHS-REJECT #6 (Berater-Sprech) existiert

**Update:** `tests/Unit/Services/BenchmarkQualityCheckerTest.php`
- Perfect score 6→7
- Neuer Test: checkForbiddenTerms erkennt verbotene Wörter
- Neuer Test: checkForbiddenTerms akzeptiert sauberen Text

## Betroffene Dateien

| Datei | Änderung |
|-------|----------|
| `app/Support/FuchsVokabular.php` | NEU |
| `app/Ai/Agents/StageAgent.php` | Neue Methode |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Integration |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | FUCHS-REJECT #6 |
| `app/Services/BenchmarkQualityChecker.php` | checkForbiddenTerms() |
| `tests/Unit/Support/FuchsVokabularTest.php` | NEU |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | Neuer Test |
| `tests/Unit/Ai/Agents/QualityEvaluatorAgentTest.php` | Neuer Test |
| `tests/Unit/Services/BenchmarkQualityCheckerTest.php` | Score 6→7 + Tests |
