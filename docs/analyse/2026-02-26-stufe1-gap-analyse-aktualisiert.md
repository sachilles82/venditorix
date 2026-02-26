# Venditorix Stufe 1 — Aktualisierte Gap-Analyse mit Lösungsansätzen

**Datum:** 26. Februar 2026
**Basis:** `2026-02-26-stufe1-vollstaendige-gap-analyse.md` + Code-Review aller 5 Agent-Dateien
**Scope:** Stufe 1 (Aufwärmphase und Vertrauensaufbau)
**Ziel:** Theorie bestmöglich in den Code einpflegen, damit das Modell unbestreitbare Wirklichkeiten generiert, die die Theorie vollständig widerspiegeln

---

## 1. Executive Summary

### Kernbefund (Original)

```
THEORIE:  Empathie → Gemeinsamkeiten → Gedankenlesen → Vertrauen
          "Die Theorie weiss WARUM die Technik wirkt"

CODE:     Belief → Analyse → Reframe → Naturgesetz → Wirklichkeit
          "Der Code weiss WIE man eine Wirklichkeit baut"

GAP:      Der Code hat die METHODE, aber nicht die SEELE
```

### Aktualisierter Stand (nach Code-Review der hochgeladenen Dateien)

Seit der ursprünglichen Gap-Analyse wurde die `psychologicalFoundationInstruction()` Methode in `Stage01WarmUpAgent.php` (Zeilen 240-266) hinzugefügt. Diese adressiert **teilweise** die kritischen Gaps K1 und K4.

**Neue Bewertung:**

| Gap | Original-Status | Aktueller Status | Begründung |
|-----|----------------|-----------------|------------|
| K1 Weltmodell | ❌ Fehlt komplett | ⚠️ ~70% gelöst | Foundation enthält Weltmodell + Schnittmenge, aber unvollständig |
| K2 Gedankenlesen invertiert | ❌ Ungelöst | ❌ Ungelöst | Grundproblem besteht weiterhin |
| K3 Empathie fehlt | ❌ Ungelöst | ❌ Ungelöst | Kein Empathie-Schritt in der Pipeline |
| K4 Vertrauen als Oberziel | ⚠️ Implizit | ⚠️ ~80% gelöst | "Dein einziges Ziel ist VERTRAUEN" steht jetzt im Prompt |
| H2 Akademik-Widerspruch | ⚠️ Mismatch | ❌ Ungelöst | ReframeLogic produziert weiterhin akademische Sprache |
| H3 Rollenverständnis | ⚠️ Mismatch | ⚠️ Teilweise | "Entscheidungshelfer" ergänzt, aber "Strategie-Fuchs" dominiert |
| H4 Spezifik vs. Allgemein | ⚠️ Implizit gelöst | ❌ Nicht erklärt | Funktioniert implizit, aber KI kennt das Designprinzip nicht |

---

## 2. Detailanalyse: Was im Code JETZT steht vs. was die Theorie fordert

### 2.1 psychologicalFoundationInstruction() — der aktuelle Stand

**Aktueller Code (Stage01WarmUpAgent.php, Zeilen 240-266):**

```php
protected function psychologicalFoundationInstruction(): string
{
    return <<<'FOUNDATION'
    ## Psychologisches Fundament

    Dein einziges Ziel ist VERTRAUEN. Vertrauen entsteht nicht durch Argumente,
    sondern durch das Gefuehl, VERSTANDEN zu werden.

    Jeder Mensch traegt ein eigenes Weltmodell in sich -- geformt aus Erlebnissen,
    Meinungen, Aengsten und Sehnsuechten. Wenn das Weltmodell des Kunden und das
    des Verkaeufers aufeinandertreffen, entsteht in der Ueberlappung eine
    Schnittmenge: der Bereich, in dem beide gleich fuehlen und gleich erleben.
    Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer.

    Dein Werkzeug ist die "Realitaets-Synchronisation": Du schwingst dich auf die
    Frequenz des Kunden ein, indem du (1) eine allgemein gueltige, unbestreitbare
    Realitaet benennst -- etwas, das keinen Widerspruch erzeugt (Sicherheits-Pacing),
    und (2) eines der fuenf Grundbeduerfnisse triggerst -- Profit, Sicherheit,
    Komfort, Ansehen oder Freude -- damit der Kunde spuert: Dieser Mensch versteht,
    was mir WIRKLICH wichtig ist (Beduerfnisse-Pacing).

    Wie ein Motor braucht ein Mensch eine Aufwaermphase. Wirklichkeit 1 oeffnet die
    Tuer einen Spalt -- halte sie einfach, denn zu viel Naehe wuerde die Tuer
    zuschlagen. Wirklichkeit 2 drueckt die Tuer weiter auf. Wirklichkeit 3 oeffnet
    sie ganz -- sei warm und verbindend.
    FOUNDATION;
}
```

