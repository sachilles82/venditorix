# Product CRUD with Dependent Industry Dropdown — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the free-text `product` field on scripts with a `Product` model that belongs to an `Industry`, with a dependent dropdown in the script creation form.

**Architecture:** Mirror the Industry pattern exactly — global (seeded) + user-owned products, `scopeAvailableFor` + `scopeForIndustry`, inline create via Flux modal. The product dropdown is strictly dependent on the industry selection.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, PostgreSQL

---

### Task 1: Create Product Migration

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_create_products_table.php`

**Step 1: Generate migration**

Run: `php artisan make:migration create_products_table --no-interaction`

**Step 2: Write migration code**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('industry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['name', 'industry_id', 'user_id']);
        });

        DB::statement('CREATE UNIQUE INDEX products_name_industry_global_unique ON products (name, industry_id) WHERE user_id IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS products_name_industry_global_unique');
        Schema::dropIfExists('products');
    }
};
```

**Step 3: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration successful, `products` table created.

**Step 4: Commit**

```bash
git add database/migrations/*create_products_table*
git commit -m "feat: add products table migration"
```

---

### Task 2: Create Product Model

**Files:**
- Create: `app/Models/Product.php`

**Step 1: Generate model**

Run: `php artisan make:model Product --no-interaction`

**Step 2: Write model code**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'industry_id',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function scripts(): HasMany
    {
        return $this->hasMany(Script::class);
    }

    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
                ->orWhere('user_id', $user->id);
        });
    }

    public function scopeForIndustry(Builder $query, int $industryId): Builder
    {
        return $query->where('industry_id', $industryId);
    }
}
```

**Step 3: Commit**

```bash
git add app/Models/Product.php
git commit -m "feat: add Product model with scopes"
```

---

### Task 3: Create Product Factory

**Files:**
- Create: `database/factories/ProductFactory.php`

**Step 1: Generate factory**

Run: `php artisan make:factory ProductFactory --no-interaction`

**Step 2: Write factory code**

```php
<?php

namespace Database\Factories;

use App\Models\Industry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => null,
            'industry_id' => Industry::factory(),
            'user_id' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function forIndustry(Industry $industry): static
    {
        return $this->state(fn () => ['industry_id' => $industry->id]);
    }
}
```

**Step 3: Commit**

```bash
git add database/factories/ProductFactory.php
git commit -m "feat: add ProductFactory"
```

---

### Task 4: Write Product Model Tests

**Files:**
- Create: `tests/Feature/Models/ProductTest.php`

**Step 1: Generate test**

Run: `php artisan make:test Models/ProductTest --pest --no-interaction`

**Step 2: Write test code**

```php
<?php

use App\Models\Industry;
use App\Models\Product;
use App\Models\User;

test('product belongs to a user', function () {
    $user = User::factory()->create();
    $product = Product::factory()->forUser($user)->create();

    expect($product->user)->toBeInstanceOf(User::class)
        ->and($product->user->id)->toBe($user->id);
});

test('product belongs to an industry', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();

    expect($product->industry)->toBeInstanceOf(Industry::class)
        ->and($product->industry->id)->toBe($industry->id);
});

test('global product has no user', function () {
    $product = Product::factory()->create(['user_id' => null]);

    expect($product->user)->toBeNull();
});

test('availableFor scope returns global and user-owned products', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $industry = Industry::factory()->create();

    $global = Product::factory()->forIndustry($industry)->create(['name' => 'Global Product', 'user_id' => null]);
    $own = Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'My Product']);
    $other = Product::factory()->forIndustry($industry)->forUser($otherUser)->create(['name' => 'Other Product']);

    $available = Product::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global Product')
        ->toContain('My Product')
        ->not->toContain('Other Product');
});

test('forIndustry scope filters by industry', function () {
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();

    Product::factory()->forIndustry($industry1)->create(['name' => 'Product A']);
    Product::factory()->forIndustry($industry2)->create(['name' => 'Product B']);

    $products = Product::forIndustry($industry1->id)->pluck('name')->all();

    expect($products)
        ->toContain('Product A')
        ->not->toContain('Product B');
});

