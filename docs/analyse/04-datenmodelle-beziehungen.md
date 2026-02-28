# 04 - Datenmodelle und Beziehungen

> Detaillierte Analyse aller Eloquent Models, Enums, Pivot-Tabellen und Factories im Script-Erstellungs-Workflow.

---

## 1. Model-Katalog

### 1.1 User

**Tabelle:** `users`
**Datei:** `app/Models/User.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| name | varchar(255) | nein | - |
| email | varchar(255) | nein | - |
| email_verified_at | timestamp | ja | null |
| password | varchar(255) | nein | - |
| remember_token | varchar(100) | ja | null |
| two_factor_secret | text | ja | null |
| two_factor_recovery_codes | text | ja | null |
| two_factor_confirmed_at | timestamp | ja | null |
| theme_accent | varchar(255) | ja | null |
| theme_base | varchar(255) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Casts:**
- `email_verified_at` -> `datetime`
- `password` -> `hashed`

**Fillable:** `name`, `email`, `password`, `theme_accent`, `theme_base`

**Hidden:** `password`, `two_factor_secret`, `two_factor_recovery_codes`, `remember_token`

**Relationships:**
- `scripts()` -> `HasMany(Script)`
- `industries()` -> `HasMany(Industry)`
- `products()` -> `HasMany(Product)`
- `targetAudiences()` -> `HasMany(TargetAudience)`
- `empathyMaps()` -> `HasMany(EmpathyMap)`

**Methoden:**
- `initials(): string` - Gibt die Initialen des Users zurueck

---

### 1.2 Script

**Tabelle:** `scripts`
**Datei:** `app/Models/Script.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| user_id | bigint (FK -> users) | nein | - |
| name | varchar(255) | nein | - |
| speech_type | varchar(255) | nein | `'verkaufsleitfaden-pos'` |
| formality | varchar(255) | nein | `'sie'` |
| customer_mood | varchar(255) | nein | `'skeptisch'` |
| sales_tone | varchar(255) | nein | `'balanced'` |
| customer_need | varchar(255) | ja | null |
| fuchs_intensity | smallint | nein | `3` |
| industry_id | bigint (FK -> industries) | ja | null |
| product_id | bigint (FK -> products) | ja | null |
| target_audience_id | bigint (FK -> target_audiences) | ja | null |
| empathy_map_id | bigint (FK -> empathy_maps) | ja | null |
| status | varchar(255) | nein | `'draft'` |
| ai_provider | varchar(255) | nein | `'deepseek'` |
| ai_model | varchar(255) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `user_id` -> `users.id` (ON DELETE CASCADE)
- `industry_id` -> `industries.id` (ON DELETE SET NULL)
- `product_id` -> `products.id` (ON DELETE SET NULL)
- `target_audience_id` -> `target_audiences.id` (ON DELETE SET NULL)
- `empathy_map_id` -> `empathy_maps.id` (ON DELETE SET NULL)

**Casts:**
- `status` -> `ScriptStatus::class`
- `speech_type` -> `SpeechType::class`
- `formality` -> `Formality::class`
- `customer_mood` -> `CustomerMood::class`
- `sales_tone` -> `SalesTone::class`
- `customer_need` -> `CustomerNeed::class`

**Fillable:** `user_id`, `name`, `speech_type`, `formality`, `customer_mood`, `sales_tone`, `customer_need`, `fuchs_intensity`, `industry_id`, `product_id`, `target_audience_id`, `empathy_map_id`, `status`, `ai_provider`, `ai_model`

**Relationships:**
- `user()` -> `BelongsTo(User)`
- `industry()` -> `BelongsTo(Industry)`
- `product()` -> `BelongsTo(Product)`
- `targetAudience()` -> `BelongsTo(TargetAudience)`
- `empathyMap()` -> `BelongsTo(EmpathyMap)`
- `beliefs()` -> `BelongsToMany(Belief)` via `belief_script`
- `stages()` -> `HasMany(ScriptStage)` (geordnet nach `stage_number`)

---

### 1.3 ScriptStage

**Tabelle:** `script_stages`
**Datei:** `app/Models/ScriptStage.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| script_id | bigint (FK -> scripts) | nein | - |
| stage_number | smallint | nein | - |
| name | varchar(255) | nein | - |
| generated_text | text | ja | null |
| reasoning | text | ja | null |
| status | varchar(255) | nein | `'pending'` |
| example_count | smallint | nein | `3` |
| ai_provider | varchar(255) | ja | null |
| ai_model | varchar(255) | ja | null |
| prompt_tokens | integer | nein | `0` |
| completion_tokens | integer | nein | `0` |
| total_cost | numeric(10,6) | ja | null |
| empathy_kernel_snapshot | json | ja | null |
| empathy_kernel_hash | varchar(64) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `script_id` -> `scripts.id` (ON DELETE CASCADE)

**Casts:**
- `status` -> `StageStatus::class`
- `prompt_tokens` -> `integer`
- `completion_tokens` -> `integer`
- `total_cost` -> `decimal:6`
- `empathy_kernel_snapshot` -> `array`

**Fillable:** `script_id`, `stage_number`, `name`, `generated_text`, `reasoning`, `status`, `example_count`, `ai_provider`, `ai_model`, `prompt_tokens`, `completion_tokens`, `total_cost`, `empathy_kernel_snapshot`, `empathy_kernel_hash`

**Relationships:**
- `script()` -> `BelongsTo(Script)`
- `blocks()` -> `HasMany(StageBlock)` (geordnet nach `sort_order`)
- `generationLogs()` -> `HasMany(GenerationLog)`

---

### 1.4 StageBlock

**Tabelle:** `stage_blocks`
**Datei:** `app/Models/StageBlock.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| script_stage_id | bigint (FK -> script_stages) | nein | - |
| block_type | varchar(255) | nein | - |
| label | varchar(255) | nein | - |
| content | text | nein | - |
| original_content | text | ja | null |
| belief_reference | varchar(255) | ja | null |
| psychological_layer | varchar(255) | ja | null |
| is_deduced | boolean | nein | `false` |
| is_resonance_certified | boolean | nein | `false` |
| detected_vague_terms | json | ja | null |
| fuchs_ritterschlag | text | ja | null |
| sort_order | smallint | nein | `0` |
| is_user_edited | boolean | nein | `false` |
| embedding | vector(1536) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `script_stage_id` -> `script_stages.id` (ON DELETE CASCADE)

