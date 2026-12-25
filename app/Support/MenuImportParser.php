<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Module 15: turns a menu photo / PDF / pasted text into product rows.
 *
 * Free AI providers, tried in this order (first key found wins, and if
 * one fails we fall through to the next). NO key is hardcoded - the
 * owner adds their own free key in .env / Vercel env vars:
 *
 *   1. GEMINI_API_KEY     Google AI Studio, Gemini 2.0 Flash (photo + PDF)
 *                         free key: https://aistudio.google.com/apikey
 *   2. GROQ_API_KEY       Groq, Llama 4 Scout vision (photo)
 *                         free key: https://console.groq.com/keys
 *   3. OPENROUTER_API_KEY OpenRouter free vision model (photo)
 *                         free key: https://openrouter.ai/keys
 *
 * Model names can be overridden with GEMINI_MODEL / GROQ_MODEL /
 * OPENROUTER_MODEL. With no key at all, a smart text parser reads
 * lines like "Paneer Roll .... 60" so the demo works with zero setup.
 */
class MenuImportParser
{
    private const PROMPT = 'Read this restaurant/bakery menu. Return ONLY a JSON array, '
        . 'each item {"name": "...", "category": "...", "price": 0, "food_type": "veg|non_veg|egg"}. '
        . 'Price as number in rupees. No markdown, no explanation.';

    /** Provider catalogue for the UI status panel (never exposes keys). */
    public static function providers(): array
    {
        return [
            [
                'key' => 'gemini', 'label' => 'Google Gemini',
                'env' => 'GEMINI_API_KEY', 'model_env' => 'GEMINI_MODEL',
                'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
                'configured' => (bool) env('GEMINI_API_KEY'),
                'supports_pdf' => true,
                'free_note' => 'Free tier at Google AI Studio, reads photo + PDF',
                'signup_url' => 'https://aistudio.google.com/apikey',
            ],
            [
                'key' => 'groq', 'label' => 'Groq (Llama 4 Scout)',
                'env' => 'GROQ_API_KEY', 'model_env' => 'GROQ_MODEL',
                'model' => env('GROQ_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
                'configured' => (bool) env('GROQ_API_KEY'),
                'supports_pdf' => false,
                'free_note' => 'Free tier on Groq console, very fast, photo only',
                'signup_url' => 'https://console.groq.com/keys',
            ],
            [
                'key' => 'openrouter', 'label' => 'OpenRouter (free vision)',
                'env' => 'OPENROUTER_API_KEY', 'model_env' => 'OPENROUTER_MODEL',
                'model' => env('OPENROUTER_MODEL', 'qwen/qwen2.5-vl-72b-instruct:free'),
                'configured' => (bool) env('OPENROUTER_API_KEY'),
                'supports_pdf' => false,
                'free_note' => 'Free ":free" vision models on OpenRouter, photo only',
                'signup_url' => 'https://openrouter.ai/keys',
            ],
        ];
    }

    /** First configured provider, or null = smart text parser mode. */
    public static function activeProvider(): ?array
    {
        foreach (self::providers() as $provider) {
            if ($provider['configured']) return $provider;
        }

        return null;
    }

    /** @return array<int, array{name:string, category:string, price:float, food_type:string}> */
    public static function parse(?UploadedFile $file, ?string $text): array
    {
        if ($file) {
            // try every configured free provider until one reads the menu
            foreach (self::providers() as $provider) {
                if (! $provider['configured']) continue;
                if (! $provider['supports_pdf'] && ! str_starts_with((string) $file->getMimeType(), 'image/')) {
                    continue; // Groq/OpenRouter vision take images, not PDF
                }

                $items = match ($provider['key']) {
                    'gemini' => self::askGemini($file, $provider['model']),
                    'groq' => self::askOpenAiStyle($file, $provider,
                        'https://api.groq.com/openai/v1/chat/completions', env('GROQ_API_KEY')),
                    'openrouter' => self::askOpenAiStyle($file, $provider,
                        'https://openrouter.ai/api/v1/chat/completions', env('OPENROUTER_API_KEY')),
                    default => [],
                };

                if ($items) return $items;
            }

            $text = self::extractText($file) ?: $text;
        }

        return self::parseText($text ?? '');
    }

    public static function sampleMenu(): string
    {
        return implode("\n", [
            'CAKES',
            'Chocolate Truffle Cake 500g .... 550',
            'Black Forest Cake 1kg .... 850',
            'Red Velvet Pastry .... 90',
            'SNACKS',
            'Veg Puff .... 25',
            'Paneer Roll .... 60',
            'Chicken Puff (non-veg) .... 45',
            'DRINKS',
            'Cold Coffee .... 120',
            'Masala Chai .... 30',
            'Fresh Lime Soda .... 60',
        ]);
    }

    public static function parseText(string $text): array
    {
        $items = [];
        $category = 'General';

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;

            // price at end of line: "Veg Puff .... 25" / "Cold Coffee - Rs 120"
            if (preg_match('/^(.+?)[\s.\-–—:]*(?:rs\.?|₹)?\s*(\d+(?:\.\d{1,2})?)\s*(?:\/-)?$/iu', $line, $m)
                && mb_strlen(trim($m[1], " .-")) >= 2) {
                $name = trim(preg_replace('/\s+/', ' ', trim($m[1], " .-–—:")));
                $items[] = [
                    'name' => $name,
                    'category' => $category,
                    'price' => (float) $m[2],
                    'food_type' => self::guessFoodType($name),
                ];
                continue;
            }

            // no price + short line = category heading
            if (mb_strlen($line) <= 40) {
                $category = ucwords(strtolower(trim($line, " :-")));
            }
        }

        return $items;
    }

