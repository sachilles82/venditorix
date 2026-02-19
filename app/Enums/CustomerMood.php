<?php

namespace App\Enums;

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
}
