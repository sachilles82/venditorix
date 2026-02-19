# Few-Shot Context Enrichment Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Enrich Stage01WarmUpAgent Few-Shot Examples with full context strings so the KI learns how to map context (Branche + Produkt + Zielgruppe + Beliefs) to output (Wirklichkeiten).

**Architecture:** Add `example_context` text field to `StageLibraryExample`, populate all 34 seeder entries with realistic scriptContext()-format contexts, update `messages()` to include context in user messages.

**Tech Stack:** Laravel 12, PHP 8.4, Pest 4, PostgreSQL

---

### Task 1: Migration + Model + Factory

**Files:**
- Create: `database/migrations/..._add_example_context_to_stage_library_examples_table.php`
- Modify: `app/Models/StageLibraryExample.php:13` (`$fillable`)
- Modify: `database/factories/StageLibraryExampleFactory.php:15` (`definition()`)

**Step 1: Create migration**

```bash
php artisan make:migration add_example_context_to_stage_library_examples_table --no-interaction
```

Edit the migration:

```php
public function up(): void
{
    Schema::table('stage_library_examples', function (Blueprint $table) {
        $table->text('example_context')->nullable()->after('category');
    });
}

public function down(): void
{
    Schema::table('stage_library_examples', function (Blueprint $table) {
        $table->dropColumn('example_context');
    });
}
```

**Step 2: Run migration**

```bash
php artisan migrate
```

**Step 3: Update Model fillable**

In `app/Models/StageLibraryExample.php:13`, add `'example_context'` to `$fillable`:

```php
protected $fillable = [
    'stage_number',
    'speech_type',
    'example_number',
    'block_a',
    'block_b',
    'block_c',
    'block_d',
    'full_text',
    'category',
    'example_context',
];
```

**Step 4: Update Factory**

In `database/factories/StageLibraryExampleFactory.php:15`, add `'example_context'` to `definition()`:

```php
public function definition(): array
{
    return [
        'stage_number' => 1,
        'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
        'example_number' => fake()->unique()->numberBetween(1, 100),
        'block_a' => fake()->randomElement(['Vermutlich', 'Moeglicherweise', 'Vielleicht']),
        'block_b' => fake()->sentence(),
        'block_c' => fake()->sentence(),
        'block_d' => fake()->randomElement(['oder?', 'nicht wahr?', "stimmt's?"]),
        'full_text' => fake()->paragraph(),
        'category' => null,
        'example_context' => implode("\n", [
            '- Branche: Testbranche',
            '- Produkt/Dienstleistung: Testprodukt',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Testzielgruppe',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Verkaufer wollen nur abschliessen',
            '',
            'Branchenspezifische Kundenbedenken (Testbranche):',
            '1. Testbedenken Branche',
            '',
            'Produktspezifische Kundenbedenken (Testprodukt):',
            '1. Testbedenken Produkt',
        ]),
    ];
}
```

**Step 5: Run existing tests to ensure nothing broke**

```bash
php artisan test --compact --filter=StageLibraryExample
```

Expected: All pass.

**Step 6: Commit**

```bash
git add -A && git commit -m "feat: add example_context field to StageLibraryExample"
```

---

### Task 2: Seeder Update with 34 Context Strings

**Files:**
- Modify: `database/seeders/StageLibraryExampleSeeder.php`

**Step 1: Add `exampleContexts()` method to seeder**

Add this new method to `StageLibraryExampleSeeder`. Each context uses the exact `scriptContext()` format so the KI recognizes the pattern in Few-Shot.