**Casts:**
- `is_user_edited` -> `boolean`
- `is_deduced` -> `boolean`
- `is_resonance_certified` -> `boolean`
- `detected_vague_terms` -> `array`
- `embedding` -> `array`

**Fillable:** `script_stage_id`, `block_type`, `label`, `content`, `original_content`, `belief_reference`, `psychological_layer`, `is_deduced`, `is_resonance_certified`, `detected_vague_terms`, `fuchs_ritterschlag`, `sort_order`, `is_user_edited`

**Relationships:**
- `stage()` -> `BelongsTo(ScriptStage, 'script_stage_id')`

**Hinweis:** `block_type` ist einer der Werte A, B, C, D (ABCD-Struktur der Wirklichkeiten). `embedding` nutzt pgvector mit 1536 Dimensionen.

---

### 1.5 Industry

**Tabelle:** `industries`
**Datei:** `app/Models/Industry.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| name | varchar(255) | nein | - |
| user_id | bigint (FK -> users) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Unique Indexes:**
- `industries_name_global_unique` auf `(name)` - wenn `user_id` NULL
- `industries_name_user_id_unique` auf `(name, user_id)`

**Foreign Keys:**
- `user_id` -> `users.id` (ON DELETE CASCADE)

**Fillable:** `name`, `user_id`

**Relationships:**
- `user()` -> `BelongsTo(User)`
- `scripts()` -> `HasMany(Script)`
- `products()` -> `HasMany(Product)`

**Scopes:**
- `scopeAvailableFor(User $user)` - Gibt globale (`user_id IS NULL`) und user-eigene Industries zurueck

---

### 1.6 Product

**Tabelle:** `products`
**Datei:** `app/Models/Product.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| name | varchar(255) | nein | - |
| description | text | ja | null |
| industry_id | bigint (FK -> industries) | nein | - |
| user_id | bigint (FK -> users) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Unique Indexes:**
- `products_name_industry_global_unique` auf `(name, industry_id)` - wenn `user_id` NULL
- `products_name_industry_id_user_id_unique` auf `(name, industry_id, user_id)`

**Foreign Keys:**
- `industry_id` -> `industries.id` (ON DELETE CASCADE)
- `user_id` -> `users.id` (ON DELETE CASCADE)

**Fillable:** `name`, `description`, `industry_id`, `user_id`

**Relationships:**
- `user()` -> `BelongsTo(User)`
- `industry()` -> `BelongsTo(Industry)`
- `scripts()` -> `HasMany(Script)`

**Scopes:**
- `scopeAvailableFor(User $user)` - Gibt globale und user-eigene Produkte zurueck
- `scopeForIndustry(int $industryId)` - Filtert nach Industry

---

### 1.7 TargetAudience

**Tabelle:** `target_audiences`
**Datei:** `app/Models/TargetAudience.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| name | varchar(255) | nein | - |
| role | varchar(255) | nein | - |
| age_group | varchar(255) | nein | - |
| description | text | ja | null |
| user_id | bigint (FK -> users) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Unique Indexes:**
- `target_audiences_name_global_unique` auf `(name)`
- `target_audiences_name_user_id_unique` auf `(name, user_id)`

**Foreign Keys:**
- `user_id` -> `users.id` (ON DELETE CASCADE)

**Casts:**
- `role` -> `TargetAudienceRole::class`
- `age_group` -> `AgeGroup::class`

**Fillable:** `name`, `role`, `age_group`, `description`, `user_id`

**Relationships:**
- `user()` -> `BelongsTo(User)`
- `scripts()` -> `HasMany(Script)`

**Scopes:**
- `scopeAvailableFor(User $user)` - Gibt globale und user-eigene Zielgruppen zurueck

---

### 1.8 Belief

**Tabelle:** `beliefs`
**Datei:** `app/Models/Belief.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| text | varchar(255) | nein | - |
| scope | varchar(255) | nein | - |
| psychological_layer | varchar(255) | nein | - |
| positive_reframe_logic | text | ja | null |
| industry_id | bigint (FK -> industries) | ja | null |
| product_id | bigint (FK -> products) | ja | null |
| user_id | bigint (FK -> users) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Unique Index:**
- `beliefs_unique` auf `(text, scope, industry_id, product_id, user_id)`

**Foreign Keys:**
- `industry_id` -> `industries.id` (ON DELETE CASCADE)
- `product_id` -> `products.id` (ON DELETE CASCADE)
- `user_id` -> `users.id` (ON DELETE CASCADE)

**Casts:**
- `scope` -> `BeliefScope::class`
- `psychological_layer` -> `PsychologicalLayer::class`

**Fillable:** `text`, `scope`, `psychological_layer`, `positive_reframe_logic`, `industry_id`, `product_id`, `user_id`

**Relationships:**
- `industry()` -> `BelongsTo(Industry)`
- `product()` -> `BelongsTo(Product)`
- `user()` -> `BelongsTo(User)`
- `scripts()` -> `BelongsToMany(Script)` via `belief_script`

**Scopes:**
- `scopeAvailableFor(User $user)` - Gibt globale und user-eigene Beliefs zurueck
- `scopeGeneral()` - Filtert nach `scope = General`
- `scopeForIndustry(int $industryId)` - Filtert nach `scope = Industry` + `industry_id`
- `scopeForProduct(int $productId)` - Filtert nach `scope = Product` + `product_id`

---

### 1.9 EmpathyMap

