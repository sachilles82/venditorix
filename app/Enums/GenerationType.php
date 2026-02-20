<?php

namespace App\Enums;

enum GenerationType: string
{
    case Initial = 'initial';
    case StageRegen = 'stage_regen';
    case ExampleRegen = 'example_regen';
    case BlockRegen = 'block_regen';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Erstgenerierung',
            self::StageRegen => 'Stufen-Regenerierung',
            self::ExampleRegen => 'Beispiel-Regenerierung',
            self::BlockRegen => 'Baustein-Regenerierung',
        };
    }
}
