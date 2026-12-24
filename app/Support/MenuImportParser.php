<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * Module 15: turns a menu photo / PDF / pasted text into product rows.
 *
 * If GEMINI_API_KEY is set in .env we send the file to Gemini vision and
 * ask for clean JSON. Without a key we fall back to a smart text parser
 * that understands lines like "Paneer Roll .... 60" and category
 * headings in CAPS - so the live demo works with zero setup.
 */
class MenuImportParser
{
    /** @return array<int, array{name:string, category:string, price:float, food_type:string}> */
    public static function parse(?UploadedFile $file, ?string $text): array
    {
        if ($file && env('GEMINI_API_KEY')) {
            $items = self::askGemini($file);
            if ($items) return $items;
        }

        if ($file) {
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
    // Good enough for simple menu PDFs; photo menus should use Gemini.
    private static function extractText(UploadedFile $file): string
    {
        $raw = file_get_contents($file->getRealPath());

        if ($file->getClientOriginalExtension() === 'txt') return $raw;

        preg_match_all('/\(([^()]{2,})\)\s*Tj/', $raw, $m);

        return implode("\n", $m[1] ?? []);
    }

    private static function askGemini(UploadedFile $file): array
    {
        try {
            $response = Http::timeout(60)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . env('GEMINI_API_KEY'),
                ['contents' => [['parts' => [
                    ['text' => 'Read this restaurant/bakery menu. Return ONLY a JSON array, '
                        . 'each item {"name": "...", "category": "...", "price": 0, "food_type": "veg|non_veg|egg"}. '
                        . 'Price as number in rupees. No markdown, no explanation.'],
                    ['inline_data' => [
                        'mime_type' => $file->getMimeType(),
                        'data' => base64_encode(file_get_contents($file->getRealPath())),
                    ]],
                ]]]]
            );

            $text = $response->json('candidates.0.content.parts.0.text', '');
            $json = trim(preg_replace('/^```(json)?|```$/m', '', $text));
            $rows = json_decode($json, true) ?: [];

            return collect($rows)->map(fn ($r) => [
                'name' => (string) ($r['name'] ?? ''),
                'category' => (string) ($r['category'] ?? 'General'),
                'price' => (float) ($r['price'] ?? 0),
                'food_type' => in_array($r['food_type'] ?? 'veg', ['veg', 'non_veg', 'egg']) ? $r['food_type'] : 'veg',
            ])->filter(fn ($r) => $r['name'] !== '')->values()->all();
        } catch (\Throwable) {
            return []; // fall back to text parser, never crash the import
        }
    }
}
