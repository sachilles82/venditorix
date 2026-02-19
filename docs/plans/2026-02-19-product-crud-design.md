# Product CRUD mit abhängigem Industry-Dropdown

## Kontext

`product` ist aktuell ein Freitext-Feld auf der `scripts`-Tabelle. Es wird zu einem eigenständigen Model mit `industry_id`-Zuordnung und abhängigem Dropdown im Script-Formular refactored.

## Datenmodell

### `products`-Tabelle

| Spalte      | Typ            | Nullable | Beschreibung                         |
|-------------|----------------|----------|--------------------------------------|
| id          | bigint (PK)    | nein     | Auto-increment                       |
| name        | varchar(255)   | nein     | Produktname                          |
| description | text           | ja       | Produktbeschreibung                  |
| industry_id | bigint (FK)    | nein     | Branchenzuordnung                    |
| user_id     | bigint (FK)    | ja       | null = global, sonst user-owned      |
| timestamps  |                |          |                                      |

### Unique-Constraints

- `unique(['name', 'industry_id', 'user_id'])` — kein Duplikat pro User+Branche
- Partieller Index: `name + industry_id WHERE user_id IS NULL` — globale Einträge eindeutig pro Branche

### Migration auf `scripts`

- `product`-Spalte (varchar) löschen
- `product_id` FK hinzufügen (nullable, constrained, nullOnDelete)

## Model

```php
class Product extends Model {
    $fillable = ['name', 'description', 'industry_id', 'user_id'];

    belongsTo: User, Industry
    hasMany: Script

    scopeAvailableFor($user)     // global + user-eigene
    scopeForIndustry($industryId) // nach Branche filtern
}
```

## UI-Verhalten (Strikt abhängig)

1. User wählt **Branche** → `wire:model.live="industryId"` triggert Update
2. **Product-Dropdown** wird aktiviert, zeigt nur Produkte der gewählten Branche
3. Wenn Branche geändert wird → Product-Auswahl wird zurückgesetzt (`productId = null`)
4. **Inline-Create**: Flux Modal erstellt neues Product mit automatischer `industry_id`

## Seeder (2-3 pro Branche, global)

- Versicherung: Lebensversicherung, KFZ-Versicherung, Hausratversicherung
- Immobilien: Eigentumswohnung, Einfamilienhaus, Grundstück
- Finanzen: Girokonto, Investmentfonds, Baufinanzierung
- Automobil: Neuwagen, Gebrauchtwagen, Leasing
- IT: Cloud-Lösung, Software-Lizenz, IT-Beratung
- Gesundheit: Zahnzusatzversicherung, Vorsorgepaket, Therapieangebot
- Telekommunikation: Mobilfunkvertrag, Internet-Tarif, Business-Lösung
- Energie: Stromtarif, Gastarif, Solaranlage

## Betroffene Dateien

### Neu
- Product Model, Migration, Factory, Seeder

### Ändern
- `Scripts\Create` Livewire-Komponente (productId, newProductName, createProduct, computed products)
- `create.blade.php` (abhängiges Product-Dropdown + Inline-Create Modal)
- `Script` Model (product relationship statt string)
- `ScriptFactory` (product_id statt product)
- AI-Agent Kontext (product->name statt product string)
- Tests (Script-Tests, neue Product-Tests)

## Ansatz

Exakte Kopie des bewährten Industry-Patterns. Kein Overengineering.
