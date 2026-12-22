<?php

namespace App\Services\Seo;

use App\Models\Redirect;

class RedirectService
{
    /** Keep an old address working after a page moved. */
    public function moved(string $from, string $to, string $reason): void
    {
        $from = Redirect::normalise($from);
        $to = Redirect::normalise($to);
        if ($from === $to) {
            return;
        }
        // The new address is a real page now, so it must not redirect anywhere.
        Redirect::where('from_path', $to)->delete();
        // Point older redirects straight at the new address instead of chaining.
        Redirect::where('to_url', $from)->update(['to_url' => $to]);
        Redirect::updateOrCreate(['from_path' => $from], [
            'to_url' => $to, 'status_code' => 301, 'is_active' => true, 'reason' => $reason, 'created_by' => auth()->id(),
        ]);
    }

    /** Follow a destination through the stored redirects: 'loop', 'chain' or null when direct. */
    public function problem(string $from, ?string $to, ?int $ignoreId = null): ?string
    {
        if (!$to || !$this->isInternal($to)) {
            return null;
        }
        $seen = [Redirect::normalise($from)];
        $next = Redirect::normalise($to);
        while (true) {
            if (in_array($next, $seen, true)) {
                return 'loop';
            }
            $hop = Redirect::where('from_path', $next)->where('is_active', true)
                ->when($ignoreId, function ($q) use ($ignoreId) {
                    $q->where('id', '!=', $ignoreId);
                })->first();
            if (!$hop) {
                return count($seen) > 1 ? 'chain' : null;
            }
            if (!$hop->to_url || !$this->isInternal($hop->to_url)) {
                return 'chain';
            }
            $seen[] = $next;
            $next = Redirect::normalise($hop->to_url);
        }
    }

    private function isInternal(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return !$host || $host === parse_url(config('app.url'), PHP_URL_HOST);
    }
}
