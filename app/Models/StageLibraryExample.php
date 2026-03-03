<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageLibraryExample extends Model
{
    /** @use HasFactory<\Database\Factories\StageLibraryExampleFactory> */
    use HasFactory;

    protected $fillable = [
        'stage_number',
        'speech_type',
        'industry_id',
        'example_number',
        'block_a',
        'block_b',
        'block_c',
        'block_d',
        'full_text',
        'category',
        'example_context',
        'psychological_layer',
    ];

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function scenarioLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->example_context) {
                $lines = array_slice(explode("\n", $this->example_context), 0, 4);

                return implode(', ', array_map(fn (string $line): string => trim(str_replace('- ', '', $line)), $lines));
            }

            return "Stufe {$this->stage_number} \u{2014} {$this->category}";
        });
    }

    /**
     * @return Attribute<string, never>
     */
    protected function formattedOutput(): Attribute
    {
        return Attribute::get(function (): string {
            $json = json_encode([
                'wirklichkeiten' => [
                    [
                        'a' => $this->block_a,
                        'b' => $this->block_b,
                        'c' => $this->block_c,
                        'd' => $this->block_d,
                        'belief_reference' => $this->category ?? 'Allgemein',
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            return $json ?: '';
        });
    }
}