**Tabelle:** `empathy_maps`
**Datei:** `app/Models/EmpathyMap.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| user_id | bigint (FK -> users) | ja | null |
| name | varchar(255) | nein | - |
| persona_name | varchar(255) | nein | - |
| age_range | varchar(255) | ja | null |
| product | varchar(255) | ja | null |
| market | varchar(255) | ja | null |
| buying_stage | varchar(255) | nein | `'erstinformation'` |
| data_sources | text | ja | null |
| trust | smallint | nein | `3` |
| price_focus | smallint | nein | `3` |
| risk_aversion | smallint | nein | `3` |
| advice_need | smallint | nein | `3` |
| sees | json | ja | null |
| hears | json | ja | null |
| says_does | json | ja | null |
| thinks_feels | json | ja | null |
| pains | json | ja | null |
| gains | json | ja | null |
| barriers | json | ja | null |
| decision_criteria | json | ja | null |
| custom_notes | text | ja | null |
| generated_summary | text | ja | null |
| ai_analysis | json | ja | null |
| ai_analysis_meta | json | ja | null |
| is_template | boolean | nein | `false` |
| template_key | varchar(255) | ja | null (UNIQUE) |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `user_id` -> `users.id` (ON DELETE CASCADE)

**Casts:**
- `buying_stage` -> `BuyingStage::class`
- `sees`, `hears`, `says_does`, `thinks_feels`, `pains`, `gains`, `barriers`, `decision_criteria` -> `array`
- `ai_analysis`, `ai_analysis_meta` -> `array`
- `is_template` -> `boolean`
- `trust`, `price_focus`, `risk_aversion`, `advice_need` -> `integer`

**Fillable:** Alle Spalten ausser `id`, `created_at`, `updated_at`

**Relationships:**
- `user()` -> `BelongsTo(User)`
- `scripts()` -> `HasMany(Script)`

**Scopes:**
- `scopeForUser($query, int $userId)` - User-eigene, keine Templates
- `scopeTemplatesFor($query, int $userId)` - Templates (global oder user-eigen)
- `scopePredefined($query)` - Nur globale Templates

**Methoden:**
- `textsFrom(string $field): array` - Extrahiert `text`-Werte aus JSON-Arrays
- `topItems(string $field, int $count = 3): array` - Gibt die ersten N Items eines JSON-Felds
- `scoreLabel(int $value): string` (static) - Wandelt Score (1-5) in deutsches Label um

---

### 1.10 StageLibraryExample

**Tabelle:** `stage_library_examples`
**Datei:** `app/Models/StageLibraryExample.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| stage_number | smallint | nein | - |
| speech_type | varchar(255) | nein | `'verkaufsleitfaden-pos'` |
| example_number | smallint | nein | - |
| block_a | text | nein | - |
| block_b | text | nein | - |
| block_c | text | nein | - |
| block_d | text | ja | null |
| full_text | text | nein | - |
| category | varchar(255) | ja | null |
| example_context | text | ja | null |
| psychological_layer | varchar(255) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Indexes:**
- `stage_library_examples_stage_number_index` auf `(stage_number)`

**Foreign Keys:** Keine (eigenstaendige Referenztabelle)

**Fillable:** `stage_number`, `speech_type`, `example_number`, `block_a`, `block_b`, `block_c`, `block_d`, `full_text`, `category`, `example_context`, `psychological_layer`

**Relationships:** Keine

**Hinweis:** Dient als Referenzbibliothek fuer Beispiel-Wirklichkeiten. Wird beim Prompt-Building als Few-Shot-Examples verwendet.

---

### 1.11 GenerationLog

**Tabelle:** `generation_logs`
**Datei:** `app/Models/GenerationLog.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| script_stage_id | bigint (FK -> script_stages) | nein | - |
| generation_type | varchar(255) | nein | - |
| ai_provider | varchar(255) | nein | - |
| ai_model | varchar(255) | nein | - |
| prompt_tokens | integer | nein | `0` |
| completion_tokens | integer | nein | `0` |
| total_cost | numeric(10,6) | ja | null |
| duration_ms | integer | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `script_stage_id` -> `script_stages.id` (ON DELETE CASCADE)

**Casts:**
- `generation_type` -> `GenerationType::class`
- `prompt_tokens`, `completion_tokens` -> `integer`
- `total_cost` -> `decimal:6`
- `duration_ms` -> `integer`

**Relationships:**
- `scriptStage()` -> `BelongsTo(ScriptStage)`

---

### 1.12 AiProviderSetting

**Tabelle:** `ai_provider_settings`
**Datei:** `app/Models/AiProviderSetting.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| provider_slug | varchar(255) | nein | - |
| is_enabled | boolean | nein | - |
| default_model | varchar(255) | nein | - |
| sort_order | integer | nein | - |
| created_at / updated_at | timestamp | ja | null |

**Casts:** `is_enabled` -> `boolean`, `sort_order` -> `integer`

**Relationships:** Keine

---

### 1.13 AiModelPrice

**Tabelle:** `ai_model_prices`
**Datei:** `app/Models/AiModelPrice.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| provider_slug | varchar(255) | nein | - |
| model_slug | varchar(255) | nein | - |
| input_price_per_1m | numeric(10,4) | nein | - |
| output_price_per_1m | numeric(10,4) | nein | - |
| cache_read_price_per_1m | numeric(10,4) | ja | null |
| cache_write_price_per_1m | numeric(10,4) | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Casts:** Alle Preisfelder -> `decimal:4`

**Relationships:** Keine

---

### 1.14 BenchmarkScenario

**Tabelle:** `benchmark_scenarios`
**Datei:** `app/Models/BenchmarkScenario.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| name | varchar(255) | nein | - |
| description | text | ja | null |
| industry_id | bigint (FK -> industries) | nein | - |
| product_id | bigint (FK -> products) | ja | null |
| target_audience_id | bigint (FK -> target_audiences) | ja | null |
| empathy_map_id | bigint (FK -> empathy_maps) | ja | null |
| formality | varchar(255) | nein | `'sie'` |
| customer_mood | varchar(255) | nein | `'skeptisch'` |
| sales_tone | varchar(255) | nein | `'balanced'` |
| customer_need | varchar(255) | ja | null |
| speech_type | varchar(255) | nein | `'verkaufsleitfaden_pos'` |
| example_count | smallint | nein | `3` |
| example_size | varchar(255) | nein | `'mittel'` |
| is_seeded | boolean | nein | `false` |
| empathy_kernel_fixture | json | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `industry_id` -> `industries.id` (ON DELETE CASCADE)
- `product_id` -> `products.id` (ON DELETE SET NULL)
- `target_audience_id` -> `target_audiences.id` (ON DELETE SET NULL)
- `empathy_map_id` -> `empathy_maps.id` (ON DELETE SET NULL)