    private static function guessFoodType(string $name): string
    {
        $lower = strtolower($name);
        foreach (['chicken', 'mutton', 'fish', 'prawn', 'non-veg', 'non veg', 'keema'] as $word) {
            if (str_contains($lower, $word)) return 'non_veg';
        }

        return str_contains($lower, 'egg') ? 'egg' : 'veg';
    }

    // very small PDF text grabber: pulls (text) Tj strings out of the file.
    // Good enough for simple menu PDFs; photo menus should use an AI key.
    private static function extractText(UploadedFile $file): string
    {
        $raw = file_get_contents($file->getRealPath());

        if ($file->getClientOriginalExtension() === 'txt') return $raw;

        preg_match_all('/\(([^()]{2,})\)\s*Tj/', $raw, $m);

        return implode("\n", $m[1] ?? []);
    }

    private static function askGemini(UploadedFile $file, string $model): array
    {
        try {
            $response = Http::timeout(60)
                ->withHeaders(['x-goog-api-key' => env('GEMINI_API_KEY')])
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    ['contents' => [['parts' => [
                        ['text' => self::PROMPT],
                        ['inline_data' => [
                            'mime_type' => $file->getMimeType(),
                            'data' => base64_encode(file_get_contents($file->getRealPath())),
                        ]],
                    ]]]]
                );

            return self::rowsFromJson($response->json('candidates.0.content.parts.0.text', ''));
        } catch (\Throwable) {
            return []; // fall through to next provider / text parser
        }
    }

    // Groq and OpenRouter both speak the OpenAI chat-completions format
    private static function askOpenAiStyle(UploadedFile $file, array $provider, string $url, ?string $apiKey): array
    {
        try {
            $dataUri = 'data:' . $file->getMimeType() . ';base64,'
                . base64_encode(file_get_contents($file->getRealPath()));

            $response = Http::timeout(60)
                ->withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => env('APP_URL', 'https://jmcompany-erp.vercel.app'),
                    'X-Title' => 'JM Company ERP',
                ])
                ->post($url, [
                    'model' => $provider['model'],
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => self::PROMPT],
                            ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                        ],
                    ]],
                ]);

            return self::rowsFromJson($response->json('choices.0.message.content', ''));
        } catch (\Throwable) {
            return [];
        }
    }

    /** Pull the JSON array out of the AI reply and clean every row. */
    private static function rowsFromJson(?string $text): array
    {
        $text = trim((string) $text);
        if (preg_match('/\[.*\]/s', $text, $m)) {
            $text = $m[0];
        }

        $rows = json_decode($text, true) ?: [];

        return collect($rows)->map(fn ($r) => [
            'name' => trim((string) ($r['name'] ?? '')),
            'category' => trim((string) ($r['category'] ?? 'General')) ?: 'General',
            'price' => (float) ($r['price'] ?? 0),
            'food_type' => in_array($r['food_type'] ?? 'veg', ['veg', 'non_veg', 'egg']) ? $r['food_type'] : 'veg',
        ])->filter(fn ($r) => $r['name'] !== '')->values()->all();
    }
}
