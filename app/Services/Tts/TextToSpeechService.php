<?php

declare(strict_types=1);

namespace App\Services\Tts;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TextToSpeechService
{
    /**
     * Report which TTS providers are configured via server-side environment keys.
     * Never exposes API key values.
     *
     * @return array<string, array{configured: bool, is_neural: bool, label: string}>
     */
    public function providerStatus(): array
    {
        return [
            'azure' => [
                'configured' => $this->isConfigured('services.tts.azure.api_key') && $this->isConfigured('services.tts.azure.region'),
                'is_neural' => true,
                'label' => 'Microsoft Azure Neural (id-ID-GadisNeural / ArdiNeural)',
            ],
            'elevenlabs' => [
                'configured' => $this->isConfigured('services.tts.elevenlabs.api_key')
                    && ($this->isConfigured('services.tts.elevenlabs.voice_id_female') || $this->isConfigured('services.tts.elevenlabs.voice_id_male')),
                'is_neural' => true,
                'label' => 'ElevenLabs Multilingual v2',
            ],
            'google_cloud' => [
                'configured' => $this->isConfigured('services.tts.google_cloud.api_key'),
                'is_neural' => true,
                'label' => 'Google Cloud Neural2 / WaveNet (id-ID)',
            ],
            'google_translate' => [
                'configured' => true,
                'is_neural' => false,
                'label' => 'Google Translate TTS (Fallback Gratis — Bukan Neural AI)',
            ],
            'browser' => [
                'configured' => true,
                'is_neural' => false,
                'label' => 'Browser SpeechSynthesis (Fallback Lokal — Bukan Neural AI)',
            ],
        ];
    }

    /**
     * @return array{active_provider: string, is_neural: bool, message: string}
     */
    public function activeProviderSummary(string $preferred = 'auto'): array
    {
        $status = $this->providerStatus();
        $order = match ($preferred) {
            'azure' => ['azure', 'elevenlabs', 'google_cloud', 'google_translate', 'browser'],
            'elevenlabs' => ['elevenlabs', 'azure', 'google_cloud', 'google_translate', 'browser'],
            'google_cloud' => ['google_cloud', 'azure', 'elevenlabs', 'google_translate', 'browser'],
            'google_translate' => ['google_translate', 'browser'],
            'browser' => ['browser'],
            default => ['azure', 'elevenlabs', 'google_cloud', 'google_translate', 'browser'],
        };

        foreach ($order as $key) {
            if (($status[$key]['configured'] ?? false) === true) {
                $isNeural = (bool) ($status[$key]['is_neural'] ?? false);

                return [
                    'active_provider' => $key,
                    'is_neural' => $isNeural,
                    'message' => $isNeural
                        ? 'Neural AI TTS aktif: '.$status[$key]['label']
                        : 'Mode Fallback (Bukan Neural AI): API key Azure / ElevenLabs / Google Cloud belum diatur di server.',
                ];
            }
        }

        return [
            'active_provider' => 'browser',
            'is_neural' => false,
            'message' => 'Mode Fallback Lokal (Browser SpeechSynthesis).',
        ];
    }

