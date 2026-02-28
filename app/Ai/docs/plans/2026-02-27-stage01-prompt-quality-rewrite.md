# Stage01 Prompt Quality Rewrite — Spec-Konforme Few-Shots + Instruktions-Bereinigung

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Eliminate the root cause of poor Stage01 outputs by aligning ALL prompt-side teaching signals (few-shots, examples, instructions) with the actual spec: B without hinge, C starts with exactly 1 hinge, no C-Schablonen, no Akademik, alltagssprachlich.

**Architecture:** The current prompts teach anti-patterns via GOOD examples (C-Schablonen like "echte X entsteht dort, wo"), strict camera-rule (forbids mental verbs), and intensity instructions (forces Akademik). This plan rewrites 6 prompt methods across 2 files, replaces the conversational few-shots (strongest teacher signal), and adds guardrail tests to prevent regression.

**Tech Stack:** PHP 8.4, Laravel 12, Pest 4, Laravel AI v0

**Conventions:**
- Test pattern: `new BenchmarkQualityChecker` directly (no DI needed for unit tests)
- Run `vendor/bin/pint --dirty --format agent` after PHP changes
- Run `php artisan test --compact --filter=TestName` for targeted tests
- The mounted directory `app/Ai/` maps to the `Ai/` folder in the repo

**Key Principle:** Conversational few-shots (JSON Message pairs) are the STRONGEST teacher signal — models imitate them more than instruction text. Fix these FIRST.

---

## Task A: Rewrite `fallbackFewShots()` — Eliminate C-Schablonen from Conversational Few-Shots

**Impact:** HIGHEST — Models imitate these JSON examples most strongly. All 9 current C-blocks contain "echte X entsteht/zeigt sich dort, wo".

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (lines 622–808, method `fallbackFewShots()`)
- Test: `tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php` (new)

**Step 1: Write guardrail test for fallbackFewShots**

Create `tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php`:

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

// ==============================
// Guardrail: fallbackFewShots contain no C-Schablonen or Akademik
// ==============================

