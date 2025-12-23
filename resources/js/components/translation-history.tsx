import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { getTranslationAudioUrl } from '@/lib/api';
import { type Translation } from '@/types/translation';
import { LANGUAGES } from '@/types/translation';
import { Play } from 'lucide-react';
import { useRef, useState } from 'react';

interface TranslationHistoryProps {
    translations: Translation[];
}

export default function TranslationHistory({ translations }: TranslationHistoryProps) {
    const [playingId, setPlayingId] = useState<number | null>(null);
    const audioRefs = useRef<Map<number, HTMLAudioElement>>(new Map());

    const getLanguageName = (code: string) => {
        return LANGUAGES.find((lang) => lang.code === code)?.name || code.toUpperCase();
    };

    const handlePlay = (translation: Translation) => {
        const audioUrl = getTranslationAudioUrl(translation.id);

        // Stop currently playing audio
        if (playingId !== null) {
            const currentAudio = audioRefs.current.get(playingId);

            if (currentAudio) {
                currentAudio.pause();
                currentAudio.currentTime = 0;
            }
        }

        // Get or create audio element for this translation
        let audio = audioRefs.current.get(translation.id);

        if (!audio) {
            audio = new Audio(audioUrl);
            audioRefs.current.set(translation.id, audio);

            audio.addEventListener('ended', () => {
                setPlayingId(null);
            });

            audio.addEventListener('error', () => {
                setPlayingId(null);
                console.error('Error playing audio for translation', translation.id);
            });
        }

        audio.play()
            .then(() => {
                setPlayingId(translation.id);
            })
            .catch((err) => {
                console.error('Error playing audio:', err);
                setPlayingId(null);
            });
    };

    const formatDate = (dateString: string) => {
        const date = new Date(dateString);

        return new Intl.DateTimeFormat('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Translation History</CardTitle>
                <CardDescription>Your recent translations</CardDescription>
            </CardHeader>
            <CardContent>
                <div className="flex flex-col gap-4">
                    {translations.map((translation) => (
                        <div
                            key={translation.id}
                            className="flex flex-col gap-3 rounded-lg border p-4"
                        >
                            <div className="flex items-start justify-between gap-4">
                                <div className="flex-1">
                                    <div className="mb-2 flex items-center gap-2 text-sm font-medium">
                                        <span>
                                            {getLanguageName(translation.source_language)} →
                                        </span>
                                        <span>{getLanguageName(translation.target_language)}</span>
                                        {translation.processing_time && (
                                            <span className="ml-auto text-xs text-muted-foreground">
                                                {translation.processing_time}ms
                                            </span>
                                        )}
                                    </div>

                                    {translation.original_text && (
                                        <div className="mb-2">
                                            <p className="text-xs font-medium text-muted-foreground">
                                                Original:
                                            </p>
                                            <p className="text-sm">{translation.original_text}</p>
                                        </div>
                                    )}

                                    {translation.translated_text && (
                                        <div>
                                            <p className="text-xs font-medium text-muted-foreground">
                                                Translated:
                                            </p>
                                            <p className="text-sm">{translation.translated_text}</p>
                                        </div>
                                    )}
                                </div>

                                {translation.translated_audio_path && (
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        onClick={() => handlePlay(translation)}
                                        disabled={playingId === translation.id}
                                    >
                                        <Play className="size-4" />
                                    </Button>
                                )}
                            </div>

                            <div className="text-xs text-muted-foreground">
                                {formatDate(translation.created_at)}
                            </div>
                        </div>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}