    /**
     * Normalize Indonesian donation alert text so TTS reads clearly and naturally.
     */
    public function normalize(string $raw, int $maxLength = 200): string
    {
        $text = strip_tags($raw);
        // Remove URLs so TTS never spells out raw links
        $text = preg_replace('/https?:\/\/\S+/i', '', $text) ?? $text;
        $text = preg_replace('/www\.\S+/i', '', $text) ?? $text;

        // Replace common Indonesian shorthand / abbreviations
        $replacements = [
            '/\byg\b/iu' => 'yang',
            '/\bdgn\b/iu' => 'dengan',
            '/\butk\b/iu' => 'untuk',
            '/\btp\b/iu' => 'tapi',
            '/\bgk\b/iu' => 'tidak',
            '/\bga\b/iu' => 'tidak',
            '/\bgak\b/iu' => 'tidak',
            '/\bjd\b/iu' => 'jadi',
            '/\bkrn\b/iu' => 'karena',
            '/\bblm\b/iu' => 'belum',
            '/\bsdh\b/iu' => 'sudah',
            '/\bmksh\b/iu' => 'terima kasih',
            '/\bmakasih\b/iu' => 'terima kasih',
            '/\bthx\b/iu' => 'terima kasih',
            '/\bbgt\b/iu' => 'banget',
            '/\borg\b/iu' => 'orang',
            '/\bsm\b/iu' => 'sama',
            '/\bklo\b/iu' => 'kalau',
            '/\bbkn\b/iu' => 'bukan',
            '/\bdr\b/iu' => 'dari',
            '/\bRP\.?\s*(\d{1,3}(?:[.,]\d{3})+)/iu' => '$1 rupiah',
            '/\bRP\.?\s*(\d+)\b/iu' => '$1 rupiah',
            '/(\d+)\s*rb\b/iu' => '$1 ribu',
            '/(\d+)\s*jt\b/iu' => '$1 juta',
            '/(\d+)\s*k\b/iu' => '$1 ribu',
        ];
        foreach ($replacements as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }

        // Convert plain numeric token groups (e.g. 10.000 / 10000) when followed by rupiah
        $text = preg_replace_callback('/\b(\d{1,3}(?:\.\d{3})+|\d{1,9})\s+rupiah\b/i', function (array $m): string {
            $digits = (int) str_replace('.', '', $m[1]);

            return $this->terbilang($digits).' rupiah';
        }, $text) ?? $text;

        // Remove distracting emojis/symbols while keeping punctuation that creates natural pauses
        $text = preg_replace('/[^\p{L}\p{N}\s,.!?;\'"\-]/u', ' ', $text) ?? $text;
        $text = preg_replace('/([.!?])\1+/', '$1', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = trim($text);

        $safeMax = max(20, min(500, $maxLength));

        return mb_substr($text, 0, $safeMax);
    }

    public function terbilang(int $number): string
    {
        $n = abs($number);
        if ($n === 0) {
            return 'nol';
        }
        $units = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($n < 12) {
            return $units[$n];
        }
        if ($n < 20) {
            return $units[$n - 10].' belas';
        }
        if ($n < 100) {
            return $units[intdiv($n, 10)].' puluh'.($n % 10 ? ' '.$this->terbilang($n % 10) : '');
        }
        if ($n < 200) {
            return 'seratus'.($n % 100 ? ' '.$this->terbilang($n % 100) : '');
        }
        if ($n < 1000) {
            return $units[intdiv($n, 100)].' ratus'.($n % 100 ? ' '.$this->terbilang($n % 100) : '');
        }
        if ($n < 2000) {
            return 'seribu'.($n % 1000 ? ' '.$this->terbilang($n % 1000) : '');
        }
        if ($n < 1_000_000) {
            return $this->terbilang(intdiv($n, 1000)).' ribu'.($n % 1000 ? ' '.$this->terbilang($n % 1000) : '');
        }
        if ($n < 1_000_000_000) {
            return $this->terbilang(intdiv($n, 1_000_000)).' juta'.($n % 1_000_000 ? ' '.$this->terbilang($n % 1_000_000) : '');
        }

        return (string) $n;
    }

    /**
     * Synthesize speech MP3 bytes using the preferred provider with automatic fallback.
     *
     * @param  array<string, mixed>  $settings
     * @return array{audio: ?string, provider: string, content_type: string}|null
     */
    public function synthesize(string $rawText, array $settings = []): ?array
    {
        $maxLength = (int) ($settings['max_length'] ?? 200);
        $text = $this->normalize($rawText, $maxLength);
        if ($text === '') {
            return null;
        }

        $preferred = (string) ($settings['provider'] ?? 'auto');
        $gender = strtolower((string) ($settings['voice_gender'] ?? 'female')) === 'male' ? 'male' : 'female';
        $language = (string) ($settings['language'] ?? 'id-ID');
        $rate = max(0.5, min(2.0, (float) ($settings['rate'] ?? 0.96)));
        $pitch = max(-10.0, min(10.0, (float) ($settings['pitch'] ?? 0.0)));

        $cacheKey = 'overlay:tts:v2:'.hash('sha256', json_encode([
            $text, $preferred, $gender, $language, round($rate, 2), round($pitch, 1),
        ]) ?: $text);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && is_string($cached['audio'] ?? null) && $cached['audio'] !== '') {
            return $cached;
        }

        $order = match ($preferred) {
            'azure' => ['azure', 'elevenlabs', 'google_cloud', 'google_translate'],
            'elevenlabs' => ['elevenlabs', 'azure', 'google_cloud', 'google_translate'],
            'google_cloud' => ['google_cloud', 'azure', 'elevenlabs', 'google_translate'],
            'google_translate' => ['google_translate'],
            'browser' => [],
            default => ['azure', 'elevenlabs', 'google_cloud', 'google_translate'],
        };

        foreach ($order as $provider) {
            $audio = match ($provider) {
                'azure' => $this->synthesizeAzure($text, $gender, $language, $rate, $pitch),
                'elevenlabs' => $this->synthesizeElevenLabs($text, $gender),
                'google_cloud' => $this->synthesizeGoogleCloud($text, $gender, $language, $rate, $pitch),
                'google_translate' => $this->synthesizeGoogleTranslate($text, $language),
                default => null,
            };

            if (is_string($audio) && $audio !== '') {
                $isNeural = in_array($provider, ['azure', 'elevenlabs', 'google_cloud'], true);
                $payload = [
                    'audio' => $audio,
                    'provider' => $provider,
                    'is_neural' => $isNeural,
                    'content_type' => 'audio/mpeg',
                ];
                Cache::put($cacheKey, $payload, now()->addMinutes(20));

                return $payload;
            }
        }

        return null;
    }

