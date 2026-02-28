import { useState, useCallback } from "react";

const COLORS = {
  bg: "#0f172a",
  card: "#1e293b",
  cardHover: "#334155",
  accent: "#f59e0b",
  accentDim: "#92400e",
  blue: "#3b82f6",
  green: "#22c55e",
  red: "#ef4444",
  purple: "#a855f7",
  pink: "#ec4899",
  cyan: "#06b6d4",
  orange: "#f97316",
  text: "#f8fafc",
  textDim: "#94a3b8",
  textMuted: "#64748b",
  border: "#334155",
  success: "#166534",
  error: "#991b1b",
};

// --- Text generation helpers ---

function phaseToText(phase) {
  let lines = [];
  lines.push(`${"=".repeat(60)}`);
  lines.push(`${phase.icon}  ${phase.title}`);
  lines.push(`    Datei: ${phase.subtitle}`);
  lines.push(`    ${phase.description}`);
  lines.push(`${"=".repeat(60)}`);
  lines.push("");
  for (const section of phase.details) {
    lines.push(`  --- ${section.label} ---`);
    for (const item of section.items) {
      if (item === "") {
        lines.push("");
      } else {
        lines.push(`  ${item}`);
      }
    }
    lines.push("");
  }
  return lines.join("\n");
}

function empathyToText() {
  let lines = [];
  lines.push(`${"=".repeat(60)}`);
  lines.push(`${empathyFlow.icon}  ${empathyFlow.title}`);
  lines.push(`${"=".repeat(60)}`);
  lines.push("");
  for (let i = 0; i < empathyFlow.steps.length; i++) {
    const step = empathyFlow.steps[i];
    lines.push(`  ${i + 1}. ${step.label}`);
    lines.push(`     ${step.detail}`);
    lines.push("");
  }
  return lines.join("\n");
}

function configToText() {
  return [
    "=" .repeat(60),
    "Config: venditorix.wirklichkeit_spec",
    "=".repeat(60),
    "",
    "version: '1.0.0'",
    "hard_reject_on_spec_violation: true/false",
    "",
    "a_staffelung:",
    "  hoch: ['Viele Menschen...', 'Es gibt Momente...', ...]",
    "  mittel: ['Wer schon mal...', 'Kennen Sie das...', ...]",
    "  niedrig: ['Am Ende des Tages...', 'Im Grunde...', ...]",
    "",
    "d_variation:",
    "  environment: ['...oder?', '...nicht wahr?']",
    "  experience: ['...kennen Sie das?', '...stimmt das?']",
    "  values: ['...sehen Sie das auch so?', '...oder wie sehen Sie das?']",
    "",
    "hinge_patterns: ['weil', 'denn', 'da', 'schliesslich']",
    "",
    "longing_clusters:",
    "  sicherheit: ['Sicherheit', 'Schutz', 'Absicherung', ...]",
    "  freiheit: ['Freiheit', 'Unabhaengigkeit', ...]",
    "",
    "thresholds:",
    "  mirror_token_min: 1, longing_min: 1",
    "  hinge_required: true, a_staffelung_required: true",
  ].join("\n");
}

function allToText() {
  let sections = [];
  sections.push("VENDITORIX WIRKLICHKEITEN — GENERATION WORKFLOW");
  sections.push("Kompletter Ablauf von der Formular-Eingabe bis zum fertigen Script mit A+B+C+D Syntax-Formel");
  sections.push("");
  sections.push("Uebersicht: User Form → Queue Job → Orchestrator → Stage Agent → Spec-Validierung → Certification → Korrektur-Schleife → Ergebnis");
  sections.push("\n");
  for (const phase of phases) {
    sections.push(phaseToText(phase));
  }
  sections.push("\n--- QUERSCHNITTS-SYSTEME ---\n");
  sections.push(empathyToText());
  sections.push(configToText());
  return sections.join("\n");
}

// --- Copy Button Component ---

function copyToClipboard(text) {
  // Try modern API first
  if (navigator.clipboard && navigator.clipboard.writeText) {
    return navigator.clipboard.writeText(text).then(() => true).catch(() => fallbackCopy(text));
  }
  return Promise.resolve(fallbackCopy(text));
}

function fallbackCopy(text) {
  const textarea = document.createElement("textarea");
  textarea.value = text;
  textarea.style.position = "fixed";
  textarea.style.left = "-9999px";
  textarea.style.top = "-9999px";
  textarea.style.opacity = "0";
  document.body.appendChild(textarea);
  textarea.focus();
  textarea.select();
  try {
    document.execCommand("copy");
    document.body.removeChild(textarea);
    return true;
  } catch (err) {
    document.body.removeChild(textarea);
    return false;
  }
}

