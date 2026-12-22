<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqClient
{
    /**
     * Send an OpenAI-compatible Chat Completions request to Groq strictly from Laravel.
     *
     * Security guarantee: Only explicit HuHu `type: "function"` tools are ever transmitted.
     * Groq built-in tools (browser_search, code_interpreter, remote MCP) are never enabled.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array{
     *   content: string,
     *   tool_calls: list<array<string, mixed>>,
     *   model: string,
     *   usage: array{prompt_tokens: int, completion_tokens: int, total_tokens: int},
     *   rate_limit: array<string, string|null>,
     *   latency_ms: int
     * }
     */
    public function chat(array $messages, array $tools = [], ?string $modelOverride = null): array
    {
        $apiKey = trim((string) config('services.groq.api_key', ''));
        if ($apiKey === '') {
            throw new GroqProviderException('missing_api_key', 'Groq API key is not configured.');
        }

        $baseUrl = rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/');
        $primaryModel = trim((string) ($modelOverride ?: config('ai.model', 'openai/gpt-oss-20b')));
        if ($primaryModel === '') {
            $primaryModel = 'openai/gpt-oss-20b';
        }

        $fallbackModel = trim((string) config('ai.fallback_model', ''));
        $sanitizedTools = $this->filterAllowedFunctionTools($tools);

        try {
            return $this->sendWithRetries($baseUrl, $apiKey, $primaryModel, $messages, $sanitizedTools);
        } catch (GroqProviderException $e) {
            if (
                $fallbackModel !== ''
                && $fallbackModel !== $primaryModel
                && in_array($e->errorCode, ['model_unavailable', 'provider_error'], true)
            ) {
                Log::info('Retrying Groq request with configured fallback model.', [
                    'primary_model' => $primaryModel,
                    'fallback_model' => $fallbackModel,
                    'reason' => $e->errorCode,
                ]);

                return $this->sendWithRetries($baseUrl, $apiKey, $fallbackModel, $messages, $sanitizedTools);
            }

            throw $e;
        }
    }

    /**
     * Strictly allow only explicit application function tools; reject built-in browser/code tools.
     *
     * @param  list<array<string, mixed>>  $tools
     * @return list<array<string, mixed>>
     */
    private function filterAllowedFunctionTools(array $tools): array
    {
        $allowed = [];

        foreach ($tools as $tool) {
            if (
                ! is_array($tool)
                || ($tool['type'] ?? null) !== 'function'
                || ! is_array($tool['function'] ?? null)
                || ! is_string($tool['function']['name'] ?? null)
                || trim($tool['function']['name']) === ''
            ) {
                continue;
            }

            $allowed[] = [
                'type' => 'function',
                'function' => $tool['function'],
            ];
        }

        return $allowed;
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @return array{
     *   content: string,
     *   tool_calls: list<array<string, mixed>>,
     *   model: string,
     *   usage: array{prompt_tokens: int, completion_tokens: int, total_tokens: int},
     *   rate_limit: array<string, string|null>,
     *   latency_ms: int
     * }
     */
    private function sendWithRetries(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $messages,
        array $tools
    ): array {
        $connectTimeout = max(1, (int) config('ai.connect_timeout_seconds', 5));
        $timeout = max(2, (int) config('ai.timeout_seconds', 15));
        $maxRetries = max(0, min(2, (int) config('ai.max_retries', 1)));

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => (float) config('ai.temperature', 0.25),
            'max_tokens' => max(100, (int) config('ai.max_tokens', 700)),
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        $attempt = 0;

        while (true) {
            $attempt++;
            $startedAt = microtime(true);

            try {
                $response = Http::withToken($apiKey)
                    ->acceptJson()
                    ->asJson()
                    ->connectTimeout($connectTimeout)
                    ->timeout($timeout)
                    ->post("{$baseUrl}/chat/completions", $payload);
            } catch (ConnectionException) {
                if ($attempt <= $maxRetries) {
                    continue;
                }

                Log::warning('Groq provider request timed out.', ['model' => $model]);

                throw new GroqProviderException('timeout', 'Groq provider request timed out or could not connect.');
            }

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = $response->status();

            if ($status === 429) {
                $retryAfter = (int) $response->header('Retry-After', '0');
                if ($attempt <= $maxRetries && $retryAfter >= 0 && $retryAfter <= 2) {
                    continue;
                }

                Log::warning('Groq provider returned HTTP 429.', [
                    'model' => $model,
                    'remaining_requests' => $response->header('x-ratelimit-remaining-requests'),
                    'remaining_tokens' => $response->header('x-ratelimit-remaining-tokens'),
                ]);

                throw new GroqProviderException('rate_limited', 'Groq provider rate limit reached.', 429);
            }

            if ($status === 404) {
                Log::warning('Groq model unavailable (HTTP 404).', ['model' => $model]);

                throw new GroqProviderException('model_unavailable', 'Configured Groq model is unavailable.', 404);
            }

            if ($status >= 500) {
                if ($attempt <= $maxRetries) {
                    continue;
                }

                Log::warning('Groq provider returned server error.', ['model' => $model, 'status' => $status]);

                throw new GroqProviderException('provider_error', 'Groq provider returned a server error.', $status);
            }

            if (! $response->successful()) {
                $errorCode = (string) ($response->json('error.code') ?? '');
                if (in_array($errorCode, ['model_decommissioned', 'model_not_found'], true)) {
                    Log::warning('Groq model decommissioned or not found.', ['model' => $model, 'code' => $errorCode]);

                    throw new GroqProviderException('model_unavailable', 'Configured Groq model is unavailable or deprecated.', $status);
                }

                Log::warning('Groq provider rejected request.', [
                    'model' => $model,
                    'status' => $status,
                    'error_code' => $errorCode !== '' ? $errorCode : 'http_error',
                ]);

                throw new GroqProviderException('provider_error', 'Groq provider rejected the request.', $status);
            }

            $json = $response->json();
            if (! is_array($json) || ! isset($json['choices'][0]['message']) || ! is_array($json['choices'][0]['message'])) {
                throw new GroqProviderException('invalid_response', 'Groq returned an invalid completion payload.', $status);
            }

            $message = $json['choices'][0]['message'];
            $content = $this->extractMessageContent($message['content'] ?? null);
            $rawToolCalls = is_array($message['tool_calls'] ?? null) ? $message['tool_calls'] : [];

            $toolCalls = [];
            foreach ($rawToolCalls as $call) {
                if (
                    ! is_array($call)
                    || ! is_string($call['id'] ?? null)
                    || ! is_array($call['function'] ?? null)
                    || ! is_string($call['function']['name'] ?? null)
                ) {
                    throw new GroqProviderException('invalid_tool_call', 'Groq returned a malformed tool call object.', $status);
                }

                $rawArgs = $call['function']['arguments'] ?? '{}';

                $toolCalls[] = [
                    'id' => $call['id'],
                    'type' => 'function',
                    'function' => [
                        'name' => $call['function']['name'],
                        'arguments' => is_string($rawArgs) ? $rawArgs : (json_encode($rawArgs) ?: '{}'),
                    ],
                ];
            }

            $usage = is_array($json['usage'] ?? null) ? $json['usage'] : [];

            return [
                'content' => $content,
                'tool_calls' => $toolCalls,
                'model' => is_string($json['model'] ?? null) ? $json['model'] : $model,
                'usage' => [
                    'prompt_tokens' => max(0, (int) ($usage['prompt_tokens'] ?? 0)),
                    'completion_tokens' => max(0, (int) ($usage['completion_tokens'] ?? 0)),
                    'total_tokens' => max(0, (int) ($usage['total_tokens'] ?? 0)),
                ],
                'rate_limit' => [
                    'remaining_requests' => $response->header('x-ratelimit-remaining-requests'),
                    'remaining_tokens' => $response->header('x-ratelimit-remaining-tokens'),
                    'reset_requests' => $response->header('x-ratelimit-reset-requests'),
                ],
                'latency_ms' => $latencyMs,
            ];
        }
    }

    private function extractMessageContent(mixed $rawContent): string
    {
        if (is_string($rawContent)) {
            return $rawContent;
        }

        if (is_array($rawContent)) {
            $parts = [];
            foreach ($rawContent as $block) {
                if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                    $parts[] = $block['text'];
                }
            }

            return implode("\n", $parts);
        }

        return '';
    }
}
