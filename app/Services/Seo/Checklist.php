<?php

namespace App\Services\Seo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Advice shown before and after publishing. It does not predict rankings. */
class Checklist
{
    /** @return array<int, array{label: string, ok: bool, critical: bool}> */
    public static function for(Model $record): array
    {
        $seo = $record->seo;
        $html = method_exists($record, 'sections')
            ? $record->sections->pluck('content')->flatten()->filter()->implode(' ')
            : (string) ($record->body ?? $record->description ?? '');
        $words = count(preg_split('/\s+/u', plain($html), -1, PREG_SPLIT_NO_EMPTY));
        $check = function (string $label, bool $ok, bool $critical = false) {
            return compact('label', 'ok', 'critical');
        };

        $list = [
            $check('Search title', (bool) optional($seo)->title, true),
            $check('Search description', (bool) optional($seo)->description, true),
            $check('Page text', $words > 0, true),
            $check('At least 200 words of text', $words >= 200),
        ];
        if (array_key_exists('featured_image', $record->getAttributes())) {
            $list[] = $check('Main image', (bool) $record->featured_image);
            $list[] = $check('Description (alt text) of the main image', !$record->featured_image || $record->image_alt);
        }
        if (array_key_exists('body', $record->getAttributes())) {
            $host = parse_url(config('app.url'), PHP_URL_HOST);
            $list[] = $check('Link to another page of this site', (bool) preg_match('~href="(/|https?://' . preg_quote($host, '~') . ')~i', $html));
        }
        $list[] = $check('Permission for search engines to index it', !$seo || $seo->is_indexable);
        $canonical = optional($seo)->canonical_url;
        $list[] = $check('Canonical address on this site', !$canonical || Str::startsWith($canonical, site_url('/')), true);

        return $list;
    }
}
