<x-layouts::app :title="__('Workflow-Analyse')">
    <div x-data="{ tab: 'overview' }" class="space-y-6">

        {{-- Header --}}
        <div>
            <flux:heading size="xl">Workflow-Analyse: Stage01WarmUpAgent</flux:heading>
            <flux:text class="mt-1">Vollstaendige Ist-Analyse aller Prozesse, Agents, Models und Datenfluesse.</flux:text>
        </div>

        {{-- Tab Navigation --}}
        <div class="sticky top-0 z-30 -mx-2 bg-white/80 px-2 py-2 backdrop-blur dark:bg-zinc-800/80">
            <nav class="flex gap-1 overflow-x-auto rounded-lg border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-700 dark:bg-zinc-900">
                <template x-for="t in [
                    {id: 'overview', label: 'Uebersicht', icon: 'eye'},
                    {id: 'flowchart', label: 'Flowchart', icon: 'arrows-right-left'},
                    {id: 'script-flow', label: 'Script-Flow', icon: 'document-text'},
                    {id: 'benchmark-flow', label: 'Benchmark-Flow', icon: 'beaker'},
                    {id: 'agents', label: 'Agents', icon: 'cpu-chip'},
                    {id: 'datamodel', label: 'Datenmodell', icon: 'circle-stack'},
                    {id: 'enums', label: 'Enums', icon: 'tag'},
                    {id: 'formula', label: 'A+B+C+D Formel', icon: 'puzzle-piece'},
                    {id: 'quality', label: 'Qualitaetspipeline', icon: 'shield-check'},
                    {id: 'trace', label: 'Code-Trace (19 Steps)', icon: 'code-bracket'},
                    {id: 'flowcharts', label: 'Flowcharts', icon: 'arrows-right-left'},
                    {id: 'prompt', label: 'Update-Prompt', icon: 'clipboard-document'},
                ]" :key="t.id">
                    <button
                        @click="tab = t.id"
                        :class="tab === t.id
                            ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white'
                            : 'text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        class="flex shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition"
                        x-text="t.label"
                    ></button>
                </template>
            </nav>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 1: UEBERSICHT --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'overview'" x-cloak>
            <div class="space-y-8">

                {{-- Zwei Einstiegspunkte --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Zwei Einstiegspunkte - Ein Agent</flux:heading>
                    <flux:text class="mb-6">
                        Der <code class="rounded bg-purple-100 px-1.5 py-0.5 text-sm font-mono text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">Stage01WarmUpAgent</code>
                        wird ueber zwei komplett unterschiedliche Pfade aufgerufen:
                    </flux:text>

                    <div class="grid gap-6 lg:grid-cols-2">
                        {{-- Pfad 1: Script --}}
                        <div class="rounded-lg border-2 border-blue-200 bg-blue-50/50 p-5 dark:border-blue-800 dark:bg-blue-950/20">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">1</span>
                                <flux:heading size="base">Script-Erstellung (Produktiv)</flux:heading>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <flux:badge color="blue" size="sm">User</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="sky" size="sm">Scripts/Create</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="amber" size="sm">GenerateScriptStage</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="green" size="sm">ScriptOrchestrator</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="purple" size="sm">Stage01WarmUpAgent</flux:badge>
                            </div>
                            <flux:text size="sm" class="mt-3">Ausfuehrung via <strong>Queue Dispatch</strong> (asynchron). Erzeugt ScriptStage + StageBlock Records.</flux:text>
                        </div>

                        {{-- Pfad 2: Benchmark --}}
                        <div class="rounded-lg border-2 border-emerald-200 bg-emerald-50/50 p-5 dark:border-emerald-800 dark:bg-emerald-950/20">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">2</span>
                                <flux:heading size="base">Benchmark (A/B-Testing)</flux:heading>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <flux:badge color="blue" size="sm">User</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="sky" size="sm">Benchmarks/Create</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="sky" size="sm">Benchmarks/Show</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="amber" size="sm">RunBenchmarkModel</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="green" size="sm">ScriptOrchestrator</flux:badge>
                                <span class="text-zinc-400">&rarr;</span>
                                <flux:badge color="purple" size="sm">Stage01WarmUpAgent</flux:badge>
                            </div>
                            <flux:text size="sm" class="mt-3">Ausfuehrung via <strong>Queue Dispatch</strong> (async, parallel). Erzeugt BenchmarkResult Records.</flux:text>
                        </div>
                    </div>
                </div>

                {{-- Beteiligte Komponenten --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Beteiligte Komponenten</flux:heading>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @php
                            $groups = [
                                ['Agents (7)', 'purple', ['StageAgent (Abstract)', 'Stage01WarmUpAgent', 'QualityEvaluatorAgent', 'ReframeLogicAgent', 'ScriptOrchestratorAgent', 'EmpathyFusionAgent', 'EmpathyMapAnalysisAgent']],
                                ['Jobs (3)', 'amber', ['GenerateScriptStage', 'RunBenchmarkModel', 'EvaluateBenchmarkRun']],
                                ['Services (4)', 'green', ['AiProviderService', 'BenchmarkQualityChecker', 'EmpathyKernelBuilder', 'EmpathyMapSummaryGenerator']],
                                ['Models (17)', 'sky', ['Script', 'ScriptStage', 'StageBlock', 'Belief', 'TargetAudience', 'Industry', 'Product', 'User', 'EmpathyMap', 'BenchmarkScenario', 'BenchmarkRun', 'BenchmarkResult', 'BenchmarkEvaluation', 'AiProviderSetting', 'AiModelPrice', 'GenerationLog', 'StageLibraryExample']],
                                ['Enums (17)', 'orange', ['PsychologicalLayer', 'SalesTone', 'Formality', 'CustomerMood', 'CustomerNeed', 'SpeechType', 'ExampleSize', 'AgeGroup', 'BeliefScope', 'BuyingStage', 'EvidenceLevel', 'TargetAudienceRole', 'ScriptStatus', 'StageStatus', 'BenchmarkRunStatus', 'BenchmarkResultStatus', 'GenerationType']],
                                ['Livewire (22)', 'cyan', ['Scripts/Create', 'Scripts/Show', 'Scripts/Index', 'Scripts/Edit', 'Benchmarks/Create', 'Benchmarks/Show', 'Benchmarks/Index', 'Benchmarks/Charts', 'Benchmarks/ScenarioForm', 'EmpathyMaps/Create', 'EmpathyMaps/Show', 'EmpathyMaps/Edit', 'EmpathyMaps/Index', 'Settings/Profile', 'Settings/Password', 'Settings/Appearance', 'Settings/Theme', 'Settings/AiProviders', 'Settings/TwoFactor', 'Settings/TwoFactor/RecoveryCodes', 'Settings/DeleteUserForm', 'Actions/Logout']],
                            ];
                        @endphp
                        @foreach ($groups as [$title, $color, $items])
                            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <flux:heading size="sm">
                                    <flux:badge color="{{ $color }}" size="sm" class="mr-1">{{ count($items) }}</flux:badge>
                                    {{ $title }}
                                </flux:heading>
                                <ul class="mt-2 space-y-1 text-sm text-zinc-600 dark:text-zinc-400">
                                    @foreach ($items as $item)
                                        <li class="flex items-center gap-1.5">
                                            <span class="size-1 shrink-0 rounded-full bg-{{ $color }}-400"></span>
                                            <code class="text-xs">{{ $item }}</code>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Architektur-Prinzipien --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Architektur-Prinzipien</flux:heading>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @php
                            $principles = [
                                ['Stage Pattern', 'Abstrakte StageAgent-Basis + konkrete Implementierungen. Erweiterbar auf Stage 2, 3 usw.'],
                                ['Factory Pattern', 'ScriptOrchestratorAgent::resolveAgent() routet nach Stage-Nummer zum richtigen Agent.'],
                                ['Structured Output', 'Alle Agents nutzen JsonSchema fuer deterministische, parsbare JSON-Antworten.'],
                                ['Temperature Tuning', 'Kreativ (0.65) fuer Generierung, Deterministisch (0.3) fuer Evaluation und Logik, Analytisch (0.0) fuer Empathy Fusion.'],
                                ['Prompt Engineering', 'Umfangreiche Instruktionen + Few-Shot-Beispiele aus StageLibraryExample fuer Konsistenz.'],
                                ['Vendor Override', 'GeminiSchemaMap Override behebt Prism-Bug fuer Gemini API transparent.'],
                                ['Self-Correction', 'Correction-Loop: QualityEvaluatorAgent score < 4.0 oder Hard-Cap triggert Neugenerierung mit Feedback + Empathy-Repair-Hints (max 2 Runden).'],
                                ['Response Transformation', 'AI-Schema (wirklichkeiten a/b/c/d) wird via transformResponse() in einheitliches blocks-Format umgewandelt.'],
                            ];
                        @endphp
                        @foreach ($principles as [$name, $desc])
                            <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                <flux:heading size="sm">{{ $name }}</flux:heading>
                                <flux:text size="sm" class="mt-1">{{ $desc }}</flux:text>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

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

                    {{-- Node 1: Start --}}
                    <div x-data="{ open: false }" class="flex flex-col items-center">
                        <div @click="open = !open" class="cursor-pointer rounded-full bg-blue-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md transition-all hover:shadow-lg">
                            User gibt Daten ein
                        </div>
                        <div x-show="open" x-cloak class="mt-2 w-full max-w-md rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                            <div class="space-y-2">
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Nutzer oeffnet die Seite "Neues Script erstellen" (Livewire-Komponente Scripts/Create)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Folgende Felder werden ausgefuellt: Name, Sprechart (Telefon/POS), Branche, Produkt, Zielgruppe, Anrede (Sie/Du), Kundenstimmung, Verkaufston, Fuchs-Intensitaet (1-5), Anzahl Wirklichkeiten (2-4)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Nutzer gibt 3 Glaubenssaetze ein &ndash; typische Kundenbedenken als Freitext oder aus vordefinierten Vorlagen</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Optional: KI-Anbieter und Modell koennen manuell gewaehlt werden (Standard kommt aus den Einstellungen)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Klick auf "Generieren" ruft die Methode generate() auf und validiert alle Eingaben</span>
                                </div>
                                <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                    <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    <span>app/Livewire/Scripts/Create.php</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 2: Script & Stage werden erstellt --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">2</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Script &amp; Stage werden erstellt</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Das System legt ein neues Script an und erstellt eine Stage (Stufe 1: Aufwaermphase). Status: Wartend.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein neuer Script-Datensatz wird in der Datenbank erstellt mit allen Formular-Daten (Branche, Produkt, Zielgruppe, Stimmung, Ton etc.)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die 3 ausgewaehlten Glaubenssaetze werden ueber eine Verknuepfungstabelle (script_belief) mit dem Script verbunden</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Eine ScriptStage wird angelegt: stage_number=1, name="Aufwaermphase und Vertrauensaufbau", status=Generating</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die gewuenschte Anzahl Wirklichkeiten wird als example_count an der Stage gespeichert</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Models/Script.php, app/Models/ScriptStage.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 3: Job wird in die Warteschlange gestellt --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">3</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Job wird in die Warteschlange gestellt</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Die Generierung wird als Hintergrund-Auftrag gestartet. Der Nutzer muss nicht warten &ndash; die Seite aktualisiert sich automatisch.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">GenerateScriptStage::dispatch($stage) stellt den Auftrag in Laravels Warteschlangen-System</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein Queue-Worker nimmt den Auftrag auf und fuehrt die handle()-Methode aus</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Das System baut eine Provider-Kette auf: Primaer-Anbieter + Ersatz-Anbieter fuer den Fehlerfall (Failover)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Falls der Primaer-Anbieter versagt, wird automatisch der naechste Anbieter in der Kette versucht</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Jobs/GenerateScriptStage.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 4: Orchestrator bereitet Kontext vor (Amber) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border-2 border-amber-300 bg-amber-50/50 p-4 shadow-sm transition-all hover:shadow-md dark:border-amber-700 dark:bg-amber-950/20">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">4</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Orchestrator bereitet Kontext vor</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="mb-3 pl-8 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">Der Orchestrator (Dirigent) bereitet alles vor, was der KI-Agent braucht:</p>
                            <ul class="space-y-1.5 pl-8 text-xs text-zinc-500 dark:text-zinc-400">
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Glaubenssaetze werden umgedeutet (Reframe): Aus jedem negativen Bedenken wird eine positive Perspektive abgeleitet</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Falls vorhanden: Empathie-Karte wird geladen (Aengste, Sehnsuechte, Zweifel des Kunden)</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Glaubenssaetze werden nach emotionaler Resonanz sortiert</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Pro psychologischer Ebene (Umgebung, Erfahrung, Werte) wird genau ein Glaubenssatz ausgewaehlt</span></li>
                            </ul>
                            <div x-show="open" x-cloak class="mt-3 border-t border-amber-200 pt-3 dark:border-amber-800">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">ScriptOrchestratorAgent::generate() wird aufgerufen mit dem Script, der Stage-Nummer (1) und der Beispiel-Anzahl (3)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Reframe-Logik: Fuer jeden Glaubenssatz ohne positive Umdeutung wird ein ReframeLogicAgent aufgerufen. Beispiel: "Kunden haben Angst vor hohen Kosten" wird zu "Kunden wuenschen sich Investitionssicherheit". Das Ergebnis wird dauerhaft gespeichert</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Empathie-Kernel: Falls das Script eine Empathie-Karte hat, wird der EmpathyKernelBuilder aufgerufen. Er extrahiert Aengste, Sehnsuechte, Zweifel, Spiegel-Woerter, Szenen-Anker und Entscheidungskriterien</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Belief-Ranking: Der BeliefResonanceScorer bewertet jeden Glaubenssatz gegen den Empathie-Kernel. Hoehere emotionale Resonanz = hoehere Prioritaet</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Belief-Auswahl: Pro psychologischer Ebene wird genau 1 Glaubenssatz ausgewaehlt &ndash; Prioritaet: Produkt &gt; Branche &gt; Allgemein</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Ai/Agents/ScriptOrchestratorAgent.php, app/Ai/Agents/ReframeLogicAgent.php, app/Ai/Support/EmpathyKernelBuilder.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 5: KI-Agent generiert Wirklichkeiten (Purple) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border-2 border-purple-300 bg-purple-50/50 p-4 shadow-sm transition-all hover:shadow-md dark:border-purple-700 dark:bg-purple-950/20">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-purple-500 text-xs font-bold text-white">5</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">KI-Agent generiert Wirklichkeiten</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="mb-3 pl-8 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">Der Stage01-Agent erhaelt seine Anweisungen und generiert 3 unbestreitbare Wirklichkeiten. Jede besteht aus 4 Teilen:</p>
                            <ul class="space-y-1.5 pl-8 text-xs text-zinc-500 dark:text-zinc-400">
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>A (Startsequenz): Weicher Einstieg &ndash; z.B. 'Vermutlich kennen Sie das...'</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>B (Wahrnehmungsbruecke): Konkrete, filmbare Szene aus dem Kundenalltag</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>C (Volksglaubenssatz): Universelle Wahrheit als positive Umdeutung</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>D (Bestaetigungstag): Abschluss-Frage &ndash; z.B. '...oder?', '...nicht wahr?'</span></li>
                            </ul>
                            <div x-show="open" x-cloak class="mt-3 border-t border-purple-200 pt-3 dark:border-purple-800">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Orchestrator erstellt einen Stage01WarmUpAgent mit Script, Beispiel-Anzahl und optionalem Empathie-Kernel</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Agent baut umfangreiche Prompt-Anweisungen (25+ Abschnitte): Psychologische Grundlage, Rolle als "Venditorix Strategie-Fuchs", Fuchs-Filter (8 Regeln), Intensitaets-Steuerung, Anti-Akademik-Filter, Kamera-Regel, Abstraktions-Lift, Logik-Bruecke</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Beispiele werden aus der StageLibraryExample-Tabelle geladen, priorisiert nach psychologischer Ebene</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein JSON-Schema definiert die exakte Antwort-Struktur: reasoning + wirklichkeiten mit je a, b, c, d, belief_reference, psychological_layer</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Prompt wird an das KI-Modell gesendet (Temperature: 0.65, Timeout: 120s)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">6</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die KI antwortet mit strukturiertem JSON: Denkprozess + 3 Wirklichkeiten (je A+B+C+D)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">7</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">transformResponse() wandelt jede Wirklichkeit in 4 Bloecke um: Wirklichkeit 1 = Bloecke 0-3, Wirklichkeit 2 = Bloecke 4-7, Wirklichkeit 3 = Bloecke 8-11</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Ai/Agents/Stage01WarmUpAgent.php, app/Ai/Agents/StageAgent.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 6: Qualitaetspruefer bewertet (green border) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-emerald-300 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-emerald-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">6</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Qualitaetspruefer bewertet</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Ein zweiter KI-Agent prueft die generierten Texte auf 9 Kriterien: Gedankenlesen-Effekt, Natuerlichkeit, Zielgruppen-Passung, Dramaturgie, Formel-Treue u.v.m. Ergebnis: Score von 1&ndash;5.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein QualityEvaluatorAgent wird erstellt mit Stage-Nummer, Szenario-Kontext, Glaubenssaetzen und den generierten Texten (Temperature: 0.2 fuer strenge Bewertung)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Agent bewertet jeden Text auf 9 Kriterien (je 1-5 Punkte): Gedankenlesen-Effekt, Belief-Stimmigkeit, Natuerlichkeit, Zielgruppen-Passung, Dramaturgie, Formeltreue, Kybernetische Reihenfolge, Reframe-Qualitaet, Ebenen-Kalibrierung</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Optional 10. Kriterium (falls Empathie-Kernel vorhanden): Empathy-Alignment &ndash; Sind Mirror-Tokens im B-Teil? Sehnsuechte im C-Teil verankert?</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Gesamtscore-Berechnung: Ohne Kernel = Durchschnitt aller 9 Kriterien. Mit Kernel = gewichteter Durchschnitt (Gedankenlesen, Dramaturgie und Empathy zaehlen 1.5-fach)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Zusaetzlich wird das Reframe-Level klassifiziert: stagnant (Problem wiederholt), neutral (Problem vermieden) oder superior (echte Abstraktion)</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Ai/Agents/QualityEvaluatorAgent.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 7: Hard-Cap Pruefung (red border) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-red-300 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-red-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">7</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Hard-Cap Pruefung</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Automatische Disqualifikation bei groben Fehlern: Berater-Sprache, falsche Reihenfolge der Bloecke, fehlende Szene im B-Teil oder negative Worte im C-Teil.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">BenchmarkQualityChecker::enforceHardCaps() wird aufgerufen &ndash; rein regelbasiert, keine KI</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Dornen-Cross-Match (K.O. #1): Prueft ob C-Teile negative Woerter aus den Glaubenssaetzen enthalten. Verstoss &rarr; Score auf max. 1.5 gedeckelt</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Berater-Sprech-Detektion (K.O. #2): Sucht verbotene Woerter wie "optimieren", "implementieren", "Expertise", "Mehrwert". Verstoss &rarr; Score auf max. 2.0 gedeckelt</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ebenen-Bruch (K.O. #3): Prueft ob Bloecke Woerter verwenden die auf ihrer psychologischen Ebene verboten sind. Verstoss &rarr; Score auf max. 1.5 gedeckelt</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Bei jeder Verletzung: hardCapApplied=true, Gesamtscore wird gedeckelt, Zertifizierung wird verweigert</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Services/BenchmarkQualityChecker.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 8: Decision Diamond --}}
                    <div class="flex flex-col items-center py-2">
                        <div class="relative flex size-28 items-center justify-center">
                            <div class="absolute inset-2 rotate-45 rounded-lg border-2 border-yellow-400 bg-yellow-50 shadow-sm dark:border-yellow-600 dark:bg-yellow-900/30"></div>
                            <span class="relative z-10 text-center text-xs font-bold leading-tight text-yellow-800 dark:text-yellow-200">Bestanden?<br>Score &ge; 4.0?</span>
                        </div>
                    </div>

                    {{-- Ja/Nein indicator --}}
                    <div class="flex items-center justify-center gap-6 text-xs font-semibold">
                        <span class="rounded bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Ja &darr;</span>
                        <span class="rounded bg-red-100 px-2 py-0.5 text-red-600 dark:bg-red-900/30 dark:text-red-400">Nein &rarr;</span>
                    </div>

                    {{-- Correction loop side-box --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div class="relative w-full max-w-md">
                            <div @click="open = !open" class="ml-auto w-3/4 cursor-pointer rounded-lg border-2 border-dashed border-orange-300 bg-orange-50/80 p-3 transition-all hover:shadow-md dark:border-orange-700 dark:bg-orange-950/30">
                                <div class="mb-1 flex items-center gap-2">
                                    <span class="flex-1 text-xs font-bold text-orange-600 dark:text-orange-400">&#x21bb; Korrekturschleife</span>
                                    <span class="rounded bg-orange-200 px-1.5 py-0.5 text-[10px] font-medium text-orange-700 dark:bg-orange-800 dark:text-orange-300">max. 2x</span>
                                    <svg :class="open && 'rotate-180'" class="size-3.5 shrink-0 text-orange-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                </div>
                                <p class="text-[11px] leading-relaxed text-orange-500 dark:text-orange-400/70">Detaillierte Korrektur-Anweisung wird erstellt: Was war schlecht? Welche Hard-Caps verletzt? Empathie-Reparatur-Hinweise falls noetig. Dann zurueck zur Generierung.</p>
                                <div x-show="open" x-cloak class="mt-3 border-t border-orange-200 pt-3 dark:border-orange-800">
                                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                    <div class="space-y-2">
                                        <div class="flex gap-2.5 text-xs">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                            <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Alle bisherigen Bloecke werden geloescht (stage.blocks()-&gt;delete())</span>
                                        </div>
                                        <div class="flex gap-2.5 text-xs">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                            <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Korrektur-Feedback wird zusammengebaut: "Dein letzter Entwurf wurde abgelehnt" + Kritik des Qualitaetspruefers + Hard-Cap Grund</span>
                                        </div>
                                        <div class="flex gap-2.5 text-xs">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                            <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Falls Empathie-Kernel und Alignment-Score &lt; 3: buildEmpathyRepairHints() erzeugt Reparatur-Anweisungen: "Verwende mindestens ein Mirror Token woertlich" und "Verankere mindestens eine Sehnsucht als hoeheren Wert"</span>
                                        </div>
                                        <div class="flex gap-2.5 text-xs">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                            <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der KI-Agent wird erneut aufgerufen &ndash; diesmal MIT dem Korrektur-Feedback als zusaetzliche Anweisung</span>
                                        </div>
                                        <div class="flex gap-2.5 text-xs">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                            <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Maximum: 2 Korrekturversuche (insgesamt 3 Durchlaeufe). Danach wird das beste Ergebnis verwendet, auch wenn der Score unter 4.0 liegt</span>
                                        </div>
                                        <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                            <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                            <span>app/Jobs/GenerateScriptStage.php, app/Ai/Agents/ScriptOrchestratorAgent.php</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 10: Ergebnis wird gespeichert --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">10</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Ergebnis wird gespeichert</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Die 12 Textbausteine (3 Wirklichkeiten &times; 4 Teile) werden in der Datenbank gespeichert. Kosten und Token-Verbrauch werden protokolliert.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Fuer jeden der 12 Bloecke (3 Wirklichkeiten &times; 4 Teile) wird ein StageBlock-Datensatz erstellt mit: block_type (A/B/C/D), label, content, sort_order, belief_reference, psychological_layer</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Falls Zertifizierung empfohlen (Score &ge; 4.5, alle Einzelkriterien &ge; 4.0): is_resonance_certified=true und fuchs_ritterschlag wird gesetzt</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die Stage wird aktualisiert: status=Generated, generated_text, reasoning, ai_provider, ai_model, prompt_tokens, completion_tokens, total_cost</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein GenerationLog-Eintrag wird erstellt (fuer Kosten-Tracking und Analyse)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Script-Status wird geprueft: Alle Stages fertig? &rarr; Complete. Sonst &rarr; Draft</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Models/StageBlock.php, app/Models/ScriptStage.php, app/Models/GenerationLog.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 11: End --}}
                    <div x-data="{ open: false }" class="flex flex-col items-center">
                        <div @click="open = !open" class="cursor-pointer rounded-full bg-emerald-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md transition-all hover:shadow-lg">
                            Script ist fertig
                        </div>
                        <div x-show="open" x-cloak class="mt-2 w-full max-w-md rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                            <div class="space-y-2">
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Nutzer sieht die fertigen Wirklichkeiten in der Oberflaeche (Livewire Scripts/Show)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Jeder Block kann einzeln bearbeitet werden (Inline-Editing via Scripts/Edit)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Das Script kann bei Bedarf komplett neu generiert werden</span>
                                </div>
                                <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                    <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    <span>app/Livewire/Scripts/Show.php, app/Livewire/Scripts/Edit.php</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Flowchart 2: Benchmark --}}
                <div class="space-y-0 lg:border-l lg:border-zinc-200 lg:pl-8 lg:dark:border-zinc-700">
                    <div class="mb-6 flex items-center gap-3">
                        <flux:badge color="emerald" size="lg">Pfad 2</flux:badge>
                        <flux:heading size="lg">Benchmark (A/B-Testing)</flux:heading>
                    </div>

                    {{-- Node 1: START --}}
                    <div x-data="{ open: false }" class="flex flex-col items-center">
                        <div @click="open = !open" class="cursor-pointer rounded-full bg-emerald-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md transition-all hover:shadow-lg">
                            User erstellt Benchmark
                        </div>
                        <div x-show="open" x-cloak class="mt-2 w-full max-w-md rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                            <div class="space-y-2">
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Nutzer oeffnet "Neuer Benchmark" (Livewire Benchmarks/Create oder Benchmarks/Show)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein Testszenario wird ausgewaehlt oder neu erstellt &ndash; mit Branche, Produkt, Zielgruppe und Glaubenssaetzen</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Mehrere KI-Modelle werden per Checkbox ausgewaehlt (z.B. GPT-4o, Claude Sonnet, Gemini Pro, Llama)</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Klick auf "Benchmark starten" erstellt einen BenchmarkRun-Datensatz (status=Pending) und pro Modell einen BenchmarkResult-Datensatz (status=Pending)</span>
                                </div>
                                <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                    <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    <span>app/Livewire/Benchmarks/Create.php, app/Livewire/Benchmarks/Show.php</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 2: Process --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">2</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Pro Modell: Auftrag gestartet</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Fuer jedes ausgewaehlte Modell wird parallel ein eigener Generierungs-Auftrag erstellt. Alle laufen gleichzeitig.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Fuer jedes BenchmarkResult wird RunBenchmarkModel::dispatch($result, $scenario) aufgerufen</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Alle Auftraege landen PARALLEL in der Queue "benchmark" &ndash; sie werden gleichzeitig von verschiedenen Workern abgearbeitet</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Status-Updates: result.status wird auf Running gesetzt, run.status ebenfalls auf Running</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Jeder Job hat ein Timeout von 180 Sekunden und nur 1 Versuch (tries=1)</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Jobs/RunBenchmarkModel.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 3: Process --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">3</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Temporaeres Script aus Szenario</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Aus dem Testszenario (Branche, Produkt, Glaubenssaetze) wird ein temporaeres Script zusammengebaut &ndash; nur fuer diesen Test.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Aus dem BenchmarkScenario wird ein temporaeres Script-Objekt gebaut &ndash; NICHT in der Datenbank gespeichert</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Das Script erhaelt alle Szenario-Eigenschaften: Branche, Produkt, Zielgruppe, Sprechart, Anrede, Kundenstimmung, Verkaufston</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die Glaubenssaetze aus dem Szenario werden als Relation am Script gesetzt</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Falls das Szenario ein empathy_kernel_fixture hat: Ein EmpathyKernel wird direkt aus den gespeicherten Fixture-Daten geladen (kein Builder-Aufruf noetig)</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Jobs/RunBenchmarkModel.php, Zeilen 41-52</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 4: Large Process (Purple) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border-2 border-purple-300 bg-purple-50/50 p-4 shadow-sm transition-all hover:shadow-md dark:border-purple-700 dark:bg-purple-950/20">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-purple-500 text-xs font-bold text-white">4</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">KI-Agent generiert</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="mb-3 pl-8 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">Jedes Modell generiert seine Version der Wirklichkeiten. Wichtig: Kein Korrektur-Durchlauf &ndash; jedes Modell bekommt nur einen Versuch.</p>
                            <ul class="space-y-1.5 pl-8 text-xs text-zinc-500 dark:text-zinc-400">
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>Gleicher Stage01-Agent wie beim Script-Pfad</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>Selbe A+B+C+D Formel und Qualitaetsregeln</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-purple-400"></span><span>Aber: Nur ein einziger Versuch pro Modell</span></li>
                            </ul>
                            <div x-show="open" x-cloak class="mt-3 border-t border-purple-200 pt-3 dark:border-purple-800">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Orchestrator erstellt einen Stage01WarmUpAgent &ndash; identisch zum Script-Pfad mit denselben Anweisungen und Regeln</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Selbe A+B+C+D Formel, selbe Qualitaets-Regeln, selbe Few-Shot-Beispiele aus der StageLibraryExample-Tabelle</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">WICHTIGER Unterschied zum Script-Pfad: Nur EIN einziger Versuch pro Modell &ndash; keine Korrekturschleife!</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Der Prompt wird an das jeweilige KI-Modell gesendet und die Antwort zu Bloecken transformiert</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Kosten werden berechnet: providerService&rarr;calculateCost() mit Provider, Modell, Prompt-Tokens und Completion-Tokens</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">6</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die Ausfuehrungsdauer wird gemessen (Startzeit bis Endzeit in Millisekunden)</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Jobs/RunBenchmarkModel.php, app/Ai/Agents/Stage01WarmUpAgent.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 5: Process (Emerald border) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border border-emerald-300 bg-white p-4 shadow-sm transition-all hover:shadow-md dark:border-emerald-700 dark:bg-zinc-900">
                            <div class="mb-1 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-xs font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">5</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Schnell-Bewertung</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="pl-8 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">Die generierten Texte werden automatisch auf Qualitaet geprueft: Struktur, Tonalitaet, Dornen-Woerter. Ergebnis: Qualitaets-Score pro Modell.</p>
                            <div x-show="open" x-cloak class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">BenchmarkQualityChecker::evaluate() wird aufgerufen &ndash; regelbasierte Schnell-Pruefung, KEINE KI</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Prueft 7 Kriterien: Gueltiges JSON-Format, A+B+C+D Struktur korrekt, Anrede-Konsistenz (Sie/Du nicht gemischt), Glaubenssatz-Bezug in C-Teilen, richtige Anzahl Bloecke, kausales Scharnier vorhanden, keine Berater-Sprache</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Score = Anzahl bestandener Kriterien (0 bis 7)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Das BenchmarkResult wird aktualisiert: status=Completed, generated_blocks, quality_score, quality_details, prompt_tokens, completion_tokens, total_cost, duration_ms</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Services/BenchmarkQualityChecker.php, Methode evaluate()</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 6: Decision Diamond --}}
                    <div class="flex flex-col items-center py-2">
                        <div class="relative flex size-28 items-center justify-center">
                            <div class="absolute inset-2 rotate-45 rounded-lg border-2 border-yellow-400 bg-yellow-50 shadow-sm dark:border-yellow-600 dark:bg-yellow-900/30"></div>
                            <span class="relative z-10 text-center text-xs font-bold leading-tight text-yellow-800 dark:text-yellow-200">Alle Modelle<br>fertig?</span>
                        </div>
                    </div>

                    {{-- Decision labels --}}
                    <div class="flex items-center justify-center gap-6 text-xs font-semibold">
                        <span class="rounded bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Ja &darr;</span>
                        <span class="rounded bg-zinc-100 px-2 py-0.5 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">Nein: Warten</span>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 7: Large Process (Amber) --}}
                    <div x-data="{ open: false }" class="flex justify-center">
                        <div @click="open = !open" class="w-full max-w-md cursor-pointer rounded-xl border-2 border-amber-300 bg-amber-50/50 p-4 shadow-sm transition-all hover:shadow-md dark:border-amber-700 dark:bg-amber-950/20">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">7</span>
                                <span class="flex-1 text-sm font-semibold text-zinc-900 dark:text-white">Experten-Bewertung (Batch)</span>
                                <svg :class="open && 'rotate-180'" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                            </div>
                            <p class="mb-3 pl-8 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">Wenn alle Modelle fertig sind, werden ALLE Ergebnisse gemeinsam einem Bewertungs-KI vorgelegt. So kann die KI direkt vergleichen.</p>
                            <ul class="space-y-1.5 pl-8 text-xs text-zinc-500 dark:text-zinc-400">
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Bewertung auf 9 Qualitaetskriterien</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Ranking: Bestes bis schlechtestes Modell</span></li>
                                <li class="flex gap-2"><span class="mt-1.5 size-1 shrink-0 rounded-full bg-amber-400"></span><span>Hard-Cap Pruefung wird nachtraeglich angewandt</span></li>
                            </ul>
                            <div x-show="open" x-cloak class="mt-3 border-t border-amber-200 pt-3 dark:border-amber-800">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                                <div class="space-y-2">
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Alle abgeschlossenen BenchmarkResults werden mit ihren generierten Bloecken geladen</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Das Szenario wird mit Beliefs, Branche, Produkt, Zielgruppe und ggf. Empathie-Kernel geladen</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ein QualityEvaluatorAgent wird erstellt mit ALLEN Ergebnissen als Batch: texts = [{id: result1.id, blocks: [...]}, {id: result2.id, blocks: [...]}, ...]</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">EIN EINZIGER API-Call bewertet alle Ergebnisse gleichzeitig &ndash; die KI kann direkt vergleichen und ein Ranking erstellen</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">5</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Pro Result wird ein BenchmarkEvaluation-Datensatz erstellt: 9 Kriterien-Scores, Gesamtscore, Zusammenfassung, Kosten (gleichmaessig aufgeteilt)</span>
                                    </div>
                                    <div class="flex gap-2.5 text-xs">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">6</span>
                                        <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">BenchmarkQualityChecker::enforceHardCaps() wird NACHTRAEGLICH auf jedes Ergebnis angewandt &ndash; bei Verletzung wird der Score gedeckelt</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                        <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                        <span>app/Jobs/EvaluateBenchmarkRun.php, app/Ai/Agents/QualityEvaluatorAgent.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <div class="flex flex-col items-center">
                        <div class="h-6 w-px bg-zinc-300 dark:bg-zinc-600"></div>
                        <div class="size-0 border-x-[5px] border-t-[6px] border-x-transparent border-t-zinc-300 dark:border-t-zinc-600"></div>
                    </div>

                    {{-- Node 8: END --}}
                    <div x-data="{ open: false }" class="flex flex-col items-center">
                        <div @click="open = !open" class="cursor-pointer rounded-full bg-emerald-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-md transition-all hover:shadow-lg">
                            Ergebnisse mit Vergleich
                        </div>
                        <div x-show="open" x-cloak class="mt-2 w-full max-w-md rounded-xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Schritt fuer Schritt</p>
                            <div class="space-y-2">
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">1</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die Livewire-Komponente Benchmarks/Show zeigt eine Vergleichstabelle mit allen Modellen</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">2</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Pro Modell: Gesamtscore, alle 9 Einzelkriterien, Kosten, Dauer, Token-Verbrauch</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">3</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Ranking: Bestes bis schlechtestes Modell, sortiert nach Gesamtscore</span>
                                </div>
                                <div class="flex gap-2.5 text-xs">
                                    <span class="flex size-5 shrink-0 items-center justify-center rounded bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">4</span>
                                    <span class="leading-relaxed text-zinc-600 dark:text-zinc-400">Die generierten Wirklichkeiten koennen direkt nebeneinander verglichen und per Button kopiert werden</span>
                                </div>
                                <div class="mt-2 flex items-center gap-1.5 border-t border-zinc-100 pt-2 text-[10px] text-zinc-400 dark:border-zinc-800">
                                    <svg class="size-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    <span>app/Livewire/Benchmarks/Show.php, app/Livewire/Benchmarks/Charts.php</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 2: SCRIPT-FLOW --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'script-flow'" x-cloak>
            <div class="space-y-6">
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Script-Erstellungs-Workflow</flux:heading>
                    <flux:text class="mb-6">Vom Formular bis zum fertigen Verkaufsleitfaden - Schritt fuer Schritt.</flux:text>

                    {{-- Swimlane Flow --}}
                    <div class="space-y-0">
                        @php
                            $steps = [
                                [
                                    'nr' => 1,
                                    'title' => 'User fuellt Formular aus',
                                    'component' => 'Livewire\\Scripts\\Create',
                                    'file' => 'app/Livewire/Scripts/Create.php',
                                    'color' => 'blue',
                                    'details' => [
                                        'Felder: name, speechCategory, speechType, formality, customerMood, salesTone, customerNeed',
                                        'Branche + Produkt auswaehlen oder inline erstellen',
                                        'Zielgruppe mit Rolle und Altersgruppe',
                                        'Glaubenssaetze auswaehlen (general / industry / product)',
                                        'Grundbeduerfnis (CustomerNeed) auswaehlen: Profit, Sicherheit, Komfort, Ansehen, Freude',
                                        'Optional: EmpathyMap verknuepfen (empathy_map_id)',
                                        'AI Provider + Model waehlen',
                                        'Beispielanzahl (2-4) festlegen',
                                    ],
                                ],
                                [
                                    'nr' => 2,
                                    'title' => 'Script + Stage erstellen',
                                    'component' => 'Create::generate()',
                                    'file' => 'app/Livewire/Scripts/Create.php:364',
                                    'color' => 'blue',
                                    'details' => [
                                        'Script Model erstellen mit allen Metadaten',
                                        'Beliefs synchronisieren (Many-to-Many Pivot)',
                                        'ScriptStage (Nr. 1) erstellen mit Status "Generating"',
                                        'Status: Script = Generating',
                                    ],
                                ],
                                [
                                    'nr' => 3,
                                    'title' => 'Job dispatchen',
                                    'component' => 'GenerateScriptStage::dispatch($stage)',
                                    'file' => 'app/Jobs/GenerateScriptStage.php',
                                    'color' => 'amber',
                                    'details' => [
                                        'ShouldQueue Interface - asynchrone Queue-Verarbeitung',
                                        'ScriptStage als Parameter',
                                        'Laedt Script mit allen Relations (beliefs, industry, product, targetAudience)',
                                        'Baut Failover-Chain fuer AI Provider',
                                    ],
                                ],
                                [
                                    'nr' => 4,
                                    'title' => 'Agent aufloesen & generieren',
                                    'component' => 'ScriptOrchestratorAgent::generate()',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php:29',
                                    'color' => 'green',
                                    'details' => [
                                        'enrichBeliefsWithReframeLogic() - Auto-generiert fehlende Reframe-Logik via ReframeLogicAgent',
                                        'buildEmpathyKernel() - Laedt EmpathyKernel aus Script.empathyMap (optional)',
                                        'resolveAgent() routet nach stageNumber (1 = Stage01WarmUpAgent), uebergibt optional EmpathyKernel',
                                        'Provider/Model aus Script oder Config lesen',
                                        'agent->prompt() mit System-Instruktionen + User-Message aufrufen',
                                        'transformResponse() wandelt wirklichkeiten-Schema in blocks-Format',
                                        'Rueckgabe: reasoning + blocks + usage + meta',
                                    ],
                                ],
                                [
                                    'nr' => 5,
                                    'title' => 'Stage01WarmUpAgent fuehrt aus',
                                    'component' => 'Stage01WarmUpAgent::prompt()',
                                    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php',
                                    'color' => 'purple',
                                    'details' => [
                                        'Temperature: 0.65, Timeout: 120s',
                                        'instructions(): ~160 Zeilen System-Prompt mit A+B+C+D Formel',
                                        'scriptContext(): Beliefs nach PsychologicalLayer gruppiert',
                                        'messages(): loadLayerAwareExamples() (max 2 pro Layer, max 6) oder fallbackFewShots()',
                                        'schema(): JSON-Schema mit wirklichkeiten [{a, b, c, d, belief_reference, ...}]',
                                        'Generiert exampleCount "unbestreitbare Wirklichkeiten"',
                                    ],
                                ],
                                [
                                    'nr' => 6,
                                    'title' => 'Blocks speichern',
                                    'component' => 'GenerateScriptStage (Fortsetzung)',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:81-83',
                                    'color' => 'amber',
                                    'details' => [
                                        'transformResponse() wandelt wirklichkeiten (a/b/c/d) in 12 einzelne Blocks',
                                        'StageBlock Records erstellen (4 pro Wirklichkeit: A, B, C, D)',
                                        'belief_reference, psychological_layer, is_deduced speichern',
                                        'sort_order global aufsteigend (0-11), nicht pro Wirklichkeit',
                                    ],
                                ],
                                [
                                    'nr' => 7,
                                    'title' => 'Correction-Loop (Self-Correction)',
                                    'component' => 'GenerateScriptStage (Korrektur)',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:57-102',
                                    'color' => 'amber',
                                    'details' => [
                                        'QualityEvaluatorAgent bewertet Blocks (overall 1-5) + BenchmarkQualityChecker enforceHardCaps()',
                                        'Wenn overall < 4.0 oder hardCapApplied: Blocks loeschen, correctionFeedback generieren',
                                        'Bei hardCapApplied: HARD-CAP Grund (z.B. Dornen-Cross, Berater-Sprech, Ebenen-Bruch) ins Feedback',
                                        'Bei empathyAlignment < 3: buildEmpathyRepairHints() generiert Korrektur-Hints (Mirror Tokens, Sehnsuchte, Aengste)',
                                        'Agent erneut aufrufen mit kombiniertem Feedback zur Selbstkorrektur',
                                        'Maximal 2 Korrekturrunden (maxCorrectionAttempts = 2)',
                                        'CertificationResult Objekt: passed, score, critique, isCertified, vagueTerms, hardCapApplied, hardCapReason, empathyAlignment, mirrorTokensFound',
                                    ],
                                ],
                                [
                                    'nr' => 8,
                                    'title' => 'Qualitaetsbewertung',
                                    'component' => 'QualityEvaluatorAgent',
                                    'file' => 'app/Ai/Agents/QualityEvaluatorAgent.php',
                                    'color' => 'red',
                                    'details' => [
                                        'Temperature: 0.3 (deterministische Bewertung)',
                                        '9 Kriterien: gedankenlesen_effekt, belief_stimmigkeit, natuerlichkeit, zielgruppen_passung, dramaturgie, formeltreue, kybernetische_reihenfolge, reframe_qualitaet, ebenen_kalibrierung',
                                        '+ 2 bedingte Kriterien: empathy_alignment, mirror_tokens_found (wenn EmpathyKernel vorhanden)',
                                        'Zusatzfelder: reframe_level, dornen_vermieden, triggered_need pro Evaluation',
                                        'Vague Terms Radar: erkennt abstrakte Nominalisierungen',
                                        'Resonanz-Zertifizierung wenn avg >= 4.5 (CertificationResult)',
                                        'detected_vague_terms, is_resonance_certified, fuchs_ritterschlag auf StageBlock speichern',
                                    ],
                                ],
                                [
                                    'nr' => 9,
                                    'title' => 'Status aktualisieren',
                                    'component' => 'GenerateScriptStage (Abschluss)',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:121-149',
                                    'color' => 'amber',
                                    'details' => [
                                        'ScriptStage: status = Generated',
                                        'generated_text, reasoning, ai_provider, ai_model speichern',
                                        'prompt_tokens, completion_tokens, total_cost speichern',
                                        'Script: status = Draft oder Complete',
                                        'Bei Totalausfall: Stage zurueck auf Pending, Script auf Error',
                                    ],
                                ],
                            ];
                        @endphp

                        @foreach ($steps as $step)
                            <div class="relative flex gap-4">
                                {{-- Vertikale Linie --}}
                                <div class="flex flex-col items-center">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-{{ $step['color'] }}-600 text-sm font-bold text-white">
                                        {{ $step['nr'] }}
                                    </div>
                                    @if ($step['nr'] < count($steps))
                                        <div class="my-1 w-0.5 grow bg-{{ $step['color'] }}-200 dark:bg-{{ $step['color'] }}-800"></div>
                                    @endif
                                </div>

                                {{-- Content --}}
                                <div class="mb-6 grow rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800" x-data="{ open: false }">
                                    <div class="flex cursor-pointer items-start justify-between" @click="open = !open">
                                        <div>
                                            <flux:heading size="sm">{{ $step['title'] }}</flux:heading>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <code class="text-xs text-{{ $step['color'] }}-600 dark:text-{{ $step['color'] }}-400">{{ $step['component'] }}</code>
                                                <span class="text-xs text-zinc-400">{{ $step['file'] }}</span>
                                            </div>
                                        </div>
                                        <svg :class="open && 'rotate-180'" class="mt-1 size-4 shrink-0 text-zinc-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                    <ul x-show="open" x-collapse class="mt-3 space-y-1 border-t border-zinc-200 pt-3 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                                        @foreach ($step['details'] as $detail)
                                            <li class="flex items-start gap-2">
                                                <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-{{ $step['color'] }}-400"></span>
                                                {{ $detail }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 3: BENCHMARK-FLOW --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'benchmark-flow'" x-cloak>
            <div class="space-y-6">

                {{-- Benchmark Create Flow --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Phase 1: Benchmark erstellen</flux:heading>
                    <flux:text class="mb-4">Konfiguration und Erstellung eines Benchmark-Runs.</flux:text>
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                        <code class="text-sm text-zinc-600 dark:text-zinc-400">app/Livewire/Benchmarks/Create.php</code>
                        <div class="mt-3 space-y-3 text-sm">
                            <div class="flex items-start gap-3">
                                <flux:badge color="sky" size="sm" class="shrink-0">Input</flux:badge>
                                <div>
                                    <strong>scenarioId</strong> - Vordefiniertes BenchmarkScenario (Branche, Produkt, Beliefs, Formality, Mood, Tone)<br>
                                    <strong>selectedModels[]</strong> - Array von "provider:model" Strings (z.B. "anthropic:claude-sonnet-4-6")<br>
                                    <strong>selectedSizes[]</strong> - Array von ExampleSize ("kurz", "mittel", "lang")
                                </div>
                            </div>
                            <flux:separator />
                            <div class="flex items-start gap-3">
                                <flux:badge color="amber" size="sm" class="shrink-0">Aktion</flux:badge>
                                <div>
                                    <strong>startBenchmark()</strong> erstellt:<br>
                                    1x <code>BenchmarkRun</code> (status=Pending, selected_sizes)<br>
                                    N&times;M <code>BenchmarkResult</code> Records (N=Models, M=Sizes, alle status=Pending)
                                </div>
                            </div>
                            <flux:separator />
                            <div class="flex items-start gap-3">
                                <flux:badge color="green" size="sm" class="shrink-0">Output</flux:badge>
                                <div>Redirect zu <code>benchmarks.show</code> Route</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Benchmark Show + Start Flow --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Phase 2: Benchmark ausfuehren</flux:heading>
                    <flux:text class="mb-4">Parallele AI-Generierung ueber Queue Dispatch.</flux:text>

                    <div class="space-y-0">
                        @php
                            $bSteps = [
                                [
                                    'nr' => 1,
                                    'title' => 'startRun() triggern',
                                    'component' => 'Benchmarks\\Show::startRun()',
                                    'file' => 'app/Livewire/Benchmarks/Show.php:330',
                                    'color' => 'sky',
                                    'details' => [
                                        'Alle pending BenchmarkResult IDs sammeln',
                                        'BenchmarkRun status auf Running setzen',
                                        'RunBenchmarkModel::dispatch() pro Result (Queue, nicht inline!)',
                                        'Jeder Job laeuft asynchron auf der "benchmark" Queue',
                                    ],
                                ],
                                [
                                    'nr' => 2,
                                    'title' => 'Temp-Script aus Scenario bauen',
                                    'component' => 'RunBenchmarkModel::handle()',
                                    'file' => 'app/Jobs/RunBenchmarkModel.php',
                                    'color' => 'amber',
                                    'details' => [
                                        'BenchmarkResult + BenchmarkRun status = Running',
                                        'Temporaeres Script-Objekt aus BenchmarkScenario aufbauen',
                                        'industry, product, targetAudience, formality, mood, speech_type, sales_tone, customer_need uebernehmen',
                                        'Beliefs aus Pivot-Tabelle belief_benchmark_scenario laden',
                                        'Wenn empathy_kernel_fixture vorhanden: EmpathyKernel::fromArray() laden und an Agent uebergeben',
                                        'example_size aus Result oder Scenario lesen',
                                    ],
                                ],
                                [
                                    'nr' => 3,
                                    'title' => 'Agent aufloesen & AI aufrufen',
                                    'component' => 'ScriptOrchestratorAgent::resolveAgent()',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php',
                                    'color' => 'green',
                                    'details' => [
                                        'Stage 1 = Stage01WarmUpAgent (identisch zum Script-Flow)',
                                        'Provider/Model aus BenchmarkResult (NICHT aus Scenario!)',
                                        'Ermoeglicht A/B-Test verschiedener Modelle mit gleichem Prompt',
                                        'agent->prompt() mit System-Instruktionen + Kontext aufrufen',
                                    ],
                                ],
                                [
                                    'nr' => 4,
                                    'title' => 'Stage01WarmUpAgent generiert',
                                    'component' => 'Stage01WarmUpAgent::prompt()',
                                    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php',
                                    'color' => 'purple',
                                    'details' => [
                                        'Identischer Agent wie im Script-Flow',
                                        'Gleiche instructions(), messages(), schema()',
                                        'Unterschied: Provider/Model variiert pro BenchmarkResult',
                                        'Generiert exampleCount Wirklichkeiten als JSON',
                                    ],
                                ],
                                [
                                    'nr' => 5,
                                    'title' => 'Ergebnis verarbeiten & speichern',
                                    'component' => 'RunBenchmarkModel (Fortsetzung)',
                                    'file' => 'app/Jobs/RunBenchmarkModel.php',
                                    'color' => 'amber',
                                    'details' => [
                                        'Blocks extrahieren (block_type, label, content, belief_reference)',
                                        'Token-Usage: prompt_tokens + completion_tokens',
                                        'Kosten berechnen via AiProviderService::calculateCost()',
                                        'BenchmarkQualityChecker::evaluate() - 7 Strukturpruefungen',
                                        'BenchmarkResult updaten: status=Completed, generated_blocks, quality_score, quality_details',
                                        'duration_ms via microtime(true) Messung',
                                    ],
                                ],
                                [
                                    'nr' => 6,
                                    'title' => 'Run-Abschluss pruefen',
                                    'component' => 'checkRunCompletion()',
                                    'file' => 'app/Jobs/RunBenchmarkModel.php',
                                    'color' => 'amber',
                                    'details' => [
                                        'Pruefen ob noch Results pending/running sind',
                                        'Wenn alle fertig: Run status = Completed (oder Failed wenn alle Error)',
                                        'Fehlerhafte Results: status = Error, error_message gespeichert',
                                    ],
                                ],
                            ];
                        @endphp

                        @foreach ($bSteps as $step)
                            <div class="relative flex gap-4">
                                <div class="flex flex-col items-center">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-{{ $step['color'] }}-600 text-sm font-bold text-white">
                                        {{ $step['nr'] }}
                                    </div>
                                    @if ($step['nr'] < count($bSteps))
                                        <div class="my-1 w-0.5 grow bg-{{ $step['color'] }}-200 dark:bg-{{ $step['color'] }}-800"></div>
                                    @endif
                                </div>
                                <div class="mb-6 grow rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800" x-data="{ open: false }">
                                    <div class="flex cursor-pointer items-start justify-between" @click="open = !open">
                                        <div>
                                            <flux:heading size="sm">{{ $step['title'] }}</flux:heading>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <code class="text-xs text-{{ $step['color'] }}-600 dark:text-{{ $step['color'] }}-400">{{ $step['component'] }}</code>
                                                <span class="text-xs text-zinc-400">{{ $step['file'] }}</span>
                                            </div>
                                        </div>
                                        <svg :class="open && 'rotate-180'" class="mt-1 size-4 shrink-0 text-zinc-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                    <ul x-show="open" x-collapse class="mt-3 space-y-1 border-t border-zinc-200 pt-3 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                                        @foreach ($step['details'] as $detail)
                                            <li class="flex items-start gap-2">
                                                <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-{{ $step['color'] }}-400"></span>
                                                {!! $detail !!}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Phase 3: Evaluation --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Phase 3: KI-Bewertung (optional)</flux:heading>
                    <flux:text class="mb-4">Blind-Evaluation aller generierten Texte durch einen separaten AI-Agent.</flux:text>

                    <div class="space-y-0">
                        @php
                            $eSteps = [
                                [
                                    'nr' => 1,
                                    'title' => 'Evaluator auswaehlen & starten',
                                    'component' => 'Benchmarks\\Show::evaluateRun()',
                                    'file' => 'app/Livewire/Benchmarks/Show.php:183',
                                    'color' => 'sky',
                                    'details' => [
                                        'User waehlt Evaluator Provider + Model in der UI',
                                        'Nur moeglich wenn Run finished (Completed/Failed)',
                                        'EvaluateBenchmarkRun::dispatch() (Queue)',
                                        'isEvaluating Flag fuer UI-Loading-State',
                                    ],
                                ],
                                [
                                    'nr' => 2,
                                    'title' => 'QualityEvaluatorAgent ausfuehren',
                                    'component' => 'EvaluateBenchmarkRun::handle()',
                                    'file' => 'app/Jobs/EvaluateBenchmarkRun.php',
                                    'color' => 'red',
                                    'details' => [
                                        'Scenario-Kontext formatieren (Branche, Produkt, Zielgruppe, Beliefs)',
                                        'Alle completed Results mit generated_blocks sammeln',
                                        'QualityEvaluatorAgent instanziieren (Temperature 0.3)',
                                        'Blind-Evaluation: Agent weiss nicht welches Model den Text generiert hat',
                                        '8 Scoring-Dimensionen pro Text (je 1-5 Punkte)',
                                    ],
                                ],
                                [
                                    'nr' => 3,
                                    'title' => 'Evaluations speichern',
                                    'component' => 'BenchmarkEvaluation::updateOrCreate()',
                                    'file' => 'app/Jobs/EvaluateBenchmarkRun.php',
                                    'color' => 'amber',
                                    'details' => [
                                        'Pro Result: BenchmarkEvaluation mit scores, summary, overall',
                                        'Kosten gleichmaessig verteilt (totalCost / resultCount)',
                                        'Tokens gleichmaessig verteilt (ceil(totalTokens / resultCount))',
                                        'updateOrCreate mit Unique-Key [result_id, provider, model]',
                                        'Ermoeglicht mehrfache Evaluationen mit verschiedenen Models',
                                    ],
                                ],
                            ];
                        @endphp

                        @foreach ($eSteps as $step)
                            <div class="relative flex gap-4">
                                <div class="flex flex-col items-center">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-{{ $step['color'] }}-600 text-sm font-bold text-white">
                                        {{ $step['nr'] }}
                                    </div>
                                    @if ($step['nr'] < count($eSteps))
                                        <div class="my-1 w-0.5 grow bg-{{ $step['color'] }}-200 dark:bg-{{ $step['color'] }}-800"></div>
                                    @endif
                                </div>
                                <div class="mb-6 grow rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800" x-data="{ open: false }">
                                    <div class="flex cursor-pointer items-start justify-between" @click="open = !open">
                                        <div>
                                            <flux:heading size="sm">{{ $step['title'] }}</flux:heading>
                                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                                <code class="text-xs text-{{ $step['color'] }}-600 dark:text-{{ $step['color'] }}-400">{{ $step['component'] }}</code>
                                                <span class="text-xs text-zinc-400">{{ $step['file'] }}</span>
                                            </div>
                                        </div>
                                        <svg :class="open && 'rotate-180'" class="mt-1 size-4 shrink-0 text-zinc-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                    <ul x-show="open" x-collapse class="mt-3 space-y-1 border-t border-zinc-200 pt-3 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                                        @foreach ($step['details'] as $detail)
                                            <li class="flex items-start gap-2">
                                                <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-{{ $step['color'] }}-400"></span>
                                                {!! $detail !!}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Unterschiede Script vs Benchmark --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Vergleich: Script-Flow vs. Benchmark-Flow</flux:heading>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-zinc-200 dark:border-zinc-700">
                                    <th class="px-4 py-3 font-medium text-zinc-500 dark:text-zinc-400">Aspekt</th>
                                    <th class="px-4 py-3 font-medium text-blue-600 dark:text-blue-400">Script-Erstellung</th>
                                    <th class="px-4 py-3 font-medium text-emerald-600 dark:text-emerald-400">Benchmark</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                @php
                                    $comparison = [
                                        ['Ausfuehrung', 'Queue Dispatch (async)', 'Queue Dispatch (async, parallel)'],
                                        ['Provider/Model', 'Aus Script-Konfiguration', 'Aus BenchmarkResult (variiert pro Test)'],
                                        ['Daten-Quelle', 'Script Model (User-Input)', 'BenchmarkScenario (vordefiniert)'],
                                        ['Ergebnis', 'ScriptStage + StageBlock Records', 'BenchmarkResult.generated_blocks (JSON)'],
                                        ['Qualitaetspruefung', 'QualityEvaluatorAgent (9+2 Kriterien) + enforceHardCaps()', 'BenchmarkQualityChecker (7 Checks) + optional QualityEvaluatorAgent'],
                                        ['Mehrere Models', 'Nein - ein Model pro Script', 'Ja - N Models parallel A/B-getestet'],
                                        ['Self-Correction', 'Ja - Correction-Loop (max 2 Runden)', 'Nein - einmalige Generierung'],
                                        ['Groessen-Variation', 'Nein - fixe Groesse', 'Ja - kurz/mittel/lang pro Result'],
                                        ['User-Rating', 'Nein', 'Ja - 1-5 Sterne manuell'],
                                        ['Kosten-Tracking', 'total_cost auf ScriptStage', 'total_cost auf BenchmarkResult + Evaluation-Kosten'],
                                    ];
                                @endphp
                                @foreach ($comparison as [$aspect, $script, $benchmark])
                                    <tr>
                                        <td class="px-4 py-2 font-medium text-zinc-700 dark:text-zinc-300">{{ $aspect }}</td>
                                        <td class="px-4 py-2 text-zinc-600 dark:text-zinc-400">{{ $script }}</td>
                                        <td class="px-4 py-2 text-zinc-600 dark:text-zinc-400">{{ $benchmark }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 4: AGENTS --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'agents'" x-cloak>
            <div class="space-y-6">
                @php
                    $agents = [
                        [
                            'name' => 'StageAgent',
                            'file' => 'app/Ai/Agents/StageAgent.php',
                            'type' => 'Abstract Base',
                            'color' => 'zinc',
                            'temp' => null,
                            'timeout' => null,
                            'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
                            'constructor' => 'Script $script',
                            'purpose' => 'Abstrakte Basisklasse fuer alle Stage-Agents. Definiert das Interface und stellt scriptContext() sowie transformResponse() bereit.',
                            'methods' => [
                                'stageNumber(): int' => 'Abstract - Gibt die Stage-Nummer zurueck',
                                'instructions(): Stringable|string' => 'Abstract - System-Prompt fuer den AI-Agent',
                                'messages(): iterable' => 'Abstract - Few-Shot-Beispiele',
                                'schema(): array' => 'Abstract - JSON-Schema fuer strukturierte Ausgabe',
                                'scriptContext(): string' => 'Formatiert Script-Metadaten + Beliefs nach PsychologicalLayer gruppiert',
                                'transformResponse(array): array' => 'Hook: Transformiert AI-Response in einheitliches blocks-Format (Default: Durchreichen)',
                            ],
                            'schema' => null,
                        ],
                        [
                            'name' => 'Stage01WarmUpAgent',
                            'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php',
                            'type' => 'Stage Implementation',
                            'color' => 'purple',
                            'temp' => 0.65,
                            'timeout' => 120,
                            'implements' => ['extends StageAgent'],
                            'constructor' => 'Script $script, int $exampleCount = 3, ?EmpathyKernel $kernel = null',
                            'purpose' => 'Generiert "unbestreitbare Wirklichkeiten" fuer Stufe 1: Aufwaermphase und Vertrauensaufbau. Kybernetische Verkaufstechnik mit optionaler Empathy-Integration.',
                            'methods' => [
                                'instructions(): string' => '~160+ Zeilen: A+B+C+D Formel, Anti-Halluzinationsregeln, Negativbeispiele, Startsequenzen, Wahrnehmungsbruecken, BEDUERFNIS-KOMPASS, optional Empathy-Instruktionen',
                                'messages(): iterable' => 'loadLayerAwareExamples() (max 2 pro Layer, max 6) oder fallbackFewShots() (3 Messages)',
                                'schema(): array' => 'JSON-Schema mit wirklichkeiten (a/b/c/d + dornen_vermieden + empathy_triade) - wird via transformResponse() in blocks umgewandelt',
                                'transformResponse(array): array' => 'Wandelt wirklichkeiten-Format (a/b/c/d) in blocks-Format (block_type, label, content, sort_order 0-11)',
                                'startSequencesForTone()' => 'Tone-spezifische Startsequenzen (analytical/direct/empathetic: je 7, balanced: alle 41)',
                                'allStartSequences()' => '41 universelle Startsequenzen',
                                'loadLayerAwareExamples()' => 'Laedt StageLibraryExamples: max 2 pro PsychologicalLayer, priorisiert',
                                'fallbackFewShots()' => 'Hardcoded Branch-Beispiele (3 Messages: IT, Handwerk, Beratung) als Fallback',
                                'empathyInstructions()' => 'Generiert zusaetzliche Empathy-Anweisungen wenn Kernel vorhanden',
                                'empathyTriadeInstruction()' => 'EMPATHY-TRIADE-PFLICHT: fear_used, longing_used, doubt_used, mirror_token_used',
                                'empathyKernelContext()' => 'Rendert EmpathyKernel-Daten in den Prompt (Aengste, Sehnsuchte, Mirror Tokens)',
                            ],
                            'schema' => '{ reasoning: string, wirklichkeiten: [{ a: string, b: string, c: string, d: string, belief_reference: string, psychological_layer: enum[environment|experience|values], is_deduced: bool, dornen_vermieden: [string], empathy_triade: { fear_used, longing_used, doubt_used, mirror_token_used } | null }] }  -->  transformResponse() wandelt in: { reasoning, blocks: [{ block_type, label, content, belief_reference, psychological_layer, is_deduced, sort_order }] }',
                        ],
                        [
                            'name' => 'QualityEvaluatorAgent',
                            'file' => 'app/Ai/Agents/QualityEvaluatorAgent.php',
                            'type' => 'Evaluator',
                            'color' => 'red',
                            'temp' => 0.3,
                            'timeout' => 120,
                            'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
                            'constructor' => 'int $stageNumber, string $scenarioContext, array $beliefs, array $texts, ?EmpathyKernel $kernel = null',
                            'purpose' => 'Blind-Bewertung generierter Verkaufstexte gegen 9+2 Qualitaetskriterien. Kennt nicht welches Model den Text generiert hat. Optional Empathy-Alignment.',
                            'methods' => [
                                'instructions(): string' => '9 Bewertungskriterien, 8+2 REJECT-Regeln, Resonanz-Zertifizierung, Vague Terms Radar',
                                'messages(): iterable' => 'Minimale Instruction: "Bewerte die Texte anhand der strengen Fuchs-Kriterien."',
                                'empathyAlignmentInstruction()' => 'Zusaetzliche Bewertungskriterien wenn EmpathyKernel vorhanden (empathy_alignment, mirror_tokens_found)',
                                'empathyRejectRules()' => 'Hard-Rejects #9-10 fuer Empathy (Empathy-Blindheit, Mirror-Token-Verweigerung)',
                            ],
                            'schema' => '{ reasoning: string, evaluations: [{ text_id, scores: {9 dims + 2 conditional}, overall: 1-5, summary, reframe_level: enum, dornen_vermieden: bool, triggered_need: enum }], ranking: [int], recommends_certification: bool, detected_vague_terms: [string], syntax_valid: bool, empathy_alignment: 1-5|null, mirror_tokens_found: [string]|null }',
                        ],
                        [
                            'name' => 'ReframeLogicAgent',
                            'file' => 'app/Ai/Agents/ReframeLogicAgent.php',
                            'type' => 'Utility',
                            'color' => 'teal',
                            'temp' => 0.3,
                            'timeout' => 30,
                            'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
                            'constructor' => 'string $beliefText',
                            'purpose' => 'Transformiert negative Kundenbedenken in positive Reframe-Logik. "Venditorix Strategie-Fuchs". Goldene Regel: 1) Nie negieren, 2) Abstraktions-Lift, 3) Interessens-Gleichlauf, 4) Naturgesetz.',
                            'methods' => [
                                'instructions(): string' => 'Goldene Regel (4 Schritte), Dornen-Vermeidung, max 30 Worte Output',
                                'messages(): iterable' => '2 Few-Shot-Beispiele (Provisions-Belief + Software-Chaos-Belief)',
                            ],
                            'schema' => '{ suggestion: string }',
                        ],
                        [
                            'name' => 'ScriptOrchestratorAgent',
                            'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php',
                            'type' => 'Factory & Orchestrator',
                            'color' => 'green',
                            'temp' => null,
                            'timeout' => null,
                            'implements' => [],
                            'constructor' => 'AiProviderService $providerService, EmpathyKernelBuilder $kernelBuilder, BeliefResonanceScorer $resonanceScorer',
                            'purpose' => 'Agent-Factory und Orchestrierung. Routet Scripts zum richtigen Stage-Agent, generiert Content, selektiert und rankt Beliefs, baut EmpathyKernel.',
                            'methods' => [
                                'resolveAgent(Script, int, int, ?EmpathyKernel): StageAgent' => 'Factory: Stage 1 = Stage01WarmUpAgent (erweiterbar), optional EmpathyKernel durchreichen',
                                'generate(Script, int, int, ?string): array' => 'Orchestriert: enrichBeliefs, buildEmpathyKernel, Agent aufloesen, prompt(), transformResponse()',
                                'selectBeliefs(Script): array' => 'Waehlt 1 Belief pro PsychologicalLayer. Prioritaet: product > industry > general',
                                'enrichBeliefsWithReframeLogic(Script)' => 'Auto-generiert Reframe-Logik fuer Beliefs ohne via ReframeLogicAgent',
                                'buildEmpathyKernel(Script): ?EmpathyKernel' => 'Laedt EmpathyKernel aus Script.empathyMap wenn vorhanden',
                                'buildEmpathyRepairHints(?EmpathyKernel, ?int): string' => 'Generiert Korrektur-Hints bei niedrigem Empathy-Alignment (Mirror Tokens, Sehnsuchte, Aengste)',
                                'rankBeliefs(Collection, ?EmpathyKernel): Collection' => 'Rankt Beliefs nach Empathy-Resonanz wenn Kernel vorhanden',
                            ],
                            'schema' => null,
                        ],
                        [
                            'name' => 'EmpathyFusionAgent',
                            'file' => 'app/Ai/Agents/EmpathyFusionAgent.php',
                            'type' => 'Empathy',
                            'color' => 'rose',
                            'temp' => 0.0,
                            'timeout' => 60,
                            'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
                            'constructor' => 'string $mapContext',
                            'purpose' => 'Szenen-Architekt fuer Venditorix Verkaufsskripte. Generiert filmbare Szene-Anker und Throughline aus EmpathyMap-Daten. Deterministisch (Temperature 0.0).',
                            'methods' => [
                                'instructions(): string' => 'Instruktionen fuer filmbare Szenen-Generierung pro PsychologicalLayer',
                                'messages(): iterable' => 'EmpathyMap-Kontext als User-Message',
                            ],
                            'schema' => '{ scene_anchors: { environment: [{ ort, handlung, gegenstand }], experience: [...], values: [...] }, throughline: string }',
                        ],
                        [
                            'name' => 'EmpathyMapAnalysisAgent',
                            'file' => 'app/Ai/Agents/EmpathyMapAnalysisAgent.php',
                            'type' => 'Empathy',
                            'color' => 'rose',
                            'temp' => 0.7,
                            'timeout' => 120,
                            'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
                            'constructor' => 'string $mapContext',
                            'purpose' => 'Experte fuer Kundenpsychologie. Analysiert EmpathyMap-Daten und leitet Marketing-, Vertriebs- und Produktempfehlungen ab. Kreativ (Temperature 0.7).',
                            'methods' => [
                                'instructions(): string' => 'Instruktionen fuer psychologische Analyse und Handlungsempfehlungen',
                                'messages(): iterable' => 'EmpathyMap-Kontext als User-Message',
                            ],
                            'schema' => '{ marketing: [string], vertrieb: [string], produkt: [string] }',
                        ],
                    ];
                @endphp

                @foreach ($agents as $agent)
                    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        {{-- Header --}}
                        <div class="flex flex-wrap items-center gap-3 border-b border-zinc-200 p-5 dark:border-zinc-700">
                            <flux:heading size="lg">{{ $agent['name'] }}</flux:heading>
                            <flux:badge color="{{ $agent['color'] }}" size="sm">{{ $agent['type'] }}</flux:badge>
                            @if ($agent['temp'] !== null)
                                <flux:badge variant="outline" size="sm">Temp: {{ $agent['temp'] }}</flux:badge>
                            @endif
                            @if ($agent['timeout'] !== null)
                                <flux:badge variant="outline" size="sm">Timeout: {{ $agent['timeout'] }}s</flux:badge>
                            @endif
                        </div>

                        <div class="space-y-4 p-5">
                            {{-- Purpose --}}
                            <flux:text>{{ $agent['purpose'] }}</flux:text>

                            {{-- Meta --}}
                            <div class="grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <span class="font-medium text-zinc-500 dark:text-zinc-400">Datei:</span>
                                    <code class="ml-1 text-xs">{{ $agent['file'] }}</code>
                                </div>
                                <div>
                                    <span class="font-medium text-zinc-500 dark:text-zinc-400">Constructor:</span>
                                    <code class="ml-1 text-xs">{{ $agent['constructor'] }}</code>
                                </div>
                                @if (!empty($agent['implements']))
                                    <div class="sm:col-span-2">
                                        <span class="font-medium text-zinc-500 dark:text-zinc-400">Implements:</span>
                                        @foreach ($agent['implements'] as $impl)
                                            <flux:badge variant="outline" size="sm" class="ml-1">{{ $impl }}</flux:badge>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Methods --}}
                            <div>
                                <flux:heading size="sm" class="mb-2">Methoden</flux:heading>
                                <div class="space-y-1">
                                    @foreach ($agent['methods'] as $method => $desc)
                                        <div class="flex items-start gap-2 rounded px-2 py-1 text-sm odd:bg-zinc-50 dark:odd:bg-zinc-800">
                                            <code class="shrink-0 text-xs font-medium text-{{ $agent['color'] }}-600 dark:text-{{ $agent['color'] }}-400">{{ $method }}</code>
                                            <span class="text-zinc-500 dark:text-zinc-400">{{ $desc }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Schema --}}
                            @if ($agent['schema'])
                                <div>
                                    <flux:heading size="sm" class="mb-2">Output-Schema</flux:heading>
                                    <pre class="overflow-x-auto rounded-lg bg-zinc-950 p-4 text-xs text-green-400"><code>{{ $agent['schema'] }}</code></pre>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- CertificationResult Value Object --}}
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-wrap items-center gap-3 border-b border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:heading size="lg">CertificationResult</flux:heading>
                        <flux:badge color="zinc" size="sm">Value Object</flux:badge>
                    </div>
                    <div class="space-y-4 p-5">
                        <flux:text>Ergebnis der Resonanz-Zertifizierung durch certifyBlocks(). Kapselt alle Qualitaetsinformationen.</flux:text>
                        <div>
                            <flux:heading size="sm" class="mb-2">Properties</flux:heading>
                            <div class="space-y-1">
                                @php
                                    $certProps = [
                                        'bool $passed' => 'Ob die Qualitaetspruefung bestanden wurde (score >= 4.0 UND kein Hard-Cap)',
                                        'float $score' => 'Durchschnittlicher Overall-Score (1-5)',
                                        'string $critique' => 'Textuelle Kritik/Feedback fuer Correction-Loop',
                                        'bool $isCertified' => 'Resonanz-Zertifizierung (avg >= 4.5, kein Score < 4.0, kein Hard-Cap)',
                                        'array $vagueTerms' => 'Erkannte abstrakte Nominalisierungen',
                                        'bool|null $hardCapApplied' => 'Ob Hard-Cap Grund erkannt wurde (Dornen-Cross, Berater-Sprech, Ebenen-Bruch)',
                                        'string|null $hardCapReason' => 'Textuelle Erklaerung fuer Hard-Cap-Ausloesung',
                                        'int|null $empathyAlignment' => 'Empathy-Alignment-Score (1-5), null wenn kein EmpathyKernel',
                                        'array|null $mirrorTokensFound' => 'Erkannte Mirror-Tokens aus der Evaluation',
                                    ];
                                @endphp
                                @foreach ($certProps as $prop => $desc)
                                    <div class="flex items-start gap-2 rounded px-2 py-1 text-sm odd:bg-zinc-50 dark:odd:bg-zinc-800">
                                        <code class="shrink-0 text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ $prop }}</code>
                                        <span class="text-zinc-500 dark:text-zinc-400">{{ $desc }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="mt-2 text-xs text-zinc-400">Datei: app/Ai/Support/CertificationResult.php</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 5: DATENMODELL --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'datamodel'" x-cloak>
            <div class="space-y-6">

                {{-- ER Diagramm als Karten --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Entity-Relationship Uebersicht</flux:heading>
                    <flux:text class="mb-6">Alle Models und ihre Beziehungen im Kontext des Stage01WarmUpAgent.</flux:text>

                    <div class="grid gap-6 lg:grid-cols-2">
                        @php
                            $models = [
                                [
                                    'name' => 'Script',
                                    'file' => 'app/Models/Script.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'user_id' => 'FK User',
                                        'name' => 'string',
                                        'speech_type' => 'SpeechType Enum',
                                        'formality' => 'Formality Enum',
                                        'customer_mood' => 'CustomerMood Enum',
                                        'sales_tone' => 'SalesTone Enum',
                                        'industry_id' => 'FK Industry',
                                        'product_id' => 'FK Product',
                                        'target_audience_id' => 'FK TargetAudience',
                                        'customer_need' => 'CustomerNeed Enum',
                                        'fuchs_intensity' => 'int',
                                        'empathy_map_id' => 'FK EmpathyMap (nullable)',
                                        'status' => 'ScriptStatus Enum',
                                        'ai_provider, ai_model' => 'string',
                                    ],
                                    'relations' => ['hasMany: stages()', 'belongsToMany: beliefs()', 'belongsTo: industry(), product(), targetAudience(), user(), empathyMap()'],
                                ],
                                [
                                    'name' => 'ScriptStage',
                                    'file' => 'app/Models/ScriptStage.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'script_id' => 'FK Script',
                                        'name' => 'string',
                                        'stage_number' => 'int (1-12)',
                                        'status' => 'StageStatus Enum',
                                        'example_count' => 'int',
                                        'generated_text, reasoning' => 'text',
                                        'ai_provider, ai_model' => 'string',
                                        'prompt_tokens, completion_tokens' => 'int',
                                        'total_cost' => 'decimal',
                                        'empathy_kernel_snapshot' => 'JSON array (nullable)',
                                        'empathy_kernel_hash' => 'string (nullable)',
                                    ],
                                    'relations' => ['belongsTo: script()', 'hasMany: blocks(), generationLogs()'],
                                ],
                                [
                                    'name' => 'StageBlock',
                                    'file' => 'app/Models/StageBlock.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'script_stage_id' => 'FK ScriptStage',
                                        'block_type' => 'A|B|C|D',
                                        'label, content' => 'string',
                                        'belief_reference' => 'string (Quell-Belief)',
                                        'psychological_layer' => 'environment|experience|values',
                                        'is_deduced, is_user_edited' => 'boolean',
                                        'is_resonance_certified' => 'boolean',
                                        'detected_vague_terms' => 'JSON array',
                                        'sort_order' => 'int',
                                        'original_content' => 'text (Original vor User-Edit)',
                                        'fuchs_ritterschlag' => 'text (nullable, Zertifizierungs-Kommentar)',
                                        'embedding' => 'JSON array (Vektor-Embedding)',
                                    ],
                                    'relations' => ['belongsTo: stage()'],
                                ],
                                [
                                    'name' => 'Belief',
                                    'file' => 'app/Models/Belief.php',
                                    'color' => 'orange',
                                    'fields' => [
                                        'text' => 'string (der Glaubenssatz)',
                                        'scope' => 'BeliefScope: general|industry|product',
                                        'psychological_layer' => 'PsychologicalLayer Enum',
                                        'positive_reframe_logic' => 'text (nullable)',
                                        'industry_id' => 'FK Industry (nullable)',
                                        'product_id' => 'FK Product (nullable)',
                                        'user_id' => 'FK User (nullable)',
                                    ],
                                    'relations' => ['belongsToMany: scripts()', 'belongsTo: industry(), product(), user()'],
                                ],
                                [
                                    'name' => 'TargetAudience',
                                    'file' => 'app/Models/TargetAudience.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'name' => 'string',
                                        'role' => 'TargetAudienceRole Enum',
                                        'age_group' => 'AgeGroup Enum',
                                        'description' => 'text (nullable)',
                                        'user_id' => 'FK User (nullable)',
                                    ],
                                    'relations' => ['belongsTo: user()', 'hasMany: scripts()'],
                                ],
                                [
                                    'name' => 'GenerationLog',
                                    'file' => 'app/Models/GenerationLog.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'script_stage_id' => 'FK ScriptStage',
                                        'generation_type' => 'GenerationType Enum',
                                        'ai_provider, ai_model' => 'string',
                                        'prompt_tokens, completion_tokens' => 'int',
                                        'total_cost' => 'decimal',
                                        'duration_ms' => 'int',
                                    ],
                                    'relations' => ['belongsTo: scriptStage()'],
                                ],
                                [
                                    'name' => 'StageLibraryExample',
                                    'file' => 'app/Models/StageLibraryExample.php',
                                    'color' => 'blue',
                                    'fields' => [
                                        'stage_number' => 'int',
                                        'speech_type' => 'string',
                                        'example_number' => 'int',
                                        'block_a, block_b, block_c, block_d' => 'text',
                                        'full_text' => 'text',
                                        'category' => 'string (nullable)',
                                        'example_context' => 'text (nullable)',
                                        'psychological_layer' => 'string (nullable)',
                                    ],
                                    'relations' => [],
                                ],
                                [
                                    'name' => 'EmpathyMap',
                                    'file' => 'app/Models/EmpathyMap.php',
                                    'color' => 'rose',
                                    'fields' => [
                                        'user_id' => 'FK User (nullable)',
                                        'name, persona_name' => 'string',
                                        'age_range' => 'string (nullable)',
                                        'product, market' => 'string (nullable)',
                                        'buying_stage' => 'BuyingStage Enum',
                                        'data_sources' => 'text (nullable)',
                                        'trust, price_focus, risk_aversion, advice_need' => 'tinyInteger (1-5)',
                                        'sees, hears, says_does, thinks_feels, pains, gains, barriers, decision_criteria' => 'JSON array',
                                        'custom_notes, generated_summary' => 'text (nullable)',
                                        'ai_analysis' => 'JSON (nullable)',
                                        'is_template' => 'boolean',
                                        'template_key' => 'string (nullable, unique)',
                                    ],
                                    'relations' => ['belongsTo: user()', 'hasMany: scripts()'],
                                ],
                                [
                                    'name' => 'BenchmarkScenario',
                                    'file' => 'app/Models/BenchmarkScenario.php',
                                    'color' => 'emerald',
                                    'fields' => [
                                        'name, description' => 'string',
                                        'industry_id' => 'FK Industry',
                                        'product_id' => 'FK Product (nullable)',
                                        'target_audience_id' => 'FK TargetAudience (nullable)',
                                        'formality' => 'Formality Enum',
                                        'customer_mood' => 'CustomerMood Enum',
                                        'sales_tone' => 'SalesTone Enum',
                                        'speech_type' => 'SpeechType Enum',
                                        'example_count' => 'int (default 3)',
                                        'example_size' => 'ExampleSize Enum',
                                        'customer_need' => 'CustomerNeed Enum (nullable)',
                                        'empathy_kernel_fixture' => 'JSON array (nullable)',
                                        'is_seeded' => 'boolean',
                                    ],
                                    'relations' => ['belongsTo: industry(), product(), targetAudience()', 'belongsToMany: beliefs()', 'hasMany: runs()'],
                                ],
                                [
                                    'name' => 'BenchmarkRun',
                                    'file' => 'app/Models/BenchmarkRun.php',
                                    'color' => 'emerald',
                                    'fields' => [
                                        'benchmark_scenario_id' => 'FK BenchmarkScenario',
                                        'status' => 'BenchmarkRunStatus: Pending|Running|Completed|Failed',
                                        'selected_sizes' => 'JSON array ["kurz","mittel","lang"]',
                                    ],
                                    'relations' => ['belongsTo: scenario()', 'hasMany: results()'],
                                ],
                                [
                                    'name' => 'BenchmarkResult',
                                    'file' => 'app/Models/BenchmarkResult.php',
                                    'color' => 'emerald',
                                    'fields' => [
                                        'benchmark_run_id' => 'FK BenchmarkRun',
                                        'ai_provider, ai_model' => 'string (getestetes Model)',
                                        'example_size' => 'ExampleSize Enum',
                                        'status' => 'BenchmarkResultStatus',
                                        'prompt_tokens, completion_tokens' => 'int',
                                        'total_cost' => 'decimal',
                                        'duration_ms' => 'int',
                                        'generated_blocks' => 'JSON (A/B/C/D Blocks)',
                                        'quality_score' => 'decimal (0-5)',
                                        'quality_details' => 'JSON (5 Checks)',
                                        'user_rating' => 'decimal (1-5, nullable)',
                                        'started_at' => 'timestamp (nullable)',
                                        'raw_output' => 'JSON (nullable, vollstaendige AI-Response)',
                                        'error_message' => 'text (nullable)',
                                    ],
                                    'relations' => ['belongsTo: run()', 'hasMany: evaluations()'],
                                ],
                                [
                                    'name' => 'BenchmarkEvaluation',
                                    'file' => 'app/Models/BenchmarkEvaluation.php',
                                    'color' => 'emerald',
                                    'fields' => [
                                        'benchmark_result_id' => 'FK BenchmarkResult',
                                        'scores' => 'JSON (8 Dimensionen)',
                                        'summary' => 'text',
                                        'overall' => 'decimal (1-5)',
                                        'cost' => 'decimal',
                                        'provider, model' => 'string (Evaluator)',
                                        'tokens' => 'int',
                                    ],
                                    'relations' => ['belongsTo: result()', 'Unique: [result_id, provider, model]'],
                                ],
                            ];
                        @endphp

                        @foreach ($models as $model)
                            <div class="rounded-lg border border-{{ $model['color'] }}-300 dark:border-{{ $model['color'] }}-600">
                                <div class="flex items-center gap-2 border-b border-{{ $model['color'] }}-300 bg-{{ $model['color'] }}-50 px-4 py-2 dark:border-{{ $model['color'] }}-600 dark:bg-{{ $model['color'] }}-900/50">
                                    <flux:heading size="sm">{{ $model['name'] }}</flux:heading>
                                    <span class="text-xs text-zinc-400">{{ $model['file'] }}</span>
                                </div>
                                <div class="p-4">
                                    <div class="mb-3 space-y-0.5">
                                        @foreach ($model['fields'] as $field => $type)
                                            <div class="flex items-start gap-2 text-xs">
                                                <code class="shrink-0 font-medium text-zinc-700 dark:text-zinc-300">{{ $field }}</code>
                                                <span class="text-zinc-400">{{ $type }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="border-t border-zinc-100 pt-2 dark:border-zinc-800">
                                        @foreach ($model['relations'] as $rel)
                                            <div class="text-xs text-{{ $model['color'] }}-600 dark:text-{{ $model['color'] }}-400">{{ $rel }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Beziehungsdiagramm --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Beziehungsdiagramm (vereinfacht)</flux:heading>
                    <pre class="overflow-x-auto rounded-lg bg-zinc-950 p-6 text-xs leading-relaxed text-green-400"><code>
  Script-Erstellungs-Pfad                    Benchmark-Pfad
  ========================                    =======================

  User                                        User
    |                                           |
    v                                           v
  Script ----< ScriptStage                    BenchmarkScenario >---- Belief (pivot)
    |              |                               |
    |              v                               v
    |          StageBlock                      BenchmarkRun
    |              |                               |
    |              v (few-shot)                     v
    |          StageLibraryExample             BenchmarkResult
    |                                              |
    +---< Belief (pivot)                           v
    |                                         BenchmarkEvaluation
    v
  Industry                ScriptStage ----< GenerationLog
  Product
  TargetAudience

  Gemeinsame Entities:
  ====================
  Industry   <-- Script.industry_id  |  BenchmarkScenario.industry_id
  Product    <-- Script.product_id   |  BenchmarkScenario.product_id
  TargetAudience <-- Script.target_audience_id | BenchmarkScenario.target_audience_id
  Belief     <-- script_belief (pivot) | belief_benchmark_scenario (pivot)

  Legende:  ---< = hasMany   >---- = belongsToMany   <-- = belongsTo
                    </code></pre>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 6: ENUMS --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'enums'" x-cloak>
            <div class="space-y-6">
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Enum-Referenz</flux:heading>
                    <flux:text class="mb-6">Alle Enums die den Workflow des Stage01WarmUpAgent beeinflussen.</flux:text>

                    <div class="grid gap-6 lg:grid-cols-2">
                        @php
                            $enums = [
                                [
                                    'name' => 'PsychologicalLayer',
                                    'file' => 'app/Enums/PsychologicalLayer.php',
                                    'color' => 'purple',
                                    'impact' => 'Kernkonzept: Bestimmt die Reihenfolge und Tiefe der Wirklichkeiten',
                                    'cases' => [
                                        'Environment ("environment")' => 'Umwelt-Ebene, Block 1: Leichtes Ja, mueheloses Zustimmen',
                                        'Experience ("experience")' => 'Erfahrungs-Ebene, Block 2: Tieferes Ja, branchenspezifisch',
                                        'Values ("values")' => 'Werte-Ebene, Block 3: Verbindendes Ja, emotionale Bruecke',
                                    ],
                                ],
                                [
                                    'name' => 'SalesTone',
                                    'file' => 'app/Enums/SalesTone.php',
                                    'color' => 'amber',
                                    'impact' => 'Steuert Startsequenzen-Auswahl und Laengen-Vorgabe (rhythmMap) pro Layer',
                                    'cases' => [
                                        'Balanced' => 'Alle 41 Startsequenzen, ausgewogener Rhythmus',
                                        'Analytical ("Eulen-Fuchs")' => '7 faktenbasierte Startsequenzen, logisch',
                                        'Direct ("Jagd-Fuchs")' => '7 zielorientierte Startsequenzen, klar',
                                        'Empathetic ("Schmuser-Fuchs")' => '7 empathische Startsequenzen, beziehungsorientiert',
                                    ],
                                ],
                                [
                                    'name' => 'ExampleSize',
                                    'file' => 'app/Enums/ExampleSize.php',
                                    'color' => 'sky',
                                    'impact' => 'Laengen-Vorgabe fuer A+B+C+D Teile, gesteuert durch SalesTone::rhythmMap()',
                                    'cases' => [
                                        'Kurz ("kurz")' => 'Einzeiler: A 2-3 Worte, B 1 kurz, C ~10 Worte, D kurz',
                                        'Mittel ("mittel")' => 'Standard: A 2-4 Worte, B 1-2 Saetze, C 15-25 Worte, D 4 Worte',
                                        'Lang ("lang")' => 'Ausfuehrlich: A 3-6 Worte, B mehrteilig, C 30+ Worte, D 4 Worte',
                                    ],
                                ],
                                [
                                    'name' => 'Formality',
                                    'file' => 'app/Enums/Formality.php',
                                    'color' => 'teal',
                                    'impact' => 'Bestimmt Anrede-Form (Sie/Du) im gesamten generierten Text',
                                    'cases' => [
                                        'Sie' => 'Formelle Anrede. BenchmarkQualityChecker prueft auf Du-Woerter.',
                                        'Du' => 'Informelle Anrede. BenchmarkQualityChecker prueft auf Sie-Woerter.',
                                    ],
                                ],
                                [
                                    'name' => 'CustomerMood',
                                    'file' => 'app/Enums/CustomerMood.php',
                                    'color' => 'orange',
                                    'impact' => 'Beeinflusst Wortwahl, Wahrnehmungsbruecken-Technik und Tonalitaet',
                                    'cases' => [
                                        'Skeptisch' => 'Zweifelt, braucht Beweise. Passt zu: Charakter-Attribution',
                                        'Genervt' => 'Von Verkaufsversuchen genervt. Passt zu: Szenario-Aufbau',
                                        'Neugierig' => 'Offen, interessiert. Passt zu: Emotionaler Zustand',
                                        'Gleichgueltig' => 'Sieht keinen Bedarf',
                                        'Ueberfordert' => 'Von Optionen ueberwaeltigt',
                                        'UnterZeitdruck' => 'Wenig Zeit, will schnelle Antworten',
                                        'Aufgeschlossen' => 'Offen und positiv',
                                    ],
                                ],
                                [
                                    'name' => 'CustomerNeed',
                                    'file' => 'app/Enums/CustomerNeed.php',
                                    'color' => 'pink',
                                    'impact' => 'Steuert den BEDUERFNIS-KOMPASS im Agent-Prompt und triggered_need in der Evaluation',
                                    'cases' => [
                                        'Profit' => 'Was bringt mir das finanziell?',
                                        'Sicherheit' => 'Kann ich dem vertrauen?',
                                        'Komfort' => 'Wie einfach und bequem ist das?',
                                        'Ansehen' => 'Was denken andere ueber mich?',
                                        'Freude' => 'Fuehlt sich das richtig und gut an?',
                                    ],
                                ],
                                [
                                    'name' => 'SpeechType',
                                    'file' => 'app/Enums/SpeechType.php',
                                    'color' => 'cyan',
                                    'impact' => 'Bestimmt Gespraechskategorie (Telefon/POS) und Tonalitaets-Regeln',
                                    'cases' => [
                                        'Telefon-Kategorie' => 'TermineNeukunden, WeiterempfehlungenHolen, WeiterempfehlungenTerminieren, ...',
                                        'POS-Kategorie' => 'VerkaufsleitfadenPos, VerkaufsleitfadenKundenbesuch, VerkaufsleitfadenMesse',
                                    ],
                                ],
                                [
                                    'name' => 'BeliefScope',
                                    'file' => 'app/Enums/BeliefScope.php',
                                    'color' => 'violet',
                                    'impact' => 'Ordnet Beliefs den PsychologicalLayers zu + bestimmt Selektions-Prioritaet',
                                    'cases' => [
                                        'General (Prioritaet 2)' => 'Allgemeine Vorbehalte → Environment Layer',
                                        'Industry (Prioritaet 1)' => 'Branchenspezifische Bedenken → Experience Layer',
                                        'Product (Prioritaet 0, hoechste)' => 'Produktspezifische Bedenken → Values Layer',
                                    ],
                                ],
                                [
                                    'name' => 'AgeGroup',
                                    'file' => 'app/Enums/AgeGroup.php',
                                    'color' => 'lime',
                                    'impact' => 'Beeinflusst Sprachstil-Anpassung im Agent-Prompt',
                                    'cases' => [
                                        '18-29' => 'Moderne, frische Sprache, weniger formell',
                                        '30-39' => 'Professionell, zeitgemaess',
                                        '40-49' => 'Professionell, respektvoll, auf Augenhoehe',
                                        '50-59' => 'Respektvoll, erfahrungsbezogen',
                                        '60+' => 'Respektvoll, erfahrungsbezogen, wertschaetzend',
                                    ],
                                ],
                                [
                                    'name' => 'TargetAudienceRole',
                                    'file' => 'app/Enums/TargetAudienceRole.php',
                                    'color' => 'rose',
                                    'impact' => 'Beeinflusst Wahrnehmungsbruecken-Auswahl und Ansprache-Stil',
                                    'cases' => [
                                        'Entscheider' => 'Trifft finale Kaufentscheidung, kontrolliert Budget',
                                        'Beeinflusser' => 'Beeinflusst die Entscheidung',
                                        'Nutzer' => 'Nutzt das Produkt/die Dienstleistung',
                                    ],
                                ],
                                [
                                    'name' => 'ScriptStatus',
                                    'file' => 'app/Enums/ScriptStatus.php',
                                    'color' => 'blue',
                                    'impact' => 'Steuert den Lebenszyklus eines Scripts von Entwurf bis Fertigstellung',
                                    'cases' => [
                                        'Draft ("draft")' => 'Entwurf, noch nicht alle Stages generiert',
                                        'Generating ("generating")' => 'Generierung laeuft (Queue-Job aktiv)',
                                        'Complete ("complete")' => 'Alle Stages erfolgreich generiert',
                                        'Error ("error")' => 'Generierung fehlgeschlagen (nach Failover-Chain)',
                                    ],
                                ],
                                [
                                    'name' => 'StageStatus',
                                    'file' => 'app/Enums/StageStatus.php',
                                    'color' => 'blue',
                                    'impact' => 'Steuert den Lebenszyklus einer einzelnen Script-Stage',
                                    'cases' => [
                                        'Pending ("pending")' => 'Erstellt, wartet auf Generierung',
                                        'Generating ("generating")' => 'AI-Generierung laeuft',
                                        'Generated ("generated")' => 'Erfolgreich generiert, Blocks vorhanden',
                                        'Edited ("edited")' => 'Manuell vom User bearbeitet',
                                    ],
                                ],
                                [
                                    'name' => 'BenchmarkRunStatus',
                                    'file' => 'app/Enums/BenchmarkRunStatus.php',
                                    'color' => 'emerald',
                                    'impact' => 'Steuert den Lebenszyklus eines Benchmark-Laufs',
                                    'cases' => [
                                        'Pending ("pending")' => 'Erstellt, noch nicht gestartet',
                                        'Running ("running")' => 'Mindestens ein Result wird generiert',
                                        'Completed ("completed")' => 'Alle Results fertig (mindestens einer erfolgreich)',
                                        'Failed ("failed")' => 'Alle Results fehlgeschlagen',
                                    ],
                                ],
                                [
                                    'name' => 'BenchmarkResultStatus',
                                    'file' => 'app/Enums/BenchmarkResultStatus.php',
                                    'color' => 'emerald',
                                    'impact' => 'Steuert den Status eines einzelnen Benchmark-Ergebnisses',
                                    'cases' => [
                                        'Pending ("pending")' => 'Erstellt, wartet auf Ausfuehrung',
                                        'Running ("running")' => 'AI-Generierung laeuft',
                                        'Completed ("completed")' => 'Erfolgreich generiert mit quality_score',
                                        'Failed ("failed")' => 'Fehlgeschlagen (Timeout oder Provider-Fehler)',
                                        'Error ("error")' => 'Schwerwiegender Fehler (Exception)',
                                    ],
                                ],
                                [
                                    'name' => 'GenerationType',
                                    'file' => 'app/Enums/GenerationType.php',
                                    'color' => 'amber',
                                    'impact' => 'Kategorisiert den Typ einer AI-Generierung fuer GenerationLog-Tracking',
                                    'cases' => [
                                        'Initial ("initial")' => 'Erste Generierung einer Stage',
                                        'StageRegen ("stage_regen")' => 'Komplette Stage-Neugenerierung',
                                        'ExampleRegen ("example_regen")' => 'Einzelnes Beispiel (Wirklichkeit) neu generiert',
                                        'BlockRegen ("block_regen")' => 'Einzelner Block (A/B/C/D) neu generiert',
                                    ],
                                ],
                                [
                                    'name' => 'BuyingStage',
                                    'file' => 'app/Enums/BuyingStage.php',
                                    'color' => 'rose',
                                    'impact' => 'Steuert Kaufprozess-Phase in EmpathyMap - beeinflusst Empathy-Analyse und Szenen-Generierung',
                                    'cases' => [
                                        'Erstinformation' => 'Kunde informiert sich erstmals ueber das Thema',
                                        'Vergleich ("Vergleichsphase")' => 'Kunde vergleicht aktiv verschiedene Anbieter',
                                        'Evaluation ("Konkrete Evaluation")' => 'Kunde evaluiert konkret eine Loesung',
                                        'Entscheidung ("Kurz vor Entscheidung")' => 'Kunde steht kurz vor der Kaufentscheidung',
                                        'Bestandskunde ("Bestandskunde / Erneuerung")' => 'Bestandskunde, Vertragsverlaengerung oder Upsell',
                                    ],
                                ],
                                [
                                    'name' => 'EvidenceLevel',
                                    'file' => 'app/Enums/EvidenceLevel.php',
                                    'color' => 'lime',
                                    'impact' => 'Bewertet Evidenz-Grad in EmpathyMap-Analysen - zeigt Zuverlaessigkeit der Daten an',
                                    'cases' => [
                                        'Beobachtet (green)' => 'Direkt beobachtete oder durch Daten belegte Erkenntnis',
                                        'Wahrscheinlich (yellow)' => 'Hohe Wahrscheinlichkeit basierend auf Erfahrungswerten',
                                        'Annahme (orange)' => 'Hypothese ohne direkte Validierung',
                                    ],
                                ],
                            ];
                        @endphp

                        @foreach ($enums as $enum)
                            <div class="rounded-lg border border-zinc-200 dark:border-zinc-700" x-data="{ open: true }">
                                <div class="flex cursor-pointer items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-700" @click="open = !open">
                                    <div class="flex items-center gap-2">
                                        <flux:badge color="{{ $enum['color'] }}" size="sm">Enum</flux:badge>
                                        <flux:heading size="sm">{{ $enum['name'] }}</flux:heading>
                                    </div>
                                    <svg :class="open && 'rotate-180'" class="size-4 text-zinc-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                                <div x-show="open" x-collapse class="p-4">
                                    <flux:text size="sm" class="mb-3 rounded bg-{{ $enum['color'] }}-50 p-2 dark:bg-{{ $enum['color'] }}-950/20">
                                        <strong>Einfluss:</strong> {{ $enum['impact'] }}
                                    </flux:text>
                                    <div class="space-y-1">
                                        @foreach ($enum['cases'] as $case => $desc)
                                            <div class="flex items-start gap-2 text-sm">
                                                <code class="shrink-0 rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-medium dark:bg-zinc-800">{{ $case }}</code>
                                                <span class="text-zinc-500 dark:text-zinc-400">{{ $desc }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="mt-2 text-xs text-zinc-400">{{ $enum['file'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 7: A+B+C+D FORMEL --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'formula'" x-cloak>
            <div class="space-y-6">

                {{-- Formel-Uebersicht --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">A+B+C+D Syntax-Formel</flux:heading>
                    <flux:text class="mb-6">Jede "unbestreitbare Wirklichkeit" folgt exakt dieser Formel. Die Formel ist das Herzstuck der kybernetischen Verkaufstechnik.</flux:text>

                    {{-- Visual Formula --}}
                    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @php
                            $parts = [
                                ['A', 'Startsequenz', 'sky', 'Vermutungsrahmen - Oeffnet die Frage sanft', '41 vordefinierte Sequenzen, tone-abhaengig. z.B. "Vermutlich", "Eventuell", "Kommt es Ihnen nicht manchmal auch so vor, dass..."'],
                                ['B', 'Wahrnehmungsbruecke', 'teal', 'Emotionale Szene zwischen A und C', '3 Techniken: Erfahrungs-Szenario, Wunsch-Szenario, Alltags-Szenario'],
                                ['C', 'Volksglaubenssatz', 'orange', 'Branchenspezifisch - was die Masse glaubt', 'MUSS sich aus einem Belief ableiten. belief_reference Pflichtfeld. Keine Halluzination erlaubt.'],
                                ['D', 'Bestaetigungstag', 'violet', 'Holt die Bestaetigung ein', '4 Optionen: "oder?", "nicht wahr?", "stimmt\'s?", "sehe ich das richtig?"'],
                            ];
                        @endphp

                        @foreach ($parts as [$letter, $label, $color, $desc, $detail])
                            <div class="rounded-lg border-2 border-{{ $color }}-300 bg-{{ $color }}-50/50 p-4 dark:border-{{ $color }}-500/60 dark:bg-{{ $color }}-950/30">
                                <div class="mb-2 flex items-center gap-2">
                                    <span class="flex size-10 items-center justify-center rounded-lg bg-{{ $color }}-600 text-lg font-bold text-white">{{ $letter }}</span>
                                    <flux:heading size="sm">{{ $label }}</flux:heading>
                                </div>
                                <flux:text size="sm" class="mb-2">{{ $desc }}</flux:text>
                                <flux:text size="sm" class="text-zinc-500">{{ $detail }}</flux:text>
                            </div>
                        @endforeach
                    </div>

                    {{-- Zusammengesetztes Beispiel --}}
                    <flux:heading size="base" class="mb-3">Beispiel einer vollstaendigen Wirklichkeit</flux:heading>
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-6 dark:border-zinc-700 dark:bg-zinc-800">
                        <div class="space-y-3">
                            <div class="flex items-start gap-3">
                                <flux:badge color="sky" class="mt-0.5 shrink-0">A</flux:badge>
                                <span class="italic text-zinc-700 dark:text-zinc-300">"Vermutlich"</span>
                            </div>
                            <div class="ml-6 border-l-2 border-zinc-300 pl-4 dark:border-zinc-600">
                                <div class="flex items-start gap-3">
                                    <flux:badge color="teal" class="mt-0.5 shrink-0">B</flux:badge>
                                    <span class="italic text-zinc-700 dark:text-zinc-300">"haben Sie sich an uns gewandt, weil Sie auf der Suche nach"</span>
                                </div>
                            </div>
                            <div class="ml-12 border-l-2 border-zinc-300 pl-4 dark:border-zinc-600">
                                <div class="flex items-start gap-3">
                                    <flux:badge color="orange" class="mt-0.5 shrink-0">C</flux:badge>
                                    <span class="italic text-zinc-700 dark:text-zinc-300">"einem wirklich guten Angebot sind"</span>
                                </div>
                                <div class="mt-1 ml-8 text-xs text-zinc-400">
                                    belief_reference: "zu viele schlechte Angebote am Markt"
                                </div>
                            </div>
                            <div class="ml-16 border-l-2 border-zinc-300 pl-4 dark:border-zinc-600">
                                <div class="flex items-start gap-3">
                                    <flux:badge color="violet" class="mt-0.5 shrink-0">D</flux:badge>
                                    <span class="italic text-zinc-700 dark:text-zinc-300">"oder?"</span>
                                </div>
                            </div>
                        </div>

                        <flux:separator class="my-4" />

                        <div class="rounded bg-zinc-100 p-3 dark:bg-zinc-900">
                            <flux:text size="sm" class="italic">
                                "Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?"
                            </flux:text>
                            <flux:text size="sm" class="mt-2 text-zinc-400">
                                Layer: Environment | Belief-Scope: General | Gedankenlesen-Effekt: Woher weiss der das ueber mich?
                            </flux:text>
                        </div>
                    </div>
                </div>

                {{-- Kybernetische Kette --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Kybernetische Kette - Dramaturgie</flux:heading>
                    <flux:text class="mb-6">Die Wirklichkeiten folgen einer psychologischen Steigerungslogik von aussen nach innen.</flux:text>

                    <div class="flex flex-col gap-4 lg:flex-row">
                        @php
                            $chain = [
                                ['Block 1', 'Umwelt-Ebene', 'sky', 'Leichtes Ja - muehelos zustimmen', 'General Beliefs (allgemeine Vorbehalte)', 'Aeussere Umstaende die jeder kennt'],
                                ['Block 2', 'Erfahrungs-Ebene', 'amber', 'Tieferes Ja - branchenspezifisch', 'Industry Beliefs (branchenspezifische Bedenken)', 'Persoenliche Erfahrungen des Kunden'],
                                ['Block 3', 'Werte-Ebene', 'rose', 'Verbindendes Ja - emotionale Bruecke', 'Product Beliefs (produktspezifische Bedenken)', 'Tiefe Ueberzeugungen und Werte'],
                            ];
                        @endphp

                        @foreach ($chain as $i => [$block, $layer, $color, $goal, $source, $depth])
                            <div class="flex grow items-start gap-3 lg:flex-col">
                                <div class="grow rounded-lg border-2 border-{{ $color }}-300 bg-{{ $color }}-50/50 p-4 dark:border-{{ $color }}-500/60 dark:bg-{{ $color }}-950/30">
                                    <flux:badge color="{{ $color }}" size="sm">{{ $block }}</flux:badge>
                                    <flux:heading size="sm" class="mt-2">{{ $layer }}</flux:heading>
                                    <div class="mt-2 space-y-1 text-sm text-zinc-600 dark:text-zinc-400">
                                        <div><strong>Ziel:</strong> {{ $goal }}</div>
                                        <div><strong>Quelle:</strong> {{ $source }}</div>
                                        <div><strong>Tiefe:</strong> {{ $depth }}</div>
                                    </div>
                                </div>
                                @if ($i < 2)
                                    <div class="hidden text-3xl text-zinc-300 dark:text-zinc-600 lg:block">&rarr;</div>
                                    <div class="text-xl text-zinc-300 dark:text-zinc-600 lg:hidden">&darr;</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Wahrnehmungsbruecken --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">3 Wahrnehmungsbruecken-Techniken (Teil B)</flux:heading>
                    <div class="grid gap-4 sm:grid-cols-3">
                        @php
                            $bridges = [
                                ['Erfahrungs-Szenario', 'Fragt nach konkreter Vergangenheitserfahrung oder bekannter Situation', '"kennen Sie das, wenn man hin und wieder..."', 'Skeptische oder erfahrene Kunden'],
                                ['Wunsch-Szenario', 'Malt ein erstrebenswertes Bild oder Wunschzustand', '"sich wuenschen, dass..."', 'Neugierige oder aufgeschlossene Kunden'],
                                ['Alltags-Szenario', 'Baut eine alltaegliche, nachfuehlbare Szene auf', '"im Alltag manchmal das Gefuehl haben,..."', 'Genervte oder ueberforderte Kunden'],
                            ];
                        @endphp

                        @foreach ($bridges as [$name, $desc, $example, $fitFor])
                            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <flux:heading size="sm">{{ $name }}</flux:heading>
                                <flux:text size="sm" class="mt-1">{{ $desc }}</flux:text>
                                <div class="mt-2 rounded bg-zinc-100 p-2 text-xs italic text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">{{ $example }}</div>
                                <flux:text size="sm" class="mt-2 text-zinc-400">Passt bei: {{ $fitFor }}</flux:text>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 8: QUALITAETSPIPELINE --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'quality'" x-cloak>
            <div class="space-y-6">

                {{-- Uebersicht --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Qualitaetspipeline</flux:heading>
                    <flux:text class="mb-6">Zwei Qualitaetssicherungs-Stufen: Automatischer Strukturcheck + KI-basierte Blind-Evaluation.</flux:text>

                    <div class="grid gap-6 lg:grid-cols-2">
                        {{-- Stufe 1: BenchmarkQualityChecker --}}
                        <div class="rounded-lg border-2 border-green-200 p-5 dark:border-green-800">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white">1</span>
                                <flux:heading size="base">BenchmarkQualityChecker</flux:heading>
                            </div>
                            <flux:text size="sm" class="mb-3">Automatischer Strukturcheck - 7 binaere Pruefungen (bestanden/nicht bestanden). Score = Anzahl bestandener Checks (0-7).</flux:text>
                            <div class="space-y-2">
                                @php
                                    $checks = [
                                        ['checkValidJson()', 'Alle Blocks haben block_type und content'],
                                        ['checkAbcdStructure()', 'Blocks kommen in 4er-Gruppen [A, B, C, D]'],
                                        ['checkFormality()', 'Konsistente Sie/Du Anrede (keine Mischung)'],
                                        ['checkBeliefReference()', 'C-Blocks referenzieren Beliefs (3+ Wort-Overlap)'],
                                        ['checkBlockCount()', 'Total Blocks = exampleCount x 4'],
                                        ['checkCausalHinge()', 'B&rarr;C haben Kausal-Scharnier ("weil", "denn", "da", "damit")'],
                                        ['checkForbiddenTerms()', 'Keine Berater-Sprech Woerter ("optimieren", "implementieren", "Expertise", "Mehrwert")'],
                                    ];
                                @endphp
                                @foreach ($checks as [$method, $desc])
                                    <div class="flex items-start gap-2 rounded bg-green-50 p-2 text-sm dark:bg-green-950/20">
                                        <span class="mt-0.5 text-green-500">&#10003;</span>
                                        <div>
                                            <code class="text-xs font-medium text-green-700 dark:text-green-400">{{ $method }}</code>
                                            <div class="text-zinc-500 dark:text-zinc-400">{{ $desc }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 text-xs text-zinc-400">Datei: app/Services/BenchmarkQualityChecker.php</div>
                        </div>

                        {{-- Stufe 1b: enforceHardCaps --}}
                        <div class="rounded-lg border-2 border-amber-200 p-5 dark:border-amber-800 lg:col-span-2">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-full bg-amber-600 text-sm font-bold text-white">1b</span>
                                <flux:heading size="base">PHP-Sanitizer: enforceHardCaps()</flux:heading>
                            </div>
                            <flux:text size="sm" class="mb-3">Semantische K.O.-Pruefung nach QualityEvaluatorAgent. Erkennt Muster die der AI-Evaluator uebersehen koennte. Bei Violation: Score-Cap auf 1.5-2.0.</flux:text>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @php
                                    $hardCaps = [
                                        ['Dornen-Cross-Match', 'amber', 'PsychologicalThornMap::findViolation() prueft C-Blocks gegen Belief-Dornen. Max Score: 1.5'],
                                        ['Berater-Sprech', 'amber', 'FuchsVokabular::forbiddenTermsPattern() prueft alle Blocks auf verbotene Fachwoerter. Max Score: 2.0'],
                                        ['Ebenen-Bruch', 'amber', 'EbenenResonanz::forbiddenWordsPattern() prueft Layer-spezifische verbotene Woerter. Max Score: 1.5'],
                                    ];
                                @endphp
                                @foreach ($hardCaps as [$hcName, $hcColor, $hcDesc])
                                    <div class="rounded bg-{{ $hcColor }}-50 p-2 text-sm dark:bg-{{ $hcColor }}-950/20">
                                        <span class="font-medium text-{{ $hcColor }}-700 dark:text-{{ $hcColor }}-400">{{ $hcName }}</span>
                                        <div class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $hcDesc }}</div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 text-xs text-zinc-400">Datei: app/Services/BenchmarkQualityChecker.php (enforceHardCaps)</div>
                        </div>

                        {{-- Stufe 2: QualityEvaluatorAgent --}}
                        <div class="rounded-lg border-2 border-red-200 p-5 dark:border-red-800">
                            <div class="mb-4 flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-full bg-red-600 text-sm font-bold text-white">2</span>
                                <flux:heading size="base">QualityEvaluatorAgent (KI)</flux:heading>
                            </div>
                            <flux:text size="sm" class="mb-3">KI-basierte Blind-Evaluation. 9 Dimensionen auf 1-5 Skala + 2 bedingte. Temperature: 0.3 (deterministisch). Gewichtet wenn EmpathyKernel vorhanden.</flux:text>
                            <div class="space-y-2">
                                @php
                                    $criteria = [
                                        ['gedankenlesen_effekt', 'Gedankenlesen-Effekt', 'Woher weiss der das ueber mich? (1.5x gewichtet bei Empathy)'],
                                        ['belief_stimmigkeit', 'Belief-Stimmigkeit', 'Passt der Belief natuerlich?'],
                                        ['natuerlichkeit', 'Natuerlichkeit', 'Gesprochenes Deutsch vs. Behoerdenbrief?'],
                                        ['zielgruppen_passung', 'Zielgruppen-Passung', 'Ton passend fuer Alter/Rolle?'],
                                        ['dramaturgie', 'Dramaturgie', 'Emotionale Eskalation ueber 3 Wirklichkeiten? (1.5x gewichtet bei Empathy)'],
                                        ['formeltreue', 'Formeltreue', 'Perfekte A+B+C+D Struktur?'],
                                        ['kybernetische_reihenfolge', 'Kybernetische Reihenfolge', 'Environment &rarr; Experience &rarr; Values?'],
                                        ['reframe_qualitaet', 'Reframe-Qualitaet', 'Negativen Belief positiv transformiert?'],
                                        ['ebenen_kalibrierung', 'Ebenen-Kalibrierung', 'Klares 3-Stufen-Gefaelle: Umwelt=kuehler Beobachter, Prozess=pragmatischer Macher, Werte=weiser Verbuendeter'],
                                        ['empathy_alignment', 'Empathy-Alignment (bedingt)', 'Nur wenn EmpathyKernel: Wie gut aligned Textstruktur mit Kundenaengsten? (1.5x gewichtet)'],
                                        ['mirror_tokens_found', 'Mirror-Tokens (bedingt)', 'Nur wenn EmpathyKernel: Wurden psychologische Spiegel-Tokens erkannt?'],
                                    ];
                                @endphp
                                @foreach ($criteria as [$key, $label, $desc])
                                    <div class="flex items-start gap-2 rounded bg-red-50 p-2 text-sm dark:bg-red-950/20">
                                        <span class="mt-0.5 text-xs font-mono text-red-400">{{ $key }}</span>
                                        <div>
                                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</span>
                                            <span class="ml-1 text-zinc-500 dark:text-zinc-400">- {{ $desc }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 text-xs text-zinc-400">Datei: app/Ai/Agents/QualityEvaluatorAgent.php</div>
                        </div>
                    </div>
                </div>

                {{-- Zertifizierung --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Resonanz-Zertifizierung</flux:heading>
                    <flux:text class="mb-4">Die hoechste Qualitaetsstufe - wird nur vergeben wenn alle Bedingungen gleichzeitig erfuellt sind.</flux:text>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="rounded-lg border border-amber-200 bg-amber-50/50 p-4 text-center dark:border-amber-800 dark:bg-amber-950/20">
                            <div class="text-3xl font-bold text-amber-600">&ge; 4.5</div>
                            <flux:text size="sm" class="mt-1">Durchschnittlicher Overall-Score</flux:text>
                        </div>
                        <div class="rounded-lg border border-amber-200 bg-amber-50/50 p-4 text-center dark:border-amber-800 dark:bg-amber-950/20">
                            <div class="text-3xl font-bold text-amber-600">&#10003;</div>
                            <flux:text size="sm" class="mt-1">syntax_valid = true</flux:text>
                        </div>
                        <div class="rounded-lg border border-amber-200 bg-amber-50/50 p-4 text-center dark:border-amber-800 dark:bg-amber-950/20">
                            <div class="text-3xl font-bold text-amber-600">&ge; 4.0</div>
                            <flux:text size="sm" class="mt-1">Kein einzelner Score unter 4.0</flux:text>
                        </div>
                    </div>
                </div>

                {{-- REJECT-Kriterien --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">REJECT-Kriterien (maximal 1-2 Punkte)</flux:heading>
                    <flux:text class="mb-4">Bei Auftreten einer dieser Bedingungen werden maximal 1 bis 2 Punkte im Overall-Score vergeben. 8 Standard-Regeln + 2 bedingte Empathy-Regeln.</flux:text>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @php
                            $rejects = [
                                ['#1 Dornen-Verletzung', 'C-Teil plappert negative Reizwoerter aus dem Belief nach statt positiv umzuformulieren'],
                                ['#2 Szenario-Verweigerung', 'B-Teil ohne echte Szene - nur ein Fuellwort statt nachfuehlbarer Wahrnehmungsbruecke'],
                                ['#3 Angst-Trigger', 'Block provoziert eine "Nein"-Antwort oder laesst Bedenken negativ stehen'],
                                ['#4 Struktur-Bruch', 'Blocks in falscher Reihenfolge (z.B. Values vor Environment)'],
                                ['#5 Scharnier-Bruch', 'Keine kausalen Scharniere (weil/denn/da) zwischen B und C'],
                                ['#6 Berater-Sprech', 'Enthaelt Woerter wie "optimieren", "implementieren", "Expertise", "Mehrwert"'],
                                ['#7 Ebenen-Bruch', 'Temperatur-Gefaelle verletzt: Block 1 zu nah, Block 3 zu sachlich'],
                                ['#8 Sicherheits-Gradient', 'Block 1 nutzt "Sie" statt "man", Block 3 nutzt "man" statt "Sie"'],
                            ];
                        @endphp
                        @foreach ($rejects as [$title, $desc])
                            <div class="rounded-lg border border-red-200 bg-red-50/50 p-4 dark:border-red-800 dark:bg-red-950/20">
                                <flux:heading size="sm" class="text-red-700 dark:text-red-400">{{ $title }}</flux:heading>
                                <flux:text size="sm" class="mt-1">{{ $desc }}</flux:text>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Vague Terms Radar --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Vague Terms Radar</flux:heading>
                    <flux:text class="mb-4">Erkennt abstrakte Nominalisierungen die in Verkaufstexten zu unspezifisch sind. Erkannte Terme werden auf StageBlock.detected_vague_terms gespeichert.</flux:text>

                    <div class="flex flex-wrap gap-2">
                        @foreach (['Qualitaet', 'Service', 'Sicherheit', 'Innovation', 'Nachhaltigkeit', 'zeitnah'] as $term)
                            <flux:badge variant="outline" color="amber" size="sm">{{ $term }}</flux:badge>
                        @endforeach
                        <flux:badge variant="outline" color="zinc" size="sm">... und weitere</flux:badge>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 9: CODE-TRACE (12 BLOCKS) --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'trace'" x-cloak>
            <div class="space-y-6">

                {{-- Intro --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Code-Trace: Wie 3 Wirklichkeiten (12 Blocks) entstehen</flux:heading>
                    <flux:text>
                        Exakter Execution-Pfad Zeile fuer Zeile - von der User-Aktion bis zu den 12 gespeicherten Blocks.
                        Jeder Schritt zeigt die ausfuehrende Methode, den Code-Auszug und das Ergebnis.
                    </flux:text>
                </div>

                {{-- ================================================================ --}}
                {{-- VISUAL: 12-Block-Diagramm --}}
                {{-- ================================================================ --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Block-Diagramm: Was die AI zurueckgibt</flux:heading>
                    <flux:text class="mb-6">Bei <code>exampleCount = 3</code> generiert die AI genau 12 Blocks - 4 pro Wirklichkeit, organisiert nach psychologischer Ebene.</flux:text>

                    <div class="space-y-4">
                        @php
                            $wirklichkeiten = [
                                [
                                    'nr' => 1,
                                    'layer' => 'Environment',
                                    'layerLabel' => 'Umwelt-Ebene',
                                    'color' => 'sky',
                                    'belief' => 'Zu viele schlechte Angebote am Markt',
                                    'scope' => 'General',
                                    'blocks' => [
                                        ['A', 'Startsequenz', '"Vermutlich"', 0],
                                        ['B', 'Wahrnehmung', '"haben Sie sich an uns gewandt, weil Sie auf der Suche nach"', 1],
                                        ['C', 'Volksglaubenssatz', '"einem wirklich guten Angebot sind"', 2],
                                        ['D', 'Bestaetigungstag', '"oder?"', 3],
                                    ],
                                ],
                                [
                                    'nr' => 2,
                                    'layer' => 'Experience',
                                    'layerLabel' => 'Erfahrungs-Ebene',
                                    'color' => 'amber',
                                    'belief' => 'Schwer den richtigen Anbieter zu finden',
                                    'scope' => 'Industry',
                                    'blocks' => [
                                        ['A', 'Startsequenz', '"Eventuell"', 4],
                                        ['B', 'Wahrnehmung', '"sind Sie ja schon einmal auf Anbieter gestossen, die viel zu schnell ein Angebot unterbreiten, ohne sich im Klaren zu sein,"', 5],
                                        ['C', 'Volksglaubenssatz', '"was Ihnen wirklich wichtig ist"', 6],
                                        ['D', 'Bestaetigungstag', '"sehe ich das richtig?"', 7],
                                    ],
                                ],
                                [
                                    'nr' => 3,
                                    'layer' => 'Values',
                                    'layerLabel' => 'Werte-Ebene',
                                    'color' => 'rose',
                                    'belief' => 'Qualitaet stimmt oft nicht mit dem Preis ueberein',
                                    'scope' => 'Product',
                                    'blocks' => [
                                        ['A', 'Startsequenz', '"Ich waere jetzt ueberhaupt nicht ueberrascht, wenn"', 8],
                                        ['B', 'Wahrnehmung', '"Sie gerade aus diesen Gruenden besonders sicher sein moechten,"', 9],
                                        ['C', 'Volksglaubenssatz', '"den richtigen Anbieter gefunden zu haben"', 10],
                                        ['D', 'Bestaetigungstag', '"nicht wahr?"', 11],
                                    ],
                                ],
                            ];
                            $blockColors = ['A' => 'sky', 'B' => 'teal', 'C' => 'orange', 'D' => 'violet'];
                        @endphp

                        @foreach ($wirklichkeiten as $w)
                            <div class="rounded-lg border-2 border-{{ $w['color'] }}-300 dark:border-{{ $w['color'] }}-500/60">
                                {{-- Header --}}
                                <div class="flex flex-wrap items-center gap-2 border-b border-{{ $w['color'] }}-300 bg-{{ $w['color'] }}-50 px-4 py-2.5 dark:border-{{ $w['color'] }}-500/60 dark:bg-{{ $w['color'] }}-900/50">
                                    <span class="flex size-7 items-center justify-center rounded-full bg-{{ $w['color'] }}-600 text-xs font-bold text-white">{{ $w['nr'] }}</span>
                                    <flux:heading size="sm">Wirklichkeit {{ $w['nr'] }}: {{ $w['layerLabel'] }}</flux:heading>
                                    <flux:badge color="{{ $w['color'] }}" size="sm" variant="outline">{{ $w['layer'] }}</flux:badge>
                                    <flux:badge color="zinc" size="sm" variant="outline">Scope: {{ $w['scope'] }}</flux:badge>
                                </div>

                                {{-- Belief-Referenz --}}
                                <div class="border-b border-{{ $w['color'] }}-200 bg-{{ $w['color'] }}-50/30 px-4 py-2 text-sm dark:border-{{ $w['color'] }}-700/40 dark:bg-{{ $w['color'] }}-950/20">
                                    <span class="font-medium text-zinc-500 dark:text-zinc-400">Quell-Belief:</span>
                                    <span class="ml-1 italic text-zinc-700 dark:text-zinc-300">"{{ $w['belief'] }}"</span>
                                </div>

                                {{-- 4 Blocks --}}
                                <div class="grid gap-px bg-zinc-200 sm:grid-cols-4 dark:bg-zinc-700">
                                    @foreach ($w['blocks'] as [$type, $label, $content, $sort])
                                        <div class="flex flex-col bg-white p-3 dark:bg-zinc-900">
                                            <div class="mb-1.5 flex items-center gap-1.5">
                                                <span class="flex size-6 items-center justify-center rounded bg-{{ $blockColors[$type] }}-600 text-xs font-bold text-white">{{ $type }}</span>
                                                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                                                <span class="ml-auto rounded bg-zinc-100 px-1 py-0.5 font-mono text-[10px] text-zinc-400 dark:bg-zinc-800">sort:{{ $sort }}</span>
                                            </div>
                                            <span class="text-sm italic leading-snug text-zinc-700 dark:text-zinc-300">{{ $content }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        {{-- Zusammenfassung --}}
                        <div class="flex items-center gap-4 rounded-lg bg-zinc-100 p-4 dark:bg-zinc-800">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-zinc-700 dark:text-zinc-200">12</div>
                                <div class="text-xs text-zinc-500">Blocks total</div>
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                = 3 Wirklichkeiten &times; 4 Blocks (A+B+C+D)
                                &nbsp;&bull;&nbsp; sort_order global aufsteigend: <code class="text-xs">0,1,2,3 | 4,5,6,7 | 8,9,10,11</code>
                                &nbsp;&bull;&nbsp; psychological_layer steigert sich: <code class="text-xs">environment &rarr; experience &rarr; values</code>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- EXECUTION TRACE: Schritt fuer Schritt --}}
                {{-- ================================================================ --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Execution-Trace: Zeile fuer Zeile</flux:heading>
                    <flux:text class="mb-6">Exakte Reihenfolge aller Methodenaufrufe mit Code-Auszuegen und Datenfluss.</flux:text>

                    <div class="space-y-0">
                        @php
                            $trace = [
                                [
                                    'nr' => 1,
                                    'title' => 'Job wird getriggert',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:27-30',
                                    'color' => 'amber',
                                    'code' => '$script = $this->stage->script;' . "\n" . '$providerService = app(AiProviderService::class);',
                                    'explain' => 'Das Script-Model wird aus der ScriptStage-Beziehung geladen. Die Stage hat example_count (z.B. 3) und stage_number (1).',
                                    'data_in' => 'ScriptStage (stage_number=1, example_count=3, status=Generating)',
                                    'data_out' => 'Script Model mit allen Relations (beliefs, industry, product, targetAudience)',
                                ],
                                [
                                    'nr' => 2,
                                    'title' => 'Failover-Chain aufbauen',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:34-46',
                                    'color' => 'amber',
                                    'code' => '$primaryProvider = $script->ai_provider ?: config(\'ai.default\');' . "\n" . '$attempts = collect([[\'provider\' => $primaryProvider, \'model\' => $primaryModel]]);' . "\n" . '// + Failover-Provider anhaengen',
                                    'explain' => 'Der primaere Provider kommt aus dem Script. Falls dieser fehlschlaegt, werden alternative Provider als Fallback verwendet.',
                                    'data_in' => 'Script.ai_provider (z.B. "anthropic"), Script.ai_model (z.B. "claude-sonnet-4-6")',
                                    'data_out' => 'Attempts Collection: [{provider: "anthropic", model: "claude-sonnet-4-6"}, ...]',
                                ],
                                [
                                    'nr' => 3,
                                    'title' => 'Orchestrator aufrufen',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:67-72',
                                    'color' => 'amber',
                                    'code' => '$result = $orchestrator->generate(' . "\n" . '    $script,' . "\n" . '    $this->stage->stage_number,  // 1' . "\n" . '    $this->stage->example_count ?? 3,' . "\n" . '    $correctionFeedback,          // null oder Feedback-Text' . "\n" . ');',
                                    'explain' => 'Der ScriptOrchestratorAgent wird mit Script, Stage-Nummer, Beispielanzahl und optionalem Correction-Feedback aufgerufen. Ab hier uebernimmt der Orchestrator.',
                                    'data_in' => 'Script, stageNumber=1, exampleCount=3, correctionFeedback=null',
                                    'data_out' => 'Weiter zu ScriptOrchestratorAgent::generate()',
                                ],
                                [
                                    'nr' => 4,
                                    'title' => 'Agent aufloesen (Factory)',
                                    'actor' => 'ScriptOrchestratorAgent',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php:16-24',
                                    'color' => 'green',
                                    'code' => '$agent = $this->resolveAgent($script, $stageNumber, $exampleCount);' . "\n\n" . '// resolveAgent() intern:' . "\n" . 'return match ($stageNumber) {' . "\n" . '    1 => new Stage01WarmUpAgent($script, $exampleCount),' . "\n" . '    default => throw new InvalidArgumentException(...),' . "\n" . '};',
                                    'explain' => 'Factory Pattern: stageNumber=1 wird zu Stage01WarmUpAgent gemappt. Der Agent erhaelt das Script und exampleCount=3 im Constructor.',
                                    'data_in' => 'Script, stageNumber=1, exampleCount=3',
                                    'data_out' => 'new Stage01WarmUpAgent($script, 3)',
                                ],
                                [
                                    'nr' => 5,
                                    'title' => 'Provider + Model aufloesen',
                                    'actor' => 'ScriptOrchestratorAgent',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php:31-32',
                                    'color' => 'green',
                                    'code' => '$provider = $script->ai_provider ?: config(\'ai.default\');' . "\n" . '$model = $this->providerService->resolveModel($provider, $script->ai_model);',
                                    'explain' => 'Provider aus Script oder Fallback aus Config. Model-Slug wird gegen DB-Override oder Config-Default aufgeloest.',
                                    'data_in' => 'Script.ai_provider, Script.ai_model',
                                    'data_out' => 'provider="anthropic", model="claude-sonnet-4-6"',
                                ],
                                [
                                    'nr' => 6,
                                    'title' => 'Agent Prompt-Aufbau: instructions()',
                                    'actor' => 'Stage01WarmUpAgent',
                                    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php:27-183',
                                    'color' => 'purple',
                                    'code' => '// ~160 Zeilen System-Prompt wird gebaut:' . "\n" . '$context = $this->scriptContext();           // Beliefs nach Layer' . "\n" . '$startSequenzen = $this->startSequencesForTone(); // 7-41 Sequenzen' . "\n" . '$sizeInstructions = ...;                    // Laenge pro Layer' . "\n" . '$toneInstruction = $this->script->sales_tone->promptInstruction();',
                                    'explain' => 'Der System-Prompt wird dynamisch zusammengebaut aus: Script-Kontext (Beliefs, Branche, Zielgruppe), tone-spezifischen Startsequenzen, Laengen-Vorgaben pro Layer, und der vollstaendigen A+B+C+D Formel-Beschreibung.',
                                    'data_in' => 'Script.beliefs (nach Layer), Script.sales_tone, Script.formality, Script.customer_mood, Script.speech_type',
                                    'data_out' => '~160 Zeilen System-Prompt als String',
                                ],
                                [
                                    'nr' => 7,
                                    'title' => 'Agent Prompt-Aufbau: scriptContext()',
                                    'actor' => 'StageAgent (Basisklasse)',
                                    'file' => 'app/Ai/Agents/StageAgent.php:29-64',
                                    'color' => 'purple',
                                    'code' => '$beliefs = $this->script->beliefs' . "\n" . '    ->groupBy(fn ($b) => $b->psychological_layer->value);' . "\n\n" . '// Ergebnis:' . "\n" . '// "environment" => [Belief1, Belief2]' . "\n" . '// "experience" => [Belief3]' . "\n" . '// "values"     => [Belief4]',
                                    'explain' => 'Beliefs werden nach PsychologicalLayer gruppiert. Pro Layer wird formatiert: Belief-Text + optional Reframe-Logik. Wenn ein Layer keine Beliefs hat: "keine - kontextuelle Deduktion erforderlich".',
                                    'data_in' => 'Script.beliefs Collection, Script.targetAudience, Script.industry, Script.product',
                                    'data_out' => 'Formatierter Kontext-String mit Branche, Produkt, Beliefs nach Layer, Zielgruppen-Details',
                                ],
                                [
                                    'nr' => 8,
                                    'title' => 'Agent Prompt-Aufbau: messages() Few-Shot',
                                    'actor' => 'Stage01WarmUpAgent',
                                    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php:273',
                                    'color' => 'purple',
                                    'code' => '// loadLayerAwareExamples():' . "\n" . '// Max 2 Beispiele pro PsychologicalLayer (3 Layers)' . "\n" . '// Priorisiert passende speech_type + Layer' . "\n" . '// Fallback: fallbackFewShots() ab Zeile 341' . "\n\n" . '// Pro Beispiel: User-Message + Assistant-Message' . "\n" . '// mit exaktem wirklichkeiten-JSON-Format als Vorlage',
                                    'explain' => 'Layer-bewusste Beispiel-Ladung: max 2 StageLibraryExamples pro PsychologicalLayer. Wenn weniger als 3 gefunden, wird aufgefuellt. Fallback: 2 hardcoded Messages (1 User + 1 Assistant mit 3 Wirklichkeiten im wirklichkeiten-Format).',
                                    'data_in' => 'StageLibraryExample Records (stage_number=1, passender speech_type, nach Layer priorisiert)',
                                    'data_out' => 'Array von Message-Paaren (User-Context + Assistant-JSON im wirklichkeiten-Format)',
                                ],
                                [
                                    'nr' => 9,
                                    'title' => 'AI-Provider-Aufruf',
                                    'actor' => 'ScriptOrchestratorAgent',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php:47-51',
                                    'color' => 'green',
                                    'code' => '$response = $agent->prompt(' . "\n" . '    "Generiere die Bausteine fuer Stufe 1' . "\n" . '     basierend auf dem Kontext im System-Prompt.",' . "\n" . '    provider: $provider,  // "anthropic"' . "\n" . '    model: $model,        // "claude-sonnet-4-6"' . "\n" . ');',
                                    'explain' => 'Laravel AI ruft den externen AI-Provider auf mit: System-Prompt (instructions), Few-Shot-Messages, User-Message, und JSON-Schema. Die AI antwortet mit strukturiertem JSON das gegen das Schema validiert wird.',
                                    'data_in' => 'System-Prompt (~160 Zeilen), Few-Shot-Messages (bis zu 6 Paare), User-Message, JSON-Schema',
                                    'data_out' => 'Strukturierte AI-Response: { reasoning: "...", wirklichkeiten: [{a,b,c,d,...}, ...3 Stueck] }',
                                ],
                                [
                                    'nr' => 10,
                                    'title' => 'AI generiert 3 Wirklichkeiten',
                                    'actor' => 'AI Provider (extern)',
                                    'file' => '(externer API-Call)',
                                    'color' => 'indigo',
                                    'code' => '// AI-Response (JSON, schema-validiert):' . "\n" . '{' . "\n" . '  "reasoning": "Belief-Zuordnung: .....",' . "\n" . '  "wirklichkeiten": [' . "\n" . '    // Wirklichkeit 1 (environment):' . "\n" . '    {a:"Vermutlich", b:"haben Sie sich...", c:"einem guten Angebot",' . "\n" . '     d:"oder?", belief_reference:"...", psychological_layer:"environment",' . "\n" . '     is_deduced:false},' . "\n" . '    // Wirklichkeit 2 (experience): {...}' . "\n" . '    // Wirklichkeit 3 (values): {...}' . "\n" . '  ]  // = 3 Objekte mit a/b/c/d Feldern' . "\n" . '}',
                                    'explain' => 'Die AI denkt zuerst (reasoning), ordnet Beliefs den Layern zu, waehlt Startsequenzen und Bestaetigungstags. Dann generiert sie 3 Wirklichkeiten als Objekte mit a/b/c/d String-Feldern. WICHTIG: Das AI-Schema nutzt "wirklichkeiten" (nicht "blocks"). Die Umwandlung erfolgt im naechsten Schritt.',
                                    'data_in' => 'Vollstaendiger Prompt mit Kontext, Regeln, Beispielen',
                                    'data_out' => 'JSON mit reasoning + 3 Wirklichkeiten-Objekte (je a/b/c/d + Metadaten)',
                                ],
                                [
                                    'nr' => 11,
                                    'title' => 'Response parsen',
                                    'actor' => 'ScriptOrchestratorAgent',
                                    'file' => 'app/Ai/Agents/ScriptOrchestratorAgent.php:55-60',
                                    'color' => 'green',
                                    'code' => '$transformed = $agent->transformResponse($response->toArray());' . "\n" . 'return [' . "\n" . '    \'reasoning\' => $transformed[\'reasoning\'],' . "\n" . '    \'blocks\'    => $transformed[\'blocks\'],    // 12 Elemente nach Transform' . "\n" . '    \'usage\'     => $response->usage,' . "\n" . '    \'meta\'      => $response->meta,' . "\n" . '];',
                                    'explain' => 'Der Orchestrator ruft transformResponse() auf dem Agent auf, um die wirklichkeiten-Struktur in das flache blocks-Format umzuwandeln. Dann extrahiert er die strukturierten Daten.',
                                    'data_in' => 'AI-Response Object mit wirklichkeiten (3 Objekte)',
                                    'data_out' => 'Array mit reasoning, blocks (12 Elemente), usage (Token-Zaehler), meta (Provider-Info)',
                                ],
                                [
                                    'nr' => 12,
                                    'title' => 'transformResponse() - Format-Wandlung',
                                    'actor' => 'Stage01WarmUpAgent',
                                    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php:432',
                                    'color' => 'purple',
                                    'code' => '// wirklichkeiten -> blocks Transformation:' . "\n" . '$sortOrder = 0;' . "\n" . 'foreach ($response[\'wirklichkeiten\'] as $w) {' . "\n" . '    foreach ([\'a\',\'b\',\'c\',\'d\'] as $key) {' . "\n" . '        $blocks[] = [' . "\n" . '            \'block_type\'  => strtoupper($key),' . "\n" . '            \'label\'       => match($key) {...},' . "\n" . '            \'content\'     => $w[$key],' . "\n" . '            \'sort_order\'  => $sortOrder++,  // 0-11 global!' . "\n" . '            \'belief_reference\'    => $w[\'belief_reference\'],' . "\n" . '            \'psychological_layer\' => $w[\'psychological_layer\'],' . "\n" . '            \'is_deduced\'  => $w[\'is_deduced\'],' . "\n" . '        ];' . "\n" . '    }' . "\n" . '}',
                                    'explain' => 'KRITISCHER TRANSFORMATIONSSCHRITT: Die AI gibt 3 Wirklichkeiten mit a/b/c/d-Feldern zurueck. transformResponse() wandelt jede in 4 einzelne Block-Records um. sort_order zaehlt global von 0 bis 11 (NICHT pro Wirklichkeit). Labels: a=Startsequenz, b=Wahrnehmungsbruecke, c=Volksglaubenssatz, d=Bestaetigungstag.',
                                    'data_in' => '3 Wirklichkeiten-Objekte mit a/b/c/d Strings',
                                    'data_out' => '12 flache Block-Arrays mit block_type, label, content, sort_order 0-11',
                                ],
                                [
                                    'nr' => 13,
                                    'title' => '12x StageBlock::create() in Schleife',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:81-83',
                                    'color' => 'amber',
                                    'code' => 'foreach ($result[\'blocks\'] as $blockData) {' . "\n" . '    $this->stage->blocks()->create($blockData);' . "\n" . '}' . "\n\n" . '// Laeuft 12x - jedes $blockData wird zum StageBlock Record:' . "\n" . '// Iteration  1: {block_type:"A", sort:0, layer:"environment"}' . "\n" . '// Iteration  2: {block_type:"B", sort:1, layer:"environment"}' . "\n" . '// ...' . "\n" . '// Iteration 12: {block_type:"D", sort:11, layer:"values"}',
                                    'explain' => 'KRITISCHER SCHRITT: Die Schleife laeuft genau 12x (3 Wirklichkeiten x 4 Blocks). Jede Iteration erstellt einen eigenen StageBlock-Datenbankrecord ueber die HasMany-Beziehung. Mass Assignment fuellt: block_type, label, content, belief_reference, psychological_layer, is_deduced, sort_order.',
                                    'data_in' => '$result[\'blocks\'] Array (12 Elemente, sort_order 0-11)',
                                    'data_out' => '12 neue Zeilen in stage_blocks Tabelle (script_stage_id = aktuelle Stage)',
                                ],
                                [
                                    'nr' => 14,
                                    'title' => 'Correction-Loop (wenn noetig)',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:57-102',
                                    'color' => 'amber',
                                    'code' => 'if ($qualityScore < 4.0 && $correctionAttempt < $maxCorrectionAttempts) {' . "\n" . '    $this->stage->blocks()->delete();  // Alle 12 Blocks loeschen' . "\n" . '    $correctionFeedback = "Score: {$qualityScore}. Kritik: {$critique}";' . "\n" . '    continue;  // Naechste Iteration der Correction-Schleife' . "\n" . '}',
                                    'explain' => 'SELF-CORRECTION: Wenn der BenchmarkQualityChecker-Score unter 4.0 liegt, werden alle Blocks geloescht und der Agent mit correctionFeedback erneut aufgerufen. Maximal 2 Korrekturrunden. Das Feedback enthaelt den Score und die textuelle Kritik aus dem CertificationResult.',
                                    'data_in' => 'qualityScore < 4.0, Correction-Feedback aus CertificationResult',
                                    'data_out' => 'Blocks geloescht, zurueck zu Schritt 3 mit correctionFeedback',
                                ],
                                [
                                    'nr' => 15,
                                    'title' => 'generated_text zusammenbauen',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:104-107',
                                    'color' => 'amber',
                                    'code' => '$generatedText = $this->stage->blocks()' . "\n" . '    ->orderBy(\'sort_order\')' . "\n" . '    ->pluck(\'content\')' . "\n" . '    ->implode(\' \');',
                                    'explain' => 'Alle 12 Blocks werden nach sort_order (0-11) sortiert geladen, nur die content-Spalte extrahiert und mit Leerzeichen verbunden. Ergebnis: Ein zusammenhaengender Text aller 3 Wirklichkeiten.',
                                    'data_in' => '12 StageBlock Records aus DB',
                                    'data_out' => 'Langer String: "Vermutlich haben Sie sich... oder? Eventuell sind Sie... richtig? Ich waere..."',
                                ],
                                [
                                    'nr' => 16,
                                    'title' => 'Kosten berechnen',
                                    'actor' => 'AiProviderService',
                                    'file' => 'app/Services/AiProviderService.php',
                                    'color' => 'green',
                                    'code' => '$cost = $providerService->calculateCost(' . "\n" . '    $provider,          // "anthropic"' . "\n" . '    $model,             // "claude-sonnet-4-6"' . "\n" . '    $usage->promptTokens,     // z.B. 3200' . "\n" . '    $usage->completionTokens, // z.B. 850' . "\n" . ');' . "\n\n" . '// Formel: (promptTokens/1M * inputPrice)' . "\n" . '//       + (completionTokens/1M * outputPrice)',
                                    'explain' => 'Kosten werden anhand der AiModelPrice-Tabelle berechnet. Formel: (Prompt-Tokens / 1.000.000 * Input-Preis) + (Completion-Tokens / 1.000.000 * Output-Preis).',
                                    'data_in' => 'provider, model, promptTokens, completionTokens',
                                    'data_out' => 'total_cost als Dezimalzahl (z.B. 0.004850)',
                                ],
                                [
                                    'nr' => 17,
                                    'title' => 'ScriptStage aktualisieren',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:121-130',
                                    'color' => 'amber',
                                    'code' => '$this->stage->update([' . "\n" . '    \'status\'            => StageStatus::Generated,' . "\n" . '    \'generated_text\'    => $generatedText,' . "\n" . '    \'reasoning\'         => $result[\'reasoning\'],' . "\n" . '    \'ai_provider\'       => $actualProvider,' . "\n" . '    \'ai_model\'          => $actualModel,' . "\n" . '    \'prompt_tokens\'     => $usage->promptTokens,' . "\n" . '    \'completion_tokens\' => $usage->completionTokens,' . "\n" . '    \'total_cost\'        => $cost,' . "\n" . ']);',
                                    'explain' => 'Die ScriptStage wird mit allen Ergebnissen aktualisiert: Status wechselt zu "Generated", der zusammengebaute Text, das AI-Reasoning, Provider/Model-Info, Token-Verbrauch und Kosten werden gespeichert.',
                                    'data_in' => 'generatedText, reasoning, provider, model, tokens, cost',
                                    'data_out' => 'ScriptStage Record (status=Generated, alle Felder gefuellt)',
                                ],
                                [
                                    'nr' => 18,
                                    'title' => 'Qualitaetsbewertung (certifyBlocks)',
                                    'actor' => 'GenerateScriptStage + QualityEvaluatorAgent',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:85',
                                    'color' => 'red',
                                    'code' => '$certification = $this->certifyBlocks($script, $this->stage);' . "\n\n" . '// Rueckgabe: CertificationResult' . "\n" . '//   ->passed (bool, score >= 4.0)' . "\n" . '//   ->isCertified (bool, avg >= 4.5)' . "\n" . '//   ->vagueTerms (array)' . "\n" . '//   ->critique (string, fuer Correction-Feedback)',
                                    'explain' => 'Die 12 Blocks werden dem QualityEvaluatorAgent (Temperature 0.3) zur Blind-Bewertung uebergeben. Der Agent bewertet 8 Dimensionen, erkennt vage Begriffe und entscheidet ueber Resonanz-Zertifizierung. Ergebnis ist ein CertificationResult Objekt. Bei score < 4.0 wird die Correction-Loop getriggert (Schritt 14).',
                                    'data_in' => '12 StageBlock Records, Script-Kontext, Beliefs',
                                    'data_out' => 'CertificationResult: passed, score, critique, isCertified, vagueTerms',
                                ],
                                [
                                    'nr' => 19,
                                    'title' => 'Script-Status finalisieren',
                                    'actor' => 'GenerateScriptStage',
                                    'file' => 'app/Jobs/GenerateScriptStage.php:143-149',
                                    'color' => 'amber',
                                    'code' => '// Pruefen ob alle Stages fertig:' . "\n" . '$allStagesReady = $script->stages()' . "\n" . '    ->whereNotIn(\'status\', [\'generated\', \'edited\'])' . "\n" . '    ->doesntExist();' . "\n\n" . '// Script.status = Complete (wenn alle fertig)' . "\n" . '// Script.status = Draft (wenn noch Stages ausstehen)',
                                    'explain' => 'Zum Schluss wird geprueft ob alle Stages des Scripts fertig generiert sind. Bei Totalausfall: Stage zurueck auf Pending, Script auf Error.',
                                    'data_in' => 'Script mit allen Stages',
                                    'data_out' => 'Script.status = Draft, Complete oder Error',
                                ],
                            ];
                        @endphp

                        @foreach ($trace as $step)
                            <div class="relative flex gap-4">
                                {{-- Vertikale Linie + Nummer --}}
                                <div class="flex flex-col items-center">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-{{ $step['color'] }}-600 text-sm font-bold text-white">
                                        {{ $step['nr'] }}
                                    </div>
                                    @if ($step['nr'] < count($trace))
                                        <div class="my-1 w-0.5 grow bg-{{ $step['color'] }}-200 dark:bg-{{ $step['color'] }}-800"></div>
                                    @endif
                                </div>

                                {{-- Content Card --}}
                                <div class="mb-4 grow rounded-lg border border-zinc-200 dark:border-zinc-700" x-data="{ open: false }">
                                    {{-- Clickable Header --}}
                                    <div class="flex cursor-pointer items-start justify-between bg-zinc-50 px-4 py-3 dark:bg-zinc-800" @click="open = !open">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <flux:heading size="sm">{{ $step['title'] }}</flux:heading>
                                                <flux:badge color="{{ $step['color'] }}" size="sm" variant="outline">{{ $step['actor'] }}</flux:badge>
                                            </div>
                                            <code class="mt-0.5 block truncate text-xs text-zinc-400">{{ $step['file'] }}</code>
                                        </div>
                                        <svg :class="open && 'rotate-180'" class="mt-1 size-4 shrink-0 text-zinc-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>

                                    {{-- Collapsed Details --}}
                                    <div x-show="open" x-collapse>
                                        {{-- Erklaerung --}}
                                        <div class="border-t border-zinc-200 px-4 py-3 text-sm text-zinc-600 dark:border-zinc-700 dark:text-zinc-400">
                                            {{ $step['explain'] }}
                                        </div>

                                        {{-- Code --}}
                                        <div class="border-t border-zinc-200 dark:border-zinc-700">
                                            <pre class="overflow-x-auto bg-zinc-950 px-4 py-3 text-xs leading-relaxed text-green-400"><code>{{ $step['code'] }}</code></pre>
                                        </div>

                                        {{-- Data In/Out --}}
                                        <div class="grid gap-px border-t border-zinc-200 bg-zinc-200 sm:grid-cols-2 dark:border-zinc-700 dark:bg-zinc-700">
                                            <div class="bg-white p-3 dark:bg-zinc-900">
                                                <div class="mb-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">INPUT</div>
                                                <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ $step['data_in'] }}</div>
                                            </div>
                                            <div class="bg-white p-3 dark:bg-zinc-900">
                                                <div class="mb-1 text-xs font-medium text-blue-600 dark:text-blue-400">OUTPUT</div>
                                                <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ $step['data_out'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- KURZERKLAERUNG --}}
                {{-- ================================================================ --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Kurzerklaerung: Was passiert in 30 Sekunden</flux:heading>

                    <div class="space-y-4">
                        @php
                            $summary = [
                                ['1. Job startet', 'amber', 'GenerateScriptStage erhaelt eine ScriptStage mit example_count=3 und laedt das zugehoerige Script mit allen Relationen (Beliefs, Branche, Produkt, Zielgruppe).'],
                                ['2. Agent wird erstellt', 'green', 'ScriptOrchestratorAgent erkennt stageNumber=1 und erstellt einen neuen Stage01WarmUpAgent. enrichBeliefsWithReframeLogic() generiert fehlende Reframe-Logik automatisch.'],
                                ['3. Prompt wird gebaut', 'purple', 'Der Agent baut einen ~160-Zeilen System-Prompt: Beliefs nach Layer sortiert, A+B+C+D Formel, Negativbeispiele, Startsequenzen. Dazu bis zu 6 Few-Shot-Beispiele (max 2 pro Layer) aus der DB.'],
                                ['4. AI wird aufgerufen', 'indigo', 'Der komplette Prompt geht an den AI-Provider (z.B. Claude Sonnet). Die AI generiert 3 Wirklichkeiten als Objekte mit a/b/c/d Feldern im wirklichkeiten-Schema.'],
                                ['5. Transform + Speichern', 'amber', 'transformResponse() wandelt 3 Wirklichkeiten in 12 flache Blocks (sort_order 0-11 global). Die Blocks werden einzeln als StageBlock-Records in die DB geschrieben.'],
                                ['6. Correction-Loop', 'amber', 'BenchmarkQualityChecker prueft die Blocks. Bei score < 4.0: Blocks loeschen, Agent mit Feedback erneut aufrufen (max 2 Runden).'],
                                ['7. Qualitaet geprueft', 'red', 'Der QualityEvaluatorAgent bewertet alle 12 Blocks blind gegen 8 Kriterien. CertificationResult: Resonanz-Zertifizierung, Vague Terms, fuchs_ritterschlag.'],
                                ['8. Fertig', 'green', 'ScriptStage-Status wird auf "Generated" gesetzt mit allen Metriken (Tokens, Kosten). Der User sieht 3 ausformulierte Wirklichkeiten in der UI.'],
                            ];
                        @endphp

                        @foreach ($summary as [$title, $color, $text])
                            <div class="flex items-start gap-3">
                                <div class="mt-0.5 size-2 shrink-0 rounded-full bg-{{ $color }}-500"></div>
                                <div class="text-sm">
                                    <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $title }}:</span>
                                    <span class="text-zinc-600 dark:text-zinc-400">{{ $text }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ================================================================ --}}
                {{-- BENCHMARK-PFAD UNTERSCHIED --}}
                {{-- ================================================================ --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-4">Abweichung im Benchmark-Pfad</flux:heading>
                    <flux:text class="mb-4">Beim Benchmark werden die gleichen Schritte 1-12 ausgefuehrt (inkl. transformResponse), aber ab Schritt 13 aendert sich die Verarbeitung:</flux:text>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-lg border border-blue-200 p-4 dark:border-blue-800">
                            <flux:heading size="sm" class="mb-2 text-blue-600 dark:text-blue-400">Script-Pfad (12x DB-Insert)</flux:heading>
                            <pre class="overflow-x-auto rounded bg-zinc-950 p-3 text-xs text-green-400"><code>foreach ($result['blocks'] as $blockData) {
    $this->stage->blocks()->create($blockData);
}
// → 12 StageBlock Records in DB
// → Alle Felder: block_type, label, content,
//   belief_reference, psychological_layer,
//   is_deduced, sort_order</code></pre>
                        </div>

                        <div class="rounded-lg border border-emerald-200 p-4 dark:border-emerald-800">
                            <flux:heading size="sm" class="mb-2 text-emerald-600 dark:text-emerald-400">Benchmark-Pfad (1x JSON-Spalte)</flux:heading>
                            <pre class="overflow-x-auto rounded bg-zinc-950 p-3 text-xs text-green-400"><code>$blocks = collect($response['blocks'])
    ->map(fn ($b) => [
        'block_type'       => $b['block_type'],
        'label'            => $b['label'],
        'content'          => $b['content'],
        'belief_reference' => $b['belief_reference'],
    ])->all();

$this->result->update([
    'generated_blocks' => $blocks, // JSON
]);
// → 1 JSON-Spalte auf BenchmarkResult
// → Vereinfacht: KEIN layer, sort, is_deduced</code></pre>
                        </div>
                    </div>

                    <div class="mt-4 rounded-lg bg-zinc-100 p-4 text-sm text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                        <strong>Zusaetzlich im Benchmark:</strong> Nach dem Speichern laeuft <code>BenchmarkQualityChecker::evaluate()</code> mit 5 Struktur-Checks.
                        Die 12 Blocks werden in 4er-Chunks geprueft (<code>array_chunk($types, 4)</code>), ob jeder Chunk exakt <code>['A','B','C','D']</code> ist.
                        C-Blocks werden gegen die Scenario-Beliefs auf 3+ Wort-Overlap geprueft (Stoppwoerter werden entfernt).
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 10: UPDATE-PROMPT --}}
        {{-- ============================================================ --}}
        <div x-show="tab === 'prompt'" x-cloak>
            <div class="space-y-6">

                {{-- Intro --}}
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg" class="mb-2">Workflow aktuell halten</flux:heading>
                    <flux:text>
                        Kopiere den Prompt unten und fuege ihn in eine neue Claude Code Session ein.
                        Claude erstellt ein Experten-Team, das die gesamte Codebase tiefgehend analysiert und
                        <code class="rounded bg-purple-100 px-1.5 py-0.5 text-sm font-mono text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">workflow.blade.php</code>
                        automatisch aktualisiert, damit diese Visualisierung immer dem aktuellen Code-Stand entspricht.
                    </flux:text>
                </div>

                {{-- Prompt --}}
                <div x-data="{ copied: false }" class="relative rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-3 dark:border-zinc-700">
                        <div class="flex items-center gap-2">
                            <div class="flex h-7 w-7 items-center justify-center rounded-md bg-purple-100 text-sm font-bold text-purple-700 dark:bg-purple-900/50 dark:text-purple-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                            </div>
                            <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Prompt zum Kopieren</span>
                        </div>
                        <button
                            @click="navigator.clipboard.writeText($refs.promptText.innerText); copied = true; setTimeout(() => copied = false, 2000)"
                            class="flex items-center gap-1.5 rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-700"
                        >
                            <template x-if="!copied">
                                <span class="flex items-center gap-1.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                    Kopieren
                                </span>
                            </template>
                            <template x-if="copied">
                                <span class="flex items-center gap-1.5 text-green-600 dark:text-green-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                    Kopiert!
                                </span>
                            </template>
                        </button>
                    </div>

                    <div x-ref="promptText" class="max-h-[70vh] overflow-y-auto p-6 font-mono text-sm leading-relaxed text-zinc-700 whitespace-pre-wrap dark:text-zinc-300">Erstelle ein Team aus 4 Experten-Agenten, die parallel die gesamte Codebase analysieren und die Workflow-Visualisierung in `resources/views/workflow.blade.php` aktualisieren.

## Kontext

Die Datei `resources/views/workflow.blade.php` ist eine vollstaendige Ist-Analyse des Stage01WarmUpAgent-Workflows mit 10 Tabs:
1. Uebersicht (zwei Einstiegspunkte, Hauptkomponenten, Schnellreferenz)
2. Script-Flow (Job-Chain von User-Aktion bis DB)
3. Benchmark-Flow (parallele Ausfuehrung, Qualitaetspruefung)
4. Agents (Stage01WarmUpAgent, ScriptOrchestratorAgent, QualityEvaluatorAgent, ReframeLogicAgent)
5. Datenmodell (Entity-Relationship aller Models mit Feldern und Beziehungen)
6. Enums (alle Enums mit Werten und Verwendung)
7. A+B+C+D Formel (Syntax-Formel, Beispiel, Kybernetische Kette, 6 Wahrnehmungsbruecken-Techniken)
8. Qualitaetspipeline (BenchmarkQualityChecker 5 Checks, QualityEvaluatorAgent 8 Dimensionen)
9. Code-Trace 12 Blocks (Block-Diagramm 3 Wirklichkeiten, 17-Step Execution-Trace, Benchmark-Abweichung)
10. Update-Prompt (dieser Prompt)

## Aufgabe

Analysiere die aktuelle Codebase und vergleiche sie mit dem Inhalt von `resources/views/workflow.blade.php`. Aktualisiere NUR die Teile, die nicht mehr dem aktuellen Code entsprechen. Aendere NICHTS, was noch korrekt ist.

## Team-Aufteilung

### Agent 1: AI-Agents & Prompt-Analyse
Analysiere TIEF:
- `app/Ai/Agents/Stage01WarmUpAgent.php` - instructions(), messages(), Schema, Startsequenzen, Negativbeispiele
- `app/Ai/Agents/StageAgent.php` - scriptContext(), Basisklasse
- `app/Ai/Agents/ScriptOrchestratorAgent.php` - Factory-Methode, Provider-Aufloesung, Failover
- `app/Ai/Agents/QualityEvaluatorAgent.php` - 8 Scoring-Dimensionen, Resonanz-Zertifizierung
- `app/Ai/Agents/ReframeLogicAgent.php` - Belief-Reframing
- Alle weiteren Dateien in `app/Ai/`
Vergleiche mit: Tab 4 (Agents), Tab 7 (A+B+C+D Formel), Tab 8 (Qualitaetspipeline)

### Agent 2: Jobs, Services & Execution-Flow
Analysiere TIEF:
- `app/Jobs/GenerateScriptStage.php` - kompletter Job-Ablauf, Failover-Chain, Block-Speicherung
- `app/Jobs/RunBenchmarkModel.php` - Benchmark-Ausfuehrung, Qualitaetspruefung
- `app/Jobs/EvaluateBenchmarkRun.php` - Evaluierungs-Job
- `app/Services/BenchmarkQualityChecker.php` - 5 Struktur-Checks im Detail
- `app/Services/AiProviderService.php` - Provider-Management, Kostenberechnung
Vergleiche mit: Tab 2 (Script-Flow), Tab 3 (Benchmark-Flow), Tab 8 (Qualitaetspipeline), Tab 9 (Code-Trace)

### Agent 3: Models, Migrations & Enums
Analysiere TIEF:
- Alle Models in `app/Models/` - Felder, Casts, Beziehungen, Scopes
- Alle Migrations in `database/migrations/` - Tabellenstruktur, Spaltentypen
- Alle Enums in `app/Enums/` - Werte, Labels, Methoden
- Factories in `database/factories/` - States, Definitionen
Vergleiche mit: Tab 5 (Datenmodell), Tab 6 (Enums)

### Agent 4: Livewire, Routes & Frontend
Analysiere TIEF:
- `app/Livewire/Benchmarks/Create.php` - Benchmark-Erstellung, Model-Auswahl
- `app/Livewire/Benchmarks/Show.php` - Ergebnisanzeige, Evaluierung, startRun()
- `app/Livewire/Scripts/` - Script-Erstellung und -Bearbeitung
- `routes/web.php`, `routes/scripts.php`, `routes/benchmarks.php`
Vergleiche mit: Tab 1 (Uebersicht), Tab 2 (Script-Flow), Tab 3 (Benchmark-Flow)

## Regeln

1. Lies ZUERST `resources/views/workflow.blade.php` komplett durch
2. Analysiere dann die Codebase mit den zugewiesenen Dateien
3. Erstelle eine DIFF-Liste: Was hat sich geaendert? Was ist neu? Was wurde entfernt?
4. Aktualisiere NUR veraltete Abschnitte in workflow.blade.php
5. Behalte das bestehende Design, Styling und die Tab-Struktur bei
6. Behalte Dark-Mode-Klassen bei (die wurden manuell angepasst und verifiziert)
7. Fuege neue Funktionalitaet hinzu, wenn sie in der Codebase existiert aber im Workflow fehlt
8. Entferne Abschnitte, die Code beschreiben der nicht mehr existiert
9. Der Update-Prompt Tab (Tab 10) darf NICHT veraendert werden
10. Wenn nichts veraltet ist, aendere nichts - melde nur "Workflow ist aktuell"

## Output

Nach der Analyse: Zeige mir ZUERST eine Zusammenfassung aller gefundenen Aenderungen, bevor du die Datei editierst. Warte auf meine Bestaetigung.</div>
                </div>

                {{-- Hinweise --}}
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-700/50 dark:bg-amber-950/20">
                    <div class="flex gap-3">
                        <div class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-700 dark:bg-amber-800 dark:text-amber-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <div class="space-y-2 text-sm text-amber-800 dark:text-amber-300">
                            <p class="font-semibold">Hinweise zur Verwendung:</p>
                            <ul class="list-inside list-disc space-y-1 text-amber-700 dark:text-amber-400">
                                <li>Kopiere den Prompt und fuege ihn in eine <strong>neue Claude Code Session</strong> ein</li>
                                <li>Claude erstellt 4 parallele Agenten die die Codebase tief analysieren</li>
                                <li>Du bekommst zuerst eine Zusammenfassung aller Aenderungen zur Bestaetigung</li>
                                <li>Erst nach deiner Bestaetigung wird <code class="rounded bg-amber-200/50 px-1 py-0.5 dark:bg-amber-800/50">workflow.blade.php</code> aktualisiert</li>
                                <li>Empfehlung: Nach groesseren Code-Aenderungen oder neuen Features ausfuehren</li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-layouts::app>