test('unique constraint prevents duplicate name per industry and user', function () {
    $user = User::factory()->create();
    $industry = Industry::factory()->create();

    Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'Test']);
    Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'Test']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different industries', function () {
    $user = User::factory()->create();
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();

    Product::factory()->forIndustry($industry1)->forUser($user)->create(['name' => 'Test']);
    $product2 = Product::factory()->forIndustry($industry2)->forUser($user)->create(['name' => 'Test']);

    expect($product2)->toBeInstanceOf(Product::class);
});

test('same name allowed for global and user-owned in same industry', function () {
    $industry = Industry::factory()->create();

    Product::factory()->forIndustry($industry)->create(['name' => 'Test', 'user_id' => null]);
    $userProduct = Product::factory()->forIndustry($industry)->create([
        'name' => 'Test',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userProduct)->toBeInstanceOf(Product::class);
});
```

**Step 3: Run tests**

Run: `php artisan test --compact --filter=ProductTest`
Expected: All tests PASS.

**Step 4: Commit**

```bash
git add tests/Feature/Models/ProductTest.php
git commit -m "test: add Product model tests"
```

---

### Task 5: Create Product Seeder

**Files:**
- Create: `database/seeders/ProductSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

**Step 1: Generate seeder**

Run: `php artisan make:seeder ProductSeeder --no-interaction`

**Step 2: Write seeder code**

```php
<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'Versicherung' => [
                ['name' => 'Lebensversicherung', 'description' => 'Absicherung fuer den Todesfall und Altersvorsorge'],
                ['name' => 'KFZ-Versicherung', 'description' => 'Haftpflicht-, Teilkasko- und Vollkaskoversicherung'],
                ['name' => 'Hausratversicherung', 'description' => 'Schutz fuer Einrichtung und persoenliche Gegenstaende'],
            ],
            'Immobilien' => [
                ['name' => 'Eigentumswohnung', 'description' => 'Wohnungen zum Kauf als Eigennutzung oder Kapitalanlage'],
                ['name' => 'Einfamilienhaus', 'description' => 'Freistehendes Wohnhaus fuer Familien'],
                ['name' => 'Grundstueck', 'description' => 'Unbebaute Flaechen fuer individuelle Bebauung'],
            ],
            'Finanzen' => [
                ['name' => 'Girokonto', 'description' => 'Konto fuer den taeglichen Zahlungsverkehr'],
                ['name' => 'Investmentfonds', 'description' => 'Gemanagte Anlageprodukte fuer Vermoegensaufbau'],
                ['name' => 'Baufinanzierung', 'description' => 'Kredite fuer den Erwerb oder Bau von Immobilien'],
            ],
            'Automobil' => [
                ['name' => 'Neuwagen', 'description' => 'Fabrikneue Fahrzeuge direkt vom Haendler'],
                ['name' => 'Gebrauchtwagen', 'description' => 'Gepruefte Fahrzeuge aus zweiter Hand'],
                ['name' => 'Leasing', 'description' => 'Fahrzeugnutzung ueber monatliche Raten'],
            ],
            'IT' => [
                ['name' => 'Cloud-Loesung', 'description' => 'Skalierbare IT-Infrastruktur in der Cloud'],
                ['name' => 'Software-Lizenz', 'description' => 'Lizenzen fuer Unternehmens- und Fachanwendungen'],
                ['name' => 'IT-Beratung', 'description' => 'Strategische Beratung zur Digitalisierung'],
            ],
            'Gesundheit' => [
                ['name' => 'Zahnzusatzversicherung', 'description' => 'Ergaenzende Absicherung fuer Zahnbehandlungen'],
                ['name' => 'Vorsorgepaket', 'description' => 'Praeventive Gesundheitschecks und Vorsorgeuntersuchungen'],
                ['name' => 'Therapieangebot', 'description' => 'Therapeutische Leistungen und Rehabilitationsprogramme'],
            ],
            'Telekommunikation' => [
                ['name' => 'Mobilfunkvertrag', 'description' => 'Tarife fuer mobile Telefonie und Datennutzung'],
                ['name' => 'Internet-Tarif', 'description' => 'Breitband-Internetzugang fuer Privat und Gewerbe'],
                ['name' => 'Business-Loesung', 'description' => 'Ganzheitliche Kommunikationsloesungen fuer Unternehmen'],
            ],
            'Energie' => [
                ['name' => 'Stromtarif', 'description' => 'Oekostrom und konventionelle Stromtarife'],
                ['name' => 'Gastarif', 'description' => 'Erdgas-Tarife fuer Heizung und Warmwasser'],
                ['name' => 'Solaranlage', 'description' => 'Photovoltaik-Anlagen fuer private Stromerzeugung'],
            ],
        ];

        foreach ($products as $industryName => $industryProducts) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();

            if (! $industry) {
                continue;
            }

            foreach ($industryProducts as $productData) {
                Product::firstOrCreate(
                    ['name' => $productData['name'], 'industry_id' => $industry->id, 'user_id' => null],
                    ['description' => $productData['description']],
                );
            }
        }
    }
}
```

**Step 3: Register in DatabaseSeeder**

In `database/seeders/DatabaseSeeder.php`, add `ProductSeeder::class` after `IndustrySeeder::class`:

```php
$this->call([
    IndustrySeeder::class,
    ProductSeeder::class,
    StageLibraryExampleSeeder::class,
]);
```

**Step 4: Run seeder**

Run: `php artisan db:seed --class=ProductSeeder --no-interaction`
Expected: 24 products created (3 per industry x 8 industries).

**Step 5: Commit**

```bash
git add database/seeders/ProductSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: add ProductSeeder with 2-3 products per industry"
```

---

### Task 6: Create Migration — Replace `product` String with `product_id` on Scripts

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_replace_product_with_product_id_on_scripts_table.php`

**Step 1: Generate migration**

Run: `php artisan make:migration replace_product_with_product_id_on_scripts_table --no-interaction`

**Step 2: Write migration code**

This is a clean-slate migration (per user decision): drop the `product` column, add `product_id` FK.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('product');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('industry_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('product')->nullable()->after('industry_id');
        });
    }
};
```

**Step 3: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration successful.

**Step 4: Commit**

```bash
git add database/migrations/*replace_product_with_product_id*
git commit -m "feat: replace product string with product_id FK on scripts"
```

---

### Task 7: Update Script Model

**Files:**
- Modify: `app/Models/Script.php` — replace `'product'` with `'product_id'` in fillable, add `product()` relationship

**Step 1: Update fillable and add relationship**

In `app/Models/Script.php`:
- Change `'product'` to `'product_id'` in `$fillable`
- Add `product()` BelongsTo relationship

```php
protected $fillable = [
    'user_id',
    'name',
    'speech_type',
    'industry_id',
    'product_id',
    'target_audience',
    'customer_concerns',
    'status',
    'ai_provider',
];

public function product(): BelongsTo
{
    return $this->belongsTo(Product::class);
}
```

Add `use App\Models\Product;` import is not needed (same namespace).

**Step 2: Commit**

```bash
git add app/Models/Script.php
git commit -m "feat: update Script model with product_id and product relationship"
```

---

### Task 8: Update Industry Model — Add `products()` Relationship

**Files:**
- Modify: `app/Models/Industry.php`

**Step 1: Add HasMany relationship**

```php
public function products(): HasMany
{
    return $this->hasMany(Product::class);
}
```

**Step 2: Commit**

```bash
git add app/Models/Industry.php
git commit -m "feat: add products relationship to Industry model"
```

---

### Task 9: Update User Model — Add `products()` Relationship

**Files:**
- Modify: `app/Models/User.php`

**Step 1: Add HasMany relationship**

```php
public function products(): HasMany
{
    return $this->hasMany(Product::class);
}
```

**Step 2: Commit**

```bash
git add app/Models/User.php
git commit -m "feat: add products relationship to User model"
```

---

### Task 10: Update ScriptFactory

**Files:**
- Modify: `database/factories/ScriptFactory.php`

**Step 1: Replace `'product'` with `'product_id'`**

```php
use App\Models\Product;

// In definition():
'product_id' => Product::factory(),
```

Remove the old `'product' => fake()->word()` line.

**Step 2: Commit**

```bash
git add database/factories/ScriptFactory.php
git commit -m "feat: update ScriptFactory to use product_id"
```

---

### Task 11: Update Scripts\Create Livewire Component

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`

**Step 1: Update properties and methods**

Replace `public string $product = '';` with:
```php
public ?int $productId = null;
public string $newProductName = '';
public string $newProductDescription = '';
```

Change `wire:model` on industryId to `wire:model.live` and add an `updatedIndustryId` hook:
```php
public function updatedIndustryId(): void
{
    $this->productId = null;
    unset($this->products);
}
```

Add computed `products` property:
```php
use App\Models\Product;

/** @return Collection<int, Product> */
#[Computed]
public function products(): Collection
{
    if (! $this->industryId) {
        return new Collection;
    }

    return Product::availableFor(Auth::user())
        ->forIndustry($this->industryId)
        ->orderBy('name')
        ->get();
}
```

Add `createProduct()` method:
```php
public function createProduct(): void
{
    $validated = $this->validate([
        'newProductName' => ['required', 'string', 'max:255'],
        'newProductDescription' => ['nullable', 'string', 'max:1000'],
    ]);

    $product = Product::firstOrCreate(
        [
            'name' => $validated['newProductName'],
            'industry_id' => $this->industryId,
            'user_id' => Auth::id(),
        ],
        ['description' => $validated['newProductDescription'] ?: null],
    );

    $this->productId = $product->id;
    $this->newProductName = '';
    $this->newProductDescription = '';
    unset($this->products);

    $this->modal('create-product')->close();
}
```

Update `generate()` validation — replace `'product'` rule:
```php
'productId' => ['required', 'integer', 'exists:products,id'],
```

Update `generate()` script create — replace `'product'` with:
```php
'product_id' => $validated['productId'],
```

**Step 2: Commit**

```bash
git add app/Livewire/Scripts/Create.php
git commit -m "feat: add dependent product dropdown to script creation"
```

---

### Task 12: Update create.blade.php View

**Files:**
- Modify: `resources/views/livewire/scripts/create.blade.php`

**Step 1: Replace product `<flux:input>` with dependent `<flux:select>` + inline create modal**

Replace the `<flux:input wire:model="product" ...>` with:

```blade
<flux:select
    wire:model="productId"
    variant="listbox"
    :label="__('Produkt / Dienstleistung')"
    :placeholder="__('Produkt waehlen...')"
    :disabled="! $industryId"
    required
>
    @foreach($this->products as $product)
        <flux:select.option :value="$product->id">{{ $product->name }}</flux:select.option>
    @endforeach
    @if($industryId)
        <flux:select.option.create modal="create-product">{{ __('Neues Produkt erstellen') }}</flux:select.option.create>
    @endif
</flux:select>
```

Change `wire:model="industryId"` to `wire:model.live="industryId"` on the industry select.

Add the create-product modal at the end (before `</div>`), after the create-industry modal:

```blade
<flux:modal name="create-product" class="md:w-96">
    <form wire:submit="createProduct" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neues Produkt erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Produkt fuer die ausgewaehlte Branche erstellen.') }}</flux:text>
        </div>
        <flux:input wire:model="newProductName" :label="__('Name')" :placeholder="__('z.B. Lebensversicherung')" required />
        <flux:textarea wire:model="newProductDescription" :label="__('Beschreibung (optional)')" :placeholder="__('Kurze Beschreibung des Produkts...')" rows="3" />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 2: Commit**

```bash
git add resources/views/livewire/scripts/create.blade.php
git commit -m "feat: add dependent product dropdown and inline create modal to view"
```

---

### Task 13: Update Script Show & Index Views

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php:24` — change `$script->product` to `$script->product->name`
- Modify: `resources/views/livewire/scripts/index.blade.php:87` — change `$script->product` to `$script->product->name`

**Step 1: Update both views**

In both files, replace `$script->product` with `$script->product?->name` (use null-safe since product_id is nullable).

**Step 2: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php resources/views/livewire/scripts/index.blade.php
git commit -m "feat: update views to display product relationship name"
```

---

### Task 14: Update AI Agent Context

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php:29`

**Step 1: Update scriptContext()**

Change:
```php
"- Produkt/Dienstleistung: {$this->script->product}",
```
To:
```php
"- Produkt/Dienstleistung: {$this->script->product?->name}",
```

**Step 2: Commit**

```bash
git add app/Ai/Agents/StageAgent.php
git commit -m "feat: update AI agent context to use product relationship"
```

---

### Task 15: Write Inline Product Create Tests

**Files:**
- Create: `tests/Feature/Scripts/InlineProductCreateTest.php`

**Step 1: Generate test**

Run: `php artisan make:test Scripts/InlineProductCreateTest --pest --no-interaction`

**Step 2: Write test code**

```php
<?php

use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
});