```php
/** @return array<int, string> */
private function exampleContexts(): array
{
    return [
        // 1 — Anbietersuche (Versicherung)
        1 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: Lebensversicherung',
            '- Produktbeschreibung: Kapitalbildende Lebensversicherung mit Garantiezins fuer private Altersvorsorge',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Geschaeftsfuehrer KMU',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Verkaufer wollen nur abschliessen',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungen zahlen eh nie wenn man sie braucht',
            '',
            'Produktspezifische Kundenbedenken (Lebensversicherung):',
            '1. Lebensversicherung lohnt sich nicht mehr',
        ]),
        // 2 — Anbietersuche (IT-Dienstleistung)
        2 => implode("\n", [
            '- Branche: IT-Dienstleistung',
            '- Produkt/Dienstleistung: Cloud-Hosting',
            '- Produktbeschreibung: Managed Cloud-Hosting fuer mittelstaendische Unternehmen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: IT-Leiter Mittelstand',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Zu teuer fuer das was man bekommt',
            '',
            'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
            '1. Alle Cloud-Anbieter versprechen 99.9% Verfuegbarkeit',
            '',
            'Produktspezifische Kundenbedenken (Cloud-Hosting):',
            '1. Migration ist riskant und aufwaendig',
        ]),
        // 3 — Anbietersuche (Handwerk)
        3 => implode("\n", [
            '- Branche: Handwerk',
            '- Produkt/Dienstleistung: Dachsanierung',
            '- Produktbeschreibung: Komplettsanierung von Steildaechern inkl. Daemmung und Eindeckung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Ueberfordert',
            '- Zielgruppe: Eigentuemer Einfamilienhaus',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man weiss nie ob der Preis fair ist',
            '',
            'Branchenspezifische Kundenbedenken (Handwerk):',
            '1. Handwerker sind schwer zu vergleichen',
            '',
            'Produktspezifische Kundenbedenken (Dachsanierung):',
            '1. Dachsanierung ist teuer und man sieht keinen sofortigen Nutzen',
        ]),
        // 4 — Anbietersuche (Immobilien)
        4 => implode("\n", [
            '- Branche: Immobilien',
            '- Produkt/Dienstleistung: Gewerbeimmobilie',
            '- Produktbeschreibung: Vermittlung von Gewerbeimmobilien in Ballungsraeumen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Geschaeftsfuehrer expandierendes Unternehmen',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Gute Angebote sind schwer zu finden',
            '',
            'Branchenspezifische Kundenbedenken (Immobilien):',
            '1. Makler kennen den Markt nicht wirklich',
            '',
            'Produktspezifische Kundenbedenken (Gewerbeimmobilie):',
            '1. Gewerbeimmobilien in guter Lage sind unbezahlbar',
        ]),
        // 5 — Entscheidung (Automotive)
        5 => implode("\n", [
            '- Branche: Automotive',
            '- Produkt/Dienstleistung: Firmenleasingvertrag',
            '- Produktbeschreibung: Full-Service-Leasing fuer Firmenfahrzeuge mit Wartung und Versicherung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Fuhrparkmanager Mittelstand',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Leasingvertraege haben versteckte Kosten',
            '',
            'Branchenspezifische Kundenbedenken (Automotive):',
            '1. Autohaeuser rechnen Angebote schoen',
            '',
            'Produktspezifische Kundenbedenken (Firmenleasingvertrag):',
            '1. Full-Service klingt gut aber die Details stimmen oft nicht',
        ]),
        // 6 — Erfahrung (Finanzberatung)
        6 => implode("\n", [
            '- Branche: Finanzberatung',
            '- Produkt/Dienstleistung: Altersvorsorge',
            '- Produktbeschreibung: Individuelle Altersvorsorgeberatung mit Vergleich aller Anbieter',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Genervt',
            '- Zielgruppe: Angestellter mittleres Einkommen',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Berater hoeren nicht zu und machen zu schnell Angebote',
            '',
            'Branchenspezifische Kundenbedenken (Finanzberatung):',
            '1. Finanzberater wollen nur Provision',
            '',
            'Produktspezifische Kundenbedenken (Altersvorsorge):',
            '1. Altersvorsorge ist kompliziert und undurchsichtig',
        ]),
        // 7 — Vertrauen (Gesundheit)
        7 => implode("\n", [
            '- Branche: Gesundheit',
            '- Produkt/Dienstleistung: Zahnzusatzversicherung',
            '- Produktbeschreibung: Premium-Zahnzusatzversicherung mit Sofortleistung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Selbststaendiger Freiberufler',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Versicherungen haben versteckte Klauseln',
            '',
            'Branchenspezifische Kundenbedenken (Gesundheit):',
            '1. Gesundheitsprodukte sind ueberteuert',
            '',
            'Produktspezifische Kundenbedenken (Zahnzusatzversicherung):',
            '1. Zahnzusatz lohnt sich nur wenn man schlechte Zaehne hat',
        ]),
        // 8 — Erfahrung (Telekommunikation)
        8 => implode("\n", [
            '- Branche: Telekommunikation',
            '- Produkt/Dienstleistung: Geschaeftskunden-Internetanschluss',
            '- Produktbeschreibung: Symmetrischer Glasfaseranschluss fuer Unternehmen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Genervt',
            '- Zielgruppe: Geschaeftsfuehrer Einzelhandel',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Verkaufer wollen nur ihren Kram loswerden',
            '',
            'Branchenspezifische Kundenbedenken (Telekommunikation):',
            '1. Telekommunikationsanbieter locken mit Angeboten die nie stimmen',
            '',
            'Produktspezifische Kundenbedenken (Geschaeftskunden-Internetanschluss):',
            '1. Glasfaser klingt gut aber die Realitaet ist anders',
        ]),
        // 9 — Erfahrung (Versicherung)
        9 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: KFZ-Versicherung',
            '- Produktbeschreibung: KFZ-Haftpflicht und Vollkasko mit Schadenfreiheitsrabatt',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Genervt',
            '- Zielgruppe: Privatperson Berufspendler',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 25-29',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Verkaufer sind nur nett solange man kauft',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungen sind nur am Geld interessiert',
            '',
            'Produktspezifische Kundenbedenken (KFZ-Versicherung):',
            '1. KFZ-Versicherung ist eh Pflicht, warum mehr zahlen',
        ]),
        // 10 — Vertrauen (Finanzberatung)
        10 => implode("\n", [
            '- Branche: Finanzberatung',
            '- Produkt/Dienstleistung: Vermoegensverwaltung',
            '- Produktbeschreibung: Individuelle Vermoegensverwaltung ab 100.000 Euro',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Unternehmer mit Vermoegen',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Vertrauen muss man sich verdienen',
            '',
            'Branchenspezifische Kundenbedenken (Finanzberatung):',
            '1. Finanzberater versprechen viel und halten wenig',
            '',
            'Produktspezifische Kundenbedenken (Vermoegensverwaltung):',
            '1. Vermoegensverwaltung ist intransparent',
        ]),
        // 11 — Qualitaet (Handwerk)
        11 => implode("\n", [
            '- Branche: Handwerk',
            '- Produkt/Dienstleistung: Kuecheneinbau',
            '- Produktbeschreibung: Massgeschneiderte Einbaukuechen mit Montage und Elektroinstallation',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Bauherr Neubau',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Gute Qualitaet kostet viel Geld',
            '',
            'Branchenspezifische Kundenbedenken (Handwerk):',
            '1. Handwerker halten selten ihre Termine',
            '',
            'Produktspezifische Kundenbedenken (Kuecheneinbau):',
            '1. Kuechen sehen im Katalog besser aus als in echt',
        ]),
        // 12 — Marktuebersicht (Telekommunikation)
        12 => implode("\n", [
            '- Branche: Telekommunikation',
            '- Produkt/Dienstleistung: Mobilfunktarif Business',
            '- Produktbeschreibung: Geschaeftskunden-Mobilfunktarif mit Flatrate und EU-Roaming',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Ueberfordert',
            '- Zielgruppe: Bueroleiter Mittelstand',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Der Markt ist unuebersichtlich',
            '',
            'Branchenspezifische Kundenbedenken (Telekommunikation):',
            '1. Jeder Mobilfunkanbieter behauptet das beste Netz zu haben',
            '',
            'Produktspezifische Kundenbedenken (Mobilfunktarif Business):',
            '1. Tarife aendern sich staendig',
        ]),
        // 13 — Marktuebersicht (Versicherung)
        13 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: Berufsunfaehigkeitsversicherung',
            '- Produktbeschreibung: Berufsunfaehigkeitsversicherung mit vereinfachter Gesundheitspruefung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Gleichgueltig',
            '- Zielgruppe: Berufseinsteiger Akademiker',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 25-29',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Alle Angebote sehen gleich aus',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungsbedingungen sind unverstaendlich',
            '',
            'Produktspezifische Kundenbedenken (Berufsunfaehigkeitsversicherung):',
            '1. Als junger Mensch braucht man keine BU',
        ]),
        // 14 — Partnerschaft (IT-Dienstleistung)
        14 => implode("\n", [
            '- Branche: IT-Dienstleistung',
            '- Produkt/Dienstleistung: Managed IT-Services',
            '- Produktbeschreibung: Rundum-IT-Betreuung fuer Unternehmen mit 10-100 Mitarbeitern',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Geschaeftsfuehrer Mittelstand',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. IT-Dienstleister versprechen viel und liefern wenig',
            '',
            'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
            '1. Man braucht jemanden dem man vertraut',
            '',
            'Produktspezifische Kundenbedenken (Managed IT-Services):',
            '1. Managed Services klingen teuer',
        ]),
        // 15 — Partnerschaft (Handwerk)
        15 => implode("\n", [
            '- Branche: Handwerk',
            '- Produkt/Dienstleistung: Gebaeudereinigung',
            '- Produktbeschreibung: Professionelle Gebaeudereinigung fuer Buero- und Gewerbefleachen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Unter Zeitdruck',
            '- Zielgruppe: Facility Manager Buerokomplex',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Wechsel des Dienstleisters ist aufwaendig',
            '',
            'Branchenspezifische Kundenbedenken (Handwerk):',
            '1. Reinigungsfirmen sparen an Material und Personal',
            '',
            'Produktspezifische Kundenbedenken (Gebaeudereinigung):',
            '1. Guenstige Reinigung heisst schlechte Reinigung',
        ]),
        // 16 — Partnerschaft (Immobilien)
        16 => implode("\n", [
            '- Branche: Immobilien',
            '- Produkt/Dienstleistung: Immobilienmakler-Dienstleistung',
            '- Produktbeschreibung: Full-Service Immobilienvermittlung fuer Eigentuemer und Kaeufer',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Kaeufer Eigentumswohnung',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Vertrauen ist das Wichtigste bei grossen Entscheidungen',
            '',
            'Branchenspezifische Kundenbedenken (Immobilien):',
            '1. Makler denken nur an ihre Provision',
            '',
            'Produktspezifische Kundenbedenken (Immobilienmakler-Dienstleistung):',
            '1. Maklerprovision ist zu hoch fuer das was man bekommt',
        ]),
        // 17 — Erfahrung (Automotive)
        17 => implode("\n", [
            '- Branche: Automotive',
            '- Produkt/Dienstleistung: Werkstattservice',
            '- Produktbeschreibung: Freie KFZ-Werkstatt mit Herstellergarantie-Erhalt',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Privatperson Autobesitzer',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man hat schon schlechte Erfahrungen mit Anbietern gemacht',
            '',
            'Branchenspezifische Kundenbedenken (Automotive):',
            '1. Werkstaetten rechnen unnoetige Reparaturen ab',
            '',
            'Produktspezifische Kundenbedenken (Werkstattservice):',
            '1. Freie Werkstaetten sind nicht so gut wie Vertragswerkstaetten',
        ]),
        // 18 — Erfahrung (Versicherung)
        18 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: Hausratversicherung',
            '- Produktbeschreibung: Hausratversicherung mit Elementarschadenabdeckung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Gleichgueltig',
            '- Zielgruppe: Mieterin Grossstadt',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 25-29',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Anbieter wechseln ist muehsam',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungen sind eh alle gleich',
            '',
            'Produktspezifische Kundenbedenken (Hausratversicherung):',
            '1. Hausrat lohnt sich nur bei teuren Gegenstaenden',
        ]),
        // 19 — Vertrauen (IT-Dienstleistung)
        19 => implode("\n", [
            '- Branche: IT-Dienstleistung',
            '- Produkt/Dienstleistung: Cybersecurity-Loesung',
            '- Produktbeschreibung: Ganzheitliche IT-Sicherheitsloesung fuer Unternehmen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: IT-Sicherheitsbeauftragter',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man will sicher sein dass alles stimmt',
            '',
            'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
            '1. IT-Sicherheitsanbieter uebertreiben mit Angstszenarien',
            '',
            'Produktspezifische Kundenbedenken (Cybersecurity-Loesung):',
            '1. Cybersecurity ist teuer und der Nutzen schwer messbar',
        ]),
        // 20 — Preisbedenken (Immobilien)
        20 => implode("\n", [
            '- Branche: Immobilien',
            '- Produkt/Dienstleistung: Renovierungsservice',
            '- Produktbeschreibung: Komplett-Renovierung von Wohnungen und Haeusern aus einer Hand',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Eigentuemer Altbauwohnung',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Gute Sachen kosten immer zu viel',
            '',
            'Branchenspezifische Kundenbedenken (Immobilien):',
            '1. Handwerker sind teuer und unzuverlaessig',
            '',
            'Produktspezifische Kundenbedenken (Renovierungsservice):',
            '1. Komplettrenovierung sprengt immer das Budget',
        ]),
        // 21 — Qualitaet (Gesundheit)
        21 => implode("\n", [
            '- Branche: Gesundheit',
            '- Produkt/Dienstleistung: Zahnersatz',
            '- Produktbeschreibung: Hochwertiger Zahnersatz aus deutscher Fertigung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Patient Zahnarztpraxis',
            '- Rolle: Nutzer (nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf)',
            '- Altersgruppe: 60+',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Guenstig heisst oft schlecht',
            '',
            'Branchenspezifische Kundenbedenken (Gesundheit):',
            '1. Im Gesundheitsbereich spart man am falschen Ende',
            '',
            'Produktspezifische Kundenbedenken (Zahnersatz):',
            '1. Zahnersatz aus dem Ausland ist nicht vertrauenswuerdig',
        ]),
        // 22 — Anbietersuche (Finanzberatung)
        22 => implode("\n", [
            '- Branche: Finanzberatung',
            '- Produkt/Dienstleistung: Unternehmenskredit',
            '- Produktbeschreibung: Flexible Unternehmensfinanzierung fuer Existenzgruender und KMU',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Existenzgruender',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 25-29',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Das beste Angebot ist schwer zu finden',
            '',
            'Branchenspezifische Kundenbedenken (Finanzberatung):',
            '1. Banken sind nicht transparent bei Konditionen',
            '',
            'Produktspezifische Kundenbedenken (Unternehmenskredit):',
            '1. Gruenderkredite haben versteckte Gebuehren',
        ]),
        // 23 — Vertrauen (Automotive)
        23 => implode("\n", [
            '- Branche: Automotive',
            '- Produkt/Dienstleistung: Elektrofahrzeug',
            '- Produktbeschreibung: Premium-Elektrofahrzeug mit 500km Reichweite',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Aufgeschlossen',
            '- Zielgruppe: Technologieaffiner Unternehmer',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Wer frueh handelt hat Vorteile',
            '',
            'Branchenspezifische Kundenbedenken (Automotive):',
            '1. Elektromobilitaet ist die Zukunft aber noch nicht ausgereift',
            '',
            'Produktspezifische Kundenbedenken (Elektrofahrzeug):',
            '1. Elektroautos haben noch zu wenig Reichweite',
        ]),
        // 24 — Entscheidung (Telekommunikation)
        24 => implode("\n", [
            '- Branche: Telekommunikation',
            '- Produkt/Dienstleistung: Telefonanlage Cloud',
            '- Produktbeschreibung: Cloud-basierte Telefonanlage fuer Unternehmen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Ueberfordert',
            '- Zielgruppe: Office Manager',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Gute Entscheidungen brauchen gute Informationen',
            '',
            'Branchenspezifische Kundenbedenken (Telekommunikation):',
            '1. Telekommunikation ist technisch komplex',
            '',
            'Produktspezifische Kundenbedenken (Telefonanlage Cloud):',
            '1. Cloud-Telefonie klingt modern aber ist unzuverlaessig',
        ]),
        // 25 — Entscheidung (Immobilien)
        25 => implode("\n", [
            '- Branche: Immobilien',
            '- Produkt/Dienstleistung: Eigentumswohnung',
            '- Produktbeschreibung: Neubauwohnungen in zentraler Lage mit Tiefgarage',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Erstkaeuferin Eigentumswohnung',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Grosse Entscheidungen muessen langfristig stimmen',
            '',
            'Branchenspezifische Kundenbedenken (Immobilien):',
            '1. Immobilienpreise sind zu hoch',
            '',
            'Produktspezifische Kundenbedenken (Eigentumswohnung):',
            '1. Neubau hat oft Maengel die erst spaeter auffallen',
        ]),
        // 26 — Preisbedenken (IT-Dienstleistung)
        26 => implode("\n", [
            '- Branche: IT-Dienstleistung',
            '- Produkt/Dienstleistung: Webentwicklung',
            '- Produktbeschreibung: Individuelle Webentwicklung und Softwareloesungen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Marketingleiterin Mittelstand',
            '- Rolle: Beeinflusser (beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Billig ist nicht gut, gut ist nicht billig',
            '',
            'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
            '1. IT-Projekte werden immer teurer als geplant',
            '',
            'Produktspezifische Kundenbedenken (Webentwicklung):',
            '1. Agenturen liefern nicht was sie versprechen',
        ]),
        // 27 — Marktuebersicht (Automotive)
        27 => implode("\n", [
            '- Branche: Automotive',
            '- Produkt/Dienstleistung: Neuwagen',
            '- Produktbeschreibung: Neuwagen-Vermittlung mit Rabattgarantie',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Privatperson Autokauf',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man muss viele Angebote vergleichen',
            '',
            'Branchenspezifische Kundenbedenken (Automotive):',
            '1. Autohaendler geben nie den besten Preis sofort',
            '',
            'Produktspezifische Kundenbedenken (Neuwagen):',
            '1. Neuwagenpreise sind verhandelbar',
        ]),
        // 28 — Partnerschaft (Versicherung)
        28 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: Krankenversicherung',
            '- Produktbeschreibung: Unabhaengiger Vergleich aller privaten Krankenversicherungen',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Ueberfordert',
            '- Zielgruppe: Selbststaendiger Gruender',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Ein guter Partner spart Zeit und Nerven',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungsvergleiche im Internet sind unvollstaendig',
            '',
            'Produktspezifische Kundenbedenken (Krankenversicherung):',
            '1. PKV-Tarife sind kaum vergleichbar',
        ]),
        // 29 — Erfahrung (Finanzberatung)
        29 => implode("\n", [
            '- Branche: Finanzberatung',
            '- Produkt/Dienstleistung: Depot-Optimierung',
            '- Produktbeschreibung: Analyse und Optimierung bestehender Wertpapierdepots',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Gleichgueltig',
            '- Zielgruppe: Privatanleger mit bestehendem Depot',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Veraenderung ist unbequem',
            '',
            'Branchenspezifische Kundenbedenken (Finanzberatung):',
            '1. Was lauft soll man nicht anfassen',
            '',
            'Produktspezifische Kundenbedenken (Depot-Optimierung):',
            '1. Depot umschichten kostet nur Gebuehren',
        ]),
        // 30 — Erfahrung (Versicherung)
        30 => implode("\n", [
            '- Branche: Versicherung',
            '- Produkt/Dienstleistung: Rechtsschutzversicherung',
            '- Produktbeschreibung: Umfassende Rechtsschutzversicherung fuer Privat und Beruf',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Familienvater Angestellter',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man denkt immer es passiert einem selbst nicht',
            '',
            'Branchenspezifische Kundenbedenken (Versicherung):',
            '1. Versicherungen braucht man erst wenn es zu spaet ist',
            '',
            'Produktspezifische Kundenbedenken (Rechtsschutzversicherung):',
            '1. Rechtsschutz zahlt eh nie bei den wichtigen Sachen',
        ]),
        // 31 — Erfahrung (Handwerk)
        31 => implode("\n", [
            '- Branche: Handwerk',
            '- Produkt/Dienstleistung: Badezimmerrenovierung',
            '- Produktbeschreibung: Komplettbad-Sanierung mit Design-Beratung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Eigentuemerin Bestandsimmobilie',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 40-49',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Nicht alles was gut aussieht haelt was es verspricht',
            '',
            'Branchenspezifische Kundenbedenken (Handwerk):',
            '1. Handwerker zeigen tolle Muster aber die Ausfuehrung enttaeuscht',
            '',
            'Produktspezifische Kundenbedenken (Badezimmerrenovierung):',
            '1. Komplettbad klingt einfach aber wird chaotisch',
        ]),
        // 32 — Anbietersuche (Gesundheit)
        32 => implode("\n", [
            '- Branche: Gesundheit',
            '- Produkt/Dienstleistung: Hoergeraet',
            '- Produktbeschreibung: Digitale Hoergeraete mit individueller Anpassung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Senior mit Hoerverlust',
            '- Rolle: Nutzer (nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf)',
            '- Altersgruppe: 60+',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Man prueft gruendlich bevor man kauft',
            '',
            'Branchenspezifische Kundenbedenken (Gesundheit):',
            '1. Hoergeraete-Akustiker wollen nur teure Geraete verkaufen',
            '',
            'Produktspezifische Kundenbedenken (Hoergeraet):',
            '1. Hoergeraete sind stigmatisierend und unbequem',
        ]),
        // 33 — Entscheidung (Handwerk)
        33 => implode("\n", [
            '- Branche: Handwerk',
            '- Produkt/Dienstleistung: Heizungstausch',
            '- Produktbeschreibung: Waermepumpen-Installation mit Foerderberatung',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Ueberfordert',
            '- Zielgruppe: Eigentuemer Reihenhaus',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 50-59',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Langfristige Ruhe ist wichtiger als der guenstigste Preis',
            '',
            'Branchenspezifische Kundenbedenken (Handwerk):',
            '1. Heizungsbauer sind schlecht erreichbar und teuer',
            '',
            'Produktspezifische Kundenbedenken (Heizungstausch):',
            '1. Waermepumpen funktionieren nicht in Altbauten',
        ]),
        // 34 — Partnerschaft (Finanzberatung)
        34 => implode("\n", [
            '- Branche: Finanzberatung',
            '- Produkt/Dienstleistung: Baufinanzierung',
            '- Produktbeschreibung: Unabhaengige Baufinanzierungsberatung mit Bankvergleich',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Neugierig',
            '- Zielgruppe: Erstkaeuferin Eigenheim',
            '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
            '- Altersgruppe: 30-39',
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            '1. Der richtige Partner macht den Unterschied',
            '',
            'Branchenspezifische Kundenbedenken (Finanzberatung):',
            '1. Banken bieten nie den besten Zinssatz von sich aus',
            '',
            'Produktspezifische Kundenbedenken (Baufinanzierung):',
            '1. Baufinanzierung ist die groesste Entscheidung im Leben',
        ]),
    ];
}
```