it('fallbackFewShots contain no c_schablonen patterns in C blocks', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'fallbackFewShots');
    $method->setAccessible(true);
    $messages = $method->invoke($agent);

    $cSchablonen = config('venditorix.wirklichkeit_spec.c_schablonen_patterns', [
        'echte\s+\w+\s+(entsteht|zeigt\s+sich|beginnt|waechst)',
        'wahre\s+\w+\s+(entsteht|zeigt\s+sich|beginnt)',
        'bedeutet,?\s+dass',
        'zeigt\s+sich\s+(immer\s+)?(darin|dort|dann)',
        'nur\s+dort\s+(entsteht|beginnt|waechst)',
    ]);
    $combinedRegex = '/(' . implode('|', $cSchablonen) . ')/ui';

    $akademikBlacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
        'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
        'paradigma', 'kompetenz', 'transformation', 'exzellenz',
        'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
        'konsolidierung', 'valorisierung', 'partizipation',
    ]);

    foreach ($messages as $message) {
        if ($message->role !== 'assistant') {
            continue;
        }

        $decoded = json_decode($message->content, true);

        if (! $decoded || ! isset($decoded['wirklichkeiten'])) {
            continue;
        }

        foreach ($decoded['wirklichkeiten'] as $i => $w) {
            $cContent = mb_strtolower($w['c']);

            // No C-Schablonen
            expect(preg_match($combinedRegex, $cContent))
                ->toBe(0, "Wirklichkeit {$i} C-block contains C-Schablone: '{$cContent}'");

            // No Akademik
            foreach ($akademikBlacklist as $term) {
                expect(str_contains($cContent, $term))
                    ->toBeFalse("Wirklichkeit {$i} C-block contains akademik term '{$term}': '{$cContent}'");
            }

            // No hinge in B
            $bContent = mb_strtolower($w['b']);
            $hingeInB = preg_match('/\b(weil|denn|da)\b/ui', $bContent);
            // Allow "da" only as part of compound words like "danach", "dabei", "damals"
            // Check for standalone "weil" and "denn" strictly
            expect(preg_match('/\bweil\b/ui', $bContent))
                ->toBe(0, "Wirklichkeit {$i} B-block contains hinge 'weil': '{$bContent}'");
            expect(preg_match('/\bdenn\b/ui', $bContent))
                ->toBe(0, "Wirklichkeit {$i} B-block contains hinge 'denn': '{$bContent}'");

            // C starts with hinge
            expect(preg_match('/^(weil|denn|da)\b/ui', trim($cContent)))
                ->toBe(1, "Wirklichkeit {$i} C-block does not start with hinge: '{$cContent}'");
        }
    }
});
```

**Step 2: Run test to verify it FAILS against current code**

Run: `php artisan test --compact --filter=fallbackFewShots_contain_no_c_schablonen`
Expected: FAIL — current fallbackFewShots contain "echte Steuerbarkeit erst dann entsteht", etc.

**Step 3: Rewrite `fallbackFewShots()` completely**

Replace the ENTIRE method body (lines 622–808) in `app/Ai/Agents/Stage01WarmUpAgent.php`. The new version uses 3 contrasting scenarios (IT/Cloud POS, Handwerk/Telefon, Beratung/POS) with spec-conform ABCD blocks:

**Key changes per scenario:**
- All C-blocks rewritten to vernacular ("weil man dann weiss, woran man ist" style)
- All B-blocks use psychological triggers or one micro-detail, no hinge words
- No "echte X entsteht", no "zeigt sich darin", no "nur dort, wo"
- No Akademik terms (Werthaltigkeit, Transparenz, Planungssicherheit, etc.)

```php
private function fallbackFewShots(): array
{
    return [
        // --- Scenario 1: IT / Cloud (POS, Skeptisch) ---
        new Message('user', "Kontext:\n" . implode("\n", [
            '- Branche: IT / Cloud-Infrastruktur',
            '- Produkt/Dienstleistung: Managed-Cloud-Migration',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: IT-Leiter, 35-50 Jahre',
            '',
            'Beliefs:',
            'Umwelt: "Cloud-Migrationen enden im Chaos"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer den Umzug nicht plant, steht nachher im Regen."',
            '   -> KONTROLL-REFERENZ (principle): "Strukturierte Uebergaenge sichern den laufenden Betrieb."',
            '',
            'Erfahrung: "Beim letzten Wechsel stand alles zwei Tage still"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn beim Wechsel der Laden stillsteht, hat keiner vorher nachgedacht."',
            '   -> KONTROLL-REFERENZ (principle): "Geplante Uebergaenge halten den Betrieb am Laufen."',
            '',
            'Werte: "Technologie soll dem Menschen dienen, nicht umgekehrt"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Gute Technik nimmt dir Arbeit ab, schlechte macht dir welche."',
            '   -> KONTROLL-REFERENZ (principle): "Dienende Technik entlastet den Menschen im Alltag."',
        ]) . "\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
        new Message('assistant', json_encode([
            'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit (Kontrollverlust → Verlangen nach Steuerbarkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: KONTROLLVERLUST\n  gegenteil: Steuerbarkeit\n  naturgesetz_prinzip: Wer den Ueberblick hat, muss nicht mehr hinterherrennen\n  MANGEL in B: Monitoring zeigt Unbekanntes, niemand weiss woher\n  GESETZ in C: Man will wissen, was passiert, statt staendig zu raten\n  BRUECKE: Unerklaerliche Meldungen beweisen, dass man ohne Plan nur reagiert\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: ERZWUNGENER STILLSTAND\n  gegenteil: Weiterlaufen\n  naturgesetz_prinzip: Wer vorher durchdenkt, steht nachher nicht dumm da\n  MANGEL in B: Schwarzer Bildschirm, keiner weiss warum\n  GESETZ in C: Man will nicht nochmal erleben, dass alles steht\n  BRUECKE: Stillstand beweist, dass vorher keiner nachgedacht hat\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: FREMDBESTIMMUNG DURCH TECHNIK\n  gegenteil: Entlastung\n  naturgesetz_prinzip: Gute Werkzeuge arbeiten fuer einen, nicht umgekehrt\n  MANGEL in B: Dashboard voller Warnungen, Team wartet statt zu arbeiten\n  GESETZ in C: Man merkt den Unterschied, wenn Technik einem den Ruecken freihaelt\n  BRUECKE: Wenn das Team wartet statt arbeitet, stimmt was nicht\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle B starten mit Szene/Erinnerung ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn/da in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Klischees in B ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Ueberblick, W2=Weiterlaufen, W3=Entlastung ✓\n7. D-VARIATION: W1='oder?', W2='nicht wahr?', W3='sehe ich das richtig?' ✓",
            'wirklichkeiten' => [
                [
                    'a' => 'Wahrscheinlich',
                    'b' => 'oeffnet man morgens das Logfile, sieht IP-Adressen aus Fernost im Sekundentakt auftauchen und fragt sich, ob jemand im Team ueberhaupt weiss, woher die kommen,',
                    'c' => 'da man erst dann ruhig arbeiten kann, wenn man nicht staendig raten muss, was im eigenen System passiert',
                    'd' => 'oder?',
                    'belief_reference' => 'Cloud-Migrationen enden im Chaos',
                    'psychological_layer' => 'environment',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                    'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Serverraum', 'handlung' => 'Logfile oeffnen', 'gegenstand' => 'Monitoring-Terminal'],
                ],
                [
                    'a' => 'Vermutlich',
                    'b' => 'haben Sie selbst schon erlebt, wie der Bildschirm schwarz wird, die Luefter pfeifen und keiner im Team sagen kann, wie lange es diesmal dauert,',
                    'c' => 'denn so etwas will man kein zweites Mal durchmachen, wenn es sich vermeiden laesst',
                    'd' => 'nicht wahr?',
                    'belief_reference' => 'Beim letzten Wechsel stand alles zwei Tage still',
                    'psychological_layer' => 'experience',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                    'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Buero', 'handlung' => 'Bildschirm wird schwarz', 'gegenstand' => 'Support-Hotline'],
                ],
                [
                    'a' => 'Vielleicht',
                    'b' => 'sitzen Sie abends vor dem Deployment-Dashboard, zaehlen die offenen Incidents und merken, dass Sie gerade mehr fuer die Technik arbeiten als die Technik fuer Sie,',
                    'c' => 'weil man den Unterschied sofort spuert, wenn einem ein Werkzeug den Ruecken freihaelt, statt noch mehr Arbeit zu machen',
                    'd' => 'sehe ich das richtig?',
                    'belief_reference' => 'Technologie soll dem Menschen dienen, nicht umgekehrt',
                    'psychological_layer' => 'values',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                    'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Buero', 'handlung' => 'Incidents zaehlen', 'gegenstand' => 'Deployment-Dashboard'],
                ],
            ],
        ])),

        // --- Scenario 2: Handwerk / Telefon (kontrastierend: anderer Kanal + andere Branche) ---
        new Message('user', "Kontext:\n" . implode("\n", [
            '- Branche: Handwerk / Sanierung',
            '- Produkt/Dienstleistung: Komplettsanierung Badezimmer',
            '- Gespraechstyp: Verkaufsleitfaden Telefon',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Genervt',
            '- Zielgruppe: Eigenheimbesitzer, 40-60 Jahre',
            '',
            'Beliefs:',
            'Umwelt: "Handwerker kommen nie puenktlich und der Preis explodiert"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer vorher sagt, was es kostet und wann es fertig ist, dem glaubt man auch."',
            '   -> KONTROLL-REFERENZ (principle): "Verbindliche Zusagen schaffen Vertrauen in den Zeitplan."',
            '',
            'Erfahrung: "Letztes Mal war drei Wochen laenger Baustelle als geplant"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer sich an Absprachen haelt, braucht keine Ausreden."',
            '   -> KONTROLL-REFERENZ (principle): "Eingehaltene Absprachen beweisen Zuverlaessigkeit."',
            '',
            'Werte: "Mein Zuhause ist mein Rueckzugsort — ich will keinen Stress"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer ins fremde Wohnzimmer kommt, zieht die Schuhe aus."',
            '   -> KONTROLL-REFERENZ (principle): "Respekt vor dem Lebensraum des Kunden zeigt echte Wertschaetzung."',
        ]) . "\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
        new Message('assistant', json_encode([
            'reasoning' => "BEDUERFNIS-KOMPASS: Komfort (Unzuverlaessigkeit → Verlangen nach Einfachheit und Planbarkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: UNZUVERLAESSIGKEIT\n  gegenteil: Planbarkeit\n  naturgesetz_prinzip: Wer vorher sagt was Sache ist, dem nimmt man auch den Rest ab\n  MANGEL in B: Plastikfolie haengt seit Wochen, Nachbar fragt schon\n  GESETZ in C: Man will einfach wissen, wann es fertig ist, ohne staendig nachfragen zu muessen\n  BRUECKE: Wenn der Nachbar schon fragt, hat der Zeitplan nicht gehalten\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: KONTROLLVERLUST UEBER ZEITPLAN\n  gegenteil: Verlassbarkeit\n  naturgesetz_prinzip: Man merkt schnell, ob jemand sich an das haelt, was er gesagt hat\n  MANGEL in B: Dritter durchgestrichener Termin im Kalender\n  GESETZ in C: Man achtet darauf, ob Absprachen halten, nicht nur ob sie gut klingen\n  BRUECKE: Durchgestrichene Termine beweisen, dass Worte allein nicht reichen\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: VERLETZUNG DES PRIVATEN RAUMS\n  gegenteil: Ruhe zuhause\n  naturgesetz_prinzip: Wer zu einem nach Hause kommt, sollte sich benehmen\n  MANGEL in B: Stiefelspuren auf den Fliesen, Werkzeugkiste im Flur\n  GESETZ in C: Man merkt sofort, ob jemand das eigene Zuhause respektiert oder nicht\n  BRUECKE: Stiefelspuren zeigen, ob jemand mitdenkt\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle starten mit Szene/Erinnerung ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Blacklist-Klischees ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Planbarkeit, W2=Verlassbarkeit, W3=Ruhe ✓\n7. D-VARIATION: W1='oder?', W2='stimmt\\'s?', W3='sehe ich das richtig?' ✓",
            'wirklichkeiten' => [
                [
                    'a' => 'Wahrscheinlich',
                    'b' => 'haengt gerade Plastikfolie ueber dem Sofa, eine feine Staubschicht liegt auf dem Esstisch und der Nachbar fragt schon ueber den Zaun, wann das endlich fertig wird,',
                    'c' => 'da man einfach wissen will, wann es soweit ist, ohne jede Woche neu nachfragen zu muessen',
                    'd' => 'oder?',
                    'belief_reference' => 'Handwerker kommen nie puenktlich und der Preis explodiert',
                    'psychological_layer' => 'environment',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                    'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Wohnbereich', 'handlung' => 'Nachbar fragt', 'gegenstand' => 'Plastikfolie'],
                ],
                [
                    'a' => 'Vermutlich',
                    'b' => 'haben Sie selbst schon erlebt, wie Sie morgens den Kalender aufschlagen, den dritten durchgestrichenen Fertigstellungstermin sehen und sich fragen, ob das jemals ein Ende nimmt,',
                    'c' => 'denn man achtet irgendwann nicht mehr auf die Versprechen, sondern nur noch darauf, ob sie auch eingehalten werden',
                    'd' => "stimmt's?",
                    'belief_reference' => 'Letztes Mal war drei Wochen laenger Baustelle als geplant',
                    'psychological_layer' => 'experience',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                    'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Kueche', 'handlung' => 'Kalender aufschlagen', 'gegenstand' => 'Fertigstellungstermin'],
                ],
                [
                    'a' => 'Vielleicht',
                    'b' => 'wollen Sie abends nach einem langen Tag einfach nur die Tuer hinter sich schliessen und durchatmen — ohne Stiefelspuren auf den Fliesen und ohne offene Werkzeugkiste im Flur,',
                    'c' => 'weil man sofort merkt, ob jemand das eigene Zuhause genauso behandelt, wie man es selbst tun wuerde',
                    'd' => 'sehe ich das richtig?',
                    'belief_reference' => 'Mein Zuhause ist mein Rueckzugsort — ich will keinen Stress',
                    'psychological_layer' => 'values',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                    'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Flur', 'handlung' => 'Tuer schliessen', 'gegenstand' => 'Stiefelspuren'],
                ],
            ],
        ])),

        // --- Scenario 3: Dienstleistung / Beratung (POS, Skeptisch) ---
        new Message('user', "Kontext:\n" . implode("\n", [
            '- Branche: Unternehmensberatung',
            '- Produkt/Dienstleistung: Strategieberatung fuer Mittelstand',
            '- Gespraechstyp: Verkaufsleitfaden POS',
            '- Anrede: Sie (formell)',
            '- Emotionaler Zustand: Skeptisch',
            '- Zielgruppe: Geschaeftsfuehrer, 40-55 Jahre',
            '',
            'Beliefs:',
            'Umwelt: "Berater erzaehlen nur, was man hoeren will"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer nur Honig ums Maul schmiert, dem traut man nicht ueber den Weg."',
            '   -> KONTROLL-REFERENZ (principle): "Ehrliche Kommunikation schafft belastbare Beziehungen."',
            '',
            'Erfahrung: "Der letzte Berater hat schoene Folien gemacht, aber nichts veraendert"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Reden ist Silber, Umsetzen ist Gold."',
            '   -> KONTROLL-REFERENZ (principle): "Begleitete Umsetzung bringt messbare Veraenderung."',
            '',
            'Werte: "Ich will einen Partner auf Augenhoehe, keinen Besserwisser"',
            '   -> RICHTUNGS-IMPULS (folk_rule): "Wer nur redet und nie zuhoert, ist kein Partner."',
            '   -> KONTROLL-REFERENZ (principle): "Geteilte Verantwortung traegt jede Partnerschaft."',
        ]) . "\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
        new Message('assistant', json_encode([
            'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit (Schoenrednerei → Verlangen nach Ehrlichkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: SCHOENREDNEREI\n  gegenteil: Ehrlichkeit\n  naturgesetz_prinzip: Man merkt schnell, ob jemand auch die unbequemen Sachen anspricht\n  MANGEL in B: Drittes Meeting, selbe Folie, keiner traut sich was zu sagen\n  GESETZ in C: Man vertraut jemandem erst, wenn er auch das sagt, was man nicht hoeren will\n  BRUECKE: Wenn die unbequeme Frage im Raum haengt und keiner spricht, fehlt Ehrlichkeit\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: FOLGENLOSIGKEIT\n  gegenteil: Wirkung\n  naturgesetz_prinzip: Man schaut irgendwann nicht mehr auf die Worte, sondern auf die Ergebnisse\n  MANGEL in B: Beratungsordner verstaubt, Team macht weiter wie vorher\n  GESETZ in C: Man glaubt erst an Veraenderung, wenn sich auch wirklich etwas bewegt\n  BRUECKE: Wenn der Ordner verstaubt und nichts passiert, war alles nur Gerede\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: ASYMMETRIE\n  gegenteil: Augenhoehe\n  naturgesetz_prinzip: Man spuert sofort, ob jemand mit einem redet oder auf einen herab\n  MANGEL in B: Einer redet, einer nickt, keiner fragt nach\n  GESETZ in C: Man arbeitet lieber mit jemandem zusammen, der zuhoert, als mit jemandem, der immer schon alles weiss\n  BRUECKE: Wenn nur einer redet und der andere nickt, ist das keine Partnerschaft\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle starten direkt ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Blacklist-Klischees ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Ehrlichkeit, W2=Wirkung, W3=Augenhoehe ✓\n7. D-VARIATION: W1='oder?', W2='nicht wahr?', W3='sehe ich das richtig?' ✓",
            'wirklichkeiten' => [
                [
                    'a' => 'Wahrscheinlich',
                    'b' => 'sitzt man im dritten Meeting, dieselbe Folie leuchtet auf, eine unbequeme Frage haengt im Raum und niemand spricht sie aus,',
                    'c' => 'da man jemandem erst dann glaubt, wenn er auch die Dinge anspricht, die man nicht so gerne hoert',
                    'd' => 'oder?',
                    'belief_reference' => 'Berater erzaehlen nur, was man hoeren will',
                    'psychological_layer' => 'environment',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                    'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Meetingraum', 'handlung' => 'Folie anschauen', 'gegenstand' => 'Praesentationsfolie'],
                ],
                [
                    'a' => 'Vermutlich',
                    'b' => 'haben Sie auch schon erlebt, wie der Beratungsordner im Regal verstaubt, die Empfehlungen nie umgesetzt wurden und Ihr Team am naechsten Montag einfach weitermacht wie vorher,',
                    'c' => 'denn man glaubt irgendwann nicht mehr an schoene Worte, sondern schaut nur noch, ob sich wirklich etwas bewegt',
                    'd' => 'nicht wahr?',
                    'belief_reference' => 'Der letzte Berater hat schoene Folien gemacht, aber nichts veraendert',
                    'psychological_layer' => 'experience',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                    'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Buero', 'handlung' => 'Beratungsordner verstaubt', 'gegenstand' => 'Beratungsordner'],
                ],
                [
                    'a' => 'Vielleicht',
                    'b' => 'kennen Sie als Geschaeftsfuehrer den Moment, in dem einer redet, Sie hoeflich nicken und innerlich denken: Der versteht gar nicht, wie es hier wirklich laeuft,',
                    'c' => 'weil man lieber mit jemandem zusammenarbeitet, der zuhoert und mitdenkt, als mit jemandem, der immer schon alles weiss',
                    'd' => 'sehe ich das richtig?',
                    'belief_reference' => 'Ich will einen Partner auf Augenhoehe, keinen Besserwisser',
                    'psychological_layer' => 'values',
                    'is_deduced' => false,
                    'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                    'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Besprechungsraum', 'handlung' => 'hoeflich nicken', 'gegenstand' => 'Praesentationsfolie'],
                ],
            ],
        ])),
    ];
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=fallbackFewShots_contain_no_c_schablonen`
Expected: PASS

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php
git commit -m "fix: rewrite fallbackFewShots to eliminate C-Schablonen from conversational few-shots"
```