test('user can create a product inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Mein Produkt')
        ->call('createProduct')
        ->assertHasNoErrors();

    expect(Product::where('name', 'Mein Produkt')
        ->where('industry_id', $this->industry->id)
        ->where('user_id', $this->user->id)
        ->exists())->toBeTrue();
});

test('inline create sets productId to new product', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Neues Produkt')
        ->call('createProduct')
        ->assertSet('productId', Product::where('name', 'Neues Produkt')->first()->id)
        ->assertSet('newProductName', '')
        ->assertSet('newProductDescription', '');
});

test('inline create reuses existing user product', function () {
    $existing = Product::factory()
        ->forIndustry($this->industry)
        ->forUser($this->user)
        ->create(['name' => 'Lebensversicherung']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Lebensversicherung')
        ->call('createProduct')
        ->assertSet('productId', $existing->id);

    expect(Product::where('name', 'Lebensversicherung')
        ->where('user_id', $this->user->id)
        ->where('industry_id', $this->industry->id)
        ->count())->toBe(1);
});

test('inline create saves description', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Produkt mit Beschreibung')
        ->set('newProductDescription', 'Eine Beschreibung')
        ->call('createProduct')
        ->assertHasNoErrors();

    $product = Product::where('name', 'Produkt mit Beschreibung')->first();
    expect($product->description)->toBe('Eine Beschreibung');
});

