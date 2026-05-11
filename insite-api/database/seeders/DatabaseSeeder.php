<?php

namespace Database\Seeders;

use App\Models\AiProvider;
use App\Models\Asset;
use App\Models\DataSourceConfig;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@insite.io'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'plan' => 'team',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'user@insite.io'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'role' => 'user',
                'plan' => 'free',
                'email_verified_at' => now(),
            ],
        );

        $assets = [
            ['symbol' => 'BTC', 'name' => 'Bitcoin', 'asset_type' => 'crypto', 'coingecko_id' => 'bitcoin', 'currency' => 'USD'],
            ['symbol' => 'ETH', 'name' => 'Ethereum', 'asset_type' => 'crypto', 'coingecko_id' => 'ethereum', 'currency' => 'USD'],
            ['symbol' => 'AAPL', 'name' => 'Apple Inc.', 'asset_type' => 'stock', 'polygon_ticker' => 'AAPL', 'currency' => 'USD'],
            ['symbol' => 'EURUSD', 'name' => 'Euro / US Dollar', 'asset_type' => 'forex', 'oanda_instrument' => 'EUR_USD', 'currency' => 'USD'],
            ['symbol' => 'NVDA', 'name' => 'NVIDIA Corporation', 'asset_type' => 'stock', 'polygon_ticker' => 'NVDA', 'currency' => 'USD'],
        ];

        foreach ($assets as $row) {
            Asset::query()->updateOrCreate(
                ['symbol' => $row['symbol']],
                array_merge(['is_active' => true, 'exchange' => null, 'description' => null, 'logo_url' => null], $row),
            );
        }

        $providers = [
            [
                'name' => 'claude',
                'display_name' => 'Anthropic Claude',
                'api_base_url' => 'https://api.anthropic.com',
                'model_name' => 'claude-sonnet-4-20250514',
                'is_active' => false,
                'is_default' => false,
            ],
            [
                'name' => 'ollama',
                'display_name' => 'Ollama (local)',
                'api_base_url' => 'http://localhost:11434',
                'model_name' => 'llama3.2',
                'is_active' => false,
                'is_default' => false,
            ],
            [
                'name' => 'openai',
                'display_name' => 'OpenAI',
                'api_base_url' => 'https://api.openai.com/v1',
                'model_name' => 'gpt-4o',
                'is_active' => false,
                'is_default' => false,
            ],
            [
                'name' => 'groq',
                'display_name' => 'Groq',
                'api_base_url' => 'https://api.groq.com/openai/v1',
                'model_name' => 'llama-3.1-70b-versatile',
                'is_active' => false,
                'is_default' => false,
            ],
        ];

        foreach ($providers as $p) {
            AiProvider::query()->updateOrCreate(
                ['name' => $p['name']],
                array_merge($p, [
                    'api_key' => null,
                    'max_tokens' => 1000,
                    'temperature' => 0.30,
                    'cost_per_1k_input_tokens' => 0,
                    'cost_per_1k_output_tokens' => 0,
                ]),
            );
        }

        $sources = [
            ['provider' => 'polygon', 'api_base_url' => 'https://api.polygon.io'],
            ['provider' => 'coingecko', 'api_base_url' => 'https://api.coingecko.com/api/v3'],
            ['provider' => 'oanda', 'api_base_url' => 'https://api-fxpractice.oanda.com'],
            ['provider' => 'glassnode', 'api_base_url' => 'https://api.glassnode.com/v1'],
            ['provider' => 'trading_economics', 'api_base_url' => 'https://api.tradingeconomics.com'],
            ['provider' => 'newsapi', 'api_base_url' => 'https://newsapi.org/v2'],
        ];

        foreach ($sources as $s) {
            DataSourceConfig::query()->updateOrCreate(
                ['provider' => $s['provider']],
                array_merge($s, [
                    'api_key' => null,
                    'rate_limit_per_min' => 60,
                    'is_active' => false,
                    'error_count' => 0,
                ]),
            );
        }

        $settings = [
            ['group' => 'ai', 'key' => 'ai.default_provider', 'value' => 'claude', 'label' => 'Default AI provider'],
            ['group' => 'ai', 'key' => 'ai.fallback_provider', 'value' => 'ollama', 'label' => 'Fallback provider'],
            ['group' => 'ai', 'key' => 'ai.insight_cache_ttl_minutes', 'value' => 15, 'label' => 'Insight cache TTL (minutes)'],
            ['group' => 'ai', 'key' => 'ai.max_free_queries_per_day', 'value' => 10, 'label' => 'Max free AI queries / day'],
            ['group' => 'ai', 'key' => 'ai.max_pro_queries_per_day', 'value' => 200, 'label' => 'Max pro AI queries / day'],
            ['group' => 'ai', 'key' => 'ai.enable_streaming', 'value' => true, 'label' => 'Enable streaming responses'],
            ['group' => 'data', 'key' => 'data.price_refresh_interval_seconds', 'value' => 30, 'label' => 'Price refresh interval'],
            ['group' => 'data', 'key' => 'data.news_refresh_interval_minutes', 'value' => 15, 'label' => 'News refresh interval'],
            ['group' => 'data', 'key' => 'data.cot_refresh_interval_hours', 'value' => 168, 'label' => 'COT refresh (hours)'],
            ['group' => 'data', 'key' => 'data.economic_calendar_lookahead_days', 'value' => 7, 'label' => 'Economic calendar lookahead'],
            ['group' => 'platform', 'key' => 'platform.name', 'value' => 'Insite', 'label' => 'Platform name'],
            ['group' => 'platform', 'key' => 'platform.tagline', 'value' => 'Research smarter. Trade better.', 'label' => 'Tagline'],
            ['group' => 'platform', 'key' => 'platform.support_email', 'value' => 'support@insite.io', 'label' => 'Support email'],
            ['group' => 'platform', 'key' => 'platform.maintenance_mode', 'value' => false, 'label' => 'Maintenance mode'],
            ['group' => 'platform', 'key' => 'platform.registration_open', 'value' => true, 'label' => 'Registration open'],
            ['group' => 'platform', 'key' => 'platform.demo_mode', 'value' => false, 'label' => 'Demo mode'],
            ['group' => 'limits', 'key' => 'limits.free_watchlist_assets', 'value' => 3, 'label' => 'Free watchlist assets'],
            ['group' => 'limits', 'key' => 'limits.pro_watchlist_assets', 'value' => 100, 'label' => 'Pro watchlist assets'],
            ['group' => 'limits', 'key' => 'limits.trader_watchlist_assets', 'value' => 500, 'label' => 'Trader watchlist assets'],
            ['group' => 'limits', 'key' => 'limits.free_alerts', 'value' => 2, 'label' => 'Free alerts'],
            ['group' => 'limits', 'key' => 'limits.pro_alerts', 'value' => 20, 'label' => 'Pro alerts'],
            ['group' => 'limits', 'key' => 'limits.trader_alerts', 'value' => 100, 'label' => 'Trader alerts'],
            ['group' => 'features', 'key' => 'features.enable_crypto', 'value' => true, 'label' => 'Crypto'],
            ['group' => 'features', 'key' => 'features.enable_stocks', 'value' => true, 'label' => 'Stocks'],
            ['group' => 'features', 'key' => 'features.enable_forex', 'value' => true, 'label' => 'Forex'],
            ['group' => 'features', 'key' => 'features.enable_futures', 'value' => true, 'label' => 'Futures'],
            ['group' => 'features', 'key' => 'features.enable_portfolio', 'value' => true, 'label' => 'Portfolio'],
            ['group' => 'features', 'key' => 'features.enable_alerts', 'value' => true, 'label' => 'Alerts'],
            ['group' => 'features', 'key' => 'features.enable_onchain', 'value' => true, 'label' => 'On-chain'],
            ['group' => 'features', 'key' => 'features.enable_cot', 'value' => true, 'label' => 'COT'],
            ['group' => 'features', 'key' => 'features.enable_ai_query_bar', 'value' => true, 'label' => 'AI query bar'],
            ['group' => 'notifications', 'key' => 'notifications.email_driver', 'value' => 'resend', 'label' => 'Email driver'],
            ['group' => 'notifications', 'key' => 'notifications.fcm_enabled', 'value' => true, 'label' => 'FCM enabled'],
            ['group' => 'notifications', 'key' => 'notifications.slack_webhook', 'value' => '', 'label' => 'Slack webhook'],
            ['group' => 'billing', 'key' => 'billing.stripe_mode', 'value' => 'test', 'label' => 'Stripe mode'],
            ['group' => 'billing', 'key' => 'billing.currency', 'value' => 'USD', 'label' => 'Billing currency'],
            ['group' => 'billing', 'key' => 'billing.trial_days', 'value' => 7, 'label' => 'Trial days'],
        ];

        foreach ($settings as $s) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $s['key']],
                [
                    'group' => $s['group'],
                    'value' => $s['value'],
                    'label' => $s['label'],
                    'description' => null,
                    'is_sensitive' => false,
                    'updated_at' => now(),
                ],
            );
        }
    }
}