**Casts:**
- `formality` -> `Formality::class`
- `customer_mood` -> `CustomerMood::class`
- `sales_tone` -> `SalesTone::class`
- `customer_need` -> `CustomerNeed::class`
- `speech_type` -> `SpeechType::class`
- `example_size` -> `ExampleSize::class`
- `example_count` -> `integer`
- `is_seeded` -> `boolean`
- `empathy_kernel_fixture` -> `array`

**Relationships:**
- `industry()` -> `BelongsTo(Industry)`
- `product()` -> `BelongsTo(Product)`
- `targetAudience()` -> `BelongsTo(TargetAudience)`
- `empathyMap()` -> `BelongsTo(EmpathyMap)`
- `beliefs()` -> `BelongsToMany(Belief)` via `belief_benchmark_scenario`
- `runs()` -> `HasMany(BenchmarkRun)`

---

### 1.15 BenchmarkRun

**Tabelle:** `benchmark_runs`
**Datei:** `app/Models/BenchmarkRun.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| benchmark_scenario_id | bigint (FK -> benchmark_scenarios) | nein | - |
| status | varchar(255) | nein | `'pending'` |
| selected_sizes | json | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `benchmark_scenario_id` -> `benchmark_scenarios.id` (ON DELETE CASCADE)

**Casts:** `status` -> `BenchmarkRunStatus::class`, `selected_sizes` -> `array`

**Relationships:**
- `scenario()` -> `BelongsTo(BenchmarkScenario, 'benchmark_scenario_id')`
- `results()` -> `HasMany(BenchmarkResult)`

**Methoden:**
- `isFinished(): bool` - Prueft ob Run Completed oder Failed ist

---

### 1.16 BenchmarkResult

**Tabelle:** `benchmark_results`
**Datei:** `app/Models/BenchmarkResult.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| benchmark_run_id | bigint (FK -> benchmark_runs) | nein | - |
| ai_provider | varchar(255) | nein | - |
| ai_model | varchar(255) | nein | - |
| example_size | varchar(255) | ja | null |
| status | varchar(255) | nein | `'pending'` |
| started_at | timestamp | ja | null |
| prompt_tokens | integer | nein | `0` |
| completion_tokens | integer | nein | `0` |
| total_cost | numeric(10,6) | ja | null |
| duration_ms | integer | ja | null |
| raw_output | json | ja | null |
| generated_blocks | json | ja | null |
| quality_score | numeric(3,1) | ja | null |
| quality_details | json | ja | null |
| user_rating | numeric(2,1) | ja | null |
| error_message | text | ja | null |
| created_at / updated_at | timestamp | ja | null |

**Foreign Keys:**
- `benchmark_run_id` -> `benchmark_runs.id` (ON DELETE CASCADE)

**Relationships:**
- `run()` -> `BelongsTo(BenchmarkRun, 'benchmark_run_id')`
- `evaluations()` -> `HasMany(BenchmarkEvaluation)`

---

### 1.17 BenchmarkEvaluation

**Tabelle:** `benchmark_evaluations`
**Datei:** `app/Models/BenchmarkEvaluation.php`

| Spalte | Typ | Nullable | Default |
|---|---|---|---|
| id | bigint (PK, auto) | nein | auto |
| benchmark_result_id | bigint (FK -> benchmark_results) | nein | - |
| scores | json | nein | - |
| summary | text | nein | - |
| overall | numeric(2,1) | nein | - |
| cost | numeric(10,6) | nein | - |
| provider | varchar(255) | nein | - |
| model | varchar(255) | nein | - |
| tokens | integer | nein | - |
| created_at / updated_at | timestamp | ja | null |

**Unique Index:**
- `benchmark_evaluations_benchmark_result_id_provider_model_unique` auf `(benchmark_result_id, provider, model)`

**Foreign Keys:**
- `benchmark_result_id` -> `benchmark_results.id` (ON DELETE CASCADE)

**Relationships:**
- `result()` -> `BelongsTo(BenchmarkResult, 'benchmark_result_id')`

---

## 2. Entity-Relationship-Diagramm

