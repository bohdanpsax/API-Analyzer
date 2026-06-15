<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AnthropicService
{
    private ?string $apiKey;
    private string $model = 'claude-sonnet-4-5';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.key');
    }

    public function analyze(string $docsJson): array
    {
        $truncated = mb_substr($docsJson, 0, 30000);

        $prompt = <<<PROMPT
You are an API documentation expert. Analyze this Postman collection and score it across 8 pillars.

POSTMAN COLLECTION (truncated for analysis):
{$truncated}

Score each pillar from 0 to 10 and list specific issues found.

Respond ONLY with a valid JSON object in this exact format, no other text:
{
  "overall_score": 6,
  "pillars": {
    "naming": { "score": 7, "issues": ["issue 1", "issue 2"] },
    "examples": { "score": 4, "issues": ["issue 1"] },
    "errors": { "score": 3, "issues": ["issue 1", "issue 2"] },
    "auth": { "score": 8, "issues": [] },
    "pagination": { "score": 5, "issues": ["issue 1"] },
    "webhooks": { "score": 2, "issues": ["issue 1"] },
    "versioning": { "score": 6, "issues": [] },
    "agent_readiness": { "score": 4, "issues": ["issue 1", "issue 2"] }
  },
  "summary": "Brief overall summary of the collection quality"
}
PROMPT;

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 2000,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Anthropic API error: ' . $response->status() . ' ' . $response->body()
            );
        }

        $text = $response->json('content.0.text');

        if (empty($text)) {
            throw new \RuntimeException(
                'Empty response from Anthropic API: ' . $response->body()
            );
        }

        $clean = preg_replace('/```json\s*|```\s*/', '', $text);
        $decoded = json_decode(trim($clean), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException(
                'Failed to parse Anthropic response as JSON: ' . json_last_error_msg()
            );
        }

        return $decoded;
    }

    public function rewriteInChunks(string $docsJson, array $scores, callable $onProgress): string
    {
        $collection = json_decode($docsJson, true);
        $items = $collection['item'] ?? [];

        $chunks = $this->splitIntoChunks($items);
        $totalChunks = count($chunks);
        $rewrittenItems = [];

        $onProgress(0, $totalChunks, 'Starting rewrite...');

        foreach ($chunks as $index => $chunk) {
            $chunkJson = json_encode($chunk, JSON_PRETTY_PRINT);
            $scoresJson = json_encode($scores, JSON_PRETTY_PRINT);

            $prompt = <<<PROMPT
You are an API documentation expert. Rewrite and improve this part of a Postman collection.

CHUNK {$index} of {$totalChunks}:
{$chunkJson}

SCORE REPORT FOR CONTEXT:
{$scoresJson}

Rewrite this chunk by:
- Adding realistic request/response examples for every endpoint
- Fixing inconsistent naming
- Adding clear error response examples (400, 401, 403, 404, 422, 500)
- Clarifying auth flow with examples
- Adding pagination examples where missing
- Making it fully understandable by an AI agent

Return ONLY the rewritten items array as valid JSON, no other text. Keep the same structure.
PROMPT;

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(120)->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model,
                'max_tokens' => 4000,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ],
            ]);

            if ($response->failed()) {
                throw new \RuntimeException(
                    'Anthropic API error on chunk ' . $index . ': ' . $response->status()
                );
            }

            $text = $response->json('content.0.text');
            $clean = preg_replace('/```json\s*|```\s*/', '', $text);
            $decoded = json_decode(trim($clean), true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $rewrittenItems = array_merge($rewrittenItems, $decoded);
            }

            $onProgress($index + 1, $totalChunks, 'Processed chunk ' . ($index + 1) . ' of ' . $totalChunks);

            if ($index < $totalChunks - 1) {
                sleep(3);
            }
        }

        $rewrittenCollection = $collection;
        $rewrittenCollection['item'] = $rewrittenItems;

        return json_encode($rewrittenCollection, JSON_PRETTY_PRINT);
    }

    private function splitIntoChunks(array $items, int $chunkSize = 5): array
    {
        $chunks = [];
        $currentChunk = [];

        foreach ($items as $item) {
            $currentChunk[] = $item;

            if (count($currentChunk) >= $chunkSize) {
                $chunks[] = $currentChunk;
                $currentChunk = [];
            }
        }

        if (!empty($currentChunk)) {
            $chunks[] = $currentChunk;
        }

        return $chunks;
    }
}