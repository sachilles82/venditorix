# Theme Settings — Design

**Datum:** 2026-02-17
**Status:** Genehmigt
**Ansatz:** A (Inline CSS-Variablen + DB + localStorage)

---

## 1. Ziel

User kann in den Settings eine Accent-Farbe und eine Base-Grau-Farbe auswaehlen. Das Theme wird serverseitig am User persistiert (geraeteuebergreifend) und zusaetzlich im localStorage gecached (schnelles Laden ohne FOUC). Live-Vorschau beim Klicken auf eine Farbe.

---

## 2. Datenmodell

Zwei neue nullable Spalten auf `users`:

| Feld | Typ | Default | Beschreibung |
|------|-----|---------|-------------|
| `theme_accent` | string, nullable | `null` | Accent-Farbe-Key (z.B. `'blue'`, `'rose'`) |
| `theme_base` | string, nullable | `null` | Base-Grau-Key (z.B. `'zinc'`, `'slate'`) |

`null` = Default-Theme (aktuelles Neutral/Zinc aus `app.css`).

---

## 3. Verfuegbare Farben

### Accent-Farben (17)

`red`, `orange`, `amber`, `yellow`, `lime`, `green`, `emerald`, `teal`, `cyan`, `sky`, `blue`, `indigo`, `violet`, `purple`, `fuchsia`, `pink`, `rose`

### Base-Grau-Farben (5)

`slate`, `gray`, `zinc`, `neutral`, `stone`

Alle Farbwerte werden in `config/themes.php` definiert, mit den drei CSS-Variablen pro Accent-Farbe (light + dark) und den 11 Zinc-Overrides pro Base-Farbe.

---

## 4. Settings-UI

### Neuer Tab "Theme" im Settings-Navlist

Zwischen "Appearance" und den anderen Tabs.

### Layout

```
+-- Accent-Farbe -----------------------------------+
|                                                    |
|  [circle] [circle] [circle] ...  (Farbkreise)     |
|                                                    |
|  Ausgewaehlt: Blue                                 |
+----------------------------------------------------+

+-- Base-Farbe -------------------------------------+
|                                                    |
|  [circle] [circle] [circle] [circle] [circle]      |
|                                                    |
|  Ausgewaehlt: Zinc                                 |
+----------------------------------------------------+

        [ Speichern ]    [ Zuruecksetzen ]
```

- Farbkreise zeigen die tatsaechliche Farbe, Ring/Border beim ausgewaehlten
- Live-Vorschau: CSS-Variablen aendern sich sofort im DOM beim Klicken (Alpine.js)
- "Speichern" persistiert in DB + localStorage
- "Zuruecksetzen" setzt auf Default (null)

---

## 5. Technische Implementierung

### CSS-Variablen-Anwendung

1. **Blade-Layout `<head>`**: Style-Tag mit den CSS-Variablen des Users (fuer eingeloggte User mit Theme)
2. **localStorage-Cache**: JS-Snippet im `<head>` liest Theme aus localStorage, wendet es sofort an (vor Rendering, kein FOUC)
3. **Login-Sync**: Nach Login werden DB-Werte in localStorage uebernommen

### Live-Vorschau in Settings

Alpine.js setzt `document.documentElement.style.setProperty()` beim Klicken. Kein Server-Call fuer Vorschau.

### Speichern

Livewire-Action `saveTheme()` -> Update auf User-Model -> Browser-Event dispatched -> localStorage aktualisiert.

### CSS-Variablen (Accent)

Pro Accent-Farbe werden definiert:
- `--color-accent` (Light + Dark)
- `--color-accent-content` (Light + Dark)
- `--color-accent-foreground` (Light + Dark)

### CSS-Variablen (Base)

Pro Base-Farbe werden die 11 Zinc-Stufen ueberschrieben:
- `--color-zinc-50` bis `--color-zinc-950`

---

## 6. Dateien

| Aktion | Datei | Beschreibung |
|--------|-------|-------------|
| Neu | `config/themes.php` | Farbdefinitionen (Accent + Base) |
| Neu | Migration | `theme_accent` + `theme_base` auf users |
| Neu | `app/Livewire/Settings/Theme.php` | Livewire-Komponente |
| Neu | `resources/views/livewire/settings/theme.blade.php` | Blade-View |
| Edit | `routes/settings.php` | Route `settings/theme` |
| Edit | `resources/views/components/settings/layout.blade.php` | Navlist-Eintrag |
| Edit | Layout-Template | Theme-Style-Injection im `<head>` |
| Edit | `app/Models/User.php` | fillable erweitern |
| Neu | `tests/Feature/Settings/ThemeTest.php` | Feature-Test |

---

## 7. Bewusst ausgeklammert

- Custom-Farben (Hex-Input)
- Theme-Presets als Kombination (z.B. "Ocean" = Blue + Slate)
- Theme-Export/Import
- Globaler Admin-Default-Theme
