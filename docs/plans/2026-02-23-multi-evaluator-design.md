# Multi-Evaluator Benchmark Evaluations - Design

## Problem

Evaluation data (scores, summary, overall, cost, provider, model, tokens) is stored directly on `benchmark_results` as 7 `evaluation_*` columns. Each new evaluation overwrites the previous one, making it impossible to compare evaluations from different AI models side-by-side.

## Goal

Move evaluations to a separate `benchmark_evaluations` table so multiple evaluations per result can coexist and be compared.

## Decisions

- **Tab format**: Model label as tab text (e.g. "DeepSeek Chat"), internally keyed by `provider|model`
- **Missing evaluations**: Show `-` in the cell when a result has no evaluation for the active tab
- **Migration**: Single migration (create new table + drop old columns), no data migration (fresh seed)
- **Index costs**: Break down per evaluator (e.g. "DeepSeek Chat: $0.02 · Gemini 2.5 Pro: $0.15")

## Schema: `benchmark_evaluations`

| Column | Type | Description |
|--------|------|-------------|
| id | bigint PK | Auto-increment |
| benchmark_result_id | FK → benchmark_results | Cascade delete |
| scores | JSON | 6 criteria scores |
| summary | TEXT | AI-generated summary |
| overall | DECIMAL(2,1) | Overall score 1-5 |
| cost | DECIMAL(10,6) | Evaluation cost |
| provider | STRING | e.g. "deepseek" |
| model | STRING | e.g. "deepseek-chat" |
| tokens | UNSIGNED INT | Tokens consumed |
| timestamps | | created_at, updated_at |

**Unique constraint**: `[benchmark_result_id, provider, model]` — one evaluation per evaluator per result.

## Affected Files

1. **Migration**: Create `benchmark_evaluations` table, drop 7 `evaluation_*` columns from `benchmark_results`
2. **BenchmarkEvaluation** (new model): `belongsTo(BenchmarkResult)`
3. **BenchmarkEvaluationFactory** (new factory): Fake scores/summary/overall/cost
4. **BenchmarkResult model**: Remove `evaluation_*` from `$fillable`/`casts()`, add `evaluations()` HasMany
5. **BenchmarkResultFactory**: Remove `evaluated()` state, add `withEvaluation()` convenience
6. **EvaluateBenchmarkRun job**: Use `$result->evaluations()->updateOrCreate()` instead of `$result->update()`
7. **Show.php component**: Add tab system (`activeEvaluationTab`, `evaluationTabs()`, `activeEvaluations()`)
8. **show.blade.php**: Clickable tab badges, read from `activeEvaluations` instead of `$result->evaluation_*`
9. **Index.php component**: `totalEvaluationCost()` → per-evaluator breakdown from `benchmark_evaluations`
10. **Tests**: Adapt to new table structure, add multi-evaluator coexistence test

## UI: Show Page

```
KI-BEWERTUNG  [DeepSeek Chat] [Gemini 2.5 Pro]   ← active tab highlighted
─────────────────────────────────────────────────
Gesamtnote    ★★★★☆  4.2     ★★★☆☆  3.8    -
Ja-Zwang      ████████░░  4/5   ██████░░░░  3/5    -
...
Zusammenfassung: "Die generierten Texte..."
Kosten: $0.012 · DeepSeek Chat
```

## UI: Index Page

```
Evaluierungskosten: DeepSeek Chat: $0.02 · Gemini 2.5 Pro: $0.15 · Gesamt: $0.17
```

## Key Behaviors

- **Re-running same evaluator**: Overwrites existing evaluation (`updateOrCreate` with provider+model match)
- **Running different evaluator**: Creates new evaluation row
- **Tab auto-selection**: After evaluation completes, the new evaluator's tab is auto-selected
- **Eager loading**: `results.evaluations` in `mount()` to prevent N+1
