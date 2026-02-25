# Automobil Beliefs Anpassung

## Ziel

Die Automobil-Beliefs im BeliefSeeder so anpassen, dass sie branchenübergreifend passen (nicht nur Gebrauchtwagen-lastig) und das Neuwagen-Produkt mehr Beliefs bekommt.

## Änderungen

### 1. Industry-Level Beliefs (ersetzen)

Alte Beliefs (zu produktspezifisch):
- ~~"Gebrauchtwagen haben immer versteckte Mängel"~~
- "Der Listenpreis ist nie der echte Preis — man muss immer verhandeln" *(bleibt)*
- ~~"Werkstätten finden immer etwas, das repariert werden muss"~~

Neue Industry-Level Beliefs (Scope: Industry, Layer: Experience):
1. "Der Listenpreis ist nie der echte Preis — man muss immer verhandeln"
2. "Autohändler empfehlen immer das Modell, das ihnen die meiste Marge bringt"
3. "Nach dem Kauf ist der Service plötzlich nicht mehr so freundlich"

### 2. Neuwagen Product-Level Beliefs (erweitern)

Bestehend:
- "Der Wertverlust im ersten Jahr ist enorm — bis zu 30%" *(bleibt)*

Neu hinzu (Scope: Product, Layer: Values):
- "Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert"
- "Lieferzeiten werden optimistisch versprochen und dann mehrfach verschoben"

## Betroffene Datei

- `database/seeders/BeliefSeeder.php` — Automobil-Abschnitte in `seedIndustryBeliefs()` und `seedProductBeliefs()`

## Migration

Da der Seeder `firstOrCreate` nutzt, werden neue Beliefs beim nächsten `db:seed` angelegt. Die alten Beliefs bleiben in der DB bestehen, werden aber nicht mehr neu geseeded. Optional: Migration zum Bereinigen alter Beliefs.
