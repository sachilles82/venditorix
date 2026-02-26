# Flowchart Tab Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add a "Flowchart" tab to `workflow.blade.php` with two vertical flowcharts (Script-Erstellung + Benchmark) rendered in pure HTML/CSS/Tailwind.

**Architecture:** Single Blade file edit. No backend, no JS, no tests needed — this is a static documentation view. Flowchart nodes use Tailwind-styled divs connected by CSS pseudo-element arrows. Two flowcharts side by side on desktop (lg:grid-cols-2), stacked on mobile.

**Tech Stack:** Blade, Tailwind CSS v4, flux:heading/flux:text/flux:badge components

---

### Task 1: Add Flowchart tab to navigation

**Files:**
- Modify: `resources/views/workflow.blade.php:13-24` (tab array)

**Step 1: Insert tab entry after 'overview'**

In the `x-for` template array (line 13-24), add after the overview entry:

```javascript
{id: 'flowchart', label: 'Flowchart', icon: 'arrows-right-left'},
```

The array should then start:
```javascript
{id: 'overview', label: 'Uebersicht', icon: 'eye'},
{id: 'flowchart', label: 'Flowchart', icon: 'arrows-right-left'},
{id: 'script-flow', label: 'Script-Flow', icon: 'document-text'},
```

**Step 2: Verify in browser**

Open workflow page. Confirm "Flowchart" tab appears between "Uebersicht" and "Script-Flow". Clicking it should show nothing yet (empty).

**Step 3: Commit**

```bash
git add resources/views/workflow.blade.php
git commit -m "feat: add flowchart tab entry to workflow navigation"
```

---

### Task 2: Add flowchart tab container + layout scaffold

**Files:**
- Modify: `resources/views/workflow.blade.php` — insert new tab div BEFORE the `TAB 2: SCRIPT-FLOW` comment block (line 156)

**Step 1: Add the tab container with two-column layout**

Insert before line 156 (`{{-- TAB 2: SCRIPT-FLOW --}}`):

```blade
        {{-- ============================================================ --}}
        {{-- TAB: FLOWCHART --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'flowchart'" x-cloak>
            <div class="grid gap-8 lg:grid-cols-2">

                {{-- Flowchart 1: Script-Erstellung --}}
                <div class="space-y-0">
                    <div class="mb-6 flex items-center gap-3">
                        <flux:badge color="blue" size="lg">Pfad 1</flux:badge>
                        <flux:heading size="lg">Script-Erstellung (Produktiv)</flux:heading>
                    </div>

                    {{-- Nodes inserted in Task 3 --}}
                </div>

                {{-- Flowchart 2: Benchmark --}}
                <div class="space-y-0 lg:border-l lg:border-zinc-200 lg:pl-8 lg:dark:border-zinc-700">
                    <div class="mb-6 flex items-center gap-3">
                        <flux:badge color="emerald" size="lg">Pfad 2</flux:badge>
                        <flux:heading size="lg">Benchmark (A/B-Testing)</flux:heading>
                    </div>

                    {{-- Nodes inserted in Task 4 --}}
                </div>

            </div>
        </div>
```

**Step 2: Verify in browser**

Click Flowchart tab. Should show two-column layout with headings.

**Step 3: Commit**

```bash
git add resources/views/workflow.blade.php
git commit -m "feat: add flowchart tab container with two-column layout"
```

---

### Task 3: Build Script-Erstellung flowchart (all 11 nodes)

**Files:**
- Modify: `resources/views/workflow.blade.php` — replace `{{-- Nodes inserted in Task 3 --}}` placeholder

**Design system for flowchart nodes:**

Each node type uses a consistent pattern. The vertical connector between nodes is a centered vertical line via a wrapper div.

**Node patterns to use:**

1. **Start node** (pill, colored background):
```blade
<div class="flex justify-center">
    <div class="rounded-full bg-blue-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md">
        Title
    </div>
</div>
```

2. **Arrow connector** (vertical line with optional label):
```blade
<div class="flex justify-center">
    <div class="h-8 w-px bg-zinc-300 dark:bg-zinc-600"></div>
</div>
```

3. **Arrow with downward triangle**:
```blade
<div class="flex flex-col items-center">
    <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
    <div class="size-0 border-x-[6px] border-t-[8px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
</div>
```

4. **Process node** (rectangle with title + description):
```blade
<div class="flex justify-center">
    <div class="w-full max-w-md rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-1 flex items-center gap-2">
            <span class="flex size-6 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">N</span>
            <span class="text-sm font-semibold text-zinc-900 dark:text-white">Title</span>
        </div>
        <p class="text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Description</p>
    </div>
</div>
```

5. **Large process node** (with sub-steps, colored border):
```blade
<div class="flex justify-center">
    <div class="w-full max-w-md rounded-xl border-2 border-amber-300 bg-amber-50/50 p-4 shadow-sm dark:border-amber-700 dark:bg-amber-950/20">
        <div class="mb-2 flex items-center gap-2">
            <span class="flex size-6 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">N</span>
            <span class="text-sm font-semibold text-zinc-900 dark:text-white">Title</span>
        </div>
        <p class="mb-2 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">Description</p>
        <ul class="space-y-1.5 text-xs text-zinc-500 dark:text-zinc-400">
            <li class="flex gap-2"><span class="mt-1 size-1 shrink-0 rounded-full bg-amber-400"></span>Sub-step</li>
        </ul>
    </div>
</div>
```