---

## Task B: Replace Few-Shot Text Examples in `blockHardConstraints()` + `instructions()`

**Impact:** HIGH — The BAD→GOOD section and inline GOOD examples in the instruction text also teach patterns.

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (lines 51-67 `$negativbeispiele`, lines 117-123 ABSTRAKTIONS-LIFT examples, lines 299-366 `blockHardConstraints()`)
- Test: extend `Stage01WarmUpAgentPromptGuardrailTest.php`

**Step 1: Write guardrail test for instruction text**

Add to `tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php`:

```php
it('system prompt contains no c_schablonen as GOOD examples', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    // These patterns must NOT appear anywhere in the prompt as positive/good examples
    $forbiddenGoodPatterns = [
        'echte Partnerschaften nur dann entstehen',
        'echte Planungssicherheit nur dort entsteht',
        'nachhaltiges Vertrauen nur dort waechst',
        'echte Klarheit immer nur dort entsteht',
        'entsteht nur dort, wo',
        'zeigt sich darin, dass',
        'echte Wirksamkeit entsteht nur dort',
        'echte Augenhoehe und echtes Miteinander erst dann entstehen',
    ];

    foreach ($forbiddenGoodPatterns as $pattern) {
        expect(str_contains($prompt, $pattern))
            ->toBeFalse("System prompt still contains C-Schablone pattern: '{$pattern}'");
    }
});
```