**Abgleich mit Theorie (Zeilen 28-82 des Theorie-Dokuments):**

| Theorie-Element | Im Code? | Details |
|-----------------|----------|---------|
| "Jeder Mensch hat eigenes Weltmodell" | ✅ Ja | "Jeder Mensch traegt ein eigenes Weltmodell in sich" |
| Weltmodell besteht aus 5 Elementen: Worte, Geschichten, Beurteilungen, Meinungen, Erfahrungen | ⚠️ Anders | Code sagt: "Erlebnissen, Meinungen, Aengsten und Sehnsuechten" — nur 4, andere Auswahl |
| "Im Verkaufsgespräch treffen ZWEI Weltmodelle aufeinander" | ⚠️ Teilweise | Code erwähnt "des Kunden und das des Verkaeufers", aber nicht als bewusstes Aufeinandertreffen |
| Schnittmenge als Venn-Diagramm | ⚠️ Textlich | Schnittmenge erklärt, aber Venn-Diagramm-Visualisierung fehlt |
| "Je grösser die Schnittmenge, desto vertrauter" | ✅ Ja | Fast wörtlich übernommen |
| A+B+C+D zielt auf Schnittmenge sichtbar machen | ❌ Fehlt | WARUM die Formel die Schnittmenge vergrössert wird nicht erklärt |
| Rapport = vertrauensvolle Beziehung | ❌ Fehlt | Wort "Rapport" nicht in der Foundation |
| Spiegelneurone als neurophysiologische Basis | ❌ Fehlt | 0 Treffer im gesamten Prompt |
| Verbale Spiegelung (ähnliche Wörter, Redewendungen) | ❌ Fehlt | Widerspricht sogar Abstraktions-Lift und Anti-Akademik-Filter |
| Betriebstemperatur-Metapher | ✅ Ja | "Wie ein Motor braucht ein Mensch eine Aufwaermphase" |
| Kumulative Ja-Wirkung (Tür-Metapher) | ✅ Ja | "Wirklichkeit 1 oeffnet die Tuer einen Spalt" |
| "Dein einziges Ziel ist VERTRAUEN" | ✅ Ja | Erste Zeile der Foundation |

### 2.2 Rollenverständnis — der aktuelle Stand

**Aktueller Code (Stage01WarmUpAgent.php, Zeilen 99-104):**

```
Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten",
die das Erleben des Kunden so praezise spiegeln, dass er denkt: "Woher weiss der das ueber mich?!"
Du bist dabei kein Aufschwaetzer, sondern ein Entscheidungshelfer -- jemand, der dem Kunden hilft,
die richtige Wahl zu treffen.
```

**Problem:** Die erste Zeile setzt das Framing: "Strategie-Fuchs" + "Weltklasse-Experte" = technischer Meister. Die Ergänzung "Entscheidungshelfer" kommt erst danach und ist die Nachkorrektur, nicht die Leitidee.

**Theorie (Zeilen 20-24):** Der Verkäufer ist jemand, der den Kunden VERSTEHT, ERNST NIMMT, und ihm HILFT. Nicht jemand, der Techniken anwendet.

### 2.3 Denkschritt (Reasoning) — der aktuelle Stand

**Aktueller Code (Stage01WarmUpAgent.php, Zeilen 142-154):**