**Step 2: Add `example_context` to each entry in `stage1Examples()`**

Reference the contexts by index. Add `'example_context' => $contexts[N]` to each example array. The `run()` method and `stage1Examples()` method change as follows:

```php
public function run(): void
{
    StageLibraryExample::query()->where('stage_number', 1)->delete();

    foreach ($this->stage1Examples() as $index => $example) {
        StageLibraryExample::create([
            'stage_number' => 1,
            'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
            'example_number' => $index + 1,
            ...$example,
        ]);
    }
}

private function stage1Examples(): array
{
    $contexts = $this->exampleContexts();

    return [
        // 1
        [
            'example_context' => $contexts[1],
            'block_a' => 'Vermutlich',
            // ... rest of existing fields stays unchanged
        ],
        // 2
        [
            'example_context' => $contexts[2],
            'block_a' => 'Unter Umständen',
            // ...
        ],
        // Continue for all 34 entries, adding 'example_context' => $contexts[N]
    ];
}
```

Add `'example_context' => $contexts[N]` as the FIRST key in each example array for examples 1-34. The `N` matches the example number (1-indexed comment number).

**Step 3: Run seeder**

```bash
php artisan db:seed --class=StageLibraryExampleSeeder
```

**Step 4: Verify with tinker**

```bash
php artisan tinker --execute="echo App\Models\StageLibraryExample::first()->example_context;"
```

