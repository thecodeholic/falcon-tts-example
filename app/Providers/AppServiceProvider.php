<?php

namespace App\Providers;

use App\Services\MurfFalconService;
use App\Services\OpenAITranslationService;
use App\Services\OpenAITTSService;
use App\Services\OpenAIWhisperService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(OpenAIWhisperService::class, function ($app) {
            return new OpenAIWhisperService(
                apiKey: config('services.openai.api_key'),
                model: config('services.openai.model_whisper', 'whisper-1'),
            );
        });

        $this->app->singleton(OpenAITranslationService::class, function ($app) {
            return new OpenAITranslationService(
                apiKey: config('services.openai.api_key'),
                model: config('services.openai.model_translation', 'gpt-4o-mini'),
            );
        });

        $this->app->singleton(OpenAITTSService::class, function ($app) {
            return new OpenAITTSService(
                apiKey: config('services.openai.api_key'),
                model: config('services.openai.model_tts', 'tts-1'),
            );
        });

        $this->app->singleton(MurfFalconService::class, function ($app) {
            return new MurfFalconService(
                apiKey: config('services.murf.api_key'),
                apiUrl: config('services.murf.api_url', 'https://api.murf.ai/v1'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