**Step 2: Run test to verify it FAILS**

Run: `php artisan test --compact --filter=system_prompt_contains_no_c_schablonen`
Expected: FAIL — current prompt contains "echte Partnerschaften nur dann entstehen" at line 123.

**Step 3: Fix `$negativbeispiele` (lines 51-67)**

Replace the inline `$negativbeispiele` variable in `instructions()`:

```php
$negativbeispiele = <<<'NEG'
        ## Negativbeispiele (SO NICHT generieren!)

        SCHLECHT (Die woertliche Falle - Dornen benutzt):
        Belief: "Makler kassieren hohe Provisionen für wenig Arbeit."
        Output: "Vermutlich haben Sie schon das Gefuehl gehabt, dass Makler oft hohe Provisionen kassieren, ohne viel zu arbeiten, oder?"
        → FEHLER: Nutzt negative Reizwoerter ("Provision", "wenig Arbeit"). Der Kunde fuehlt sich angegriffen.

        SCHLECHT (Zu kurze Wahrnehmungsbruecke in Teil B):
        Output: "Vielleicht haben Sie auch schon bemerkt, dass [C-Teil]..."
        → FEHLER: Keine Szene aufgebaut. Teil B muss den Kunden in eine nachfuehlbare Erfahrung hineinziehen.

        SCHLECHT (Kein logisches Reframing / Loest Angst aus):
        Belief: "Nebenkosten explodieren nach dem Kauf."
        Output: "...dass nach dem Kauf oft die Kosten steigen, oder?"
        → FEHLER: Verursacht Angst. Ein Fuchs spricht stattdessen ueber Ruhe im Kopf und klare Zahlen von Anfang an.
        NEG;
```

