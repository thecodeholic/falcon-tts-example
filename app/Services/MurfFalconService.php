<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MurfFalconService
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $apiUrl = 'https://global.api.murf.ai/v1',
    ) {}

    /**
     * Synthesize speech using Murf.ai Falcon API.
     *
     * @param  string  $text  The text to convert to speech
     * @param  string  $language  Language code (e.g., 'en', 'es', 'fr')
     * @param  string|null  $voiceId  Optional voice ID. If null, uses default voice for language.
     * @return string Local file path to the generated audio file
     *
     * @throws \Exception
     */
    public function synthesize(string $text, string $language, ?string $voiceId = null): string
    {
        try {
            // Map language codes to voice IDs from Murf.ai voice list
            $defaultVoices = [
                'en' => 'en-US-matthew', // English (US) - Male
                'es' => 'es-ES-carla', // Spanish (Spain) - Female
                'fr' => 'fr-FR-axel', // French (France) - Male
            ];

            // Map language codes to locale codes for multiNativeLocale
            $localeMap = [
                'en' => 'en-US',
                'es' => 'es-ES',
                'fr' => 'fr-FR',
            ];

            $selectedVoice = $voiceId ?? $defaultVoices[strtolower($language)] ?? 'en-US-matthew';
            $locale = $localeMap[strtolower($language)] ?? 'en-US';

            Log::info('START voice: '.$selectedVoice);
            // Murf.ai Falcon API call - POST /v1/speech/stream
            // Returns binary audio data (WAV format)
            $response = Http::timeout(60)
                ->withHeaders([
                    'api-key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$this->apiUrl}/speech/stream", [
                    'voiceId' => $selectedVoice,
                    'style' => 'Conversation',
                    'text' => $text,
                    'multiNativeLocale' => $locale,
                    'model' => 'FALCON',
                    'format' => 'WAV',
                    'sampleRate' => 24000,
                    'channelType' => 'MONO',
                ]);

            if ($response->failed()) {
                Log::error('Murf.ai Falcon API failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'headers' => $response->headers(),
                ]);

                // Try to parse error message if response is JSON
                $errorMessage = 'Unknown error';
                try {
                    $errorData = $response->json();
                    $errorMessage = $errorData['error']['message'] ?? $errorData['message'] ?? $response->body();
                } catch (\Exception $e) {
                    $errorMessage = $response->body() ?: 'Unknown error';
                }

                throw new \Exception('Failed to synthesize speech: '.$errorMessage);
            }
            Log::info('END voice: '.$selectedVoice);

            // Response is binary audio data (WAV format)
            $audioContent = $response->body();

            if (empty($audioContent)) {
                throw new \Exception('Murf.ai Falcon API returned empty audio content');
            }

            // Save audio file to public disk so it's accessible via browser
            $filename = 'translations/generated/'.uniqid('falcon_', true).'.wav';
            Storage::disk('public')->put($filename, $audioContent);

            // Return the relative path (will be converted to URL in controller)
            return $filename;
        } catch (\Exception $e) {
            Log::error('Murf.ai Falcon synthesis error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new \Exception('Speech synthesis failed: '.$e->getMessage(), 0, $e);
        }
    }
}
