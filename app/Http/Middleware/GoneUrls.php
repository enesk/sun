<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Companies\Deletion\GoneUrlRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Leitet Profil-URLs, die die Loeschpipeline (#8) eingetragen hat, dauerhaft
 * (301) auf die Startseite des Portals um.
 *
 * Bis zum 26.12.2026 kam hier **410 Gone**. Enes will, dass ein Besucher
 * einer geloeschten Profil-URL auf der Startseite landet statt auf einer
 * Fehlerseite. `X-Robots-Tag: noindex` bleibt an der Antwort, damit die alte
 * URL weiter aus dem Index faellt.
 *
 * Haengt an den beiden Profilrouten in routes/tenant.php und laeuft damit
 * **nach** dem Tenancy-Initializer der Gruppe — die Pfadliste liegt in der
 * Tenant-DB und im Portal-Cache, beides ohne Tenant nicht erreichbar.
 *
 * Die Pruefung kostet im Normalfall einen Cache-Treffer
 * ({@see GoneUrlRegistry::cachedPaths()}, eine Stunde), keine Abfrage.
 */
class GoneUrls
{
    public function __construct(private readonly GoneUrlRegistry $registry) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        if (! $this->registry->has($request->path())) {
            return $next($request);
        }

        return redirect('/', 301)->header('X-Robots-Tag', 'noindex');
    }
}