Key change: The last line no longer says "Planungssicherheit durch absolute Kostentransparenz" (Akademik), but "Ruhe im Kopf und klare Zahlen" (Alltagssprache).

**Step 4: Fix ABSTRAKTIONS-LIFT example (line 117-123)**

Replace lines 117-123:

```php
        2. **ABSTRAKTIONS-LIFT:** Steige eine logische Ebene hoeher. Sprich statt ueber "Kosten" ueber "gutes Gefuehl beim Geldausgeben", statt ueber "Druck" ueber "Ruhe im Kopf".
        3. **NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE:**
           Wenn eine Reframe-Logik zum Belief geliefert wird, enthaelt sie zwei Teile:
           - **folk_rule** = RICHTUNGS-IMPULS fuer den C-Teil. Gibt die Richtung vor — kopiere sie NIEMALS woertlich! Verwandle sie in einen Satz, den man am Stammtisch sagen wuerde.
           - **principle** = KONTROLL-REFERENZ (Self-Check). Pruefe nach dem Schreiben: Passt mein C-Teil zur Richtung des Prinzips? Wenn nein → umformulieren.
        SCHLECHT (1:1 Kopie): "eine nachhaltige Beratungspartnerschaft darauf basiert, dass der langfristige Erfolg..."
        GUT (Stammtisch): "man lieber mit jemandem zusammenarbeitet, der zuhoert, als mit jemandem, der immer schon alles weiss"
```

**Step 5: Rewrite `blockHardConstraints()` few-shot section (lines 343-365)**

Replace the `$fewShotExamples` heredoc with the full 12 GOOD + 3 BAD→GOOD pack:

```php
$fewShotExamples = <<<'EXAMPLES'

        === PREMIUM-BEISPIELE (SO soll es klingen!) ===

        1) A: Vermutlich
           B: haben Sie gerade ein paar Angebote offen, vielleicht sogar mit Notizen am Rand, und merken dieses kleine Fragezeichen im Bauch
           C: weil man erst dann wirklich Ruhe im Kopf hat, wenn man weiss, woran man ist
           D: nicht wahr?

        2) A: Unter Umstaenden
           B: haben Sie schon mit zwei, drei Anbietern telefoniert und danach im Posteingang nach der versprochenen Offerte gesucht
           C: weil man ungern Zeit verliert, wenn am Ende doch wieder nachgefasst werden muss
           D: oder?

        3) A: Vielleicht
           B: hat Ihnen jemand schon nach fuenf Minuten ein Angebot geschickt, obwohl noch nicht mal alle Punkte geklaert waren
           C: weil man sich dann schnell fragt, ob jemand wirklich verstanden hat, was einem wichtig ist
           D: stimmt's?

        4) A: Moeglicherweise
           B: sitzen Sie abends kurz am Laptop und klicken sich durch Vergleichsseiten, bis alles gleich klingt
           C: weil man sich am Ende einfach sicher fuehlen will, ohne staendig zu raten
           D: nicht wahr?

        5) A: Wahrscheinlich
           B: haben Sie beim Lesen der Bedingungen irgendwo angehalten und gedacht: «Moment, was heisst das konkret fuer mich?»
           C: weil man lieber einmal sauber prueft, als spaeter eine boese Ueberraschung zu erleben
           D: oder?

        6) A: Eventuell
           B: haben Sie schon erlebt, dass nach dem Abschluss ploetzlich niemand mehr erreichbar ist und man zweimal nachhaken muss
           C: weil man sich auf einen Partner erst dann verlaesst, wenn er auch nach dem Ja noch greifbar bleibt
           D: nicht wahr?

        7) A: Vermutlich
           B: schauen Sie auf die Zahl unten rechts und rechnen kurz im Kopf: «Was bekomme ich dafuer wirklich?»
           C: weil man sein Geld lieber fuer etwas ausgibt, das sich im Alltag bezahlt macht
           D: stimmt's?

        8) A: Vielleicht
           B: haben Sie erst dann ein gutes Gefuehl, wenn Sie entweder selbst testen konnten oder jemand aus Ihrem Umfeld ehrlich gesagt hat: «Passt.»
           C: weil man sich erst dann sicher fuehlt, wenn etwas wirklich funktioniert
           D: oder?

        9) A: Wahrscheinlich
           B: wuenschen Sie sich insgeheim ein Angebot, bei dem Sie nicht lange gruebeln muessen, sondern einfach nicken koennen
           C: weil man dann merkt: passt – ohne Bauchweh
           D: nicht wahr?

        10) A: Unter Umstaenden
            B: denken Sie bei der Entscheidung auch daran, wie viel Aerger man sich sparen kann, wenn von Anfang an alles stimmt
            C: weil man lieber einmal richtig waehlt, als spaeter nachbessern zu muessen
            D: oder?

        11) A: Moeglicherweise
            B: bleiben Sie lieber beim Bekannten, obwohl es nicht ganz passt, einfach aus dem Gedanken heraus: «lieber nichts riskieren»
            C: weil man bei solchen Entscheidungen oft zuerst Sicherheit sucht, bevor man etwas Neues wagt
            D: nicht wahr?

        12) A: Vielleicht
            B: hat Sie schon mal etwas eiskalt erwischt, als im Kleingedruckten ploetzlich ein Punkt ganz anders wirkte, als er vorher klang
            C: weil man solche Ueberraschungen am liebsten von vornherein ausschliesst
            D: stimmt's?

        === NEGATIVBEISPIELE (BAD → GOOD) ===

        A) Fehler: Hinge in B
        BAD  B: "haben Sie schon Angebote gesehen, die gut klangen, weil man Ihnen vieles verspricht"
        GOOD B: "haben Sie schon Angebote gesehen, die gut klangen, und trotzdem blieb dieses kleine Fragezeichen"
        GRUND: "weil" ist verboten in B. Scharnier gehoert an den C-Start.

        B) Fehler: C-Schablone
        BAD  C: "weil echte Sicherheit dort entsteht, wo Vereinbarungen eingehalten werden"
        GOOD C: "weil man sich erst dann sicher fuehlt, wenn Abmachungen auch wirklich halten"
        GRUND: "echte X entsteht dort, wo" ist eine hohle Schablone. Nutze Alltagssprache.

        C) Fehler: Akademik-Sprache
        BAD  C: "weil Transparenz und Werthaltigkeit die Grundlage einer guten Entscheidung sind"
        GOOD C: "weil man wissen will, was man bekommt – ohne schoenes Gerede"
        GRUND: "Transparenz/Werthaltigkeit" sind Berater-Woerter. Nutze Kundensprache.
        EXAMPLES;
```