Die 8 Reasoning-Schritte sind:
1. BEDUERFNIS-KOMPASS: Welches der 5 Grundbedürfnisse steckt hinter diesem Belief?
2. Welche Dornen-Wörter setze ich auf die Blacklist?
3. Was ist die höhere Wahrheit (Reframe-Logik) für den C-Teil?
4. Welches konkrete Szenario (Teil B) baue ich auf? (Kamera-Regel)
5. GEDANKENLESEN-CHECK: Würde der Kunde innerlich nicken?
6. BRÜCKEN-LOGIK: MANGEL in B → GESETZ in C
7. SICHERHEITS-GRADIENT-CHECK: Block 1 = "man", Block 3 = "Sie"
8. EBENEN-KALIBRIERUNG & GEFÄLLE-CHECK

**Was fehlt:**
- Kein Schritt "Was FÜHLT der Kunde bei diesem Belief?" (Empathie)
- Kein Schritt "Welche SEHNSUCHT steht hinter der ANGST?" (Theorie: Ängste, Sehnsüchte, Zweifel)
- Kein Schritt "Wie bauen die 3 Wirklichkeiten ALS EINHEIT aufeinander auf?" (Dramaturgie)
- Schritt 5 (Gedankenlesen) ist ein NACHPRÜFUNG, kein GENERIERUNGSPRINZIP

---

## 3. Die 7 verbleibenden Gaps — Detailbeschreibung

### GAP 1: K2 — Gedankenlesen optimiert auf Allgemeinheit statt Spezifik (KRITISCH)

**Das Problem im Detail:**

Die Theorie definiert zwei gleichzeitig gültige Prinzipien:
- **Pacing:** Unbestreitbare Wirklichkeiten sind Allgemeinplätze, denen jeder nur beipflichten kann
- **Gedankenlesen:** Der Kunde soll denken "Woher weiss der das über MICH?"

Der Code löst diese Spannung aktuell so:
- B-Teil: Kamera-Regel erzwingt SPEZIFIK (filmbare Szenen)
- C-Teil: Abstraktions-Lift erzwingt ALLGEMEINHEIT (Dritter-Person-Test)

Das ist eine **implizit brillante** Lösung — B ist die "Gedankenlesen-Zone", C ist die "Pacing-Zone". ABER: Dieses Designprinzip wird im Prompt NIRGENDS erklärt. Die KI weiss nicht, dass sie:
- Im B-Teil so SPEZIFISCH wie möglich sein soll (Gedankenlesen)
- Im C-Teil so ALLGEMEIN wie möglich sein soll (Pacing)

**Konkreter Beleg aus dem Code:**

Abstraktions-Lift-Instruction (StageAgent.php, Zeilen 128-168):
```
"Wuerde ein voellig unbeteiligter Dritter — ein Taxifahrer, eine Lehrerin, ein Rentner —
diesem Satz sofort zustimmen, ohne den Kontext zu kennen?"
```

Das ist PACING. Aber der Gedankenlesen-Check (Stage01, Zeile 150) fragt:
```
"Wuerde der Kunde bei dieser Formulierung innerlich nicken und denken 'Woher weiss der das?'?
Wenn nein → umformulieren! Eine Binsenweisheit, der niemand widerspricht, reicht NICHT —
der Kunde muss sich ERKANNT fuehlen."
```

Das ist ein WIDERSPRUCH: Einerseits soll C "jeder zustimmen", andererseits soll der Kunde sich "ERKANNT fühlen". Der Check vermengt beide Ziele, ohne die Aufgabenteilung B=spezifisch / C=allgemein zu benennen.

**Theorie-Referenz (Zeilen 14-22):**
> "Fragen, die auf Ängste, verborgene Sehnsüchte und Zweifel abzielen [...] Der Verkäufer macht deutlich, dass Teile seines eigenen Werte- und Weltmodells mit dem des Kunden übereinstimmen. Es entstehen Gemeinsamkeiten. Ähnlichkeiten werden sichtbar."

---

### GAP 2: H2 — ReframeLogicAgent produziert akademische Sprache (HOCH)

**Das Problem im Detail:**

Die Pipeline-Kette erzeugt einen Stil-Widerspruch:

```
ReframeLogicAgent (Few-Shots) → akademische Sprache
    ↓
Belief.positive_reframe_logic (DB-Cache) → akademischer Text gespeichert
    ↓
Stage01WarmUpAgent (Prompt) → "Nutze Reframe als KOMPASS"
    ↓
Anti-Akademik-Filter → bekämpft akademische Sprache
    ↓
QualityEvaluator → prüft "natuerlichkeit"
```

