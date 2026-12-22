<?php

namespace App\Support;

use Illuminate\Support\Str;

class Toc
{
    /**
     * Adds ids to the h2/h3 headings of cleaned HTML.
     *
     * @return array{0: string, 1: array<int, array{id: string, text: string, level: int}>}
     */
    public static function build(string $html): array
    {
        $items = [];
        $html = preg_replace_callback('#<h([23])[^>]*>(.*?)</h\1>#si', function ($m) use (&$items) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
            if ($text === '') {
                return $m[0];
            }
            $base = Str::slug($text) ?: 'section';
            $id = $base;
            for ($n = 2; in_array($id, array_column($items, 'id'), true); $n++) {
                $id = $base . '-' . $n;
            }
            $items[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];

            return "<h{$m[1]} id=\"{$id}\">{$m[2]}</h{$m[1]}>";
        }, $html);

        return [$html, $items];
    }
}