test('products computed shows global and user-owned products for selected industry', function () {
    $global = Product::factory()->forIndustry($this->industry)->create(['name' => 'Global', 'user_id' => null]);
    $own = Product::factory()->forIndustry($this->industry)->forUser($this->user)->create(['name' => 'Eigenes']);
    $other = Product::factory()->forIndustry($this->industry)->forUser(User::factory()->create())->create(['name' => 'Anderes']);

    $otherIndustry = Industry::factory()->create();
    $wrongIndustry = Product::factory()->forIndustry($otherIndustry)->create(['name' => 'Falsche Branche']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id);

    $products = $component->instance()->products;
    $names = collect($products)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigenes')
        ->not->toContain('Anderes')
        ->not->toContain('Falsche Branche');
});

test('products computed returns empty collection when no industry selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $products = $component->instance()->products;

    expect($products)->toBeEmpty();
});

test('changing industry resets productId', function () {
    $industry2 = Industry::factory()->create();
    $product = Product::factory()->forIndustry($this->industry)->create();

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $product->id)
        ->set('industryId', $industry2->id)
        ->assertSet('productId', null);
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', '')
        ->call('createProduct')
        ->assertHasErrors(['newProductName']);
});
```

**Step 3: Run tests**

Run: `php artisan test --compact --filter=InlineProductCreateTest`
Expected: All tests PASS.

**Step 4: Commit**

```bash
git add tests/Feature/Scripts/InlineProductCreateTest.php
git commit -m "test: add inline product create tests"
```

---

### Task 16: Update Existing Script Creation Tests

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Update tests to use `productId` instead of `product`**

In `beforeEach`, add a product:
```php
$this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
```

Add `use App\Models\Product;` import.

In all tests, replace `.set('product', '...')` with `.set('productId', $this->product->id)`.

In validation test, replace `'product'` with `'productId'` in `assertHasErrors`.

In the main creation test, replace the product assertion with:
```php
->and($script->product_id)->toBe($this->product->id)
```

**Step 2: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: All tests PASS.

**Step 3: Commit**

```bash
git add tests/Feature/Scripts/CreateScriptTest.php
git commit -m "test: update script creation tests for product_id"
```

---

### Task 17: Ensure Eager Loading in Show/Index Components

**Files:**
- Check/Modify: Livewire show/index components to eager-load `product` relationship alongside `industry`

**Step 1: Check where scripts are loaded and add `product` to eager loads**

Search for `->load(` or `with(` involving `'industry'` in Script-related Livewire components and add `'product'` alongside.

**Step 2: Run all tests**

Run: `php artisan test --compact`
Expected: All tests PASS.

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Final commit**

```bash
git add -A
git commit -m "feat: complete Product CRUD with dependent industry dropdown"
```