**Konkrete Few-Shot-Beispiele aus ReframeLogicAgent.php (Zeilen 106-129):**

| Belief | ReframeLogic-Output (AKTUELL) |
|--------|-------------------------------|
| "Verkäufer wollen nur mein Geld" | "...denn am Ende basiert jede dauerhafte Geschaeftsbeziehung auf dem Prinzip des gemeinsamen Mehrwerts" |
| "Software-Einführung endet im Chaos" | "...weil echte operative Souveraenitaet bedeutet, dass eine Veraenderung im System die taegliche Handlungsfaehigkeit zu keinem Zeitpunkt einschraenken darf" |
| "Das ist mir zu modern/kompliziert" | "...denn wahre Klarheit im Prozess entsteht erst dann, wenn die Komplexitaet der Technik den Blick auf das eigentliche Ergebnis nicht mehr verstellt" |

**Was die Theorie stattdessen fordert (Zeilen 156-169):**

Typ C ist ein "Volksglaubenssatz" — "Was die Masse glaubt über ein Thema."
Universelle Beispiele:
- "Geld macht nicht glücklich"
- "Für Erfolg muss man hart arbeiten"

Das sind **Stammtisch-Weisheiten**, keine MBA-Prinzipien. Die Theorie-Beispiele (Zeilen 184-217) bestätigen diesen Ton:
- "...dass sich Versicherungsvertreter mehr für den Abschluss als für Ihre tatsächlichen Bedürfnisse interessieren"
- "...dass man hin und wieder von Verkäufern angesprochen wird, die einem nur ihren Schrott andrehen möchten"
- "...dass es viel zu viele Verkäufer gibt, die nur freundlich sind, so lange sie einem etwas verkaufen können"

Dieser Ton ist DIREKT, VOLKSNAH und EMOTIONAL — das Gegenteil von "operative Souveränität".

**WICHTIG:** Der Anti-Akademik-Filter (StageAgent.php, Zeilen 235-298) verbietet bereits 16 Berater-Wörter, aber die ReframeLogic-Suggestions sind *technisch nicht auf der Blacklist* — sie benutzen andere akademische Formulierungen wie "Handlungsfähigkeit", "Kontinuität", "Prinzip der...".

---

### GAP 3: K3 — Empathie-Schritt fehlt in der Pipeline (KRITISCH)

**Das Problem im Detail:**

Die aktuelle Pipeline:
```
Script.beliefs (DB) → selectBeliefs() → ReframeLogic → Stage01WarmUp → Output
```

Es fehlt ein Schritt ZWISCHEN selectBeliefs() und der Generierung, der die KI zwingt, sich in den Kunden hineinzuversetzen:

**Was die Theorie fordert (Zeilen 20-24):**
> "Durch das Ansprechen von Ängsten, Sehnsüchten und Zweifeln fühlt sich der Kunde NICHT ÜBERGANGEN, sondern spürt, dass ihn der Verkäufer ERNST NIMMT."

Die Theorie spricht von **drei** Emotions-Quellen:
1. **Ängste** — Was befürchtet der Kunde? (im Code als "Beliefs" abgebildet)
2. **Sehnsüchte** — Was WÜNSCHT sich der Kunde stattdessen? (im Code: FEHLT)
3. **Zweifel** — Worüber ist der Kunde UNSICHER? (im Code: FEHLT, verschmolzen mit Ängsten)

Der Code kennt nur "Beliefs" (negative Bedenken) und transformiert diese via Reframe in Naturgesetze. Die SEHNSUCHT hinter der Angst wird nie explizit benannt.

**Konkretes Beispiel:**
- Belief: "Verkäufer wollen nur mein Geld"
- Angst: Ausgenutzt zu werden (im Code als Belief abgebildet)
- Sehnsucht: Einen ehrlichen Partner finden, dem man vertrauen kann (FEHLT im Code)
- Zweifel: Kann ich diesem Verkäufer trauen? (FEHLT im Code)

Die Wirklichkeit sollte die SEHNSUCHT ansprechen, nicht nur die ANGST umrahmen.

