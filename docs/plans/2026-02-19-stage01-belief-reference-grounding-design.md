# Design: Stage01 belief_reference Grounding-Feld

**Datum:** 2026-02-19
**Ziel:** Die KI strukturell zwingen, bei jedem C-Block den referenzierten Belief explizit zu benennen. Reiner Grounding-Mechanismus — wird nicht persistiert.

---

## Problem

Das Output-Schema erzwingt keine Belief-Referenz. Die Anti-Halluzinations-Regel steht im Prompt-Text, wird aber nicht strukturell validiert. Die KI kann Teil C frei formulieren ohne nachweislich einen der bereitgestellten Beliefs zu verwenden.

---

## Loesung: Optionales Schema-Feld `belief_reference`

### Ansatz

Ein `belief_reference` String-Feld wird zum JSON-Schema hinzugefuegt. Es ist optional auf allen Blocks, aber der Prompt weist die KI an, es fuer C-Blocks zwingend auszufuellen. Beim Speichern wird es durch Laravel's Mass Assignment Protection (`$fillable`) automatisch ignoriert.

### Warum dieser Ansatz

- **Minimal-invasiv:** Kein DB-Change, kein Model-Change, kein Pipeline-Change
- **Strukturelles Grounding:** Die KI muss den Belief benennen, nicht nur im Freitext referenzieren
- **Automatisches Verwerfen:** Laravel ignoriert nicht-fillable Felder bei `create()`

---

## Aenderungen

### 1. Schema erweitern — `Stage01WarmUpAgent::schema()`

Neues optionales Feld im Block-Object:

```php
'belief_reference' => $schema->string()->description(
    'Der woertliche Kundenbedenken/Belief auf den sich dieser Block bezieht. Nur fuer block_type C ausfuellen.'
),
```

### 2. Prompt-Anweisung — `Stage01WarmUpAgent::instructions()`

Neue Regel im Qualitaetsregeln-Block:

> Fuer jeden Block mit block_type "C" MUSS das Feld "belief_reference" den woertlichen Text des verwendeten Kundenbedenken/Beliefs enthalten.

### 3. Few-Shot-Examples — `Stage01WarmUpAgent::messages()`

Statische Fallback-Examples und Library-Example-Format erhalten `belief_reference` auf C-Blocks:

```json
{"block_type": "C", "label": "Volksglaubenssatz", "content": "...", "belief_reference": "Versicherungen zahlen eh nie", "sort_order": 2}
```

Fuer Library-Examples aus der DB: `belief_reference` wird als leerer String gesetzt (da kein DB-Feld existiert).

---

## Was NICHT geaendert wird

- Keine Migration — kein neues DB-Feld
- Kein Model-Change — `StageBlock::$fillable` bleibt gleich
- Keine Pipeline-Aenderung — `GenerateScriptStage` und `Show.php` bleiben unveraendert
- Keine Frontend-Aenderung
- Keine Library-Example-Migration

---

## Tests

| Test | Datei | Beschreibung |
|------|-------|-------------|
| Schema hat belief_reference | `Stage01WarmUpAgentTest` | Verifizieren dass `belief_reference` im Schema definiert ist |
| Few-Shot C-Blocks enthalten belief_reference | `Stage01WarmUpAgentTest` | Statische Fallback-Examples pruefen |
| Prompt enthaelt belief_reference Regel | `Stage01WarmUpAgentTest` | Instructions-String pruefen |

---

## Erwarteter Impact

- **Grounding-Qualitaet:** Die KI muss explizit benennen welchen Belief sie verwendet — das reduziert Halluzination bei Teil C
- **Keine Regression:** Bestehende Speicher-Pipeline bleibt exakt gleich
- **Token-Overhead:** Minimal — ein zusaetzliches String-Feld pro C-Block (~10-20 Token)