function CopyButton({ getText, label, color }) {
  const [copied, setCopied] = useState(false);

  const handleCopy = useCallback(
    (e) => {
      e.stopPropagation();
      const text = getText();
      copyToClipboard(text).then((ok) => {
        if (ok) {
          setCopied(true);
          setTimeout(() => setCopied(false), 2000);
        }
      });
    },
    [getText]
  );

  return (
    <button
      onClick={handleCopy}
      className="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium transition-all duration-200"
      style={{
        backgroundColor: copied ? COLORS.success : (color || COLORS.border) + "22",
        color: copied ? COLORS.green : color || COLORS.textDim,
        border: `1px solid ${copied ? COLORS.green + "44" : (color || COLORS.border) + "44"}`,
      }}
      title={label || "Kopieren"}
    >
      {copied ? (
        <>
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          Kopiert!
        </>
      ) : (
        <>
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
            <rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
          </svg>
          {label || "Kopieren"}
        </>
      )}
    </button>
  );
}

// --- Data ---

const phases = [
  {
    id: "form",
    title: "1. User Form",
    subtitle: "Livewire/Scripts/Create.php",
    icon: "📝",
    color: COLORS.blue,
    description: "Der User fuellt das Formular aus und klickt 'Script generieren'",
    details: [
      {
        label: "Eingabefelder",
        items: [
          "name — Scriptname",
          "speechCategory — 'telefon' oder 'pos'",
          "speechType — Leitfaden-Typ (Enum)",
          "industryId — Branche (z.B. Versicherung)",
          "productId — Produkt (z.B. Lebensversicherung)",
          "targetAudienceId — Zielgruppe (z.B. Geschaeftsfuehrer)",
          "formality — Sie/Du",
          "customerMood — skeptisch/genervt/neutral/...",
          "salesTone — analytisch/direkt/empathisch/ausgewogen",
          "fuchsIntensity — Level 1-5",
          "selectedBeliefIds — Gewaehlte Glaubenssaetze",
          "exampleCount — 2-4 Wirklichkeiten",
          "empathyMapId — Optional: Empathy Map",
          "aiProvider/aiModel — z.B. DeepSeek/deepseek-chat",
        ],
      },
      {
        label: "generate() Methode",
        items: [
          "1. Validiert alle Felder inkl. empathyMapId",
          "2. Erstellt Script-Model mit allen Parametern",
          "3. Verknuepft Beliefs via Pivot-Tabelle script_belief",
          "4. Erstellt ScriptStage (stage_number=1, status=Generating)",
          "5. Dispatcht GenerateScriptStage Job in Queue",
          "6. Redirect zu /scripts/{id} (Show-Page)",
        ],
      },
    ],
  },
  {
    id: "job",
    title: "2. Queue Job",
    subtitle: "Jobs/GenerateScriptStage.php",
    icon: "⚡",
    color: COLORS.orange,
    description: "Async Job mit Provider-Failover und Korrektur-Schleifen (timeout=300s, tries=3)",
    details: [
      {
        label: "Provider Failover Chain",
        items: [
          "1. Primary Provider (z.B. DeepSeek) + Model",
          "2. Failover-Chain aus AiProviderService laden",
          "3. Jeden Provider nacheinander versuchen",
          "4. Bei Fehler: Log + naechster Provider",
        ],
      },
      {
        label: "Korrektur-Schleife (max 2 Korrekturen)",
        items: [
          "Attempt 0: Erste Generation",
          "→ Blocks speichern",
          "→ validateWirklichkeiten() → policy_audit",
          "→ certifyBlocks() → CertificationResult",
          "→ Score >= 4.0? → WEITER",
          "→ Score < 4.0? → Korrektur-Feedback bauen:",
          "  • Kritik vom Evaluator",
          "  • HARD-CAP Grund (falls vorhanden)",
          "  • Spec-Repair-Hints aus policy_audit",
          "  • Empathy-Repair-Hints (falls Kernel)",
          "Attempt 1-2: Wiederholung mit Feedback",
        ],
      },
      {
        label: "Erfolg → Speichern",
        items: [
          "stage.generated_text = alle Blocks zusammen",
          "stage.reasoning = AI Reasoning Chain",
          "stage.policy_audit = Validierungs-Ergebnis",
          "stage.spec_version = Config-Version",
          "stage.selection_meta = Belief-Auswahl-Trace",
          "stage.prompt_tokens / completion_tokens / total_cost",
          "GenerationLog erstellen (Analytics)",
          "Script.status = Complete falls alle Stages fertig",
        ],
      },
    ],
  },
  {
    id: "orchestrator",
    title: "3. Script Orchestrator",
    subtitle: "Agents/ScriptOrchestratorAgent.php",
    icon: "🎯",
    color: COLORS.purple,
    description: "Zentrale Koordination: Belief-Selektion, Empathy-Kernel, Agent-Dispatch",
    details: [
      {
        label: "generate() — Hauptablauf",
        items: [
          "1. enrichBeliefsWithReframeLogic()",
          "   → ReframeLogicAgent generiert positive Umformulierung",
          "   → Wird direkt auf Belief-Model persistiert (Cache)",
          "2. buildEmpathyKernel()",
          "   → EmpathyKernelBuilder aus EmpathyMap",
          "   → Fears, Longings, Doubts, MirrorTokens, SceneAnchors",
          "3. selectBeliefs()",
          "   → 1 Belief pro psychologischer Ebene",
          "   → Prioritaet: Product > Industry > General Scope",
          "4. rankBeliefs() via BeliefResonanceScorer",
          "5. Erstellt selection_meta (Trace-Protokoll)",
          "6. resolveAgent() → Stage01WarmUpAgent",
          "7. agent->prompt() mit Provider/Model",
          "8. transformResponse() → Blocks-Array",
        ],
      },
      {
        label: "selectBeliefs() — Selektionslogik",
        items: [
          "Gruppiert script.beliefs nach psychological_layer",
          "Pro Layer (environment/experience/values):",
          "  → Nimmt Belief mit hoechstem Scope-Rang",
          "  → product > industry > general",
          "Ergebnis: Max 3 Beliefs (1 pro Ebene)",
        ],
      },
      {
        label: "buildEmpathyRepairHints()",
        items: [
          "Falls Kernel vorhanden UND alignment < 3:",
          "→ 'Verwende Mirror-Tokens im B-Teil'",
          "→ 'Verankere Sehnsuchts-Werte im C-Teil'",
          "→ 'Zeige Angst als Symptom, nicht Ursache'",
        ],
      },
    ],
  },
  {
    id: "stageagent",
    title: "4. Stage 01 WarmUp Agent",
    subtitle: "Agents/Stage01WarmUpAgent.php",
    icon: "🦊",
    color: COLORS.accent,
    description: "Generiert 3 'Unbestreitbare Wirklichkeiten' mit A+B+C+D Formel (Temp=0.65, Timeout=120s)",
    details: [
      {
        label: "instructions() — Mega-Prompt Aufbau",
        items: [
          "FUNDAMENT: Psychologische Basis (Realitaets-Synchronisation)",
          "ROLLE: Venditorix Strategie-Fuchs",
          "PFLICHTEN: Exakt N Wirklichkeiten, ABCD-Formel",
          "FUCHS-FILTER:",
          "  • DORNEN-BLACKLIST: Nie negative Woerter in C wiederholen",
          "  • ABSTRAKTIONS-LIFT: Auf hoehere Logik-Ebene heben",
          "  • REFRAME-LOGIK: Richtung, nicht Vorlage",
          "NEGATIVBEISPIELE: Haeufige Fehler zeigen",
          "FUCHS-INTENSITAET: Psychologische Dichte (Level 1-5)",
          "MOOD-AMPLIFICATION: Satzlaenge, Fuellwoerter, Fokus",
          "GROESSEN-VORGABEN: Rhythmus pro Ebene",
          "DRAMATURGISCHE STAFFELUNG: 3 Eskalationsstufen",
        ],
      },
      {
        label: "Denkschritt (Reasoning 1-8)",
        items: [
          "1. Need-Kompass identifizieren",
          "2. Dornen-Blacklist extrahieren",
          "3. Reframe-Logik als Prinzip verstehen",
          "4. Szenen-Szenario pro Zielgruppe",
          "5. Gedankenlesen-Check ('Woher weiss der das?')",
          "6. Bruecken-Logik (MANGEL → GESETZ)",
          "7. Sicherheits-Gradient (man→Sie Uebergang)",
          "8. Ebenen-Kalibrierung & Kontrast-Proof",
        ],
      },
      {
        label: "Syntax-Formel A+B+C+D",
        items: [
          "A = Weiche Hypothese ('Viele Menschen...')",
          "  → 40+ Varianten, tone-gefiltert nach Intensitaet",
          "B = Narrative Szene (sensorische Anker)",
          "  → KAMERA-REGEL: Muss filmbar sein!",
          "  → Verbotene Verben: bemerken, spueren, fuehlen",
          "  → Empathy: Fear-Symptom + Mirror-Token hier",
          "C = Universeller Truismus (Volksglaubenssatz)",
          "  → ABSTRAKTIONS-LIFT: 3.-Person-Test",
          "  → LOGIK-BRUECKE: weil/denn/da PFLICHT",
          "  → Empathy: Longing/Sehnsucht hier verankern",
          "  → ANTI-AKADEMIK: Stammtisch-Formel",
          "D = Bestaetigungstag ('...oder?', '...nicht wahr?')",
          "  → Layer-spezifische Tags",
        ],
      },
      {
        label: "DramaturgieProfile (3 Ebenen)",
        items: [
          "UMWELT (Wirklichkeit 1):",
          "  A=hoch, Funktion=innere Schutzlogik",
          "  B-Fokus: aeussere Beobachtung",
          "  C=breiter Konsens, D=leichtes Ja",
          "  Kernel: fears, thinks_feels",
          "",
          "ERFAHRUNG (Wirklichkeit 2):",
          "  A=mittel, Funktion=Branchenmisstrauen",
          "  B-Fokus: persoenliches Erleben",
          "  C=Volksglaubenssatz, D=tieferes Ja",
          "  Kernel: doubts, hears",
          "",
          "WERTE (Wirklichkeit 3):",
          "  A=niedrig, Funktion=Kaufzweifel",
          "  B-Fokus: Werte-Resonanz",
          "  C=wirtschaftlicher Prüfmassstab, D=verbindendes Ja",
          "  Kernel: decisionCriteria, says_does",
        ],
      },
      {
        label: "schema() — Output-Struktur",
        items: [
          "reasoning: Denkschritt-Dokumentation",
          "wirklichkeiten[]: Array (exakt exampleCount)",
          "  → a, b, c, d: Block-Inhalte",
          "  → belief_reference: Original-Belief",
          "  → psychological_layer: environment/experience/values",
          "  → is_deduced: Boolean (inferiert?)",
          "  → dornen_vermieden: Vermiedene Woerter",
          "  → empathy_triade: fear/longing/doubt/mirror used",
        ],
      },
    ],
  },
  {
    id: "validate",
    title: "5. Spec-Validierung",
    subtitle: "validateWirklichkeiten() → policy_audit",
    icon: "📋",
    color: COLORS.cyan,
    description: "Deterministische PHP-Validierung der generierten Blocks gegen Wirklichkeit-Spec",
    details: [
      {
        label: "4 Spec-Checks (BenchmarkQualityChecker)",
        items: [
          "CHECK 1: A-Staffelung",
          "  → A-Teil Intensitaet muss absteigen: hoch→mittel→niedrig",
          "  → Prueft gegen venditorix.wirklichkeit_spec.a_staffelung",
          "  → Violations + Repair-Vorschlaege pro Wirklichkeit",
          "",
          "CHECK 2: D-Variation",
          "  → D-Tags muessen variieren ueber Wirklichkeiten",
          "  → Layer-Konformitaet + Einzigartigkeit",
          "  → Prueft gegen venditorix.wirklichkeit_spec.d_variation",
          "",
          "CHECK 3: Mirror-Token in B (nur mit Kernel)",
          "  → Mind. 1 Mirror-Token pro B-Block",
          "  → Case-insensitive Substring-Match",
          "  → Listet fehlende Tokens auf",
          "",
          "CHECK 4: Longing+Hinge in C (nur mit Kernel)",
          "  → B→C muss kausales Scharnier haben (weil/denn/da)",
          "  → C muss Sehnsucht/Gain-Referenz enthalten",
          "  → Expandiert via longing_clusters Config",
        ],
      },
      {
        label: "policy_audit Struktur",
        items: [
          "checks: { a_staffelung, d_variation, mirror_token_b, longing_hinge_c }",
          "  → Jeder Check: { passed, violations[], repairs[] }",
          "examples: { [idx]: { passed, violations[], repairs[] } }",
          "  → Per-Wirklichkeit Zusammenfassung",
          "meta: { spec_version, hard_mode, generated_at }",
        ],
      },
    ],
  },
  {
    id: "certify",
    title: "6. Quality Certification",
    subtitle: "QualityEvaluatorAgent + BenchmarkQualityChecker",
    icon: "🏅",
    color: COLORS.green,
    description: "2-Phasen Zertifizierung: AI-Evaluation (Temp=0.2) + deterministischer PHP-Sanitizer",
    details: [
      {
        label: "Phase 1: QualityEvaluatorAgent (AI)",
        items: [
          "9-10 Bewertungskriterien (je 1-5):",
          "  1. gedankenlesen_effekt — 'Woher weiss der das?'",
          "  2. belief_stimmigkeit — Kern des Beliefs ohne Dornen",
          "  3. natuerlichkeit — Fliessendes Deutsch vs. KI-Sprech",
          "  4. zielgruppen_passung — Alter/Rolle-passend",
          "  5. dramaturgie — Fesselnde Eskalation",
          "  6. formeltreue — Exakt A+B+C+D + Scharnier",
          "  7. kybernetische_reihenfolge — Umwelt→Erfahrung→Werte",
          "  8. reframe_qualitaet — Abstraktions-Lift gelungen",
          "  9. ebenen_kalibrierung — Distinkte Toene pro Ebene",
          "  10. [Optional] empathy_alignment — Kernel-Integration",
        ],
      },
      {
        label: "FUCHS-REJECT K.O.-Kriterien",
        items: [
          "1. Dornen-Verletzung: C wiederholt Schmerzwoerter → Cap 1.5",
          "2. Szenario-Verweigerung: B ohne filmbare Szene → Cap 1.5",
          "3. Angst-Trigger: Block provoziert Ablehnung",
          "4. Struktur-Bruch: Falsche Block-Reihenfolge",
          "5. Scharnier-Bruch: Kein weil/denn/da → Cap 2.0",
          "6. Berater-Sprech: Akademische Begriffe → Cap 2.0",
          "7. Ebenen-Bruch: Gefaelle invertiert → Cap 1.5",
          "8. Sicherheits-Gradient: Block1='Sie'/Block3='man' → Penalty",
          "9. [Optional] Mirror-Token fehlt → Cap 2.0",
          "10. [Optional] Longing-Vakuum → Cap 2.0",
        ],
      },
      {
        label: "Phase 2: BenchmarkQualityChecker (PHP)",
        items: [
          "enforceHardCaps() — Ueberschreibt AI-Scores:",
          "",
          "HARD-CAP 1: Dornen-Cross-Match",
          "  → PsychologicalThornMap findet Verletzungen in C-Blocks",
          "  → Score gedeckelt auf 1.5",
          "",
          "HARD-CAP 2: Berater-Sprech",
          "  → FuchsVokabular Blacklist-Pattern",
          "  → Score gedeckelt auf 2.0",
          "",
          "HARD-CAP 3: Ebenen-Bruch",
          "  → EbenenResonanz verbotene Woerter pro Layer",
          "  → Score gedeckelt auf 1.5",
          "",
          "→ recommends_certification = false bei jedem Cap",
        ],
      },
      {
        label: "Zertifizierungs-Schwelle",
        items: [
          "overall_score >= 4.5",
          "UND syntax_valid = true",
          "UND kein Einzel-Score < 4.0",
          "→ recommends_certification: true",
          "→ fuchs_ritterschlag: Zertifizierungs-Summary",
        ],
      },
    ],
  },
  {
    id: "correction",
    title: "7. Korrektur-Schleife",
    subtitle: "Feedback → Re-Generation → Re-Validation",
    icon: "🔄",
    color: COLORS.red,
    description: "Falls Score < 4.0: Gezieltes Feedback an den Agent, bis zu 2x Korrektur",
    details: [
      {
        label: "Korrektur-Feedback Aufbau",
        items: [
          "TEIL 1: Kritik vom Evaluator",
          "  'Dein letzter Entwurf wurde abgelehnt.'",
          "  'Grund: {certification.critique}'",
          "",
          "TEIL 2: Hard-Cap Grund (falls vorhanden)",
          "  'HARD-CAP GRUND: {reason}'",
          "  'Verwende KEINE Woerter aus dem Schmerz-Cluster!'",
          "",
          "TEIL 3: Spec-Repair-Hints (aus policy_audit)",
          "  'A_STAFFELUNG: Wirklichkeit 1 braucht hohe Intensitaet'",
          "  'D_VARIATION: Tags muessen variieren'",
          "  'WIRKLICHKEIT 2: Mirror-Token fehlt in B'",
          "",
          "TEIL 4: Empathy-Repair-Hints (falls Kernel)",
          "  'Verwende Mirror-Tokens im B-Teil'",
          "  'Verankere Sehnsucht im C-Teil'",
          "  'Zeige Angst als Symptom'",
        ],
      },
      {
        label: "Ablauf pro Korrektur-Versuch",
        items: [
          "1. Bisherige Blocks loeschen",
          "2. orchestrator.generate() MIT correctionFeedback",
          "3. Neue Blocks speichern",
          "4. validateWirklichkeiten() erneut",
          "5. certifyBlocks() erneut",
          "6. Score >= 4.0 → FERTIG",
          "7. Score < 4.0 UND Attempt < 2 → Nochmal korrigieren",
          "8. Score < 4.0 UND Attempt = 2 → Akzeptieren ODER",
          "   hard_reject_on_spec_violation? → Status=Failed",
        ],
      },
    ],
  },
  {
    id: "output",
    title: "8. Finales Ergebnis",
    subtitle: "ScriptStage + StageBlocks + GenerationLog",
    icon: "✅",
    color: COLORS.green,
    description: "Gespeicherte Blocks mit Audit-Trail und Kosten-Tracking",
    details: [
      {
        label: "ScriptStage (gespeichert)",
        items: [
          "status: Generated / Failed",
          "generated_text: Alle Blocks konkateniert",
          "reasoning: AI Denkschritt-Protokoll",
          "policy_audit: { checks, examples, meta }",
          "spec_version: z.B. '1.0.0'",
          "selection_meta: Belief-Auswahl-Entscheidungen",
          "ai_provider / ai_model: Tatsaechlich verwendet",
          "prompt_tokens / completion_tokens / total_cost",
          "empathy_kernel_snapshot: Serialisierter Kernel",
          "empathy_kernel_hash: SHA-256 Version",
        ],
      },
      {
        label: "StageBlocks (3 Wirklichkeiten x 4 = 12 Blocks)",
        items: [
          "Pro Wirklichkeit (example_index 0-2):",
          "  Block A: Startsequenz (weiche Hypothese)",
          "  Block B: Wahrnehmung (narrative Szene)",
          "  Block C: Volksglaubenssatz (universeller Truismus)",
          "  Block D: Bestaetigungstag (Zustimmungs-Trigger)",
          "",
          "Jeder Block hat:",
          "  psychological_layer: environment/experience/values",
          "  belief_reference: Original-Glaubenssatz",
          "  is_resonance_certified: Zertifiziert?",
          "  fuchs_ritterschlag: Zertifizierungs-Text",
          "  detected_vague_terms: Abstrakte Begriffe",
        ],
      },
      {
        label: "Script Status-Update",
        items: [
          "Alle Stages Generated? → Script.status = Complete",
          "Nicht alle fertig? → Script.status = Draft",
          "Alle Provider gescheitert? → Script.status = Error",
        ],
      },
    ],
  },
];