    private function synthesizeGoogleCloud(string $text, string $gender, string $language, float $rate, float $pitch): ?string
    {
        $key = config('services.tts.google_cloud.api_key');
        if (! is_string($key) || trim($key) === '') {
            return null;
        }

        // Prefer WaveNet id-ID voices (Neural2 currently unavailable for id-ID on most regions)
        $voiceName = $gender === 'male' ? 'id-ID-Wavenet-B' : 'id-ID-Wavenet-A';
        try {
            $response = Http::connectTimeout(3)->timeout(6)->post(
                'https://texttospeech.googleapis.com/v1/text:synthesize?key='.rawurlencode(trim($key)),
                [
                    'input' => ['text' => $text],
                    'voice' => [
                        'languageCode' => $language ?: 'id-ID',
                        'name' => $voiceName,
                        'ssmlGender' => $gender === 'male' ? 'MALE' : 'FEMALE',
                    ],
                    'audioConfig' => [
                        'audioEncoding' => 'MP3',
                        'speakingRate' => $rate,
                        'pitch' => $pitch,
                    ],
                ],
            );

            if (! $response->successful()) {
                Log::warning('tts.google_cloud_failed', ['status' => $response->status()]);

                return null;
            }

            $encoded = $response->json('audioContent');
            if (! is_string($encoded) || $encoded === '') {
                return null;
            }

            $decoded = base64_decode($encoded, true);

            return is_string($decoded) && $decoded !== '' ? $decoded : null;
        } catch (\Throwable) {
            Log::warning('tts.google_cloud_exception');

            return null;
        }
    }

    private function synthesizeAzure(string $text, string $gender, string $language, float $rate, float $pitch): ?string
    {
        $key = config('services.tts.azure.api_key');
        $region = config('services.tts.azure.region');
        if (! is_string($key) || trim($key) === '' || ! is_string($region) || trim($region) === '') {
            return null;
        }

        $voice = $gender === 'male' ? 'id-ID-ArdiNeural' : 'id-ID-GadisNeural';
        $ratePct = (int) round(($rate - 1.0) * 100);
        $pitchPct = (int) round($pitch * 2);
        $escapedText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ssmlText = preg_replace('/\.\s+/', '.<break time="220ms"/> ', $escapedText) ?? $escapedText;
        $ssml = sprintf(
            '<speak version="1.0" xml:lang="%s"><voice name="%s"><prosody rate="%+d%%" pitch="%+d%%">%s</prosody></voice></speak>',
            htmlspecialchars($language ?: 'id-ID', ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            $voice,
            $ratePct,
            $pitchPct,
            $ssmlText,
        );

        try {
            $response = Http::connectTimeout(3)->timeout(6)
                ->withHeaders([
                    'Ocp-Apim-Subscription-Key' => trim($key),
                    'Content-Type' => 'application/ssml+xml',
                    'X-Microsoft-OutputFormat' => 'audio-24khz-48kbitrate-mono-mp3',
                    'User-Agent' => 'TipPinguTTS',
                ])
                ->withBody($ssml, 'application/ssml+xml')
                ->post('https://'.trim($region).'.tts.speech.microsoft.com/cognitiveservices/v1');

            if (! $response->successful()) {
                Log::warning('tts.azure_failed', ['status' => $response->status()]);

                return null;
            }

            $body = $response->body();

            return $body !== '' ? $body : null;
        } catch (\Throwable) {
            Log::warning('tts.azure_exception');

            return null;
        }
    }

    private function synthesizeElevenLabs(string $text, string $gender): ?string
    {
        $key = config('services.tts.elevenlabs.api_key');
        $voiceId = $gender === 'male'
            ? config('services.tts.elevenlabs.voice_id_male')
            : config('services.tts.elevenlabs.voice_id_female');
        $modelId = (string) config('services.tts.elevenlabs.model_id', 'eleven_multilingual_v2');

        if (! is_string($key) || trim($key) === '' || ! is_string($voiceId) || trim($voiceId) === '') {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(8)
                ->withHeaders([
                    'xi-api-key' => trim($key),
                    'Accept' => 'audio/mpeg',
                ])
                ->post('https://api.elevenlabs.io/v1/text-to-speech/'.rawurlencode(trim($voiceId)), [
                    'text' => $text,
                    'model_id' => $modelId,
                    'voice_settings' => [
                        'stability' => 0.55,
                        'similarity_boost' => 0.78,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('tts.elevenlabs_failed', ['status' => $response->status()]);

                return null;
            }

            $body = $response->body();

            return $body !== '' ? $body : null;
        } catch (\Throwable) {
            Log::warning('tts.elevenlabs_exception');

            return null;
        }
    }

    private function synthesizeGoogleTranslate(string $text, string $language): ?string
    {
        $tl = strtolower(substr($language ?: 'id-ID', 0, 2)) ?: 'id';
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Referer' => 'https://translate.google.com/',
            ])
                ->connectTimeout(2)
                ->timeout(4)
                ->get('https://translate.googleapis.com/translate_tts', [
                    'ie' => 'UTF-8',
                    'client' => 'tw-ob',
                    'tl' => $tl,
                    'q' => mb_substr($text, 0, 180),
                ]);

            if (! $response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $audio = $response->body();

            return ($audio !== '' && str_contains($contentType, 'audio')) ? $audio : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function isConfigured(string $configKey): bool
    {
        $value = config($configKey);

        return is_string($value) && trim($value) !== '';
    }
}
