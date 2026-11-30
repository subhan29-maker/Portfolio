<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'gallery_alt')) {
                $table->json('gallery_alt')->nullable()->after('gallery');
            }
        });

        // The seeded gallery entries already carried useful descriptions, but
        // the database only stored their paths. Recover those descriptions for
        // existing rows by matching the image file name, without changing any
        // path or inventing text for images the seed data does not describe.
        $seedAlts = [];

        foreach ((array) config('portfolio.projects', []) as $entry) {
            $slug = (string) ($entry['slug'] ?? '');

            if ($slug === '') {
                continue;
            }

            $alts = [];

            foreach ((array) ($entry['gallery'] ?? []) as $shot) {
                if (! is_array($shot)) {
                    continue;
                }

                $src = trim(str_replace('\\', '/', (string) ($shot['src'] ?? '')));
                $alt = trim((string) ($shot['alt'] ?? ''));

                if ($src !== '' && $alt !== '') {
                    $alts[basename($src)] = $alt;
                }
            }

            $seedAlts[$slug] = $alts;
        }

        if ($seedAlts === []) {
            return;
        }

        foreach (DB::table('projects')->select('id', 'slug', 'gallery')->get() as $project) {
            $paths = json_decode((string) ($project->gallery ?? ''), true);

            if (! is_array($paths)) {
                continue;
            }

            $alts = [];

            foreach (array_values($paths) as $index => $path) {
                if (! is_string($path)) {
                    continue;
                }

                $name = basename(str_replace('\\', '/', $path));
                $alt = $seedAlts[$project->slug][$name] ?? null;

                if ($alt !== null) {
                    $alts[$index] = $alt;
                }
            }

            if ($alts !== []) {
                DB::table('projects')
                    ->where('id', $project->id)
                    ->update(['gallery_alt' => json_encode($alts, JSON_UNESCAPED_SLASHES)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'gallery_alt')) {
                $table->dropColumn('gallery_alt');
            }
        });
    }
};