```mermaid
erDiagram
    users ||--o{ scripts : "hat viele"
    users ||--o{ industries : "hat viele"
    users ||--o{ products : "hat viele"
    users ||--o{ target_audiences : "hat viele"
    users ||--o{ empathy_maps : "hat viele"
    users ||--o{ beliefs : "hat viele"

    industries ||--o{ products : "hat viele"
    industries ||--o{ scripts : "gehoert zu"
    industries ||--o{ beliefs : "gehoert zu"
    industries ||--o{ benchmark_scenarios : "gehoert zu"

    products ||--o{ scripts : "gehoert zu"
    products ||--o{ beliefs : "gehoert zu"
    products ||--o{ benchmark_scenarios : "gehoert zu"

    target_audiences ||--o{ scripts : "gehoert zu"
    target_audiences ||--o{ benchmark_scenarios : "gehoert zu"

    empathy_maps ||--o{ scripts : "gehoert zu"
    empathy_maps ||--o{ benchmark_scenarios : "gehoert zu"

    scripts ||--o{ script_stages : "hat viele"
    scripts }o--o{ beliefs : "belief_script (N:M)"

    script_stages ||--o{ stage_blocks : "hat viele"
    script_stages ||--o{ generation_logs : "hat viele"

    benchmark_scenarios }o--o{ beliefs : "belief_benchmark_scenario (N:M)"
    benchmark_scenarios ||--o{ benchmark_runs : "hat viele"

    benchmark_runs ||--o{ benchmark_results : "hat viele"
    benchmark_results ||--o{ benchmark_evaluations : "hat viele"

    users {
        bigint id PK
        varchar name
        varchar email
        varchar password
        varchar theme_accent
        varchar theme_base
    }

    scripts {
        bigint id PK
        bigint user_id FK
        varchar name
        varchar speech_type
        varchar formality
        varchar customer_mood
        varchar sales_tone
        varchar customer_need
        smallint fuchs_intensity
        bigint industry_id FK
        bigint product_id FK
        bigint target_audience_id FK
        bigint empathy_map_id FK
        varchar status
        varchar ai_provider
        varchar ai_model
    }

    script_stages {
        bigint id PK
        bigint script_id FK
        smallint stage_number
        varchar name
        text generated_text
        text reasoning
        varchar status
        smallint example_count
        varchar ai_provider
        varchar ai_model
        integer prompt_tokens
        integer completion_tokens
        numeric total_cost
        json empathy_kernel_snapshot
        varchar empathy_kernel_hash
    }

    stage_blocks {
        bigint id PK
        bigint script_stage_id FK
        varchar block_type
        varchar label
        text content
        text original_content
        varchar belief_reference
        varchar psychological_layer
        boolean is_deduced
        boolean is_resonance_certified
        json detected_vague_terms
        text fuchs_ritterschlag
        smallint sort_order
        boolean is_user_edited
        vector embedding
    }

    industries {
        bigint id PK
        varchar name
        bigint user_id FK
    }

    products {
        bigint id PK
        varchar name
        text description
        bigint industry_id FK
        bigint user_id FK
    }

    target_audiences {
        bigint id PK
        varchar name
        varchar role
        varchar age_group
        text description
        bigint user_id FK
    }

    beliefs {
        bigint id PK
        varchar text
        varchar scope
        varchar psychological_layer
        text positive_reframe_logic
        bigint industry_id FK
        bigint product_id FK
        bigint user_id FK
    }

    empathy_maps {
        bigint id PK
        bigint user_id FK
        varchar name
        varchar persona_name
        varchar buying_stage
        smallint trust
        smallint price_focus
        smallint risk_aversion
        smallint advice_need
        json sees
        json hears
        json says_does
        json thinks_feels
        json pains
        json gains
        json barriers
        json decision_criteria
        boolean is_template
    }

    belief_script {
        bigint belief_id FK
        bigint script_id FK
    }

    belief_benchmark_scenario {
        bigint benchmark_scenario_id FK
        bigint belief_id FK
    }

    stage_library_examples {
        bigint id PK
        smallint stage_number
        varchar speech_type
        smallint example_number
        text block_a
        text block_b
        text block_c
        text block_d
        text full_text
        varchar category
        text example_context
        varchar psychological_layer
    }

    generation_logs {
        bigint id PK
        bigint script_stage_id FK
        varchar generation_type
        varchar ai_provider
        varchar ai_model
        integer prompt_tokens
        integer completion_tokens
        numeric total_cost
        integer duration_ms
    }

    benchmark_scenarios {
        bigint id PK
        varchar name
        bigint industry_id FK
        bigint product_id FK
        bigint target_audience_id FK
        bigint empathy_map_id FK
        varchar formality
        varchar customer_mood
        varchar sales_tone
        varchar customer_need
        varchar speech_type
        smallint example_count
        varchar example_size
        boolean is_seeded
        json empathy_kernel_fixture
    }

    benchmark_runs {
        bigint id PK
        bigint benchmark_scenario_id FK
        varchar status
        json selected_sizes
    }

    benchmark_results {
        bigint id PK
        bigint benchmark_run_id FK
        varchar ai_provider
        varchar ai_model
        varchar example_size
        varchar status
        json generated_blocks
        numeric quality_score
        numeric user_rating
    }

    benchmark_evaluations {
        bigint id PK
        bigint benchmark_result_id FK
        json scores
        text summary
        numeric overall
        numeric cost
        varchar provider
        varchar model
        integer tokens
    }

    ai_provider_settings {
        bigint id PK
        varchar provider_slug
        boolean is_enabled
        varchar default_model
        integer sort_order
    }

    ai_model_prices {
        bigint id PK
        varchar provider_slug
        varchar model_slug
        numeric input_price_per_1m
        numeric output_price_per_1m
        numeric cache_read_price_per_1m
        numeric cache_write_price_per_1m
    }
```

---

## 3. Enum-Katalog

### 3.1 ScriptStatus

**Datei:** `app/Enums/ScriptStatus.php`
**Backed Type:** `string`
**Verwendet in:** `Script.status`

| Case | Value | Label (DE) |
|---|---|---|
| Draft | `'draft'` | Entwurf |
| Generating | `'generating'` | Wird generiert |
| Complete | `'complete'` | Fertig |
| Error | `'error'` | Fehler |

**Zustandsuebergaenge:**
```
Draft -> Generating -> Complete
                   \-> Error
```

---

### 3.2 StageStatus

**Datei:** `app/Enums/StageStatus.php`
**Backed Type:** `string`
**Verwendet in:** `ScriptStage.status`

| Case | Value | Label (DE) | Farbe |
|---|---|---|---|
| Pending | `'pending'` | Ausstehend | zinc |
| Generating | `'generating'` | Wird generiert | amber |
| Generated | `'generated'` | Generiert | green |
| Edited | `'edited'` | Bearbeitet | blue |

**Zustandsuebergaenge:**
```
Pending -> Generating -> Generated -> Edited
                     \-> Pending (bei Fehler, implizit)
```

---

### 3.3 SpeechType

**Datei:** `app/Enums/SpeechType.php`
**Backed Type:** `string`
**Verwendet in:** `Script.speech_type`, `BenchmarkScenario.speech_type`, `StageLibraryExample.speech_type`

**Kategorie: Telefon**

| Case | Value | Label |
|---|---|---|
| TermineNeukunden | `'termine-neukunden'` | Termine mit neuen Kunden abmachen |
| WeiterempfehlungenHolen | `'weiterempfehlungen-holen'` | Weiterempfehlungen holen |
| WeiterempfehlungenTerminieren | `'weiterempfehlungen-terminieren'` | Weiterempfehlungen terminieren |
| AnfragenTerminieren | `'anfragen-terminieren'` | Eingehende Anfragen terminieren |
| AngeboteVerfolgen | `'angebote-verfolgen'` | Angebote verfolgen und zum Abschluss fuehren |
| ZusatzQuerverkauf | `'zusatz-querverkauf'` | Termine fuer Zusatz- und Querverkaeufe |
| StornosHeilen | `'stornos-heilen'` | Stornos, Kuendigungen und Reklamationen heilen |

**Kategorie: POS (Point of Sale)**

| Case | Value | Label |
|---|---|---|
| VerkaufsleitfadenPos | `'verkaufsleitfaden-pos'` | Verkaufsleitfaden POS |
| VerkaufsleitfadenKundenbesuch | `'verkaufsleitfaden-kundenbesuch'` | Verkaufsleitfaden Kundenbesuch |
| VerkaufsleitfadenMesse | `'verkaufsleitfaden-messe'` | Verkaufsleitfaden Messe & Veranstaltungen |

