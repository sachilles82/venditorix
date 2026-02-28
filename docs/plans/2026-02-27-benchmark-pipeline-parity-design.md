# Benchmark-Pipeline-Paritaet: 1:1 Spiegelung von Scripts/Create

**Datum:** 2026-02-27
**Status:** Approved

## Ziel

Benchmarks sollen exakt dieselbe Pipeline wie Scripts/Create durchlaufen.
Aktuell baut RunBenchmarkModel eine temporaere Script-Attrappe (id=0) und
umgeht Teile der Pipeline (Correction-Loop, Policy-Audit, Kernel-Snapshot).

## Entscheidungen

1. **Szenario-Template = alle Felder**: BenchmarkScenario erhaelt `fuchs_intensity` + `belief_source_meta`
2. **Gleicher Job**: RunBenchmarkModel erstellt ein echtes Script und delegiert an `GenerateScriptStage`
3. **Keine Loesch-Logik**: Benchmark-Scripts bleiben dauerhaft, markiert mit `is_benchmark=true`
4. **Kein Failover fuer Benchmarks**: GenerateScriptStage ueberspringt Provider-Failover bei `is_benchmark`-Scripts
5. **Seeder ergaenzen**: BenchmarkScenarioSeeder erhaelt `fuchs_intensity` + `sales_tone`

## Datenbank-Aenderungen

### benchmark_scenarios

| Feld | Typ | Default |
|------|-----|---------|
| `fuchs_intensity` | unsignedTinyInteger | 3 |
| `belief_source_meta` | json, nullable | null |

### benchmark_results

| Feld | Typ | Default |
|------|-----|---------|
| `script_id` | foreignId, nullable, nullOnDelete | null |

### scripts

| Feld | Typ | Default |
|------|-----|---------|
| `is_benchmark` | boolean | false |

## RunBenchmarkModel — Neuer Ablauf

```
handle()
├─ result.update(status=Running, started_at=now())
├─ run.update(status=Running)
├─ Script::create([...alle Szenario-Felder, is_benchmark=true])
├─ script.beliefs().sync(scenario.beliefs)
├─ stage = script.stages().create(stage_number=1, ...)
├─ GenerateScriptStage::dispatchSync(stage)
├─ stage.refresh()
├─ blocks = stage.blocks (fuer BenchmarkQualityChecker)
├─ qualityDetails = checker.evaluate(blocks, ...)
├─ result.update(status=Completed, script_id, tokens, cost, blocks, quality)
├─ checkRunCompletion()
└─ catch: result.update(status=Error), checkRunCompletion()
```

## GenerateScriptStage — Aenderung

```php
if (! $script->is_benchmark) {
    // failover chain aufbauen
}
```

Benchmark-Scripts versuchen nur den konfigurierten Provider.

## Betroffene Dateien

- `database/migrations/*_benchmark_pipeline_parity.php` (neue Migration)
- `app/Models/BenchmarkScenario.php` (fillable + casts)
- `app/Models/BenchmarkResult.php` (fillable + relationship)
- `app/Models/Script.php` (fillable + cast + scope)
- `app/Jobs/RunBenchmarkModel.php` (Rewrite)
- `app/Jobs/GenerateScriptStage.php` (Failover-Guard)
- `app/Livewire/Benchmarks/ScenarioForm.php` (+ fuchsIntensity)
- `resources/views/livewire/benchmarks/scenario-form.blade.php` (+ UI)
- `app/Livewire/Scripts/Index.php` (Filter)
- `database/factories/BenchmarkScenarioFactory.php` (+ fuchs_intensity)
- `database/seeders/BenchmarkScenarioSeeder.php` (+ fuchs_intensity)
- `tests/Feature/Jobs/RunBenchmarkModelTest.php` (Update)
- `tests/Feature/Benchmarks/CreateBenchmarkScenarioTest.php` (Update)
