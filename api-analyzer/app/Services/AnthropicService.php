<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AnthropicService
{
    private ?string $apiKey;
    private string $model = 'claude-sonnet-4-20250514';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.key');
    }

    public function analyze(string $docsJson): array
    {
        $prompt = <<<PROMPT
You are an API documentation expert. Analyze this Postman collection and score it across 8 pillars.

POSTMAN COLLECTION:
{$docsJson}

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

        $text = $response->json('content.0.text');
        $clean = preg_replace('/```json|```/', '', $text);

        return json_decode(trim($clean), true);
    }

    public function rewrite(string $docsJson, array $scores): string
    {
        $scoresJson = json_encode($scores, JSON_PRETTY_PRINT);

        $prompt = <<<PROMPT
You are an API documentation expert. Based on the score report below, rewrite and improve this Postman collection.

ORIGINAL COLLECTION:
{$docsJson}

SCORE REPORT:
{$scoresJson}

Rewrite the documentation by:
- Adding realistic request/response examples for every endpoint
- Fixing inconsistent naming
- Adding clear error response examples (400, 401, 403, 404, 422, 500)
- Clarifying auth flow with step-by-step examples
- Adding pagination examples where missing
- Making it fully understandable by an AI agent with zero human guidance

Return ONLY the improved Postman collection as valid JSON, no other text.
PROMPT;

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(120)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 8000,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
        ]);

        $text = $response->json('content.0.text');
        return preg_replace('/```json|```/', '', $text);
    }
}