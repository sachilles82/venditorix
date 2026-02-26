<?php

namespace App\Ai\Support;

final readonly class EmpathyKernel
{
    /**
     * @param  array<int, string>  $fears
     * @param  array<int, string>  $longings
     * @param  array<int, string>  $doubts
     * @param  array<int, string>  $mirrorTokens
     * @param  array{environment: array, experience: array, values: array}  $sceneAnchors
     * @param  array<int, string>  $decisionCriteria
     * @param  array{empathy_map_id: int, updated_at: string, kernel_version: string}  $sourceMeta
     */
    public function __construct(
        public array $fears,
        public array $longings,
        public array $doubts,
        public array $mirrorTokens,
        public array $sceneAnchors,
        public array $decisionCriteria,
        public string $throughline,
        public array $sourceMeta,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fears: $data['fears'],
            longings: $data['longings'],
            doubts: $data['doubts'],
            mirrorTokens: $data['mirrorTokens'],
            sceneAnchors: $data['sceneAnchors'],
            decisionCriteria: $data['decisionCriteria'],
            throughline: $data['throughline'],
            sourceMeta: $data['sourceMeta'],
        );
    }

    /**
     * @return array<int, array{ort: string, handlung: string, gegenstand: string}>
     */
    public function forLayer(string $layer): array
    {
        return $this->sceneAnchors[$layer] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function allWordingMarkers(): array
    {
        return array_values(array_unique([
            ...$this->mirrorTokens,
            ...$this->fears,
            ...$this->longings,
        ]));
    }

    public function hash(): string
    {
        return hash('sha256', json_encode($this->toArray()));
    }

    /**
     * @return array{fears: array, longings: array, doubts: array, mirrorTokens: array, sceneAnchors: array, decisionCriteria: array, throughline: string, sourceMeta: array}
     */
    public function toArray(): array
    {
        return [
            'fears' => $this->fears,
            'longings' => $this->longings,
            'doubts' => $this->doubts,
            'mirrorTokens' => $this->mirrorTokens,
            'sceneAnchors' => $this->sceneAnchors,
            'decisionCriteria' => $this->decisionCriteria,
            'throughline' => $this->throughline,
            'sourceMeta' => $this->sourceMeta,
        ];
    }
}
