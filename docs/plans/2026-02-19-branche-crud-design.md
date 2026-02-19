# Branche (Industry) CRUD Design

## Summary

Replace the free-text `industry` field on scripts with a dedicated `Industry` model, providing a structured select with inline create capability using Flux UI's listbox pattern.

## Requirements

- Global + user-owned industries (global = system-predefined, user-owned = created by individual users)
- Inline creation via Flux `select.option.create` + modal in the Script create form
- No separate edit/delete UI for now (create only)
- Foreign key relationship from `scripts.industry_id` to `industries.id`
- Migrate existing free-text industry data

## Database Design

### New table: `industries`

| Column | Type | Details |
|--------|------|---------|
| `id` | bigint (PK) | auto-increment |
| `name` | varchar(255) | Industry name |
| `user_id` | bigint, nullable | FK to `users` - null = global industry |
| `created_at` | timestamp | |
| `updated_at` | timestamp | |

- Unique constraint: `(name, user_id)` to prevent duplicates per user

### Changes to `scripts`

- Remove `industry` (varchar) column
- Add `industry_id` (bigint, FK -> industries.id)
- Data migration: existing free-text values become user-owned Industry records

## Models

### `App\Models\Industry`

- `fillable`: `name`, `user_id`
- Relations: `belongsTo(User)`, `hasMany(Script)`
- Scope `scopeAvailableFor(User $user)`: returns global (user_id = null) + user's own industries

### Changes to `App\Models\Script`

- Replace `industry` (string) with `industry_id` (int) in fillable
- New relation: `belongsTo(Industry)`

### Changes to `App\Models\User`

- New relation: `hasMany(Industry)`

## UI Changes

### Script Create Form (`Scripts\Create`)

Replace `<flux:input wire:model="industry">` with:

```blade
<flux:select wire:model="industryId" variant="listbox" label="Branche" placeholder="Branche waehlen..." required>
    @foreach($this->industries as $industry)
        <flux:select.option :value="$industry->id">{{ $industry->name }}</flux:select.option>
    @endforeach
    <flux:select.option.create modal="create-industry">Neue Branche</flux:select.option.create>
</flux:select>

<flux:modal name="create-industry" class="md:w-96">
    <form wire:submit="createIndustry" class="space-y-6">
        <div>
            <flux:heading size="lg">Neue Branche erstellen</flux:heading>
            <flux:text class="mt-2">Name der neuen Branche eingeben.</flux:text>
        </div>
        <flux:input wire:model="newIndustryName" label="Name" placeholder="z.B. Versicherung" />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">Erstellen</flux:button>
        </div>
    </form>
</flux:modal>
```

### Livewire Component Changes

- New property: `public ?int $industryId = null`
- New property: `public string $newIndustryName = ''`
- Computed: `industries` -> `Industry::availableFor(auth()->user())->orderBy('name')->get()`
- New method: `createIndustry()` -> creates Industry with user_id, sets industryId, closes modal
- `generate()` saves `industry_id` instead of `industry`

### Show Page

- `$script->industry` references become `$script->industry->name`

## Seeder

Global seed industries (user_id = null):
- Versicherung, Immobilien, Finanzen, Automobil, IT, Gesundheit, Telekommunikation, Energie

## Testing

- Feature: Create industry inline via Livewire
- Feature: Create script with industry_id
- Feature: User sees global + own industries
- Feature: Duplicate protection (unique name per user)
- Unit: `scopeAvailableFor` returns correct industries
- Update existing script tests (industry -> industry_id)