**Methoden:** `category()`, `label()`, `categoryLabel()`, `forCategory(string)`

---

### 3.4 Formality

**Datei:** `app/Enums/Formality.php`
**Backed Type:** `string`
**Verwendet in:** `Script.formality`, `BenchmarkScenario.formality`

| Case | Value | Label |
|---|---|---|
| Sie | `'sie'` | Sie (formell) |
| Du | `'du'` | Du (informell) |

**Methoden:** `label()`, `promptInstruction()` - Liefert Anweisung fuer AI-Prompt zur Einhaltung der Anredeform.

---

### 3.5 CustomerMood

**Datei:** `app/Enums/CustomerMood.php`
**Backed Type:** `string`
**Verwendet in:** `Script.customer_mood`, `BenchmarkScenario.customer_mood`

| Case | Value | Label | Beschreibung |
|---|---|---|---|
| Skeptisch | `'skeptisch'` | Skeptisch | Kunde zweifelt und braucht Beweise |
| Genervt | `'genervt'` | Genervt | Kunde ist von Verkaufsversuchen genervt |
| Neugierig | `'neugierig'` | Neugierig | Kunde ist offen und will mehr erfahren |
| Gleichgueltig | `'gleichgueltig'` | Gleichgueltig | Kunde sieht keinen Bedarf |
| Ueberfordert | `'ueberfordert'` | Ueberfordert | Kunde hat zu viele Angebote und Optionen |
| UnterZeitdruck | `'unter-zeitdruck'` | Unter Zeitdruck | Kunde hat wenig Zeit |
| Aufgeschlossen | `'aufgeschlossen'` | Aufgeschlossen | Kunde ist offen und positiv gestimmt |

**Methoden:**
- `label()`, `description()`, `promptInstruction()`
- `hardConstraints(): MoodConstraints` - Gibt mood-spezifische Constraints zurueck (maxWordsPerSentence, fillerWordAllowance, tonalityDirective, focusPart)

---

### 3.6 SalesTone

**Datei:** `app/Enums/SalesTone.php`
**Backed Type:** `string`
**Verwendet in:** `Script.sales_tone`, `BenchmarkScenario.sales_tone`

| Case | Value | Label | Fuchsname |
|---|---|---|---|
| Balanced | `'balanced'` | Ausgewogen | Faehrtenleser |
| Analytical | `'analytical'` | Analytisch | Zahlenleser |
| Direct | `'direct'` | Direkt | Fuchssprung |
| Empathetic | `'empathetic'` | Empathisch | Goldener Bau |

**Methoden:**
- `label()`, `description()`, `promptInstruction()`, `fuchsName()`
- `rhythmMap(): array<string, ExampleSize>` - Ordnet jedem PsychologicalLayer eine ExampleSize zu (bestimmt den Rhythmus der Wirklichkeiten pro Layer)

---

### 3.7 CustomerNeed

**Datei:** `app/Enums/CustomerNeed.php`
**Backed Type:** `string`
**Verwendet in:** `Script.customer_need`, `BenchmarkScenario.customer_need`

| Case | Value | Label |
|---|---|---|
| Profit | `'profit'` | Profit |
| Sicherheit | `'sicherheit'` | Sicherheit |
| Komfort | `'komfort'` | Komfort |
| Ansehen | `'ansehen'` | Ansehen |
| Freude | `'freude'` | Freude |

**Methoden:** `label()`, `description()`, `promptHint()`

---

### 3.8 BeliefScope

**Datei:** `app/Enums/BeliefScope.php`
**Backed Type:** `string`
**Verwendet in:** `Belief.scope`

| Case | Value | Label |
|---|---|---|
| General | `'general'` | Allgemein |
| Industry | `'industry'` | Branchenspezifisch |
| Product | `'product'` | Produktspezifisch |

---

### 3.9 PsychologicalLayer

**Datei:** `app/Enums/PsychologicalLayer.php`
**Backed Type:** `string`
**Verwendet in:** `Belief.psychological_layer`, `StageBlock.psychological_layer`, `StageLibraryExample.psychological_layer`

| Case | Value | Label | Prompt-Beschreibung |
|---|---|---|---|
| Environment | `'environment'` | Umwelt | Markt-Realitaeten, aeussere Umstaende. Leichtes Ja. |
| Experience | `'experience'` | Erfahrung | Branchen-Erlebnisse, persoenliche Erfahrungen. Tieferes Ja. |
| Values | `'values'` | Werte | Sicherheit, Interessens-Gleichlauf, innere Werte. Verbindendes Ja. |

**Methoden:** `label()`, `icon()`, `promptDescription()`

---

### 3.10 BuyingStage

**Datei:** `app/Enums/BuyingStage.php`
**Backed Type:** `string`
**Verwendet in:** `EmpathyMap.buying_stage`

| Case | Value | Label |
|---|---|---|
| Erstinformation | `'erstinformation'` | Erstinformation |
| Vergleich | `'vergleich'` | Vergleichsphase |
| Evaluation | `'evaluation'` | Konkrete Evaluation |
| Entscheidung | `'entscheidung'` | Kurz vor Entscheidung |
| Bestandskunde | `'bestandskunde'` | Bestandskunde / Erneuerung |

---

### 3.11 AgeGroup

**Datei:** `app/Enums/AgeGroup.php`
**Backed Type:** `string`
**Verwendet in:** `TargetAudience.age_group`

| Case | Value | Label |
|---|---|---|
| From18To29 | `'18-29'` | 18-29 Jahre |
| From30To39 | `'30-39'` | 30-39 Jahre |
| From40To49 | `'40-49'` | 40-49 Jahre |
| From50To59 | `'50-59'` | 50-59 Jahre |
| From60Plus | `'60+'` | 60+ Jahre |

---

### 3.12 TargetAudienceRole

**Datei:** `app/Enums/TargetAudienceRole.php`
**Backed Type:** `string`
**Verwendet in:** `TargetAudience.role`

