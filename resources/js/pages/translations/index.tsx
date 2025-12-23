import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import InputError from '@/components/input-error';
import AppLayout from '@/layouts/app-layout';
import { useAudioRecorder } from '@/hooks/useAudioRecorder';
import { translateAudio, getTranslationAudioUrl } from '@/lib/api';
import { LANGUAGES, TARGET_LANGUAGES, type Translation, type TranslationResponse } from '@/types/translation';
import translations from '@/routes/translations';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { Mic, Pause, Play, Square } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import TranslationHistory from '@/components/translation-history';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Translations',
        href: translations.index().url,
    },
];

interface TranslationsIndexProps {
    translations: Translation[];
}

export default function TranslationsIndex({ translations: initialTranslations }: TranslationsIndexProps) {
    const [sourceLanguage, setSourceLanguage] = useState<string>('auto');
    const [targetLanguage, setTargetLanguage] = useState<string>('es'); // Default to Spanish
    const [isProcessing, setIsProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [currentTranslation, setCurrentTranslation] = useState<TranslationResponse['translation'] | null>(null);
    const [translations, setTranslations] = useState<Translation[]>(initialTranslations);
    const [status, setStatus] = useState<string>('');

    const audioRef = useRef<HTMLAudioElement | null>(null);

    const {
        isRecording,
        isPaused,
        recordingTime,
        audioBlob,
        mimeType,
        startRecording,
        stopRecording,
        pauseRecording,
        resumeRecording,
        resetRecording,
        error: recorderError,
    } = useAudioRecorder();

    const formatTime = useCallback((ms: number) => {
        const seconds = Math.floor(ms / 1000);
        const minutes = Math.floor(seconds / 60);

        return `${minutes}:${String(seconds % 60).padStart(2, '0')}`;
    }, []);

    const handleTranslate = useCallback(async () => {
        console.log('handleTranslate called', { audioBlob: !!audioBlob, sourceLanguage, targetLanguage });

        if (!audioBlob) {
            setError('Please record audio first');

            return;
        }

        setIsProcessing(true);
        setError(null);
        setStatus('Processing...');

        try {
            // Use the stored mimeType from the recorder, or fall back to blob type
            const detectedMimeType = mimeType || audioBlob.type || 'audio/webm';
            
            // Determine file extension and MIME type
            let filename = 'recording.webm';
            let fileMimeType = 'audio/webm';

            if (detectedMimeType.includes('webm')) {
                filename = 'recording.webm';
                fileMimeType = 'audio/webm';
            } else if (detectedMimeType.includes('mp4') || detectedMimeType.includes('m4a')) {
                filename = 'recording.mp4';
                fileMimeType = 'audio/mp4';
            } else if (detectedMimeType.includes('ogg')) {
                filename = 'recording.ogg';
                fileMimeType = 'audio/ogg';
            } else if (detectedMimeType.includes('wav')) {
                filename = 'recording.wav';
                fileMimeType = 'audio/wav';
            } else if (detectedMimeType.includes('mp3') || detectedMimeType.includes('mpeg')) {
                filename = 'recording.mp3';
                fileMimeType = 'audio/mpeg';
            }

            const audioFile = new File([audioBlob], filename, { type: fileMimeType });
            console.log('Calling translateAudio with file:', { 
                size: audioFile.size, 
                type: audioFile.type,
                name: audioFile.name,
                blobType: audioBlob.type
            });

            const response = await translateAudio({
                audio: audioFile,
                source_language: sourceLanguage === 'auto' ? undefined : sourceLanguage,
                target_language: targetLanguage,
            });

            console.log('Translation response:', response);

            setCurrentTranslation(response.translation);
            setStatus('Playing translation...');

            // Add to translations list
            const newTranslation: Translation = {
                id: response.translation.id,
                source_language: response.translation.source_language,
                target_language: response.translation.target_language,
                original_text: response.translation.original_text,
                translated_text: response.translation.translated_text,
                original_audio_path: null,
                translated_audio_path: null,
                processing_time: response.translation.processing_time,
                created_at: response.translation.created_at,
                updated_at: response.translation.created_at,
            };

            setTranslations((prev) => [newTranslation, ...prev]);

            resetRecording();
        } catch (err) {
            const errorMessage = err instanceof Error ? err.message : 'Translation failed';

            setError(errorMessage);
            setStatus('');
        } finally {
            setIsProcessing(false);
        }
    }, [audioBlob, sourceLanguage, targetLanguage, resetRecording]);

    useEffect(() => {
        if (recorderError) {
            setError(recorderError);
        }
    }, [recorderError]);

    // Auto-play audio when translation is ready
    useEffect(() => {
        if (currentTranslation?.audio_url && audioRef.current) {
            // The src is already set via the JSX attribute, just trigger play
            audioRef.current.play().catch((err) => {
                console.error('Error playing audio:', err);
                setError('Failed to play audio');
            });
        }
    }, [currentTranslation?.audio_url]);

    // Auto-translate when recording stops and audio blob is ready
    useEffect(() => {
        if (audioBlob && !isRecording && !isProcessing && !currentTranslation) {
            // Small delay to ensure blob is fully ready
            const timer = setTimeout(() => {
                handleTranslate();
            }, 100);

            return () => clearTimeout(timer);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [audioBlob, isRecording, isProcessing, currentTranslation]);

    const handleStartRecording = useCallback(() => {
        setCurrentTranslation(null);
        setError(null);
        setStatus('');
        startRecording();
    }, [startRecording]);

    const handleStopRecording = useCallback(() => {
        stopRecording();
        setStatus('Preparing...');
    }, [stopRecording]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Live Voice Translation" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Live Voice Translation</CardTitle>
                        <CardDescription>
                            Speak in one language and hear your words translated instantly
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-6">
                        {/* Language Selectors */}
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="flex flex-col gap-2">
                                <label className="text-sm font-medium">Source Language</label>
                                <Select value={sourceLanguage} onValueChange={setSourceLanguage}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {LANGUAGES.map((lang) => (
                                            <SelectItem key={lang.code} value={lang.code}>
                                                {lang.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex flex-col gap-2">
                                <label className="text-sm font-medium">Target Language</label>
                                <Select value={targetLanguage} onValueChange={setTargetLanguage}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {TARGET_LANGUAGES.map((lang) => (
                                            <SelectItem key={lang.code} value={lang.code}>
                                                {lang.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {/* Recording Controls */}
                        <div className="flex flex-col items-center gap-4">
                            <div className="flex items-center gap-4">
                                {!isRecording ? (
                                    <Button
                                        onClick={handleStartRecording}
                                        disabled={isProcessing}
                                        size="lg"
                                        className="gap-2"
                                    >
                                        <Mic className="size-5" />
                                        Start Recording
                                    </Button>
                                ) : (
                                    <>
                                        <Button
                                            onClick={isPaused ? resumeRecording : pauseRecording}
                                            variant="outline"
                                            size="lg"
                                            className="gap-2"
                                        >
                                            {isPaused ? (
                                                <>
                                                    <Play className="size-5" />
                                                    Resume
                                                </>
                                            ) : (
                                                <>
                                                    <Pause className="size-5" />
                                                    Pause
                                                </>
                                            )}
                                        </Button>
                                        <Button
                                            onClick={handleStopRecording}
                                            variant="destructive"
                                            size="lg"
                                            className="gap-2"
                                        >
                                            <Square className="size-5" />
                                            Stop
                                        </Button>
                                    </>
                                )}
                            </div>

                            {isRecording && (
                                <div className="flex flex-col items-center gap-2">
                                    <div className="flex items-center gap-2">
                                        <div className="size-3 animate-pulse rounded-full bg-red-500" />
                                        <span className="text-sm font-medium">
                                            {isPaused ? 'Paused' : 'Recording...'}
                                        </span>
                                    </div>
                                    <span className="text-2xl font-mono">
                                        {formatTime(recordingTime)}
                                    </span>
                                </div>
                            )}

                            {status && (
                                <div className="text-sm text-muted-foreground">{status}</div>
                            )}

                            {error && <InputError message={error} />}
                        </div>

                        {/* Audio Player */}
                        {currentTranslation && (
                            <div className="flex flex-col gap-4 rounded-lg border p-4">
                                <div className="flex items-center gap-2">
                                    <audio
                                        ref={audioRef}
                                        src={currentTranslation.audio_url}
                                        controls
                                        className="w-full"
                                        onEnded={() => setStatus('')}
                                    />
                                </div>
                            </div>
                        )}

                        {/* Text Display */}
                        {(currentTranslation || (audioBlob && !isRecording)) && (
                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="flex flex-col gap-2 rounded-lg border p-4">
                                    <h3 className="text-sm font-semibold">Original Text</h3>
                                    <p className="text-sm text-muted-foreground">
                                        {currentTranslation?.original_text || 'Processing...'}
                                    </p>
                                </div>
                                <div className="flex flex-col gap-2 rounded-lg border p-4">
                                    <h3 className="text-sm font-semibold">Translated Text</h3>
                                    <p className="text-sm text-muted-foreground">
                                        {currentTranslation?.translated_text || 'Processing...'}
                                    </p>
                                </div>
                            </div>
                        )}

                        {/* API Timings */}
                        {currentTranslation?.api_timings && (
                            <div className="flex flex-col gap-2 rounded-lg border p-4">
                                <h3 className="text-sm font-semibold">API Performance</h3>
                                <div className="grid gap-2 md:grid-cols-3">
                                    <div className="flex flex-col gap-1 rounded bg-muted/50 p-2">
                                        <div className="text-xs font-medium text-muted-foreground">
                                            Speech-to-Text
                                        </div>
                                        <div className="text-sm font-mono font-semibold">
                                            {currentTranslation.api_timings.transcribe}ms
                                        </div>
                                    </div>
                                    <div className="flex flex-col gap-1 rounded bg-muted/50 p-2">
                                        <div className="text-xs font-medium text-muted-foreground">
                                            Translation
                                        </div>
                                        <div className="text-sm font-mono font-semibold">
                                            {currentTranslation.api_timings.translate}ms
                                        </div>
                                    </div>
                                    <div className="flex flex-col gap-1 rounded bg-muted/50 p-2">
                                        <div className="text-xs font-medium text-muted-foreground">
                                            Text-to-Speech
                                        </div>
                                        <div className="text-sm font-mono font-semibold">
                                            {currentTranslation.api_timings.synthesize}ms
                                        </div>
                                    </div>
                                </div>
                                {currentTranslation.processing_time && (
                                    <div className="mt-2 text-center text-xs text-muted-foreground">
                                        Total: {currentTranslation.processing_time}ms
                                    </div>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Translation History */}
                {translations.length > 0 && (
                    <TranslationHistory translations={translations} />
                )}
            </div>
        </AppLayout>
    );
}