**Step 6: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentPromptGuardrail`
Expected: ALL PASS

**Step 7: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php
git commit -m "fix: replace all instruction-text few-shots with spec-conform 12 GOOD + 3 BAD->GOOD pack"
```

---

## Task C: StageAgent — Remove C-Schablonen from `abstractionLiftInstruction()` + `logicBridgeInstruction()`

**Impact:** HIGH — These methods are inherited by ALL stage agents.

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php` (lines 128-171 `abstractionLiftInstruction()`, lines 177-231 `logicBridgeInstruction()`)
- Test: extend `Stage01WarmUpAgentPromptGuardrailTest.php`

**Step 1: Write test**

Add to test file:

```php
it('StageAgent prompt helpers contain no c_schablonen as GOOD examples', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    // Use reflection to call inherited methods
    $methods = ['abstractionLiftInstruction', 'logicBridgeInstruction'];

    foreach ($methods as $methodName) {
        $method = new ReflectionMethod($agent, $methodName);
        $method->setAccessible(true);
        $text = $method->invoke($agent);

        $forbiddenInGood = [
            'entsteht nur dort',
            'entsteht, wo',
            'waechst nur dort',
            'zeigt sich darin',
            'nur dort entstehen',
        ];

        // Check: these patterns must not appear in lines that are labeled as GUT/GOOD/RICHTIG
        // Simple approach: they should not appear at all in the instruction text
        foreach ($forbiddenInGood as $pattern) {
            // Only flag if it appears in a "GUT:" or "RICHTIG" context
            if (preg_match('/(?:GUT|RICHTIG)[^"]*"[^"]*' . preg_quote($pattern) . '/i', $text)) {
                expect(true)->toBeFalse("Method {$methodName} teaches C-Schablone as GOOD: '{$pattern}'");
            }
        }
    }
});
```

**Step 2: Run test to verify it FAILS**

Run: `php artisan test --compact --filter=StageAgent_prompt_helpers_contain_no_c_schablonen`
Expected: FAIL

**Step 3: Rewrite `abstractionLiftInstruction()` examples**

In `app/Ai/Agents/StageAgent.php`, replace lines 155-170:

```php
        ### PFLICHT-QUALITAET des C-Teils:
        Der Satz muss auf einer HOEHEREN logischen Ebene operieren als der Belief — aber in ALLTAGSSPRACHE.
        - Belief spricht ueber GELD → C spricht ueber "gutes Gefuehl beim Geldausgeben", "lohnt sich im Alltag"
        - Belief spricht ueber ZEIT → C spricht ueber "Ruhe im Kopf", "nicht staendig nachfragen muessen"
        - Belief spricht ueber VERTRAUEN → C spricht ueber "sich aufeinander verlassen koennen", "Wort halten"
        - Belief spricht ueber QUALITAET → C spricht ueber "funktioniert einfach", "macht was es soll"

        ### SELBST-CHECK fuer den C-Teil:
        "Klingt dieser Satz wie etwas, das man am Stammtisch oder in der Werkstatt sagen wuerde?"
        - JA → Einfach genug. RICHTIG.
        - NEIN → Klingt nach Unternehmensberatung. VEREINFACHEN!

        SCHLECHT: "dass ein guter Berater Ihnen dabei hilft, die richtige Entscheidung zu treffen"
        → PITCH! Klingt nach Werbung fuer den Berater.

        GUT: "dass man sich bei grossen Entscheidungen am wohlsten fuehlt, wenn man alle Fakten kennt"
        → STAMMTISCH! So redet man wirklich.

        SCHLECHT: "dass professionelle Begleitung den Unterschied macht"
        → PITCH! "professionelle Begleitung" = verkleidetes Verkaufsargument.

        GUT: "dass man die wirklich wichtigen Entscheidungen im Leben am liebsten trifft, wenn man sich rundum informiert fuehlt"
        → STAMMTISCH! Gilt fuer jeden Menschen, in jeder Situation.
```

**Step 4: Rewrite `logicBridgeInstruction()` examples**

Replace the MANGEL-GESETZ-PAARE at lines 207-218:

```php
        ### MANGEL-GESETZ-PAARE (Beispiele):

        Belief: "IT-Projekte werden immer teurer"
        MANGEL: Fehlende Kostenkontrolle
        B: "...auf eine Schlussrechnung starren, auf der Positionen auftauchen, die im ersten Angebot nirgends standen..."
        C: "...da man sich erst dann gut fuehlt, wenn man von Anfang an weiss, was auf einen zukommt"
        BRUECKE: Die unerwarteten Positionen (B) beweisen, dass man ohne klare Ansage nur raten kann (C). ✓

        Belief: "Berater erzaehlen nur, was man hoeren will"
        MANGEL: Fehlende Ehrlichkeit
        B: "...in einem Beratungsgespraech sitzen und merken, dass Ihnen zum dritten Mal dieselbe Folie mit denselben Zahlen gezeigt wird, ohne dass jemand die unbequeme Frage anspricht..."
        C: "...denn man vertraut jemandem erst dann, wenn er auch die Dinge anspricht, die man nicht so gerne hoert"
        BRUECKE: Die vermiedene unbequeme Frage (B) beweist, dass Vertrauen nur durch Ehrlichkeit entsteht (C). ✓
```

**Step 5: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentPromptGuardrail`
Expected: ALL PASS