Expected: Should output a context string starting with `- Branche:`.

**Step 5: Run seeder test**

```bash
php artisan test --compact --filter=StageLibraryExampleSeeder
```

Expected: All pass.

**Step 6: Commit**

```bash
git add database/seeders/StageLibraryExampleSeeder.php && git commit -m "feat: add realistic context strings to all 34 stage library examples"
```

---

### Task 3: Update `messages()` to Include Context in User Messages (TDD)

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php:190-233`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Step 1: Write failing test**

Add this test to `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
test('few-shot messages include example context from library', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $firstMessage = is_array($messages) ? $messages[0] : iterator_to_array($messages)[0];

    expect($firstMessage->content)
        ->toContain('Kontext:')
        ->toContain('- Branche:');
});

test('few-shot fallback messages include inline context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);
    $firstMessage = $messageArray[0];

    expect($firstMessage->content)
        ->toContain('Kontext:')
        ->toContain('- Branche:');
});
```

**Step 2: Run tests to verify they fail**

```bash
php artisan test --compact --filter="few-shot messages include"
```

Expected: FAIL — current user messages contain "Generiere eine unbestreitbare Wirklichkeit zum Thema:", not "Kontext:".

**Step 3: Update `messages()` — library examples path**

In `app/Ai/Agents/Stage01WarmUpAgent.php:199-200`, change the user message:

```php
// Before:
new Message('user', "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),

// After:
new Message('user', $example->example_context
    ? "Kontext:\n{$example->example_context}\n\nGeneriere unbestreitbare Wirklichkeiten."
    : "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
```

**Step 4: Update `messages()` — hardcoded fallback path**

In `app/Ai/Agents/Stage01WarmUpAgent.php:210-232`, replace the three hardcoded user messages with context-enriched versions:

```php
return [
    new Message('user', "Kontext:\n".implode("\n", [
        '- Branche: Handel',
        '- Produkt/Dienstleistung: Konsumgueter',
        '- Produktbeschreibung: Hochwertige Konsumgueter fuer Endkunden',
        '- Gespraechstyp: Verkaufsleitfaden POS',
        '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
        '- Anrede: Sie (formell)',
        '- Emotionaler Zustand: Skeptisch',
        '- Zielgruppe: Privatkunde',
        '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
        '- Altersgruppe: 40-49',
        '',
        'Allgemeine Verkaufer-Vorbehalte:',
        '1. Zu viele schlechte Angebote am Markt',
        '',
        'Branchenspezifische Kundenbedenken (Handel):',
        '1. Schwer den richtigen Anbieter zu finden',
        '',
        'Produktspezifische Kundenbedenken (Konsumgueter):',
        '1. Qualitaet stimmt oft nicht mit dem Preis ueberein',
    ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
    ]])),
    new Message('user', "Kontext:\n".implode("\n", [
        '- Branche: Dienstleistung',
        '- Produkt/Dienstleistung: Beratungsleistung',
        '- Produktbeschreibung: Individuelle Beratung fuer Geschaeftskunden',
        '- Gespraechstyp: Verkaufsleitfaden POS',
        '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
        '- Anrede: Sie (formell)',
        '- Emotionaler Zustand: Genervt',
        '- Zielgruppe: Geschaeftsfuehrer KMU',
        '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
        '- Altersgruppe: 40-49',
        '',
        'Allgemeine Verkaufer-Vorbehalte:',
        '1. Anbieter hoeren nicht zu',
        '',
        'Branchenspezifische Kundenbedenken (Dienstleistung):',
        '1. Berater machen zu schnell Angebote ohne zuzuhoeren',
        '',
        'Produktspezifische Kundenbedenken (Beratungsleistung):',
        '1. Beratung ist oft oberflaelich und nicht individuell',
    ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
    ]])),
    new Message('user', "Kontext:\n".implode("\n", [
        '- Branche: Beratung',
        '- Produkt/Dienstleistung: Unternehmensberatung',
        '- Produktbeschreibung: Strategische Unternehmensberatung fuer den Mittelstand',
        '- Gespraechstyp: Verkaufsleitfaden POS',
        '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
        '- Anrede: Sie (formell)',
        '- Emotionaler Zustand: Skeptisch',
        '- Zielgruppe: Geschaeftsfuehrer Mittelstand',
        '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
        '- Altersgruppe: 50-59',
        '',
        'Allgemeine Verkaufer-Vorbehalte:',
        '1. Unsicher ob der richtige Partner',
        '',
        'Branchenspezifische Kundenbedenken (Beratung):',
        '1. Berater versprechen viel und halten wenig',
        '',
        'Produktspezifische Kundenbedenken (Unternehmensberatung):',
        '1. Beratungsergebnisse sind schwer messbar',
    ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
    new Message('assistant', json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
    ]])),
];
```

**Step 5: Run new tests to verify they pass**

```bash
php artisan test --compact --filter="few-shot messages include"
```

Expected: PASS.

**Step 6: Update existing test assertions**

In `tests/Feature/Ai/Stage01WarmUpAgentTest.php`, update the speech_type filter test (line 316-332). The fallback message no longer contains "Anbieter" as a simple word — update to check for "Kontext:":

```php
test('agent messages filter library examples by speech type', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $firstUserMessage = $messageArray[0];
    expect($firstUserMessage->role->value)->toBe('user');
    expect($firstUserMessage->content)->toContain('Kontext:');
});
```

**Step 7: Run ALL Stage01WarmUpAgent tests**

```bash
php artisan test --compact --filter=Stage01WarmUpAgent
```

Expected: All pass.

**Step 8: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php && git commit -m "feat: enrich few-shot messages with full context in Stage01WarmUpAgent"
```

---

### Task 4: Final Verification

**Step 1: Run full test suite**

```bash
php artisan test --compact
```

Expected: All pass.

**Step 2: Run Pint**

```bash
vendor/bin/pint --dirty --format agent
```

Fix any formatting issues.

**Step 3: Final commit if Pint made changes**

```bash
git add -A && git commit -m "style: apply pint formatting"
```
