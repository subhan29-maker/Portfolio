<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Lightweight deployment health probe.
 *
 * The release workflow calls this endpoint after every deploy and rolls back
 * when it does not answer 200 with the expected commit. It stays cheap (one
 * trivial query) and never exposes paths, credentials or exception messages,
 * because it is public.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $database = true;

        try {
            DB::select('select 1');
        } catch (Throwable) {
            $database = false;
        }

        $marker = $this->releaseMarker();
        $healthy = $database && ! app()->isDownForMaintenance();

        return response()
            ->json([
                'status' => $healthy ? 'ok' : 'degraded',
                'app' => config('app.name'),
                'environment' => app()->environment(),
                'commit' => $marker['commit'],
                'branch' => $marker['branch'],
                'deployed_at' => $marker['deployed_at'],
                'database' => $database,
                'maintenance' => app()->isDownForMaintenance(),
            ], $healthy ? 200 : 503)
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /**
     * Read the marker written by scripts/deploy/release.sh on the server.
     *
     * A development checkout has no marker, so the APP_RELEASE_* config values
     * (or nothing) are reported instead. The workflow requires the commit to
     * equal the SHA it just deployed, which is what makes a missing marker a
     * failed release rather than a silently "healthy" one.
     *
     * @return array{commit: string|null, branch: string|null, deployed_at: string|null}
     */
    private function releaseMarker(): array
    {
        $fallback = [
            'commit' => $this->stringOrNull(config('app.release_commit')),
            'branch' => $this->stringOrNull(config('app.release_branch')),
            'deployed_at' => null,
        ];

        try {
            if (! Storage::disk('release')->exists('release.json')) {
                return $fallback;
            }

            /** @var array<string, mixed> $marker */
            $marker = json_decode(Storage::disk('release')->get('release.json') ?: '[]', true) ?: [];

            return [
                'commit' => $this->stringOrNull($marker['commit'] ?? null) ?? $fallback['commit'],
                'branch' => $this->stringOrNull($marker['branch'] ?? null) ?? $fallback['branch'],
                'deployed_at' => $this->stringOrNull($marker['deployed_at'] ?? null),
            ];
        } catch (Throwable) {
            return $fallback;
        }
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
