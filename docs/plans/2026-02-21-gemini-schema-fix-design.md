# Gemini SchemaMap Fix - Design

## Problem

Zwei AI-Provider schlagen bei Benchmark-Tests fehl:

1. **GPT-5.1 (OpenAI)**: Strict mode verlangt `additionalProperties: false` auf ALLEN verschachtelten Object-Ebenen
2. **Gemini-2.5-Pro**: Lehnt `additionalProperties` komplett ab - das Feld darf im Schema gar nicht existieren

### Root Cause

Laravel AI's `Serializer` serialisiert das Agent-Schema (inkl. `additionalProperties`) als verschachteltes Array. Prism's Gemini `SchemaMap` entfernt `additionalProperties` nur auf der obersten Ebene (Zeile 28), nicht in verschachtelten `items`-Arrays. Das ist ein Bug in Prism.

### Provider-Kompatibilitaet

| Provider | `additionalProperties` | Verhalten |
|----------|----------------------|-----------|
| OpenAI (GPT-5.1) | BRAUCHT `false` auf allen Ebenen | Strict mode |
| Gemini | LEHNT AB - darf nicht im Schema sein | API Error 400 |
| Anthropic, DeepSeek, Mistral, etc. | Egal | Pass-through |

## Loesung: Composer Class Override

### Architektur

```
Agent::schema()
  -> withoutAdditionalProperties()  (fuer OpenAI)
  -> Laravel AI serialisiert Schema (inkl. additionalProperties)
  -> Prism Gemini Handler ruft SchemaMap auf
  -> UNSERE Override-SchemaMap:
      Originale toArray()-Logik ausfuehren
      -> stripUnsupportedFields() rekursiv auf Ergebnis
  -> Gemini API erhaelt Schema OHNE additionalProperties
```

### Komponenten

#### 1. `app/Ai/Support/GeminiSchemaMap.php`

- Namespace: `Prism\Prism\Providers\Gemini\Maps` (identischer Namespace wie Original)
- Kopiert die originale Klasse und fuegt am Ende von `toArray()` eine rekursive `stripUnsupportedFields()` Methode hinzu
- Diese Methode entfernt `additionalProperties` und `name` aus allen verschachtelten Ebenen des Schema-Arrays

#### 2. `tests/Unit/GeminiSchemaMapTest.php`

- Testet dass verschachtelte `additionalProperties` entfernt werden
- Testet dass Grundfunktionalitaet erhalten bleibt (type mapping, properties, items)
- Dient als Fruehwarnsystem bei Prism-Updates

#### 3. `composer.json` (bereits vorbereitet)

```json
"exclude-from-classmap": [
    "vendor/prism-php/prism/src/Providers/Gemini/Maps/SchemaMap.php"
],
"classmap": [
    "app/Ai/Support/GeminiSchemaMap.php"
]
```

### Was NICHT geaendert wird

- `Stage01WarmUpAgent::schema()` - bleibt mit `withoutAdditionalProperties()` (OpenAI braucht es)
- `RunBenchmarkModel` - keine Aenderungen
- Andere Provider - nicht betroffen

### Risikobewertung

- Wenn Prism die SchemaMap-Klasse umbenennt -> Test schlaegt fehl -> sofort sichtbar
- Wenn Prism den Bug selbst fixt -> unser Override ist harmlos (strippt Fields die schon weg sind)
- Bei `composer update`: Test als Fruehwarnsystem

### Hinweis fuer Claude Code

Die Datei `app/Ai/Support/GeminiSchemaMap.php` ist ein Composer Class Override fuer Prism's `Prism\Prism\Providers\Gemini\Maps\SchemaMap`. Sie existiert weil Prism einen Bug hat bei dem `additionalProperties` nicht rekursiv aus verschachtelten Schemas entfernt wird. Bei Prism-Updates muss geprueft werden ob der Bug upstream gefixt wurde.
