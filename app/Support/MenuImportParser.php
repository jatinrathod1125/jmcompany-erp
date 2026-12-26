<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Module 15: turns a menu photo / PDF / pasted text into product rows.
 *
 * Free AI providers, tried in this order (first key found wins, and if
 * one fails we fall through to the next). NO key is hardcoded - the
 * owner adds their own free key in .env / Vercel env vars:
 *
 *   1. GEMINI_API_KEY     Google AI Studio, Gemini 2.5 Flash (photo + PDF)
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

                // AI provider failed / returned nothing: do not give up,
                // fall through to the local PDF/text extractor below.
                Log::warning('Menu import: AI provider returned no items, trying local text extraction', [
                    'provider' => $provider['key'],
                    'file' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType(),
                ]);
            }

            $extracted = self::extractText($file);
            if ($extracted !== '') {
                $items = self::parseText($extracted);
                if ($items) return $items;

                Log::warning('Menu import: extracted text but found no priced items', [
                    'file' => $file->getClientOriginalName(),
                    'extracted_chars' => mb_strlen($extracted),
                ]);
            }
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
        $pending = null; // name (or heading) waiting for its price / first item

        // Expand two-column rows like "Veg Puff Rs. 25  Masala Chai Rs. 30"
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
            $rawLine = trim(preg_replace('/\s+/', ' ', (string) $rawLine));
            if ($rawLine === '') continue;
            if (preg_match_all('/(.+?(?:rs\.?|₹)\s*\d[\d,]*(?:\.\d{1,2})?)(?=\s+\S|\s*$)/iu', $rawLine, $mm)
                && count($mm[1]) >= 2) {
                foreach ($mm[1] as $segment) $lines[] = trim($segment);
            } else {
                $lines[] = $rawLine;
            }
        }

        foreach ($lines as $line) {
            // Header/footer junk from real menu PDFs: address, phone, GST note
            if (preg_match('/(phone|mobile|open daily|prices are inclusive|inclusive of gst|shop no\.|please inform|allergies)/iu', $line)
                || preg_match('/^\s*(?:[A-Z]\s+){2,}[A-Z]\s*$/u', $line)          // "M E N U"
                || preg_match('/^(?:our\s+|food\s+|service\s+)?menu$/iu', $line)
                || (preg_match('/\b\d{6}\b/', $line) && str_contains($line, ','))) { // PIN-code address
                continue;
            }

            // Price on its own line belongs to the pending name:
            // PDF extractors often emit "Cutting Chai" then "Rs. 20".
            if (preg_match('/^(?:rs\.?|₹)\s*(\d[\d,]*(?:\.\d{1,2})?)\s*(?:\/-)?$/iu', $line, $m)) {
                if ($pending !== null) {
                    $items[] = self::row($pending, $category, $m[1]);
                    $pending = null;
                }
                continue;
            }

            // Priced item: "Veg Puff .... 25" / "Cold Coffee - Rs 120" / "Hair Cut Rs. 1,200"
            if (preg_match('/^(.+?)[\s.\-–—:]*(?:rs\.?|₹)?\s*(\d[\d,]*(?:\.\d{1,2})?)\s*(?:\/-)?$/iu', $line, $m)) {
                $name = trim(preg_replace('/\s+/', ' ', trim($m[1], " .-–—:")));
                $price = (float) str_replace(',', '', $m[2]);
                if (mb_strlen($name) >= 2 && preg_match('/\p{L}/u', $name)
                    && $price > 0 && $price < 100000) {
                    // A short pending line before the first item was a heading
                    if ($pending !== null && mb_strlen($pending) <= 40
                        && ! str_contains($pending, ',')
                        && count(preg_split('/\s+/', $pending)) <= 5) {
                        $category = ucwords(strtolower(trim($pending, " :-")));
                    }
                    $pending = null;
                    $items[] = self::row($name, $category, $m[2]);
                    continue;
                }
            }

            // ALL-CAPS (or colon-ended) short line = category heading
            $letters = preg_match_all('/\p{L}/u', $line);
            $upper = preg_match_all('/\p{Lu}/u', $line);
            if (mb_strlen($line) <= 40
                && (($letters > 0 && $upper / $letters >= 0.8) || str_ends_with($line, ':'))) {
                $category = ucwords(strtolower(trim($line, " :-")));
                $pending = null;
                continue;
            }

            // Anything else may be an item name whose price is on the next
            // line, or a Title-Case heading; decide when the price/item comes.
            if ($pending === null) {
                $pending = $line;
            } elseif (mb_strlen($pending) + mb_strlen($line) <= 60) {
                $pending .= ' ' . $line; // wrapped item name
            }
        }

        return $items;
    }

    private static function row(string $name, string $category, string $price): array
    {
        return [
            'name' => $name,
            'category' => $category,
            'price' => (float) str_replace(',', '', $price),
            'food_type' => self::guessFoodType($name),
        ];
    }

    private static function guessFoodType(string $name): string
    {
        $lower = strtolower($name);
        foreach (['chicken', 'mutton', 'fish', 'prawn', 'non-veg', 'non veg', 'keema'] as $word) {
            if (str_contains($lower, $word)) return 'non_veg';
        }

        return str_contains($lower, 'egg') ? 'egg' : 'veg';
    }

    /**
     * Local PDF text extractor (fallback when AI is missing/fails/empty).
     *
     * Real menu PDFs compress their content stream with FlateDecode, so
     * searching the raw file for "(text) Tj" finds nothing. We inflate
     * every stream, pull text out of Tj / TJ / ' / " operators (literal
     * and hex strings), then rebuild visual rows from the Td/Tm positions
     * so a name at x=68 and its price at x=498 on the same y become one
     * line: "Cutting Chai Rs. 20".
     */
    private static function extractText(UploadedFile $file): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false || $raw === '') return '';

        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'txt') return $raw;

        $isPdf = str_starts_with($raw, '%PDF')
            || $extension === 'pdf'
            || $file->getMimeType() === 'application/pdf';
        if (! $isPdf) return '';

        $streams = [];
        if (preg_match_all('/(?<!end)stream(?:\r\n|\n|\r)(.*?)(?:\r\n|\n|\r)?endstream/s', $raw, $m)) {
            $streams = $m[1];
        }
        if (! $streams) $streams = [$raw];

        $lines = [];
        foreach ($streams as $data) {
            $content = @gzuncompress($data);
            if ($content === false) $content = @gzuncompress(rtrim($data, "\r\n"));
            if ($content === false) $content = @gzinflate($data);
            if ($content === false) $content = @gzinflate(rtrim($data, "\r\n"));
            if ($content === false) $content = $data;

            // Skip image/font streams: only page content has text operators
            if (! str_contains($content, 'Tj') && ! str_contains($content, 'TJ')) continue;

            $fragments = array_values(array_filter(
                self::pdfFragments($content),
                fn ($f) => trim($f[2]) !== ''
            ));
            if (! $fragments) continue;

            $positioned = false;
            foreach ($fragments as $f) {
                if ($f[1] !== null) { $positioned = true; break; }
            }

            if (! $positioned) {
                foreach ($fragments as $f) $lines[] = trim($f[2]);
                continue;
            }

            // Group fragments into rows by y (2pt tolerance), top first
            $groups = [];
            foreach ($fragments as $f) {
                $placed = false;
                foreach ($groups as $i => $group) {
                    if ($f[1] !== null && $group['y'] !== null
                        && abs($group['y'] - $f[1]) <= 2.0) {
                        $groups[$i]['parts'][] = [$f[0] ?? 0.0, trim($f[2])];
                        $placed = true;
                        break;
                    }
                }
                if (! $placed) {
                    $groups[] = ['y' => $f[1], 'parts' => [[$f[0] ?? 0.0, trim($f[2])]]];
                }
            }
            usort($groups, fn ($a, $b) => ($b['y'] ?? -INF) <=> ($a['y'] ?? -INF));
            foreach ($groups as $group) {
                $parts = $group['parts'];
                usort($parts, fn ($a, $b) => $a[0] <=> $b[0]);
                $lines[] = implode(' ', array_column($parts, 1));
            }
        }

        return implode("\n", $lines);
    }

    /** @return array<int, array{0:?float, 1:?float, 2:string}> [x, y, text] */
    private static function pdfFragments(string $content): array
    {
        $fragments = [];
        $x = null;
        $y = null;
        $leading = 14.0;
        $i = 0;
        $n = strlen($content);

        while ($i < $n) {
            $c = $content[$i];

            if (str_contains(" \t\r\n\f\0", $c)) { $i++; continue; }
            if ($c === '%') { // comment to end of line
                while ($i < $n && $content[$i] !== "\n" && $content[$i] !== "\r") $i++;
                continue;
            }

            // Literal string: (Cutting Chai) Tj   (also ' and " operators)
            if ($c === '(') {
                $text = self::pdfLiteral($content, $i);
                if (preg_match("/^\\s*(Tj|'|\")/", substr($content, $i, 8), $m)) {
                    if ($m[1] !== 'Tj' && $y !== null) $y -= $leading;
                    $fragments[] = [$x, $y, $text];
                    $i += strlen($m[0]);
                }
                continue;
            }

            // Hex string: <43757474696e67> Tj
            if ($c === '<' && substr($content, $i, 2) !== '<<') {
                $end = strpos($content, '>', $i);
                if ($end === false) break;
                $text = self::pdfHex(substr($content, $i + 1, $end - $i - 1));
                $i = $end + 1;
                if (preg_match("/^\\s*(Tj|'|\")/", substr($content, $i, 8), $m)) {
                    if ($m[1] !== 'Tj' && $y !== null) $y -= $leading;
                    $fragments[] = [$x, $y, $text];
                    $i += strlen($m[0]);
                }
                continue;
            }

            // TJ array: [(Cut) -250 (ting Chai)] TJ  (big negative = word gap)
            if ($c === '[') {
                $i++;
                $text = '';
                while ($i < $n && $content[$i] !== ']') {
                    if ($content[$i] === '(') {
                        $text .= self::pdfLiteral($content, $i);
                    } elseif ($content[$i] === '<' && substr($content, $i, 2) !== '<<') {
                        $end = strpos($content, '>', $i);
                        if ($end === false) break;
                        $text .= self::pdfHex(substr($content, $i + 1, $end - $i - 1));
                        $i = $end + 1;
                    } elseif (preg_match('/\G-?\d+(?:\.\d+)?/', $content, $m, 0, $i)) {
                        if ((float) $m[0] <= -120) $text .= ' ';
                        $i += strlen($m[0]);
                    } else {
                        $i++;
                    }
                }
                $i++; // past ]
                if (preg_match('/^\s*TJ/', substr($content, $i, 8), $m)) {
                    $fragments[] = [$x, $y, $text];
                    $i += strlen($m[0]);
                }
                continue;
            }

            // Positioning: "68 650 Td", "1 0 0 1 68 650 Tm", "14 TL", BT, T*
            if (preg_match('/\G(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(Td|TD)\b/', $content, $m, 0, $i)) {
                if ($m[3] === 'TD') $leading = -(float) $m[2];
                $x = ($x ?? 0.0) + (float) $m[1];
                $y = ($y ?? 0.0) + (float) $m[2];
                $i += strlen($m[0]);
                continue;
            }
            if (preg_match('/\G-?[\d.]+\s+-?[\d.]+\s+-?[\d.]+\s+-?[\d.]+\s+(-?[\d.]+)\s+(-?[\d.]+)\s+Tm\b/', $content, $m, 0, $i)) {
                $x = (float) $m[1];
                $y = (float) $m[2];
                $i += strlen($m[0]);
                continue;
            }
            if (preg_match('/\G(-?\d+(?:\.\d+)?)\s+TL\b/', $content, $m, 0, $i)) {
                $leading = (float) $m[1];
                $i += strlen($m[0]);
                continue;
            }
            $two = substr($content, $i, 2);
            $after = $content[$i + 2] ?? ' ';
            if ($two === 'BT' && str_contains(" \t\r\n", $after)) {
                $x = null;
                $y = null;
                $i += 2;
                continue;
            }
            if ($two === 'T*') {
                if ($y !== null) $y -= $leading;
                $i += 2;
                continue;
            }

            $i++;
        }

        return $fragments;
    }

    /** Read a PDF literal string starting at '('; advances $i past ')'. */
    private static function pdfLiteral(string $content, int &$i): string
    {
        $out = '';
        $depth = 1;
        $i++; // past (
        $n = strlen($content);

        while ($i < $n && $depth > 0) {
            $c = $content[$i];
            if ($c === '\\') {
                $i++;
                if ($i >= $n) break;
                $e = $content[$i];
                $map = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\b",
                        'f' => "\f", '(' => '(', ')' => ')', '\\' => '\\'];
                if (isset($map[$e])) {
                    $out .= $map[$e];
                    $i++;
                } elseif ($e >= '0' && $e <= '7') {
                    $octal = $e;
                    $i++;
                    for ($k = 0; $k < 2 && $i < $n
                        && $content[$i] >= '0' && $content[$i] <= '7'; $k++) {
                        $octal .= $content[$i];
                        $i++;
                    }
                    $out .= chr(octdec($octal) & 0xFF);
                } elseif ($e === "\n" || $e === "\r") {
                    $i++; // line continuation
                    if ($e === "\r" && $i < $n && $content[$i] === "\n") $i++;
                } else {
                    $out .= $e;
                    $i++;
                }
            } elseif ($c === '(') {
                $depth++;
                $out .= $c;
                $i++;
            } elseif ($c === ')') {
                $depth--;
                if ($depth > 0) $out .= $c;
                $i++;
            } else {
                $out .= $c;
                $i++;
            }
        }

        return self::pdfDecode($out);
    }

    private static function pdfHex(string $hex): string
    {
        $hex = preg_replace('/\s+/', '', $hex);
        if ($hex === '') return '';
        if (strlen($hex) % 2 === 1) $hex .= '0';
        $bytes = @hex2bin($hex);

        return $bytes === false ? '' : self::pdfDecode($bytes);
    }

    private static function pdfDecode(string $bytes): string
    {
        if (str_starts_with($bytes, "\xFE\xFF")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        }
        // UTF-16BE without BOM: every second byte is NUL for ASCII text
        if (strlen($bytes) >= 4 && substr_count(substr($bytes, 1), "\0") > strlen($bytes) / 4) {
            $converted = @mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
            if ($converted !== false && $converted !== '') return $converted;
        }
        if (! mb_check_encoding($bytes, 'UTF-8')) {
            return mb_convert_encoding($bytes, 'UTF-8', 'ISO-8859-1');
        }

        return $bytes;
    }

    private static function askGemini(UploadedFile $file, string $model): array
    {
        try {
            $mime = $file->getMimeType();
            if (! $mime || $mime === 'application/octet-stream') {
                $mime = strtolower($file->getClientOriginalExtension()) === 'pdf'
                    ? 'application/pdf'
                    : 'image/jpeg';
            }

            $response = Http::timeout(60)
                ->withHeaders(['x-goog-api-key' => env('GEMINI_API_KEY')])
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    [
                        'contents' => [['parts' => [
                            ['text' => self::PROMPT],
                            ['inline_data' => [
                                'mime_type' => $mime,
                                'data' => base64_encode(file_get_contents($file->getRealPath())),
                            ]],
                        ]]],
                        'generationConfig' => [
                            'temperature' => 0,
                            'responseMimeType' => 'application/json',
                        ],
                    ]
                );

            if (! $response->successful()) {
                Log::warning('Menu import: Gemini request failed', [
                    'model' => $model,
                    'status' => $response->status(),
                    'error' => mb_substr((string) $response->json('error.message', ''), 0, 300),
                    'file' => $file->getClientOriginalName(),
                    'mime' => $mime,
                ]);

                return [];
            }

            $items = self::rowsFromJson($response->json('candidates.0.content.parts.0.text', ''));
            if (! $items) {
                Log::warning('Menu import: Gemini returned no usable items', [
                    'model' => $model,
                    'finish_reason' => $response->json('candidates.0.finishReason'),
                    'block_reason' => $response->json('promptFeedback.blockReason'),
                    'file' => $file->getClientOriginalName(),
                    'mime' => $mime,
                ]);
            }

            return $items;
        } catch (\Throwable $e) {
            Log::warning('Menu import: Gemini exception', [
                'model' => $model,
                'error' => mb_substr($e->getMessage(), 0, 300),
                'file' => $file->getClientOriginalName(),
            ]);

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

            if (! $response->successful()) {
                Log::warning('Menu import: AI provider request failed', [
                    'provider' => $provider['key'],
                    'model' => $provider['model'],
                    'status' => $response->status(),
                    'error' => mb_substr((string) $response->json('error.message', ''), 0, 300),
                    'file' => $file->getClientOriginalName(),
                ]);

                return [];
            }

            return self::rowsFromJson($response->json('choices.0.message.content', ''));
        } catch (\Throwable $e) {
            Log::warning('Menu import: AI provider exception', [
                'provider' => $provider['key'],
                'error' => mb_substr($e->getMessage(), 0, 300),
                'file' => $file->getClientOriginalName(),
            ]);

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
            'price' => (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($r['price'] ?? 0))),
            'food_type' => in_array($r['food_type'] ?? 'veg', ['veg', 'non_veg', 'egg']) ? $r['food_type'] : 'veg',
        ])->filter(fn ($r) => $r['name'] !== '')->values()->all();
    }
}
