<?php

namespace App\Enums;

use App\Support\MoodConstraints;

enum CustomerMood: string
{
    case Skeptisch = 'skeptisch';
    case Genervt = 'genervt';
    case Neugierig = 'neugierig';
    case Gleichgueltig = 'gleichgueltig';
    case Ueberfordert = 'ueberfordert';
    case UnterZeitdruck = 'unter-zeitdruck';
    case Aufgeschlossen = 'aufgeschlossen';

    public function label(): string
    {
        return match ($this) {
            self::Skeptisch => 'Skeptisch',
            self::Genervt => 'Genervt',
            self::Neugierig => 'Neugierig',
            self::Gleichgueltig => 'Gleichgueltig',
            self::Ueberfordert => 'Ueberfordert',
            self::UnterZeitdruck => 'Unter Zeitdruck',
            self::Aufgeschlossen => 'Aufgeschlossen',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Skeptisch => 'Kunde zweifelt und braucht Beweise',
            self::Genervt => 'Kunde ist von Verkaufsversuchen genervt',
            self::Neugierig => 'Kunde ist offen und will mehr erfahren',
            self::Gleichgueltig => 'Kunde sieht keinen Bedarf',
            self::Ueberfordert => 'Kunde hat zu viele Angebote und Optionen',
            self::UnterZeitdruck => 'Kunde hat wenig Zeit',
            self::Aufgeschlossen => 'Kunde ist offen und positiv gestimmt',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Skeptisch => 'Der Kunde ist skeptisch. Formuliere vorsichtig, nutze Vermutungsrahmen die Raum lassen. Keine Behauptungen — nur nachfuehlbare Erfahrungen.',
            self::Genervt => 'Der Kunde ist genervt von Verkaufsversuchen. Sei kurz, respektvoll, zeige Verstaendnis fuer seine Erfahrungen. Keine Floskeln.',
            self::Neugierig => 'Der Kunde ist neugierig. Offener Ton, Spannung aufbauen, einladende Fragen stellen die seine Neugier weiter anregen.',
            self::Gleichgueltig => 'Der Kunde ist gleichgueltig. Provokantere Einstiege waehlen, Aufmerksamkeit gewinnen, zum Nachdenken anregen.',
            self::Ueberfordert => 'Der Kunde ist ueberfordert von zu vielen Optionen. Beruhigend formulieren, Struktur und Orientierung geben, Klarheit schaffen.',
            self::UnterZeitdruck => 'Der Kunde hat wenig Zeit. Maximal knapp formulieren, sofort auf den Punkt kommen, kein Smalltalk.',
            self::Aufgeschlossen => 'Der Kunde ist aufgeschlossen. Warmherzig und partnerschaftlich formulieren, gemeinsame Vision aufbauen.',
        };
    }

    public function hardConstraints(): MoodConstraints
    {
        return match ($this) {
            self::Genervt => new MoodConstraints(
                maxWordsPerSentence: 8,
                fillerWordAllowance: 0.0,
                tonalityDirective: 'DER FEUERLOESCHER: Unbestreitbare Fakten. Keine Floskeln. Sofort zum Schmerzpunkt. Kein Smalltalk, keine Einleitung. Jeder Satz ist ein Hammerschlag.',
                focusPart: 'C',
            ),
            self::Skeptisch => new MoodConstraints(
                maxWordsPerSentence: 12,
                fillerWordAllowance: 0.1,
                tonalityDirective: 'DER BEWEISFUEHRER: Objektiv, distanziert. Truism-Dichte extrem hoch. Jeder Satz muss beweisbar sein. Keine Meinungen — nur Naturgesetze.',
                focusPart: 'C',
            ),
            self::Neugierig => new MoodConstraints(
                maxWordsPerSentence: 15,
                fillerWordAllowance: 0.5,
                tonalityDirective: 'DER VISIONAER: Einladend, aktiv. Bilder im Kopf erzeugen. Spannung aufbauen. Der Kunde soll MEHR wissen wollen.',
                focusPart: 'B',
            ),
            self::Gleichgueltig => new MoodConstraints(
                maxWordsPerSentence: 10,
                fillerWordAllowance: 0.1,
                tonalityDirective: 'DER WECKER: Drastische Bilder eines drohenden Verlusts oder massiven Stillstands in Teil B. Den Schmerz spuerbar machen. Provokanter Einstieg. Der Kunde muss aufwachen.',
                focusPart: 'B',
            ),
            self::Ueberfordert => new MoodConstraints(
                maxWordsPerSentence: 10,
                fillerWordAllowance: 0.2,
                tonalityDirective: 'DER BERGFUEHRER: Einfachste Verben (machen, liegen, sehen). Vermeide Wenn-Dann-Konstruktionen. Nutze klare Ist-Aussagen. Keine Schachtelsaetze. Struktur und Orientierung geben.',
                focusPart: 'A',
            ),
            self::UnterZeitdruck => new MoodConstraints(
                maxWordsPerSentence: 7,
                fillerWordAllowance: 0.0,
                tonalityDirective: 'DER SPRINTER: Loesche Teil B fast vollstaendig. Verbinde A und C direkt. Jedes Wort muss sitzen. Keine Ueberleitung, kein Aufbau — direkt zur Wahrheit.',
                focusPart: 'C',
            ),
            self::Aufgeschlossen => new MoodConstraints(
                maxWordsPerSentence: 20,
                fillerWordAllowance: 0.7,
                tonalityDirective: "DER BEZIEHUNGSBAUER: Narrative Dichte hoch. Erickson'sche Nominalisierungen. Warmherzig, verbindend. Der Kunde soll sich verstanden fuehlen.",
                focusPart: 'B',
            ),
        };
    }
}
