# Belief Reference Quality Check Fix

## Date
2026-02-21

## Problem

The `BenchmarkQualityChecker::checkBeliefReference()` only checks C-block `content` against beliefs using word overlap (>= 3 meaningful words). When models creatively rephrase beliefs or generate shorter text (Kurz mode), the overlap falls below the threshold, causing false negatives.

Affected models vary by text length:
- **Mittel**: Gemini 2.5 Pro, Mistral Large 3 fail
- **Kurz**: Gemini 2.5 Pro, Claude Sonnet 4.6, GPT-5.1 fail

The root cause: `RunBenchmarkModel.php` strips the `belief_reference` field from generated blocks before passing them to the quality checker. This field was designed as a grounding mechanism (see `2026-02-19-stage01-belief-reference-grounding-design.md`) and is already:
- Required in the JSON schema
- Instructed in the prompt ("MUSS den woertlichen Text des verwendeten Kundenbedenken/Beliefs enthalten")
- Included in few-shot examples

## Solution

### Changes

**1. `app/Jobs/RunBenchmarkModel.php`** (line 65-69)
- Include `belief_reference` in block mapping instead of stripping it

**2. `app/Services/BenchmarkQualityChecker.php`** (line 92-113)
- Add OR-logic to `checkBeliefReference()`:
  - Pass if any C-block's `belief_reference` has >= 3 word overlap with a belief
  - OR pass if C-block `content` has >= 3 word overlap (existing logic)

**3. `tests/Unit/Services/BenchmarkQualityCheckerTest.php`**
- Update existing tests to include `belief_reference` in block data
- Add test: belief_reference match passes even when content doesn't overlap

### What does NOT change
- AI prompt (already instructs models correctly)
- JSON schema (already includes belief_reference)
- Frontend/Blade templates
- Database schema

## Trade-offs

- **Pro**: Uses the explicit grounding signal designed for this purpose; works across all text lengths
- **Con**: Models could fill `belief_reference` incorrectly; mitigated by OR-logic (content matching still works as fallback)
