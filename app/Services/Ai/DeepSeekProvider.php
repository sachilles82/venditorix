<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\Script;
use App\Models\StageBlock;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeepSeekProvider implements AiProvider
{
    protected string $apiKey;

    protected string $model;

    protected string $baseUrl = 'https://api.deepseek.com';

    public function __construct()
    {
        $this->apiKey = config('ai.providers.deepseek.api_key');
        $this->model = config('ai.providers.deepseek.model', 'deepseek-chat');
    }

    public function generateStage(Script $script, int $stageNumber): array
    {
        $concerns = is_array($script->customer_concerns)
            ? implode(', ', $script->customer_concerns)
            : ($script->customer_concerns ?? 'keine');

        $prompt = <<<PROMPT
        Du bist ein Experte für Verkaufsskripte und Vertriebspsychologie.
        Erstelle die Bausteine für Stufe {$stageNumber} eines Verkaufsskripts mit folgenden Parametern:

        - Branche: {$script->industry}
        - Produkt/Dienstleistung: {$script->product}
        - Zielgruppe: {$script->target_audience}
        - Kundenbedenken: {$concerns}
        - Gesprächstyp: {$script->speech_type}

        Antworte AUSSCHLIESSLICH mit einem JSON-Array. Jedes Element hat:
        - "block_type": Ein Buchstabe (A, B, C, D, ...)
        - "label": Kurze Bezeichnung des Bausteins
        - "content": Der gesprochene Text für diesen Baustein
        - "sort_order": Reihenfolge (0, 1, 2, ...)

        Erstelle 4-6 Bausteine. Der Text soll natürlich, überzeugend und professionell klingen.
        Antworte NUR mit dem JSON-Array, ohne Markdown-Codeblöcke oder zusätzlichen Text.
        PROMPT;

        $response = $this->chat($prompt);
        $blocks = json_decode($response, true);

        if (! is_array($blocks) || empty($blocks)) {
            throw new RuntimeException('DeepSeek returned invalid block data.');
        }

        return array_map(fn (array $block) => [
            'block_type' => $block['block_type'],
            'label' => $block['label'],
            'content' => $block['content'],
            'sort_order' => $block['sort_order'],
        ], $blocks);
    }

    public function regenerateBlock(StageBlock $block): string
    {
        $script = $block->stage->script;

        $prompt = <<<PROMPT
        Du bist ein Experte für Verkaufsskripte.
        Schreibe den folgenden Baustein eines Verkaufsskripts neu.

        Kontext:
        - Branche: {$script->industry}
        - Produkt: {$script->product}
        - Zielgruppe: {$script->target_audience}
        - Baustein-Typ: {$block->block_type} ({$block->label})

        Bisheriger Text: "{$block->content}"

        Schreibe eine neue, verbesserte Version dieses Bausteins.
        Antworte NUR mit dem neuen Text, ohne Anführungszeichen oder zusätzliche Erklärungen.
        PROMPT;

        return trim($this->chat($prompt));
    }

    protected function chat(string $prompt): string
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$this->apiKey}",
        ])->timeout(60)->post("{$this->baseUrl}/v1/chat/completions", [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => 'Du bist ein professioneller Verkaufsskript-Assistent. Antworte immer auf Deutsch.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
        ]);

        if ($response->failed()) {
            throw new RuntimeException("DeepSeek API error: {$response->status()} – {$response->body()}");
        }

        return $response->json('choices.0.message.content', '');
    }
}