**Lösungsansatz:** Kein neuer Agent nötig — ein zusätzlicher Reasoning-Schritt reicht:
```
0. EMPATHIE-SCHRITT: Was FÜHLT der Kunde bei diesem Belief?
   - ANGST: [Was befürchtet er?]
   - SEHNSUCHT: [Was wünscht er sich stattdessen?]
   - ZWEIFEL: [Worüber ist er unsicher?]
   → Die Wirklichkeit spricht die SEHNSUCHT an, nicht die ANGST.
```

---

### GAP 4: Dramaturgie als EINHEIT — 3 Wirklichkeiten erzählen keine Geschichte (HOCH)

**Das Problem im Detail:**

Die Kybernetische Kette (Stage01, Zeilen 127-138) beschreibt die 3 Blöcke als separate Einheiten:

| Block | Ebene | Ziel |
|-------|-------|------|
| Block 1 | Umwelt | Leichtes Ja |
| Block 2 | Erfahrung | Tieferes Ja |
| Block 3 | Werte | Verbindendes Ja |

Aber es fehlt die Anweisung: "Die 3 Wirklichkeiten sind EINE zusammenhängende Geschichte."

**Was die Theorie fordert (Zeilen 20-24):**
Die Tür-Metapher in der Foundation (Zeilen 261-264) deutet es an, aber der Reasoning-Schritt erzwingt es nicht. Es gibt keinen Schritt:

```
"Wie bauen die 3 Wirklichkeiten aufeinander auf?
 - Wirklichkeit 1 benennt eine MARKT-REALITÄT, die der Kunde kennt (Oberfläche)
 - Wirklichkeit 2 zeigt, dass du seine PERSÖNLICHE ERFAHRUNG damit verstehst (Tiefe)
 - Wirklichkeit 3 berührt den WERT, der ihm dabei wirklich wichtig ist (Kern)
 Zusammen erzählen sie: 'Ich kenne deine Welt, ich kenne dein Erleben, ich kenne dein Herz.'"
```

**Aktueller Zustand:** Die KI generiert 3 isolierte Wirklichkeiten, die zwar die richtige Ebene treffen (Umwelt/Erfahrung/Werte), aber nicht thematisch aufeinander aufbauen. Sie könnten aus 3 verschiedenen Gesprächen stammen.

**Ziel:** Die 3 Wirklichkeiten sollen beim Zuhören wie ein roter Faden wirken: "Aha, er kennt den Markt... oh, er kennt auch meine Situation... wow, er versteht sogar, was mir wirklich wichtig ist."

---

### GAP 5: K1 unvollständig — 5 Weltmodell-Bestandteile fehlen (MITTEL-HOCH)

**Das Problem im Detail:**

Die Theorie (Zeilen 32-38) definiert das Weltmodell als bestehend aus:
1. Worten und Redewendungen
2. Geschichten und Erlebnissen
3. Beurteilungen und Auffassungen
4. Meinungen und Überzeugungen
5. Erfahrungen

Der Code (Foundation, Zeilen 248-249) sagt:
> "geformt aus Erlebnissen, Meinungen, Aengsten und Sehnsuechten"

Das ist eine **andere** Liste. Es fehlen:
- "Worte und Redewendungen" — relevant für verbale Spiegelung
- "Geschichten" — relevant für narrative B-Teile
- "Beurteilungen und Auffassungen" — relevant für C-Teil-Orientierung

**Warum das wichtig ist:** Die 5 Bestandteile geben der KI Hinweise, WAS die Schnittmenge enthält. Wenn die KI weiss, dass das Weltmodell aus "Geschichten" besteht, wird sie im B-Teil eine GESCHICHTE erzählen. Wenn sie weiss, dass es aus "Beurteilungen" besteht, wird sie im C-Teil eine BEURTEILUNG formulieren, die der Kunde teilt.

---

### GAP 6: Widerspruch KOMPASS vs. akademischer Reframe-Stil (HOCH)

**Das Problem im Detail:**

Stage01WarmUpAgent sagt (Zeile 115):
> "NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE"