**Step 6: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/StageAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php
git commit -m "fix: remove C-Schablonen from abstractionLift + logicBridge GOOD examples"
```

---

## Task D: Camera-Rule Stage01-Compatible — Allow Mental Verbs in B

**Impact:** HIGH — Current camera rule FORBIDS the verbs that all good examples use.

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php` (lines 87-122 `cameraRuleInstruction()`)
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (override or conditional)
- Test: extend guardrail test

**Step 1: Write test**

Add to test file:

```php
it('Stage01 prompt does not forbid mental verbs in B', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    // These mental verbs MUST NOT appear in a "VERBOTENE WOERTER im B-Teil" block
    $mentalVerbs = ['erleben', 'denken', 'spueren', 'fragen'];

    foreach ($mentalVerbs as $verb) {
        // Check if verb appears in a VERBOTEN/BLACKLIST context
        if (preg_match('/VERBOT[^}]{0,200}' . preg_quote($verb) . '/si', $prompt)) {
            expect(true)->toBeFalse("Stage01 prompt forbids mental verb '{$verb}' in B-Teil");
        }
    }
});

it('Stage01 prompt does not require strict ORT+HANDLUNG+GEGENSTAND', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    // Should NOT contain the strict 2-of-3 requirement
    expect(str_contains($prompt, 'mindestens 2 von 3'))
        ->toBeFalse('Stage01 prompt still requires strict ORT+HANDLUNG+GEGENSTAND (2 of 3)');
});
```

**Step 2: Run tests to verify FAIL**

Run: `php artisan test --compact --filter=Stage01_prompt_does_not_forbid`
Expected: FAIL

**Step 3: Override `cameraRuleInstruction()` in Stage01WarmUpAgent**

Add a new override method in `app/Ai/Agents/Stage01WarmUpAgent.php` (after `repairModeInstruction()`):

```php
/**
 * Stage01-specific camera rule: relaxed for warm-up phase.
 * Allows mental verbs (merken, fragen, erleben, spueren, denken) in B
 * and requires only 1 micro-detail instead of strict ORT+HANDLUNG+GEGENSTAND.
 */
protected function cameraRuleInstruction(): string
{
    return <<<'RULE'
        ## MIKRO-DETAIL-REGEL fuer Teil B (Wahrnehmungsbruecke) — PFLICHT

        Teil B soll den Kunden in eine NACHFUEHLBARE ERFAHRUNG hineinziehen.
        Das gelingt am besten durch eine Mischung aus:
        - **Psychologischem Trigger** (merken, fragen, spueren, erleben, denken) — erlaubt und erwuenscht!
        - **Mindestens 1 konkretes Mikro-Detail** (ein Gegenstand, eine Handlung, ein Ort, eine Zahl)

        ### ERLAUBTE Formulierungen im B-Teil:
        "haben Sie auch schon erlebt, dass...", "haben Sie sich gefragt, ob...",
        "merken Sie dieses kleine Fragezeichen...", "denken Sie manchmal..."
        → Diese psychologischen Trigger sind in Stage01 ERWUENSCHT!

        ### PFLICHT im B-Teil:
        Neben dem psychologischen Trigger MUSS mindestens 1 konkretes Detail vorkommen:
        - Ein Gegenstand: "Angebote mit Notizen am Rand", "die Zahl unten rechts", "der Kalender"
        - Eine Handlung: "rechnen kurz im Kopf", "klicken sich durch Vergleichsseiten"
        - Ein Ort: "im Posteingang", "am Laptop", "im Autohaus"
        EIN Detail genuegt — kein Pflicht-Tripel aus ORT+HANDLUNG+GEGENSTAND.

        ### VERBOTEN im B-Teil:
        - Reine Abstraktionen OHNE jedes Detail: "haben Sie Probleme mit der Situation" → ZU VAGE
        - Kausale Scharnier-Woerter: "weil", "denn" → gehoeren an den C-Start!

        ### SELBST-CHECK:
        "Kann der Kunde sich in dieser Erfahrung wiederfinden? Taucht mindestens 1 konkretes Detail auf?"
        - JA → B ist lebendig genug. BEHALTEN.
        - NEIN → Fuege 1 Mikro-Detail hinzu!

        GUT: "haben Sie gerade ein paar Angebote offen, vielleicht sogar mit Notizen am Rand, und merken dieses kleine Fragezeichen im Bauch"
        → Psychologischer Trigger + Mikro-Detail (Angebote mit Notizen). STARK!

        GUT: "haben Sie beim Lesen der Bedingungen irgendwo angehalten und gedacht: Moment, was heisst das konkret fuer mich?"
        → Psychologischer Trigger + Mikro-Detail (Bedingungen lesen, anhalten). STARK!

        SCHLECHT: "haben Sie auch schon bemerkt, dass es schwierig ist"
        → Nur Abstraktion, kein Detail. ZU VAGE. Fuege 1 Mikro-Detail hinzu!
        RULE;
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=Stage01_prompt_does_not_forbid`
Expected: ALL PASS

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php app/Ai/Agents/StageAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php
git commit -m "fix: override camera rule for Stage01 — allow mental verbs, relax ORT+HANDLUNG+GEGENSTAND to 1 micro-detail"
```

---

## Task E: Stage01 Intensity Override — No Nominalization, Relaxed Camera

**Impact:** MEDIUM — Prevents intensity instructions from re-introducing Akademik.

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php` (override `intensityInstruction()`)

**Step 1: Write test**

Add to test file:

```php
it('Stage01 prompt does not contain nominalization density requirements', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    expect(str_contains($prompt, 'Nominalisierungs-Dichte'))
        ->toBeFalse('Stage01 prompt contains nominalization density requirement');
    expect(str_contains($prompt, 'Nominalisierungs-Pflicht'))
        ->toBeFalse('Stage01 prompt contains nominalization requirement');
});
```

**Step 2: Run test to verify FAIL**

Run: `php artisan test --compact --filter=nominalization_density`
Expected: FAIL

**Step 3: Override `intensityInstruction()` in Stage01WarmUpAgent**

Add to `Stage01WarmUpAgent.php`:

```php
/**
 * Stage01-specific intensity: no nominalization requirements, no camera strictness enforcement.
 * Stage01 warm-up phase uses Alltagssprache exclusively.
 */
protected function intensityInstruction(): string
{
    $level = $this->script->fuchs_intensity ?? 3;
    $profile = \App\Support\FuchsIntensitaet::forLevel($level);

    return <<<RULE
        ## FUCHS-INTENSITAET — Stage01 Warm-up (Level {$level}/5: {$profile->label})

        ### VERDICHTUNGS-STUFE:
        {$profile->promptDirective}

        ### STAGE01-REGEL:
        In der Aufwaermphase (Stage01) gilt: NUR Alltagssprache.
        Verwende KEINE Erickson'schen Nominalisierungen oder abstrakte Werte-Begriffe im C-Teil.
        Der C-Teil soll klingen wie etwas, das man am Stammtisch sagen wuerde.

        Statt "Werthaltigkeit" → "wenn sich das Geld auch lohnt"
        Statt "Planungssicherheit" → "wenn man weiss, was auf einen zukommt"
        Statt "Transparenz" → "wenn man sieht, was Sache ist"
        Statt "Souveraenitaet" → "wenn man sich sicher fuehlt"
        RULE;
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentPromptGuardrail`
Expected: ALL PASS

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Unit/Ai/Agents/Stage01WarmUpAgentPromptGuardrailTest.php
git commit -m "fix: override intensity for Stage01 — no nominalization density, Alltagssprache only"
```

---

## Task F: CustomerNeed::promptHint Werkstatt-Deutsch

**Impact:** MEDIUM — Prevents need-driven C-Teil from introducing Akademik.

**Files:**
- Modify: `app/Enums/CustomerNeed.php`

**Step 1: Write test**

Create or add to an appropriate test file:

```php
it('CustomerNeed promptHint contains no akademik blacklist terms', function () {
    $akademikBlacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
        'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
        'paradigma', 'kompetenz', 'transformation', 'exzellenz',
        'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
        'konsolidierung', 'valorisierung', 'partizipation',
    ]);

    // Also check common near-akademik that promptHint might push
    $extraForbidden = ['transparenz', 'planungssicherheit', 'klarheit', 'entscheidungssicherheit'];
    $allForbidden = array_merge($akademikBlacklist, $extraForbidden);

    foreach (\App\Enums\CustomerNeed::cases() as $need) {
        $hint = mb_strtolower($need->promptHint());

        foreach ($allForbidden as $term) {
            expect(str_contains($hint, $term))
                ->toBeFalse("CustomerNeed::{$need->name} promptHint contains akademik term '{$term}': '{$hint}'");
        }
    }
});
```

**Step 2: Run test to verify FAIL**

Run: `php artisan test --compact --filter=CustomerNeed_promptHint_contains_no_akademik`
Expected: Likely FAIL (current hints probably use terms like "Planungssicherheit", "Werthaltigkeit")

**Step 3: Rewrite `promptHint()` in `app/Enums/CustomerNeed.php`**

Replace each case's hint with vernacular longing anchors. The exact structure depends on the enum, but the pattern should be:

```php
public function promptHint(): string
{
    return match ($this) {
        self::Profit => 'Der C-Teil soll in Richtung "rechnet sich" / "lohnt sich unterm Strich" / "Aufpreis zahlt sich aus" zeigen. Keine Akademik — sprich wie ein Kunde, der sein Geld zusammenhaelt.',
        self::Security => 'Der C-Teil soll in Richtung "ruhig im Kopf" / "keine boesen Ueberraschungen" / "weiss woran man ist" zeigen. Keine Akademik — sprich wie jemand, der nachts gut schlafen will.',
        self::Comfort => 'Der C-Teil soll in Richtung "laeuft einfach" / "weniger Aufwand" / "muss man sich nicht drum kuemmern" zeigen. Keine Akademik — sprich wie jemand, der es bequem haben will.',
        self::Prestige => 'Der C-Teil soll in Richtung "kann man herzeigen" / "da steckt was dahinter" / "gut dastehen" zeigen. Keine Akademik — sprich wie jemand, der stolz sein will.',
        self::Joy => 'Der C-Teil soll in Richtung "macht einfach Spass" / "freut man sich drauf" / "gutes Gefuehl dabei" zeigen. Keine Akademik — sprich wie jemand, der sich freuen will.',
    };
}
```

NOTE: Adapt to the actual enum case names. The key principle: each hint gives 3 short vernacular longing phrases as direction, explicitly says "Keine Akademik", and ends with a relatable persona description.

**Step 4: Run tests**

Run: `php artisan test --compact --filter=CustomerNeed_promptHint`
Expected: ALL PASS

**Step 5: Pint + Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Enums/CustomerNeed.php tests/Unit/Enums/CustomerNeedTest.php
git commit -m "fix: rewrite CustomerNeed::promptHint to Werkstatt-Deutsch longing anchors"
```

---

## Task G: Run Full Test Suite + Validation

**Step 1: Run all tests**

Run: `php artisan test --compact`
Expected: ALL PASS

**Step 2: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Final commit if needed**

```bash
git add -A
git commit -m "chore: final cleanup after Stage01 prompt quality rewrite"
```

---

## Summary: What This Plan Achieves

| Problem | Before | After |
|---------|--------|-------|
| fallbackFewShots teach C-Schablonen | 9/9 C-blocks use "echte X entsteht" | 0/9 — all vernacular |
| instruction GOOD examples have Schablonen | abstractionLift + logicBridge show "entsteht dort, wo" as GOOD | All GOODs are Stammtisch-Deutsch |
| Camera rule forbids mental verbs | "erleben/denken/spüren" VERBOTEN in B | Stage01 override: mental verbs ERWÜNSCHT |
| Camera rule forces ORT+HANDLUNG+GEGENSTAND | "mindestens 2 von 3" Pflicht | "1 Mikro-Detail genügt" |
| Intensity pushes Nominalisierungen | "Nominalisierungs-Dichte: X%" | Stage01 override: only Alltagssprache |
| CustomerNeed pushes Akademik | "Planungssicherheit", "Werthaltigkeit" | "ruhig im Kopf", "lohnt sich unterm Strich" |
| ABSTRAKTIONS-LIFT says "Philosophie-Buch" | "Klingt wie Philosophie-Buch = RICHTIG" | "Klingt wie Stammtisch = RICHTIG" |

**Expected output quality improvement:** First-pass outputs should show 0 hinge-in-B, 0 C-Schablonen from model imitation, and significantly fewer Akademik terms — because the strongest teacher signals (conversational few-shots) now demonstrate the correct patterns.
