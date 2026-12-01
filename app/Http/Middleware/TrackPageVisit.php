<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mencatat kunjungan halaman publik setelah respons terkirim (tidak memperlambat pengunjung).
 * Yang tidak dicatat: admin/CMS, request Livewire, pengguna yang login, bot, prefetch, dan respons non-HTML/gagal.
 */
class TrackPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->shouldTrack($request, $response)) {
            return;
        }

        try {
            $userAgent = (string) $request->userAgent();
            $referrerHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            $path = mb_substr('/'.ltrim($request->path(), '/'), 0, 255);
            $visitorHash = PageVisit::visitorHash((string) $request->ip(), $userAgent);

            // Refresh berulang dari pengunjung yang sama tidak dihitung (cegah penggelembungan statistik/spam data).
            $isRepeat = PageVisit::where('visitor_hash', $visitorHash)->where('path', $path)
                ->where('created_at', '>=', now()->subSeconds(10))->exists();
            if ($isRepeat) {
                return;
            }

            PageVisit::create([
                'path' => $path,
                'route_name' => $request->route()?->getName(),
                'referrer_host' => $referrerHost && $referrerHost !== $request->getHost() ? mb_substr(preg_replace('/^www\./', '', $referrerHost), 0, 150) : null,
                'device' => PageVisit::deviceFrom($userAgent),
                'visitor_hash' => $visitorHash,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->is('admin', 'admin/*', 'livewire*', 'up')
            && ! $request->header('X-Livewire')
            && ! in_array(strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose'))), ['prefetch', 'prerender'], true)
            && ! $request->user()
            && ! PageVisit::isBot((string) $request->userAgent());
    }
}
