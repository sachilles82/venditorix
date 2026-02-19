# Target Audience CRUD Design

## Problem

The `target_audience` field on the `scripts` table is a free-text varchar(255). This limits reusability and consistency. Users should be able to select from predefined target audiences (personas) and create their own, following the same pattern as Industry.

## Design

### Data Model

**Model: `TargetAudience`**

| Field | Type | Details |
|-------|------|---------|
| `id` | bigint | PK, auto-increment |
| `name` | varchar(255) | e.g. "Geschaeftsfuehrer" |
| `role` | varchar(255) | Enum: Entscheider, Beeinflusser, Nutzer |
| `age_group` | varchar(255) | Enum: 18-29, 30-39, 40-49, 50-59, 60+ |
| `description` | text, nullable | Optional description |
| `user_id` | bigint, nullable, FK(users) | null = global (seeded), otherwise user-owned |
| `created_at` | timestamp | |
| `updated_at` | timestamp | |

**Unique constraints:**
- `(name, user_id)` unique — same as Industry pattern
- `(name)` unique where `user_id IS NULL` — prevents duplicate global entries

**Enums:**
- `TargetAudienceRole`: `Entscheider`, `Beeinflusser`, `Nutzer`
- `AgeGroup`: `From18To29`, `From30To39`, `From40To49`, `From50To59`, `From60Plus`

**Scope:** `scopeAvailableFor(User)` — returns global (`user_id IS NULL`) + user-owned entries.

### Scripts Table Change

Replace `target_audience` (varchar) with `target_audience_id` (bigint, nullable, FK to target_audiences, on delete set null).

### Seeder: `TargetAudienceSeeder`

5 global entries (user_id = null):
- Geschaeftsfuehrer
- Privatperson
- Freiberufler
- Angestellter
- Fuehrungskraft

Each with a sensible default role and age_group.

### UI Integration (Approach A: Inline Modal)

**Script Create Form:**
- New **Section 3: "Zielgruppe / Persona"** (pushes Kundenbedenken to Section 4, etc.)
- Select dropdown showing available target audiences (global + user-owned), sorted by name
- "Neue Zielgruppe erstellen" option opens a modal

**Inline Create Modal fields:**
- `name` — Flux Input (required)
- `role` — Flux Radio Group (Entscheider, Beeinflusser, Nutzer)
- `age_group` — Flux Select Dropdown (5 age ranges)
- `description` — Flux Textarea (optional)

### Livewire Changes (`Scripts\Create`)

- Replace `$targetAudience` (string) with `$targetAudienceId` (?int)
- Add properties: `$newTargetAudienceName`, `$newTargetAudienceRole`, `$newTargetAudienceAgeGroup`, `$newTargetAudienceDescription`
- Add computed: `targetAudiences()` using `TargetAudience::availableFor(Auth::user())->orderBy('name')->get()`
- Add method: `createTargetAudience()` (same pattern as `createIndustry()`)
- Update `generate()` validation: `targetAudienceId` replaces `targetAudience`

### Script Model

- Add `belongsTo(TargetAudience::class)` relationship
- Update `$fillable`: replace `target_audience` with `target_audience_id`

### Tests (`InlineTargetAudienceCreateTest.php`)

- User can create a target audience inline
- Inline create sets targetAudienceId
- Reuse of existing user target audience
- Computed shows global + user-owned target audiences
- Validation: name is required

### Migration Strategy

User will run `migrate:fresh --seed`. No data migration needed.
