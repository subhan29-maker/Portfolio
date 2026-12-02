@extends('layouts.admin')

@section('title', 'Floating objects')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">
        <x-icon name="external-link" />
        View homepage
    </a>
    <a class="btn btn--primary btn--sm" href="{{ route('admin.technologies.create') }}">
        <x-icon name="plus" />
        New object
    </a>
@endsection

@section('content')
    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Floating skills &amp; technology objects</h2>
                    <p class="admin-card__meta">
                        {{ $objects->count() }} {{ Str::plural('object', $objects->count()) }}.
                        Each object can feed the technology marquees and, when floating is enabled, appear around the hero
                        with its own size, position and animation. Saving here updates the public site immediately.
                    </p>
                </div>
            </div>
        </div>
    </section>

    @if ($objects->isEmpty())
        <section class="admin-section">
            <div class="admin-card">
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="sparkle" />
                        <h3>No objects yet</h3>
                        <p>Add a technology or skill to populate the hero and the marquees.</p>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.technologies.create') }}">
                            <x-icon name="plus" />
                            Add the first object
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="admin-section">
            <div class="admin-card">
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Object</th>
                                <th scope="col">Kind</th>
                                <th scope="col">Placement</th>
                                <th scope="col">Position</th>
                                <th scope="col">Animation</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($objects as $technology)
                                <tr>
                                    <td data-label="Object">
                                        <div class="admin-media-inline">
                                            @if ($technology->image_path)
                                                <img
                                                    class="admin-media-inline__thumb"
                                                    src="{{ \App\Support\MediaUrl::url($technology->image_path, false, 'images/placeholder.svg') }}"
                                                    alt=""
                                                    width="40"
                                                    height="40"
                                                    loading="lazy"
                                                >
                                            @else
                                                <span class="admin-media-inline__icon" aria-hidden="true">
                                                    <x-icon :name="$technology->iconName()" />
                                                </span>
                                            @endif
                                            <div>
                                                <strong>{{ $technology->name }}</strong>
                                                @if (filled($technology->description))
                                                    <p class="admin-card__meta">{{ $technology->description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Kind">
                                        {{ \App\Models\Technology::KINDS[$technology->kind] ?? $technology->kind }}
                                    </td>
                                    <td data-label="Placement">
                                        @if ($technology->show_in_marquee)
                                            <span class="badge badge--muted">Marquee</span>
                                        @endif
                                        @if ($technology->is_floating)
                                            <span class="badge badge--accent">Floating</span>
                                        @endif
                                        @if (! $technology->show_in_marquee && ! $technology->is_floating)
                                            <span class="badge badge--muted">Hidden placement</span>
                                        @endif
                                    </td>
                                    <td data-label="Position">
                                        <span class="mono">{{ $technology->position_x }}% / {{ $technology->position_y }}%</span>
                                    </td>
                                    <td data-label="Animation">
                                        {{ \App\Models\Technology::ANIMATIONS[$technology->animation] ?? $technology->animation }}
                                        <span class="mono muted">{{ $technology->animation_delay }} ms</span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge {{ $technology->is_enabled ? 'badge--accent' : 'badge--muted' }}">
                                            {{ $technology->is_enabled ? 'Visible' : 'Hidden' }}
                                        </span>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="admin-table__actions">
                                            <form method="POST" action="{{ route('admin.technologies.move', [$technology, 'up']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn--ghost btn--sm" type="submit" aria-label="Move {{ $technology->name }} up">
                                                    <x-icon name="arrow-up" class="icon--sm" />
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.technologies.move', [$technology, 'down']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn--ghost btn--sm" type="submit" aria-label="Move {{ $technology->name }} down">
                                                    <x-icon name="arrow-down" class="icon--sm" />
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.technologies.toggle', $technology) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn--ghost btn--sm" type="submit">
                                                    <x-icon :name="$technology->is_enabled ? 'eye-off' : 'eye'" class="icon--sm" />
                                                    {{ $technology->is_enabled ? 'Hide' : 'Show' }}
                                                </button>
                                            </form>
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.technologies.edit', $technology) }}">Edit</a>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.technologies.destroy', $technology) }}"
                                                data-confirm="Delete “{{ $technology->name }}”? This cannot be undone."
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--ghost btn--sm btn--danger" type="submit">
                                                    <x-icon name="trash" class="icon--sm" />
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endsection
