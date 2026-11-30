<?php

namespace App\Http\Controllers\Admin\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Move one ordered record up or down, then renumber the list.
 *
 * Renumbering after a move keeps positions predictable even when older rows
 * share a sort_order value or were imported with gaps.
 */
trait ReordersRecords
{
    /**
     * @param  Closure(Builder): Builder|null  $scope
     */
    protected function moveRecord(Model $record, string $direction, ?Closure $scope = null): void
    {
        $direction = $direction === 'up' ? 'up' : 'down';

        $query = $record->newQuery();

        if ($scope !== null) {
            $query = $scope($query);
        }

        $items = $query->orderBy('sort_order')->orderBy('id')->get()->all();
        $index = null;

        foreach ($items as $position => $item) {
            if ($item->is($record)) {
                $index = $position;

                break;
            }
        }

        if ($index === null) {
            return;
        }

        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (! array_key_exists($target, $items)) {
            return;
        }

        $moving = array_splice($items, $index, 1)[0];
        array_splice($items, $target, 0, [$moving]);

        DB::transaction(function () use ($items): void {
            foreach ($items as $position => $item) {
                $next = $position + 1;

                if ((int) $item->sort_order !== $next) {
                    $item->update(['sort_order' => $next]);
                }
            }
        });
    }
}