| Case | Value | Label | Beschreibung |
|---|---|---|---|
| Entscheider | `'entscheider'` | Entscheider | trifft finale Kaufentscheidung |
| Beeinflusser | `'beeinflusser'` | Beeinflusser | beeinflusst die Kaufentscheidung |
| Nutzer | `'nutzer'` | Nutzer | nutzt das Produkt im Alltag |

---

### 3.13 ExampleSize

**Datei:** `app/Enums/ExampleSize.php`
**Backed Type:** `string`
**Verwendet in:** `BenchmarkScenario.example_size`, `BenchmarkResult.example_size`

| Case | Value | Label | Beschreibung |
|---|---|---|---|
| Kurz | `'kurz'` | Kurz | Praegnanter Einzeiler (Telefonakquise) |
| Mittel | `'mittel'` | Mittel | Kompakter Absatz (Standard-Verkauf) |
| Lang | `'lang'` | Lang | Volle Mini-Geschichte (ausfuehrliche Beratung) |

**Methoden:** `label()`, `description()`, `promptInstruction()` - Detaillierte Vorgaben fuer A/B/C/D-Laengen.

---

### 3.14 GenerationType

**Datei:** `app/Enums/GenerationType.php`
**Backed Type:** `string`
**Verwendet in:** `GenerationLog.generation_type`

| Case | Value | Label |
|---|---|---|
| Initial | `'initial'` | Erstgenerierung |
| StageRegen | `'stage_regen'` | Stufen-Regenerierung |
| ExampleRegen | `'example_regen'` | Beispiel-Regenerierung |
| BlockRegen | `'block_regen'` | Baustein-Regenerierung |

---

### 3.15 BenchmarkRunStatus

**Datei:** `app/Enums/BenchmarkRunStatus.php`
**Backed Type:** `string`
**Verwendet in:** `BenchmarkRun.status`

| Case | Value | Label | Farbe |
|---|---|---|---|
| Pending | `'pending'` | Ausstehend | zinc |
| Running | `'running'` | Laeuft | amber |
| Completed | `'completed'` | Abgeschlossen | green |
| Failed | `'failed'` | Fehlgeschlagen | red |

---

### 3.16 BenchmarkResultStatus

**Datei:** `app/Enums/BenchmarkResultStatus.php`
**Backed Type:** `string`
**Verwendet in:** `BenchmarkResult.status`

| Case | Value | Label | Farbe |
|---|---|---|---|
| Pending | `'pending'` | Ausstehend | zinc |
| Running | `'running'` | Laeuft | amber |
| Completed | `'completed'` | Abgeschlossen | green |
| Failed | `'failed'` | Fehlgeschlagen | red |
| Error | `'error'` | Fehler | red |

---

### 3.17 EvidenceLevel

**Datei:** `app/Enums/EvidenceLevel.php`
**Backed Type:** `string`
**Verwendet in:** EmpathyMap JSON-Feldern (z.B. `evidence`-Feld in `sees`, `hears`, etc.)

| Case | Value | Label | Farbe |
|---|---|---|---|
| Beobachtet | `'beobachtet'` | Beobachtet | green |
| Wahrscheinlich | `'wahrscheinlich'` | Wahrscheinlich | yellow |
| Annahme | `'annahme'` | Annahme | orange |

---

## 4. Pivot-Tabellen

### 4.1 belief_script

Verknuepft Scripts mit Beliefs (N:M).

| Spalte | Typ |
|---|---|
| belief_id | bigint (FK -> beliefs.id, ON DELETE CASCADE) |
| script_id | bigint (FK -> scripts.id, ON DELETE CASCADE) |

**Primary Key:** `(belief_id, script_id)`

### 4.2 belief_benchmark_scenario

Verknuepft BenchmarkScenarios mit Beliefs (N:M).

| Spalte | Typ |
|---|---|
| benchmark_scenario_id | bigint (FK -> benchmark_scenarios.id, ON DELETE CASCADE) |
| belief_id | bigint (FK -> beliefs.id, ON DELETE CASCADE) |

**Primary Key:** `(benchmark_scenario_id, belief_id)`

---

## 5. Daten-Erstellungsreihenfolge (Foreign Key Dependency Chain)

Die folgende Reihenfolge muss bei der Erstellung von Daten beachtet werden:

```
1. User
   |
   +-- 2. Industry (user_id nullable, kann global sein)
   |      |
   |      +-- 3. Product (industry_id required, user_id nullable)
   |
   +-- 2. TargetAudience (user_id nullable, kann global sein)
   |
   +-- 2. EmpathyMap (user_id nullable fuer Templates)
   |
   +-- 4. Belief (scope bestimmt welche FKs noetig sind)
   |      - General: industry_id=null, product_id=null
   |      - Industry: industry_id required
   |      - Product: industry_id + product_id required
   |
   +-- 5. Script (user_id required, industry/product/ta/empathy optional)
   |      |
   |      +-- belief_script (Pivot: Script <-> Belief)
   |      |
   |      +-- 6. ScriptStage (script_id required)
   |             |
   |             +-- 7. StageBlock (script_stage_id required)
   |             |
   |             +-- 7. GenerationLog (script_stage_id required)
   |
   +-- 5. BenchmarkScenario (industry_id required, rest optional)
          |
          +-- belief_benchmark_scenario (Pivot: Scenario <-> Belief)
          |
          +-- 6. BenchmarkRun (benchmark_scenario_id required)
                 |
                 +-- 7. BenchmarkResult (benchmark_run_id required)
                        |
                        +-- 8. BenchmarkEvaluation (benchmark_result_id required)
```

### Eigenstaendige Tabellen (keine FK-Abhaengigkeiten)

- `stage_library_examples` - Referenzbibliothek, wird per Query gefiltert (stage_number, speech_type)
- `ai_provider_settings` - Konfigurationstabelle
- `ai_model_prices` - Preistabelle

### Global vs. User-spezifisch (Multi-Tenancy-Pattern)

Folgende Entities nutzen ein `user_id`-nullable-Pattern:
- **`user_id = NULL`**: Globaler/vordefinierter Datensatz (z.B. Seed-Daten), fuer alle User sichtbar
- **`user_id = <id>`**: User-spezifischer Datensatz

Betroffene Models: `Industry`, `Product`, `TargetAudience`, `Belief`, `EmpathyMap`

