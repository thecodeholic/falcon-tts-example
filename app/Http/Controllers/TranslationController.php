<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTranslationRequest;
use App\Models\Translation;
use App\Services\MurfFalconService;
use App\Services\OpenAITranslationService;
use App\Services\OpenAITTSService;
use App\Services\OpenAIWhisperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TranslationController extends Controller
{
    public function __construct(
        private readonly OpenAIWhisperService $whisperService,
        private readonly OpenAITranslationService $translationService,
        private readonly MurfFalconService $falconService,
        private readonly OpenAITTSService $openAITTSService,
    ) {}

    /**
     * Display the translation interface.
     */
    public function index(Request $request): InertiaResponse
    {
        $translations = Translation::query()
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($translation) => [
                'id' => $translation->id,
                'source_language' => $translation->source_language,
                'target_language' => $translation->target_language,
                'original_text' => $translation->original_text,
                'translated_text' => $translation->translated_text,
                'original_audio_path' => $translation->original_audio_path,
                'translated_audio_path' => $translation->translated_audio_path,
                'processing_time' => $translation->processing_time,
                'created_at' => $translation->created_at->toIso8601String(),
                'updated_at' => $translation->updated_at->toIso8601String(),
            ]);

        return Inertia::render('translations/index', [
            'translations' => $translations,
        ]);
    }

    /**
     * Store a new translation.
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $startTime = microtime(true);

        try {
            $audioFile = $request->file('audio');
            $sourceLanguage = $request->input('source_language');
            $targetLanguage = $request->input('target_language');

            // Step 1: Save original audio
            $originalAudioPath = $audioFile->store('translations/original', 'public');

            // Step 2: Transcribe using Whisper - benchmark this call
            $transcribeStartTime = microtime(true);
            $transcription = $this->whisperService->transcribe($audioFile, $sourceLanguage);
            $transcribeTime = (int) ((microtime(true) - $transcribeStartTime) * 1000);
            $originalText = $transcription['text'];
            $detectedLanguage = $transcription['language'] ?? $sourceLanguage ?? 'auto';

            if (empty($originalText)) {
                Storage::disk('public')->delete($originalAudioPath);

                return response()->json([
                    'error' => 'Could not transcribe audio. Please ensure the audio is clear and contains speech.',
                ], 400);
            }

            // Step 3: Translate using GPT - benchmark this call
            $translateStartTime = microtime(true);
            $translatedText = $this->translationService->translate($originalText, $targetLanguage);
            $translateTime = (int) ((microtime(true) - $translateStartTime) * 1000);

            // Step 4: Generate speech using selected TTS provider - benchmark this call
            $synthesizeStartTime = microtime(true);
            $ttsProvider = config('services.tts.provider', 'openai');

            if ($ttsProvider === 'murf') {
                // Use Murf.ai Falcon (returns relative path, convert to URL)
                $translatedAudioPath = $this->falconService->synthesize($translatedText, $targetLanguage);
                $translatedAudioUrl = asset('storage/'.$translatedAudioPath);
            } else {
                // Use OpenAI TTS (returns relative path, convert to URL)
                $translatedAudioPath = $this->openAITTSService->synthesize($translatedText, $targetLanguage);
                $translatedAudioUrl = asset('storage/'.$translatedAudioPath);
            }

            $synthesizeTime = (int) ((microtime(true) - $synthesizeStartTime) * 1000);

            // Step 5: Calculate total processing time
            $processingTime = (int) ((microtime(true) - $startTime) * 1000);

            // Step 6: Save to database
            $translation = Translation::create([
                'user_id' => auth()->id(),
                'source_language' => $detectedLanguage,
                'target_language' => $targetLanguage,
                'original_text' => $originalText,
                'translated_text' => $translatedText,
                'original_audio_path' => $originalAudioPath,
                'translated_audio_path' => $translatedAudioPath, // Store relative path (both services return local paths)
                'processing_time' => $processingTime,
            ]);

            return response()->json([
                'success' => true,
                'translation' => [
                    'id' => $translation->id,
                    'original_text' => $translation->original_text,
                    'translated_text' => $translation->translated_text,
                    'source_language' => $translation->source_language,
                    'target_language' => $translation->target_language,
                    'audio_url' => $translatedAudioUrl, // Return the audio URL (local file URL for both services)
                    'processing_time' => $translation->processing_time,
                    'api_timings' => [
                        'transcribe' => $transcribeTime,
                        'translate' => $translateTime,
                        'synthesize' => $synthesizeTime,
                    ],
                    'created_at' => $translation->created_at->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            // Clean up uploaded file on error
            if (isset($originalAudioPath)) {
                Storage::disk('public')->delete($originalAudioPath);
            }

            return response()->json([
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display a specific translation.
     */
    public function show(Translation $translation): JsonResponse
    {
        return response()->json([
            'translation' => [
                'id' => $translation->id,
                'original_text' => $translation->original_text,
                'translated_text' => $translation->translated_text,
                'source_language' => $translation->source_language,
                'target_language' => $translation->target_language,
                'audio_url' => route('translations.audio', $translation->id),
                'processing_time' => $translation->processing_time,
                'created_at' => $translation->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Serve the translated audio file.
     * Redirects to remote URL if stored as URL (for backward compatibility),
     * or serves local file if stored as path (both Murf.ai Falcon and OpenAI TTS now return local paths).
     */
    public function audio(Translation $translation): BinaryFileResponse|\Illuminate\Http\RedirectResponse
    {
        if (! $translation->translated_audio_path) {
            abort(404, 'Audio file not found');
        }

        // If it's a remote URL (Murf.ai), redirect to it
        if (str_starts_with($translation->translated_audio_path, 'http://') || str_starts_with($translation->translated_audio_path, 'https://')) {
            return redirect($translation->translated_audio_path);
        }

        // Otherwise, it's a local file path (OpenAI TTS)
        $filePath = Storage::disk('public')->path($translation->translated_audio_path);

        if (! file_exists($filePath)) {
            abort(404, 'Audio file not found');
        }

        // Determine content type based on file extension
        $extension = pathinfo($translation->translated_audio_path, PATHINFO_EXTENSION);
        $contentType = match ($extension) {
            'wav' => 'audio/wav',
            'mp3' => 'audio/mpeg',
            'ogg' => 'audio/ogg',
            'webm' => 'audio/webm',
            default => 'audio/mpeg',
        };

        return response()->file($filePath, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="translation_'.$translation->id.'.'.$extension.'"',
        ]);
    }
}
