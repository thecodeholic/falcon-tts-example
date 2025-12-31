<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OpenAITTSService
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'tts-1',
    ) {}

    /**
     * Synthesize speech using OpenAI TTS API.
     *
     * @param  string  $text  The text to convert to speech
     * @param  string  $language  Language code (e.g., 'es', 'fr')
     * @param  string|null  $voice  Optional voice ID. If null, uses default voice for language.
     * @return string URL or path to the generated audio file
     *
     * @throws \Exception
     */
    public function synthesize(string $text, string $language, ?string $voice = null): string
    {
        try {
            // Map language codes to OpenAI TTS voices
            // OpenAI TTS supports: alloy, echo, fable, onyx, nova, shimmer
            $defaultVoices = [
                'en' => 'alloy', // English - neutral voice
                'es' => 'nova', // Spanish
                'fr' => 'nova', // French
            ];

            $selectedVoice = $voice ?? $defaultVoices[strtolower($language)] ?? 'alloy';

            // OpenAI TTS API call - POST /v1/audio/speech
            $response = Http::timeout(60)
                ->withHeaders([
                    'Authorization' => "Bearer {$this->apiKey}",
                    'Content-Type' => 'application/json',
                ])
                ->post('https://api.openai.com/v1/audio/speech', [
                    'model' => $this->model,
                    'input' => $text,
                    'voice' => $selectedVoice,
                    'response_format' => 'mp3',
                ]);

            if ($response->failed()) {
                Log::error('OpenAI TTS API failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'headers' => $response->headers(),
                ]);

                $errorMessage = $response->json('error.message')
                    ?? $response->json('message')
                    ?? $response->body()
                    ?? 'Unknown error';

                throw new \Exception('Failed to synthesize speech: '.$errorMessage);
            }

            // OpenAI TTS returns binary audio data (MP3)
            $audioContent = $response->body();

            if (empty($audioContent)) {
                throw new \Exception('Failed to generate audio from OpenAI TTS API');
            }

            // Save audio file to public disk so it's accessible via browser
            $filename = 'translations/generated/'.uniqid('openai_tts_', true).'.mp3';
            Storage::disk('public')->put($filename, $audioContent);

            // Return the relative path (will be converted to URL in controller)
            return $filename;
        } catch (\Exception $e) {
            Log::error('OpenAI TTS synthesis error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new \Exception('Speech synthesis failed: '.$e->getMessage(), 0, $e);
        }
    }
}
