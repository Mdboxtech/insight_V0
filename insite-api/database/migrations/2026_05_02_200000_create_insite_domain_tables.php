<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('symbol')->unique();
            $table->string('name');
            $table->string('asset_type', 32);
            $table->string('exchange')->nullable();
            $table->string('currency', 16)->default('USD');
            $table->text('description')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('coingecko_id')->nullable();
            $table->string('polygon_ticker')->nullable();
            $table->string('oanda_instrument')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('asset_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->decimal('open', 24, 8);
            $table->decimal('high', 24, 8);
            $table->decimal('low', 24, 8);
            $table->decimal('close', 24, 8);
            $table->decimal('volume', 24, 4)->nullable();
            $table->string('timeframe', 8);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['asset_id', 'timeframe', 'recorded_at']);
        });

        Schema::create('asset_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->decimal('market_cap', 24, 4)->nullable();
            $table->decimal('volume_24h', 24, 4)->nullable();
            $table->decimal('circulating_supply', 24, 4)->nullable();
            $table->decimal('high_52w', 24, 8)->nullable();
            $table->decimal('low_52w', 24, 8)->nullable();
            $table->decimal('pe_ratio', 16, 4)->nullable();
            $table->decimal('dividend_yield', 10, 6)->nullable();
            $table->decimal('beta', 10, 4)->nullable();
            $table->decimal('avg_volume_30d', 24, 4)->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('ai_insights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('model_used')->nullable();
            $table->string('prompt_hash', 64)->nullable();
            $table->text('content');
            $table->decimal('sentiment_score', 4, 3)->nullable();
            $table->string('sentiment_label', 16)->nullable();
            $table->json('tags')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_queries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->text('query_text');
            $table->text('response_content')->nullable();
            $table->string('response_type', 32)->nullable();
            $table->string('provider_used', 32)->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->timestamps();
        });

        Schema::create('watchlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('watchlist_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('watchlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamp('added_at')->useCurrent();
        });

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('currency', 8)->default('USD');
            $table->timestamps();
        });

        Schema::create('portfolio_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 24, 8);
            $table->decimal('avg_buy_price', 24, 8);
            $table->date('buy_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->text('raw_condition');
            $table->json('parsed_condition')->nullable();
            $table->string('condition_type', 32)->nullable();
            $table->string('operator', 16)->nullable();
            $table->decimal('target_value', 24, 8)->nullable();
            $table->json('notification_channels')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->unsignedInteger('trigger_count')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'is_active', 'asset_id']);
        });

        Schema::create('alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained()->cascadeOnDelete();
            $table->decimal('triggered_value', 24, 8)->nullable();
            $table->timestamp('triggered_at');
            $table->boolean('notification_sent')->default(false);
        });

        Schema::create('economic_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('currency', 8)->nullable();
            $table->string('country')->nullable();
            $table->string('impact', 16)->default('low');
            $table->timestamp('scheduled_at');
            $table->string('forecast_value')->nullable();
            $table->string('previous_value')->nullable();
            $table->string('actual_value')->nullable();
            $table->string('source_url')->nullable();
            $table->timestamps();
        });

        Schema::create('cot_reports', function (Blueprint $table) {
            $table->id();
            $table->string('asset_symbol');
            $table->date('report_date');
            $table->unsignedBigInteger('commercial_long')->default(0);
            $table->unsignedBigInteger('commercial_short')->default(0);
            $table->unsignedBigInteger('non_commercial_long')->default(0);
            $table->unsignedBigInteger('non_commercial_short')->default(0);
            $table->unsignedBigInteger('small_speculator_long')->default(0);
            $table->unsignedBigInteger('small_speculator_short')->default(0);
            $table->timestamps();
        });

        Schema::create('forex_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 32);
            $table->time('open_utc');
            $table->time('close_utc');
            $table->string('timezone')->default('UTC');
            $table->string('color_hex', 7)->nullable();
        });

        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('headline');
            $table->string('source')->nullable();
            $table->string('author')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->decimal('sentiment_score', 4, 3)->nullable();
            $table->string('sentiment_label', 16)->nullable();
            $table->boolean('is_processed')->default(false);
            $table->timestamps();
        });

        Schema::create('market_sentiment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 4, 3);
            $table->string('label', 16);
            $table->string('source', 32);
            $table->unsignedInteger('data_points_count')->default(0);
            $table->timestamp('calculated_at');
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->string('group', 64)->nullable();
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_sensitive')->default(false);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 32);
            $table->string('display_name');
            $table->text('api_key')->nullable();
            $table->string('api_base_url')->nullable();
            $table->string('model_name')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('max_tokens')->default(1000);
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->decimal('cost_per_1k_input_tokens', 12, 6)->default(0);
            $table->decimal('cost_per_1k_output_tokens', 12, 6)->default(0);
            $table->timestamps();
        });

        Schema::create('data_source_configs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 64);
            $table->text('api_key')->nullable();
            $table->string('api_base_url')->nullable();
            $table->unsignedInteger('rate_limit_per_min')->default(60);
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_successful_fetch')->nullable();
            $table->unsignedInteger('error_count')->default(0);
            $table->timestamps();
        });

        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('data_source_configs');
        Schema::dropIfExists('ai_providers');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('market_sentiment_scores');
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('forex_sessions');
        Schema::dropIfExists('cot_reports');
        Schema::dropIfExists('economic_events');
        Schema::dropIfExists('alert_logs');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('portfolio_positions');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('watchlist_assets');
        Schema::dropIfExists('watchlists');
        Schema::dropIfExists('ai_queries');
        Schema::dropIfExists('ai_insights');
        Schema::dropIfExists('asset_metrics');
        Schema::dropIfExists('asset_prices');
        Schema::dropIfExists('assets');
    }
};