Das ist korrekt. ABER: Die `positive_reframe_logic` die in der DB gespeichert wird, hat einen akademischen Stil, weil die ReframeLogicAgent Few-Shots akademisch sind. Selbst als "Kompass" beeinflusst der akademische Ton die Generierung.

**Beispiel-Kette:**

1. Belief: "Makler kassieren hohe Provisionen für wenig Arbeit"
2. ReframeLogic generiert: "...denn am Ende basiert jede dauerhafte Geschäftsbeziehung auf dem Prinzip des gemeinsamen Mehrwerts"
3. Stage01 sieht diesen "RICHTUNGS-IMPULS" und lässt sich davon inspirieren
4. Stage01 generiert C-Teil: "...weil echte Partnerschaften nur dann entstehen, wenn beide Seiten gewinnen"
5. Anti-Akademik-Filter prüft: Keine verbotenen Wörter → durchgelassen
6. Aber: "Partnerschaften" und "beide Seiten gewinnen" klingt trotzdem nach Unternehmensberatung, nicht nach Stammtisch

**Theorie-Beispiel für denselben Belief:**
> "...dass sich Versicherungsvertreter mehr für den Abschluss als für Ihre tatsächlichen Bedürfnisse interessieren, oder?" (Theorie-Beispiel 6)

Das ist DIREKT, VOLKSNAH, EMOTIONAL. Kein "Prinzip", kein "Mehrwert", kein "Partnerschaft".

---

### GAP 7: QualityEvaluator gewichtet Vertrauen nicht höher (MITTEL)

**Das Problem im Detail:**

Der Stage01-Prompt sagt: "Dein einziges Ziel ist VERTRAUEN."
Aber der QualityEvaluator (QualityEvaluatorAgent.php) hat 9 gleichrangige Dimensionen:

1. gedankenlesen_effekt (1-5)
2. belief_stimmigkeit (1-5)
3. natuerlichkeit (1-5)
4. zielgruppen_passung (1-5)
5. dramaturgie (1-5)
6. formeltreue (1-5)
7. kybernetische_reihenfolge (1-5)
8. reframe_qualitaet (1-5)
9. ebenen_kalibrierung (1-5)

Overall = Durchschnitt aller 9.

Wenn Vertrauen das "einzige Oberziel" ist, müsste der `gedankenlesen_effekt` (= Vertrauenswirkung) stärker gewichtet werden als z.B. `formeltreue` (= technische Korrektheit).

---

## 4. Code-Innovationen die BEHALTEN werden sollen

Der Code enthält 14 Innovationen, die über die Theorie hinausgehen und die Qualität steigern. Diese sollen bei der Gap-Schliessung NICHT angetastet werden:

| # | Innovation | Dateien | Bewertung |
|---|-----------|---------|-----------|
| 1 | **Kamera-Regel** | StageAgent.php Zeilen 85-120 | Exzellent — erzeugt lebendigere B-Teile als Theorie-Verben |
| 2 | **Logik-Brücke** | StageAgent.php Zeilen 175-229 | Exzellent — kausale B→C Verbindung |
| 3 | **3-Ebenen-Architektur** | PsychologicalLayer-Enum, EbenenResonanz.php | Sehr gut — strukturiert Dramaturgie |
| 4 | **Dornen-Blacklist** | PsychologicalThornMap.php, 5 Cluster | Exzellent — verhindert Trigger-Wörter |
| 5 | **Anti-Akademik-Filter** | StageAgent.php Zeilen 235-298, FuchsVokabular.php | Sehr gut — verhindert Berater-Sprech |
| 6 | **ReframeLogicAgent** | ReframeLogicAgent.php | Gut (Architektur), aber Stil muss volksnaher werden |
| 7 | **QualityEvaluatorAgent** | QualityEvaluatorAgent.php, 9 Kriterien, 8 REJECT | Sehr gut — automatische Qualitätskontrolle |
| 8 | **Mood-Amplification** | StageAgent.php Zeilen 304-323 | Gut — Satzlänge/Füllwörter per Stimmung |
| 9 | **Fuchs-Intensität** | FuchsIntensitaet.php, StageAgent.php Zeilen 329-356 | Akzeptabel |
| 10 | **SalesTone + RhythmMap** | SalesTone-Enum | Gut — automatische Längensteuerung |
| 11 | **EbenenResonanz** | EbenenResonanz.php | Sehr gut — Tonfall-Profile mit Marker/Forbidden |
| 12 | **Reasoning-Pflicht** | Stage01 Zeilen 142-154, 8-Punkt Chain-of-Thought | Sehr gut |
| 13 | **Korrektur-Schleifen** | GenerateScriptStage.php | Gut — 2 Versuche bei Score < 4.0 |
| 14 | **Provider-Failover** | AiProviderService.php | Gut — Ausfallsicherheit |