Alle nutzen den `scopeAvailableFor(User $user)` Scope, der sowohl globale als auch user-eigene Datensaetze zurueckgibt.

---

## 6. Factory-Analyse

### 6.1 UserFactory

**States:**
- `unverified()` - Email nicht verifiziert
- `withTheme(string $accent, ?string $base)` - Theme-Einstellungen
- `withTwoFactor()` - 2FA konfiguriert

### 6.2 IndustryFactory

**Default:** `name` = Faker company, `user_id` = null (global)
**States:**
- `forUser(User $user)` - User-spezifisch

### 6.3 ProductFactory

**Default:** `name` = Faker words, `industry_id` = Industry::factory(), `user_id` = null
**States:**
- `forUser(User $user)` - User-spezifisch
- `forIndustry(Industry $industry)` - Bestimmte Branche

### 6.4 TargetAudienceFactory

**Default:** `name` = Faker jobTitle, `role` = random TargetAudienceRole, `age_group` = random AgeGroup, `user_id` = null
**States:**
- `forUser(User $user)` - User-spezifisch

### 6.5 BeliefFactory

**Default:** `scope` = General, `psychological_layer` = Environment, alle FKs null
**States:**
- `general()` - Explizit general scope
- `forIndustry(Industry $industry)` - Industry-Scope mit Experience-Layer
- `forProduct(Product $product)` - Product-Scope mit Values-Layer, setzt auch industry_id
- `environment()` / `experience()` / `values()` - Psychological Layer setzen
- `withReframeLogic(string $logic)` - Positive Reframe Logic setzen
- `forUser(User $user)` - User-spezifisch

### 6.6 EmpathyMapFactory

**Default:** User::factory(), Vergleichs-BuyingStage, alle Scores = 3, Grunddaten fuer JSON-Felder
**States:**
- `template()` - Template ohne User (global)
- `userTemplate()` - Template mit User
- `forUser(User $user)` - User-spezifisch
- `skeptisch()` - Vordefiniertes Profil fuer skeptischen Privatkunden

### 6.7 ScriptFactory

**Default:** User::factory(), VerkaufsleitfadenPos, Sie-Form, Skeptisch, Balanced, deepseek, Draft
**States:**
- `generating()` - Status = Generating
- `complete()` - Status = Complete
- `withEmpathyMap()` - EmpathyMap::factory()

**Beziehungsaufbau:** Erstellt automatisch User, Industry, Product und TargetAudience via Factory-Defaults. Beliefs muessen manuell per `->hasAttached()` oder `->afterCreating()` hinzugefuegt werden.

### 6.8 ScriptStageFactory

**Default:** Script::factory(), stage_number=1, Pending-Status, example_count=3
**States:**
- `generated()` - Status = Generated mit generiertem Text
- `withKernelSnapshot(array $kernel)` - Empathy-Kernel-Snapshot mit Hash

### 6.9 StageBlockFactory

**Default:** ScriptStage::factory(), block_type='A', Startsequenz, sort_order=0
**States:**
- `userEdited()` - Markiert als user-bearbeitet mit original_content

### 6.10 StageLibraryExampleFactory

**Default:** stage_number=1, VerkaufsleitfadenPos, vordefinierter example_context mit Testdaten
**States:** Keine custom States

### 6.11 GenerationLogFactory

**Default:** ScriptStage::factory(), Initial-Type, deepseek-Provider, Random Token/Cost/Duration
**States:** Keine custom States

### 6.12 BenchmarkScenarioFactory

**Default:** Erstellt Industry, Product, TargetAudience via Factory, Sie-Form, Skeptisch, Balanced
**States:**
- `withNeed(CustomerNeed $need)` - CustomerNeed setzen
- `seeded()` - Als geseedeter Datensatz markieren
- `withEmpathyFixture(array $kernel)` - Empathy-Kernel Fixture
- `withEmpathyMap(EmpathyMap $map)` - EmpathyMap verknuepfen

### 6.13 BenchmarkRunFactory

**Default:** BenchmarkScenario::factory(), Pending-Status, selected_sizes = ['mittel']
**States:**
- `completed()` - Status = Completed

### 6.14 BenchmarkResultFactory

**Default:** BenchmarkRun::factory(), deepseek, Mittel-Size, Pending-Status
**States:**
- `completed()` - Volle Ergebnisdaten mit generated_blocks (12 Blocks fuer 3 Wirklichkeiten x 4 Typen ABCD)
- `withEvaluation(string $provider, string $model)` - Erstellt completed Result + BenchmarkEvaluation

### 6.15 BenchmarkEvaluationFactory

**Default:** BenchmarkResult::factory()->completed(), Scores mit 6 Kategorien, anthropic/claude-sonnet-4-6
**States:** Keine custom States

### 6.16 AiProviderSettingFactory / AiModelPriceFactory

Einfache Factories fuer Konfigurationsdaten ohne besondere States.

---

## 7. Architektonische Besonderheiten

### 7.1 ABCD-Block-Struktur

Jede "Wirklichkeit" (Verkaufsargument) besteht aus 4 Bloecken:
- **A** (Startsequenz): Einleitende Formulierung
- **B** (Wahrnehmungsbruecke): Emotionale Szene
- **C** (Volksglaubenssatz/Reframe): Transformations-Logik
- **D** (Bestaetigungstag): Abschluss-Frage

### 7.2 Psychological Layers

Die drei psychologischen Schichten (Environment, Experience, Values) bestimmen:
- Die Tiefe der Ansprache (von aeusseren Umstaenden zu inneren Werten)
- Die Zuordnung von Beliefs zu Schichten
- Den Rhythmus (ExampleSize pro Layer, gesteuert durch SalesTone.rhythmMap)

### 7.3 Empathy Kernel

Der Empathy-Kernel ist ein Snapshot der relevanten EmpathyMap-Daten, der in `script_stages.empathy_kernel_snapshot` als JSON gespeichert wird. Der `empathy_kernel_hash` ermoeglicht Change-Detection: Wenn sich die EmpathyMap aendert, kann erkannt werden, ob eine Stage neu generiert werden muss.

### 7.4 Datenbank-Engine

PostgreSQL mit pgvector-Extension fuer die `embedding`-Spalte in `stage_blocks` (vector(1536) fuer Aehnlichkeitssuche).
