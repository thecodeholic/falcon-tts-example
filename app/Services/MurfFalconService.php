<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MurfFalconService
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $apiUrl = 'https://api.murf.ai/v1',
    ) {}

    /**
     * Synthesize speech using Murf.ai API.
     *
     * @param  string  $text  The text to convert to speech
     * @param  string  $language  Language code (e.g., 'es', 'fr')
     * @param  string|null  $voiceId  Optional voice ID. If null, uses default voice for language.
     * @return string URL to the generated audio file from Murf.ai
     *
     * @throws \Exception
     */
    public function synthesize(string $text, string $language, ?string $voiceId = null): string
    {
        try {
            // Map language codes to voice IDs from Murf.ai voice list
            $defaultVoices = [
                'es' => 'es-ES-carla', // Spanish (Spain) - Female
                'fr' => 'fr-FR-axel', // French (France) - Male
            ];

            $selectedVoice = $voiceId ?? $defaultVoices[strtolower($language)] ?? 'es-ES-carla';

            // Murf.ai API call - POST /v1/speech/generate
            $response = Http::timeout(60)
                ->withHeaders([
                    'api-key' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("{$this->apiUrl}/speech/generate", [
                    'text' => $text,
                    'voiceId' => $selectedVoice,
                ]);

            if ($response->failed()) {
                Log::error('Murf.ai API failed', [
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

            $data = $response->json();

            // Handle response - audioFile contains the URL
            if (! isset($data['audioFile'])) {
                Log::error('Murf.ai API invalid response', [
                    'response' => $data,
                ]);

                throw new \Exception('Invalid response format from Murf API: missing audioFile');
            }

            // Return the URL directly from Murf.ai
            return $data['audioFile'];
        } catch (\Exception $e) {
            Log::error('Murf.ai synthesis error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new \Exception('Speech synthesis failed: '.$e->getMessage(), 0, $e);
        }
    }
}