---

## 5. Widersprüche innerhalb des Codes (aus Original-Analyse)

### Widerspruch 1: "KOMPASS" vs. "ZWINGEND"

**Stage01WarmUpAgent.php, Zeile 115:**
> "NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE"

**StageAgent.php, formatLayerBeliefs(), Zeile 381:**
> "RICHTUNGS-IMPULS (Kompass fuer Teil C, nicht woertlich uebernehmen)"

Die beiden Stellen sind jetzt KONSISTENT ("Kompass"). Aber die fallback Few-Shots (Stage01, Zeilen 434-575) zeigen C-Teile die trotzdem stark an die ReframeLogic angelehnt sind. Die KI lernt aus den Beispielen einen Stil, der dem "nicht wörtlich übernehmen" widerspricht.

### Widerspruch 2: ReframeLogic-Stil vs. Anti-Akademik-Filter

**ReframeLogicAgent Few-Shots (Zeilen 106-129):**
- "operative Souveränität"
- "beidseitiger wirtschaftlicher Mehrwert"
- "Prinzip der Handlungsfähigkeit durch Struktur"

**Anti-Akademik-Filter verbotene Wörter (FuchsVokabular.php):**
- "optimieren", "implementieren", "Wertschöpfungskette", "Synergie", "ganzheitlich", "Expertise", "Mehrwert"

"Mehrwert" ist verboten, aber "wirtschaftlicher Mehrwert" in der ReframeLogic-Suggestion verwendet. Die Filter greifen nicht perfekt ineinander.

### Widerspruch 3: Verbale Spiegelung (Theorie) vs. Abstraktion (Code)

**Theorie (Zeilen 69-76):** Rapport entsteht durch GLEICHE Wörter und Redewendungen.
**Code:** Anti-Akademik-Filter und Abstraktions-Lift fordern ABSTRAKTION.

**Lösungsansatz:** In der Foundation erklären, dass verbale Spiegelung im B-Teil stattfindet (konkretes Kunden-Vokabular), während der C-Teil bewusst abstrahiert.

### Widerspruch 4: "Entscheidungshelfer" vs. "Strategie-Fuchs"

**Aktueller Zustand (Stage01, Zeilen 99-104):**
Die Rolle beginnt mit "Strategie-Fuchs" (technisch) und ergänzt "Entscheidungshelfer" (empathisch). Die empathische Rolle sollte FÜHREN, die technische FOLGEN.

---

## 6. Theorie-Elemente OHNE Gap (vollständig implementiert)

Diese funktionieren korrekt und brauchen keine Änderung:

| Theorie-Element | Code-Implementierung | Status |
|-----------------|---------------------|--------|
| A+B+C+D Syntax-Formel | Schema erzwingt Struktur | ✅ |
| 41 Typ-A Startsequenzen | `startSequencesForTone()` | ✅ |
| 4 Typ-D Bestätigungstags | Im Schema und Prompt | ✅ |
| Typ C branchenspezifisch, vom User | Beliefs-Tabelle, BeliefScope-Enum | ✅ |
| Parameter: industry, product, target_audience | Models mit Relationships | ✅ |
| Speech-Typ: POS + Telefon | SpeechType-Enum mit 10 Varianten | ✅ |
| Output: 2-3 (default 3) Wirklichkeiten | exampleCount konfigurierbar | ✅ |
| Jede Branche hat eigene Vorurteile | BeliefScope (general/industry/product) | ✅ |
| 5 Grundbedürfnisse | CustomerNeed-Enum | ✅ |
| Betriebstemperatur-Metapher | Foundation Zeile 261 | ✅ |
| Kumulative Ja-Wirkung | Foundation Zeilen 261-264 | ✅ |
| "Dein einziges Ziel ist VERTRAUEN" | Foundation Zeile 245 | ✅ |
| Weltmodell + Schnittmenge (Grundkonzept) | Foundation Zeilen 248-253 | ✅ |