const empathyFlow = {
  title: "Empathy-Kernel Integration (Premium)",
  icon: "💜",
  steps: [
    {
      label: "EmpathyMap → EmpathyKernel",
      detail: "EmpathyKernelBuilder extrahiert aus der Empathy Map: fears, longings, doubts, mirrorTokens, sceneAnchors, decisionCriteria, throughline",
    },
    {
      label: "Kernel → Stage Agent",
      detail: "empathyKernelContext() rendert Kernel als strukturierten Prompt-Abschnitt mit allen Feldern",
    },
    {
      label: "empathyZoneDesignPrinzip()",
      detail: "B-Zone: Gedankenlesen (Fear-Symptom + Mirror-Token) | C-Zone: Pacing (Longing + Truismus). Layer-spezifischer B-Fokus aus DramaturgieProfile.",
    },
    {
      label: "Kernel → Spec-Validierung",
      detail: "checkMirrorTokenInB(): Mind. 1 Token pro B-Block | checkLongingAndHingeInC(): Scharnier + Sehnsucht in C",
    },
    {
      label: "Kernel → Hard-Rejects",
      detail: "#9 Mirror-Token-Verweigerung → Cap 2.0 | #10 Longing-Vakuum → Cap 2.0 (nur wenn evaluator.empathy_rejects_hard=true)",
    },
  ],
};

