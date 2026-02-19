# Stage01WarmUpAgent Prompt-Optimierung — Design

## Problem

Der Stage01WarmUpAgent generiert "unbestreitbare Wirklichkeiten" die zu generisch sind, falsche Tonalitaet haben und halluzinieren. Ursachen:

1. **Fehlender Kontext**: 6 vorhandene DB-Felder werden nicht an die KI uebergeben
2. **Vager Prompt**: Keine Anti-Halluzinations-Constraints, keine Tonalitaets-Steuerung
3. **Ungefilterte Few-Shot Examples**: `messages()` filtert nicht nach `speech_type`

## Ansatz B: Kontext + Prompt + Few-Shot + Enum

Kein neues DB-Schema. Alle Daten existieren bereits.

## Aenderungen

### 1. StageAgent::scriptContext() — 6 fehlende Felder

Erweiterter Kontext-String:

```
- Branche: {industry.name}
- Produkt/Dienstleistung: {product.name}
- Produktbeschreibung: {product.description}           // NEU, optional
- Gespraechstyp: {speech_type.label()}                 // NEU: Label statt Slug
- Gespraechskategorie: {speech_type.categoryLabel()}    // NEU
- Zielgruppe: {targetAudience.name}
- Rolle: {role.label()} ({role.description()})          // NEU
- Altersgruppe: {age_group.label()}                     // NEU
- Persona-Beschreibung: {targetAudience.description}    // NEU, optional
```

Optionale Felder (description, Persona) nur wenn nicht null.

### 2. Stage01WarmUpAgent::instructions() — Prompt ueberarbeiten

4 neue Abschnitte:

**A. Anti-Halluzinations-Constraints**
- NUR gelieferte Beliefs verwenden, keine eigenen erfinden
- Jede Wirklichkeit MUSS sich auf mindestens einen gelieferten Belief beziehen
- Bei Unsicherheit allgemeiner formulieren statt Fakten zu erfinden

**B. Tonalitaets-Steuerung (dynamisch)**
- Dynamische Anweisung basierend auf speech_type.category():
  - POS: Warmherzig, direkt, ausfuehrlichere Saetze, Augenkontakt-Sprache
  - Telefon: Schnell auf den Punkt, kurze Saetze, jedes Wort muss sitzen

**C. Dramaturgie mit Persona-Bezug**
- Leichtes/Tieferes/Verbindendes Ja bezieht sich auf Rolle + Altersgruppe
- KI weiss welcher Belief "leicht" und welcher "tief" ist

**D. Kontext-Einrahmung**
- Kontext-Block mit expliziter Anweisung: "NUR diese Informationen verwenden!"

### 3. Stage01WarmUpAgent::messages() — speech_type Filter

```php
StageLibraryExample::where('stage_number', 1)
    ->where('speech_type', $this->script->speech_type->value)  // NEU
    ->inRandomOrder()
    ->limit(5)
    ->get();
```

Fallback auf hardcoded Examples wenn keine passenden existieren (aktuell nur POS vorhanden).

### 4. Enum-Erweiterungen

**TargetAudienceRole** — neue `description()` Methode:
- Entscheider: "trifft die finale Kaufentscheidung und kontrolliert das Budget"
- Beeinflusser: "beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort"
- Nutzer: "nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf"

**SpeechType** — neue `categoryLabel()` Methode:
- telefon: "Telefon (Ferngespraech, Kunde kann jederzeit auflegen)"
- pos: "POS (Persoenliches Gespraech vor Ort, direkter Kontakt)"

## Betroffene Dateien

| Datei | Aenderung |
|---|---|
| `app/Ai/Agents/StageAgent.php` | `scriptContext()` um 6 Felder erweitern |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | `instructions()` komplett ueberarbeiten |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | `messages()` Query um speech_type Filter |
| `app/Enums/TargetAudienceRole.php` | `description()` Methode hinzufuegen |
| `app/Enums/SpeechType.php` | `categoryLabel()` Methode hinzufuegen |
| Tests | Bestehende Tests anpassen + neue Tests |

## Nicht im Scope

- Keine DB-Migrationen
- Keine Belief-Gewichtung (Ansatz C, spaetere Iteration)
- Keine neuen Library-Examples fuer andere Speech-Types
- Kein Prompt-Validator Agent
