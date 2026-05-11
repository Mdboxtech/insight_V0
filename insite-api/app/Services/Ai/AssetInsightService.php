<?php

namespace App\Services\Ai;

use App\Models\AiInsight;
use App\Models\AiProvider;
use App\Models\Asset;
use App\Services\Market\AssetPriceService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AssetInsightService
{
    public function __construct(
        protected AssetPriceService $assetPriceService,
    ) {}

    public function latestValid(Asset $asset): ?AiInsight
    {
        return $asset->insights()
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest('id')
            ->first();
    }

    public function generateAndStore(Asset $asset): AiInsight
    {
        $provider = $this->resolveLlmProvider();
        $live = $this->assetPriceService->getLivePayload($asset->symbol);
        $prompt = $this->buildPrompt($asset, $live);

        if ($provider !== null) {
            $content = $this->callOpenAiCompatible($provider, $prompt);
            if (is_string($content) && $content !== '') {
                return $this->persist(
                    $asset,
                    $provider->name,
                    $provider->model_name,
                    $prompt,
                    $content
                );
            }
        }

        $stub = $this->stubContent($asset, $live);

        return $this->persist($asset, 'stub', null, $prompt, $stub);
    }

    private function resolveLlmProvider(): ?AiProvider
    {
        return AiProvider::query()
            ->where('is_active', true)
            ->whereNotNull('api_key')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>|null  $live
     */
    private function buildPrompt(Asset $asset, ?array $live): string
    {
        $priceLine = '';
        if (is_array($live) && isset($live['price'])) {
            $chg = $live['change_24h'] ?? null;
            $chgStr = is_numeric($chg) ? sprintf(' (24h change: %.2f%%)', (float) $chg) : '';
            $priceLine = sprintf(
                "Last price (where available): %s %s%s.\n",
                $live['currency'] ?? 'USD',
                $live['price'],
                $chgStr
            );
        }

        return <<<TXT
Write a short research note (max ~200 words) for an active investor about this instrument.

Symbol: {$asset->symbol}
Name: {$asset->name}
Type: {$asset->asset_type}
Currency: {$asset->currency}
{$priceLine}
Cover: positioning vs asset class, key risks to watch, and one timeframe-agnostic observation. Use markdown with ## title and bullet points. No investment advice disclaimer boilerplate beyond one line.
TXT;
    }

    /**
     * @param  array<string, mixed>|null  $live
     */
    private function stubContent(Asset $asset, ?array $live): string
    {
        $priceBit = '';
        if (is_array($live) && isset($live['price'])) {
            $priceBit = sprintf('- **Reference price:** %s %s', $live['currency'] ?? 'USD', $live['price']);
            if (isset($live['change_24h']) && is_numeric($live['change_24h'])) {
                $priceBit .= sprintf(' (24h ~ %.2f%%)', (float) $live['change_24h']);
            }
            $priceBit .= "\n";
        }

        return <<<MD
## {$asset->symbol} snapshot (offline template)

This note was generated without a configured LLM API key (stub mode). Enable an **AI provider** in the database with a valid key to get model-written insights.

- **Context:** {$asset->name} ({$asset->asset_type})
{$priceBit}- **Flow:** Track how this name behaves vs its sector or benchmark; {$asset->asset_type} instruments often diverge on liquidity and macro shocks.
- **Risks:** Volatility, headline and regulatory shocks, and funding/carry assumptions where relevant.

_Stub insights expire on the same schedule as live ones; refresh after configuring a provider._
MD;
    }

    private function callOpenAiCompatible(AiProvider $provider, string $userPrompt): ?string
    {
        $base = rtrim((string) ($provider->api_base_url ?: 'https://api.openai.com/v1'), '/');
        $url = $base.'/chat/completions';
        $model = (string) ($provider->model_name ?: 'gpt-4o-mini');

        try {
            $response = Http::withToken((string) $provider->api_key)
                ->timeout(90)
                ->acceptJson()
                ->post($url, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are a concise institutional-style research assistant. Output markdown only.',
                        ],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'max_tokens' => min(max((int) $provider->max_tokens, 256), 4096),
                    'temperature' => (float) $provider->temperature,
                ]);

            if (! $response->successful()) {
                Log::warning('ai_insight_llm_http_error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            /** @var array<string, mixed> $json */
            $json = $response->json();
            $choices = $json['choices'] ?? null;
            if (! is_array($choices) || $choices === []) {
                return null;
            }
            $first = $choices[0];
            $message = is_array($first) ? ($first['message'] ?? null) : null;
            $content = is_array($message) ? ($message['content'] ?? null) : null;

            return is_string($content) ? trim($content) : null;
        } catch (\Throwable $e) {
            Log::warning('ai_insight_llm_exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function persist(
        Asset $asset,
        string $providerName,
        ?string $modelUsed,
        string $prompt,
        string $content,
    ): AiInsight {
        $hours = (int) config('insite.insight_ttl_hours', 24);
        $sentiment = $this->inferSentiment($content);

        return AiInsight::query()->create([
            'asset_id' => $asset->id,
            'provider' => $providerName,
            'model_used' => $modelUsed,
            'prompt_hash' => hash('sha256', $prompt),
            'content' => $content,
            'sentiment_score' => $sentiment['score'],
            'sentiment_label' => $sentiment['label'],
            'tags' => array_values(array_unique(array_filter([
                $asset->asset_type,
                $providerName === 'stub' ? 'stub' : null,
            ]))),
            'expires_at' => now()->addHours(max(1, $hours)),
        ]);
    }

    /**
     * @return array{score: float|null, label: string|null}
     */
    private function inferSentiment(string $content): array
    {
        $lower = strtolower($content);
        $bull = substr_count($lower, 'bull')
            + substr_count($lower, 'positive')
            + substr_count($lower, 'uptrend')
            + substr_count($lower, 'outperform');
        $bear = substr_count($lower, 'bear')
            + substr_count($lower, 'negative')
            + substr_count($lower, 'downtrend')
            + substr_count($lower, 'underperform')
            + substr_count($lower, 'downside');

        if ($bull + $bear === 0) {
            return ['score' => null, 'label' => null];
        }
        if ($bull > $bear) {
            return ['score' => min(1.0, 0.3 + $bull * 0.05), 'label' => 'bullish'];
        }
        if ($bear > $bull) {
            return ['score' => max(-1.0, -0.3 - $bear * 0.05), 'label' => 'bearish'];

        }

        return ['score' => 0.0, 'label' => 'neutral'];
    }
}