---

## 7. Konsolidierte Gap-Matrix (aktualisiert)

| # | Gap | Severity | Aktueller Status | Änderungsort | Art der Änderung |
|---|-----|----------|-----------------|--------------|-----------------|
| 1 | K2: Gedankenlesen Spezifik vs. Allgemeinheit | KRITISCH | ❌ Ungelöst | Prompt (Foundation + Syntax-Erklärung) | Prompt-Text |
| 2 | H2: ReframeLogic akademischer Stil | HOCH | ❌ Ungelöst | ReframeLogicAgent Few-Shots | Prompt-Text |
| 3 | K3: Empathie-Schritt fehlt | KRITISCH | ❌ Ungelöst | Reasoning-Schritte in Stage01 | Prompt-Text |
| 4 | Dramaturgie als Einheit | HOCH | ❌ Ungelöst | Reasoning-Schritte + Kybernetische Kette | Prompt-Text |
| 5 | K1: Weltmodell 5 Bestandteile | MITTEL-HOCH | ⚠️ Teilweise | psychologicalFoundationInstruction() | Prompt-Text |
| 6 | Widerspruch Kompass/Stil | HOCH | ⚠️ Teilweise | ReframeLogic + fallback Few-Shots | Prompt-Text + Few-Shots |
| 7 | QualityEvaluator Gewichtung | MITTEL | ⚠️ Implizit | QualityEvaluatorAgent | Prompt-Text oder Score-Berechnung |

### Zusammenfassung nach Änderungstyp

| Typ | Anzahl | Details |
|-----|--------|---------|
| Nur Prompt-Text-Änderungen | 5 | Gaps 1, 3, 4, 5, 7 |
| Prompt-Text + Few-Shot-Überarbeitung | 2 | Gaps 2, 6 |
| Neuer Code / Pipeline-Änderung | 0 | Keine architektonischen Änderungen nötig |

**KERNERKENNTNIS: Alle 7 Gaps können durch Prompt-Änderungen gelöst werden. Kein Pipeline-Refactor nötig.**

---

## 8. Datei-Referenzen

| Datei | Relevanz | Zeilen |
|-------|----------|--------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Haupt-Agent, System-Prompt | 646 |
| `app/Ai/Agents/StageAgent.php` | Basis-Klasse, Shared Instructions | 398 |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Qualitätsbewertung | 285 |
| `app/Ai/Agents/ReframeLogicAgent.php` | Belief-Transformation | 145 |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Orchestrierung | 119 |
| `app/Support/EbenenResonanz.php` | Ebenen-Profile | 133 |
| `app/Support/FuchsIntensitaet.php` | Intensitätsstufen | 84 |
| `app/Support/FuchsVokabular.php` | Verbotene/bevorzugte Begriffe | 98 |
| `app/Support/PsychologicalThornMap.php` | Dornen-Cluster | 149 |
| `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` | Theorie-Dokument | 237 |
| `docs/analyse/2026-02-26-stufe1-vollstaendige-gap-analyse.md` | Original Gap-Analyse | 661 |

---

## 9. Nächster Schritt

Alle 7 Gaps durch Prompt-Chirurgie schliessen:

1. **Foundation erweitern** (K1, K2): 5 Weltmodell-Bestandteile, Designprinzip B=spezifisch/C=allgemein
2. **Empathie-Reasoning-Schritt hinzufügen** (K3): Neuer Schritt 0 im Reasoning
3. **Dramaturgie-Reasoning-Schritt hinzufügen** (Dramaturgie): Neuer Schritt nach den Einzel-Wirklichkeiten
4. **ReframeLogic Few-Shots umschreiben** (H2): Volksnaher Stil statt MBA-Sprache
5. **Fallback Few-Shots aktualisieren** (Widerspruch): C-Teile volksnaher formulieren
6. **QualityEvaluator anpassen** (Gewichtung): gedankenlesen_effekt stärker gewichten

Dann: Benchmark laufen lassen und Qualität vorher/nachher vergleichen.