// --- UI Components ---

function PhaseCard({ phase, isExpanded, onToggle }) {
  return (
    <div
      className="rounded-xl border transition-all duration-300"
      style={{
        borderColor: isExpanded ? phase.color : COLORS.border,
        backgroundColor: isExpanded ? COLORS.card : COLORS.bg,
        boxShadow: isExpanded ? `0 0 20px ${phase.color}22` : "none",
      }}
    >
      <div className="p-4 flex items-center gap-3 cursor-pointer" onClick={onToggle}>
        <span className="text-2xl">{phase.icon}</span>
        <div className="flex-1 min-w-0">
          <div className="flex items-center gap-2 flex-wrap">
            <h3 className="font-bold text-base" style={{ color: phase.color }}>
              {phase.title}
            </h3>
            <span
              className="text-xs px-2 py-0.5 rounded-full"
              style={{ backgroundColor: phase.color + "22", color: phase.color }}
            >
              {phase.subtitle}
            </span>
          </div>
          <p className="text-sm mt-0.5" style={{ color: COLORS.textDim }}>
            {phase.description}
          </p>
        </div>
        <CopyButton
          getText={() => phaseToText(phase)}
          label="Kopieren"
          color={phase.color}
        />
        <span
          className="text-lg transition-transform duration-300"
          style={{
            color: COLORS.textMuted,
            transform: isExpanded ? "rotate(90deg)" : "rotate(0deg)",
          }}
        >
          ▶
        </span>
      </div>

      {isExpanded && (
        <div className="px-4 pb-4 space-y-4">
          {phase.details.map((section, si) => (
            <div key={si}>
              <h4
                className="text-sm font-semibold mb-2 flex items-center gap-2"
                style={{ color: phase.color }}
              >
                <span className="w-1.5 h-1.5 rounded-full" style={{ backgroundColor: phase.color }} />
                {section.label}
              </h4>
              <div className="ml-4 space-y-0.5 text-sm font-mono" style={{ color: COLORS.textDim }}>
                {section.items.map((item, ii) => (
                  <div
                    key={ii}
                    className={`${item === "" ? "h-2" : ""} ${item.startsWith("  ") ? "ml-4" : ""}`}
                    style={{
                      color: item.startsWith("→")
                        ? phase.color
                        : item.startsWith("  •") || item.startsWith("  →")
                          ? COLORS.textMuted
                          : item.includes("CHECK") || item.includes("HARD-CAP") || item.includes("TEIL") ||
                            item.includes("FUNDAMENT") || item.includes("ROLLE") || item.includes("PFLICHTEN") ||
                            item.includes("FUCHS") || item.includes("UMWELT") || item.includes("ERFAHRUNG") ||
                            item.includes("WERTE")
                            ? COLORS.accent
                            : COLORS.textDim,
                    }}
                  >
                    {item}
                  </div>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

function FlowConnector({ color }) {
  return (
    <div className="flex justify-center py-1">
      <div className="flex flex-col items-center">
        <div className="w-0.5 h-4" style={{ backgroundColor: color || COLORS.border }} />
        <div
          className="w-0 h-0"
          style={{
            borderLeft: "5px solid transparent",
            borderRight: "5px solid transparent",
            borderTop: `6px solid ${color || COLORS.border}`,
          }}
        />
      </div>
    </div>
  );
}

function OverviewDiagram() {
  const nodes = [
    { label: "User Form", icon: "📝", color: COLORS.blue },
    { label: "Queue Job", icon: "⚡", color: COLORS.orange },
    { label: "Orchestrator", icon: "🎯", color: COLORS.purple },
    { label: "Stage Agent", icon: "🦊", color: COLORS.accent },
    { label: "Spec-Valid.", icon: "📋", color: COLORS.cyan },
    { label: "Certification", icon: "🏅", color: COLORS.green },
    { label: "Korrektur?", icon: "🔄", color: COLORS.red },
    { label: "Ergebnis", icon: "✅", color: COLORS.green },
  ];

  return (
    <div className="flex flex-wrap justify-center gap-1 items-center py-4">
      {nodes.map((node, i) => (
        <div key={i} className="flex items-center gap-1">
          <div
            className="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold"
            style={{
              backgroundColor: node.color + "22",
              color: node.color,
              border: `1px solid ${node.color}44`,
            }}
          >
            <span>{node.icon}</span>
            <span>{node.label}</span>
          </div>
          {i < nodes.length - 1 && <span style={{ color: COLORS.textMuted }}>→</span>}
        </div>
      ))}
    </div>
  );
}

function EmpathySection() {
  const [open, setOpen] = useState(false);
  return (
    <div
      className="rounded-xl border transition-all"
      style={{
        borderColor: open ? COLORS.pink : COLORS.border,
        backgroundColor: open ? COLORS.card : COLORS.bg,
        boxShadow: open ? `0 0 20px ${COLORS.pink}22` : "none",
      }}
    >
      <div className="p-4 flex items-center gap-3 cursor-pointer" onClick={() => setOpen(!open)}>
        <span className="text-2xl">{empathyFlow.icon}</span>
        <div className="flex-1">
          <h3 className="font-bold text-base" style={{ color: COLORS.pink }}>
            {empathyFlow.title}
          </h3>
          <p className="text-sm" style={{ color: COLORS.textDim }}>
            Optionaler Empathy-Kernel reichert Generation mit psychologischen Daten an
          </p>
        </div>
        <CopyButton getText={empathyToText} label="Kopieren" color={COLORS.pink} />
        <span
          className="text-lg transition-transform duration-300"
          style={{ color: COLORS.textMuted, transform: open ? "rotate(90deg)" : "rotate(0deg)" }}
        >
          ▶
        </span>
      </div>
      {open && (
        <div className="px-4 pb-4 space-y-3">
          {empathyFlow.steps.map((step, i) => (
            <div key={i} className="flex gap-3 items-start">
              <div
                className="flex-shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mt-0.5"
                style={{ backgroundColor: COLORS.pink + "33", color: COLORS.pink }}
              >
                {i + 1}
              </div>
              <div>
                <div className="text-sm font-semibold" style={{ color: COLORS.pink }}>
                  {step.label}
                </div>
                <div className="text-xs font-mono mt-0.5" style={{ color: COLORS.textDim }}>
                  {step.detail}
                </div>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

function ConfigSection() {
  const [open, setOpen] = useState(false);
  return (
    <div
      className="rounded-xl border transition-all"
      style={{
        borderColor: open ? COLORS.cyan : COLORS.border,
        backgroundColor: open ? COLORS.card : COLORS.bg,
      }}
    >
      <div className="p-4 flex items-center gap-3 cursor-pointer" onClick={() => setOpen(!open)}>
        <span className="text-2xl">⚙️</span>
        <div className="flex-1">
          <h3 className="font-bold text-base" style={{ color: COLORS.cyan }}>
            Config: venditorix.wirklichkeit_spec
          </h3>
          <p className="text-sm" style={{ color: COLORS.textDim }}>
            Zentrale Konfiguration fuer Validierung, Schwellwerte und Spec-Version
          </p>
        </div>
        <CopyButton getText={configToText} label="Kopieren" color={COLORS.cyan} />
        <span
          className="text-lg transition-transform duration-300"
          style={{ color: COLORS.textMuted, transform: open ? "rotate(90deg)" : "rotate(0deg)" }}
        >
          ▶
        </span>
      </div>
      {open && (
        <div className="px-4 pb-4 text-xs font-mono space-y-1" style={{ color: COLORS.textDim }}>
          <div style={{ color: COLORS.cyan }}>version: '1.0.0'</div>
          <div style={{ color: COLORS.cyan }}>hard_reject_on_spec_violation: true/false</div>
          <div className="mt-2" style={{ color: COLORS.accent }}>a_staffelung:</div>
          <div className="ml-4">hoch: ['Viele Menschen...', 'Es gibt Momente...', ...]</div>
          <div className="ml-4">mittel: ['Wer schon mal...', 'Kennen Sie das...', ...]</div>
          <div className="ml-4">niedrig: ['Am Ende des Tages...', 'Im Grunde...', ...]</div>
          <div className="mt-2" style={{ color: COLORS.accent }}>d_variation:</div>
          <div className="ml-4">environment: ['...oder?', '...nicht wahr?']</div>
          <div className="ml-4">experience: ['...kennen Sie das?', '...stimmt das?']</div>
          <div className="ml-4">values: ['...sehen Sie das auch so?', '...oder wie sehen Sie das?']</div>
          <div className="mt-2" style={{ color: COLORS.accent }}>hinge_patterns: ['weil', 'denn', 'da', 'schliesslich']</div>
          <div className="mt-2" style={{ color: COLORS.accent }}>longing_clusters:</div>
          <div className="ml-4">sicherheit: ['Sicherheit', 'Schutz', 'Absicherung', ...]</div>
          <div className="ml-4">freiheit: ['Freiheit', 'Unabhaengigkeit', ...]</div>
          <div className="mt-2" style={{ color: COLORS.accent }}>thresholds:</div>
          <div className="ml-4">mirror_token_min: 1, longing_min: 1</div>
          <div className="ml-4">hinge_required: true, a_staffelung_required: true</div>
        </div>
      )}
    </div>
  );
}

// --- Main ---

export default function VenditorixWorkflow() {
  const [expandedPhases, setExpandedPhases] = useState(new Set());
  const [expandAll, setExpandAll] = useState(false);

  const togglePhase = (id) => {
    setExpandedPhases((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  };

  const handleExpandAll = () => {
    if (expandAll) {
      setExpandedPhases(new Set());
    } else {
      setExpandedPhases(new Set(phases.map((p) => p.id)));
    }
    setExpandAll(!expandAll);
  };

  return (
    <div className="min-h-screen p-4 md:p-8" style={{ backgroundColor: COLORS.bg, color: COLORS.text }}>
      <div className="max-w-3xl mx-auto">
        {/* Header */}
        <div className="text-center mb-6">
          <h1 className="text-2xl md:text-3xl font-black" style={{ color: COLORS.accent }}>
            Venditorix Wirklichkeiten
          </h1>
          <h2 className="text-lg font-semibold mt-1" style={{ color: COLORS.text }}>
            Generation Workflow
          </h2>
          <p className="text-sm mt-2" style={{ color: COLORS.textDim }}>
            Kompletter Ablauf von der Formular-Eingabe bis zum fertigen Script mit A+B+C+D Syntax-Formel
          </p>
        </div>

        {/* Overview */}
        <OverviewDiagram />

        {/* Global Actions Bar */}
        <div className="flex items-center justify-between mb-3 gap-2">
          <CopyButton
            getText={allToText}
            label="Alles kopieren"
            color={COLORS.accent}
          />
          <button
            onClick={handleExpandAll}
            className="text-xs px-3 py-1.5 rounded-lg font-medium transition-colors"
            style={{
              backgroundColor: COLORS.card,
              color: COLORS.textDim,
              border: `1px solid ${COLORS.border}`,
            }}
          >
            {expandAll ? "Alle zuklappen" : "Alle aufklappen"}
          </button>
        </div>

        {/* Main Flow */}
        <div className="space-y-0">
          {phases.map((phase, i) => (
            <div key={phase.id}>
              <PhaseCard
                phase={phase}
                isExpanded={expandedPhases.has(phase.id)}
                onToggle={() => togglePhase(phase.id)}
              />
              {i < phases.length - 1 && <FlowConnector color={phases[i + 1].color} />}
            </div>
          ))}
        </div>

        {/* Empathy & Config Sections */}
        <div className="mt-6 space-y-3">
          <h3 className="text-sm font-semibold uppercase tracking-wider" style={{ color: COLORS.textMuted }}>
            Querschnitts-Systeme
          </h3>
          <EmpathySection />
          <ConfigSection />
        </div>

        {/* Legend */}
        <div
          className="mt-8 p-4 rounded-xl border text-xs"
          style={{ borderColor: COLORS.border, backgroundColor: COLORS.card }}
        >
          <h4 className="font-semibold mb-2" style={{ color: COLORS.textMuted }}>
            Beteiligte Dateien
          </h4>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-1 font-mono" style={{ color: COLORS.textDim }}>
            <div><span style={{ color: COLORS.blue }}>●</span> Livewire/Scripts/Create.php</div>
            <div><span style={{ color: COLORS.orange }}>●</span> Jobs/GenerateScriptStage.php</div>
            <div><span style={{ color: COLORS.purple }}>●</span> Agents/ScriptOrchestratorAgent.php</div>
            <div><span style={{ color: COLORS.accent }}>●</span> Agents/Stage01WarmUpAgent.php</div>
            <div><span style={{ color: COLORS.accent }}>●</span> Agents/StageAgent.php (Base)</div>
            <div><span style={{ color: COLORS.green }}>●</span> Agents/QualityEvaluatorAgent.php</div>
            <div><span style={{ color: COLORS.cyan }}>●</span> Services/BenchmarkQualityChecker.php</div>
            <div><span style={{ color: COLORS.cyan }}>●</span> Support/DramaturgieProfile.php</div>
            <div><span style={{ color: COLORS.pink }}>●</span> Ai/Support/EmpathyKernel.php</div>
            <div><span style={{ color: COLORS.green }}>●</span> Ai/Support/CertificationResult.php</div>
            <div><span style={{ color: COLORS.cyan }}>●</span> config/venditorix.php</div>
            <div><span style={{ color: COLORS.textMuted }}>●</span> Models: Script, ScriptStage, StageBlock</div>
          </div>
        </div>
      </div>
    </div>
  );
}