6. **Decision diamond** (rotated square):
```blade
<div class="flex flex-col items-center">
    <div class="relative flex size-24 items-center justify-center">
        <div class="absolute size-16 rotate-45 rounded-md border-2 border-yellow-400 bg-yellow-100 shadow-sm dark:border-yellow-600 dark:bg-yellow-900/30"></div>
        <span class="relative z-10 text-center text-xs font-semibold text-yellow-800 dark:text-yellow-200">Bestanden?</span>
    </div>
    <div class="mt-1 flex gap-8 text-xs font-medium">
        <span class="text-emerald-600 dark:text-emerald-400">Ja ↓</span>
        <span class="text-red-500 dark:text-red-400">Nein →</span>
    </div>
</div>
```

7. **End node** (pill, green):
```blade
<div class="flex justify-center">
    <div class="rounded-full bg-emerald-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md">
        Title
    </div>
</div>
```

8. **Correction loop indicator** (side branch from decision, dashed line back up):
```blade
<div class="relative flex justify-center">
    {{-- Dashed side-branch with label --}}
    <div class="absolute -right-2 top-1/2 flex items-center gap-2 lg:-right-4">
        <div class="w-8 border-t-2 border-dashed border-orange-400 lg:w-12"></div>
        <div class="rounded-lg border border-orange-300 bg-orange-50 px-3 py-2 text-xs dark:border-orange-700 dark:bg-orange-950/30">
            <span class="font-semibold text-orange-600 dark:text-orange-400">Korrekturschleife</span>
            <p class="mt-0.5 text-orange-500/80 dark:text-orange-400/60">Max. 2 Versuche, dann bestes Ergebnis</p>
        </div>
    </div>
    {{-- Normal downward arrow continues --}}
</div>
```

**Step 1: Write all 11 nodes for Script-Erstellung flowchart**

Replace `{{-- Nodes inserted in Task 3 --}}` with the complete sequence of nodes using the patterns above. The exact node content comes from the design doc (flowchart 1, steps 1-11).

Node sequence with connectors:
1. Start node (blue) — "User gibt Daten ein" + description
2. Arrow
3. Process node #2 — "Script & Stage werden erstellt"
4. Arrow
5. Process node #3 — "Job in Warteschlange"
6. Arrow
7. Large process node #4 (amber) — "Orchestrator bereitet Kontext vor" + 4 sub-steps
8. Arrow
9. Large process node #5 (purple) — "KI-Agent generiert Wirklichkeiten" + 4 sub-steps (A/B/C/D)
10. Arrow
11. Process node #6 (green border) — "Qualitaetspruefer bewertet"
12. Arrow
13. Process node #7 (red border) — "Hard-Cap Pruefung"
14. Arrow
15. Decision diamond #8 — "Bestanden?" with Ja/Nein
16. Correction loop indicator (dashed side-branch to orange box with "Korrekturschleife" + "zurueck zu Schritt 5" + "Max 2 Versuche")
17. Arrow (Ja path continues down)
18. Process node #10 — "Ergebnis wird gespeichert"
19. Arrow
20. End node (green) — "Script ist fertig"

**Step 2: Verify in browser**

Open Flowchart tab. Left column should show complete vertical flowchart with all 11 steps, arrows, decision diamond, and correction loop indicator.

**Step 3: Commit**

```bash
git add resources/views/workflow.blade.php
git commit -m "feat: add Script-Erstellung flowchart with 11 nodes"
```

---

### Task 4: Build Benchmark flowchart (all 8 nodes)

**Files:**
- Modify: `resources/views/workflow.blade.php` — replace `{{-- Nodes inserted in Task 4 --}}` placeholder

**Step 1: Write all 8 nodes for Benchmark flowchart**

Replace `{{-- Nodes inserted in Task 4 --}}` with the complete sequence. Uses same node patterns as Task 3 but with emerald/green color theme instead of blue.

Node sequence:
1. Start node (emerald) — "User erstellt Benchmark"
2. Arrow
3. Process node #2 — "Pro Modell: Auftrag gestartet" (with parallel icon/note)
4. Arrow
5. Process node #3 — "Temporaeres Script aus Szenario"
6. Arrow
7. Large process node #4 (purple) — "KI-Agent generiert" + single-attempt note
8. Arrow
9. Process node #5 (green border) — "Schnell-Bewertung"
10. Arrow
11. Decision diamond #6 — "Alle Modelle fertig?" with Ja/Nein (Nein loops to wait)
12. Arrow (Ja path)
13. Large process node #7 (amber) — "Experten-Bewertung (Batch)" + description
14. Arrow
15. End node (green) — "Ergebnisse mit Vergleich"

**Step 2: Verify in browser**

Open Flowchart tab. Right column should show complete Benchmark flowchart. Both flowcharts should be side by side on desktop with divider line.

**Step 3: Commit**

```bash
git add resources/views/workflow.blade.php
git commit -m "feat: add Benchmark flowchart with 8 nodes"
```

---

### Task 5: Final polish and visual QA

**Files:**
- Modify: `resources/views/workflow.blade.php` (minor tweaks if needed)

**Step 1: Check dark mode**

Toggle dark mode. All flowchart nodes, arrows, diamonds, and text should be properly themed.

**Step 2: Check mobile responsiveness**

Resize browser to mobile width. Flowcharts should stack vertically (single column). Divider line should disappear.

**Step 3: Check that correction loop indicator doesn't overflow on smaller screens**

May need to adjust positioning or make the side-branch responsive.

**Step 4: Run Pint**

```bash
vendor/bin/pint --dirty --format agent
```

No PHP was changed so Pint should be a no-op, but run to be safe.

**Step 5: Final commit**

```bash
git add resources/views/workflow.blade.php
git commit -m "feat: flowchart tab polish and dark mode fixes"
```
