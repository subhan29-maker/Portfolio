@extends('layouts.admin')

@section('title', 'Media library')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.technologies.index') }}">
        <x-icon name="sparkle" />
        Floating objects
    </a>
@endsection

@section('content')
    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Upload images</h2>
                    <p class="admin-card__meta">
                        {{ $total }} {{ Str::plural('file', $total) }} in the library
                        ({{ number_format($totalBytes / 1024 / 1024, 1) }} MB).
                        Uploads are available to the profile, projects and floating objects immediately.
                    </p>
                </div>
            </div>

            <div class="admin-card__body">
                <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="admin-form-grid admin-form-grid--wide">
                        <div class="field--full">
                            <x-form.file
                                name="files[]"
                                label="Images"
                                accept="image/jpeg,image/png,image/webp"
                                hint="Choose up to 20 JPG, PNG or WebP images. Hold Ctrl (or Cmd) to select several."
                                multiple
                            />
                        </div>

                        <x-form.input
                            name="name"
                            label="Name (optional)"
                            hint="Used for every file in this upload. Leave blank to use the filenames."
                        />
                    </div>

                    <div class="admin-form-actions">
                        <button class="btn btn--primary" type="submit">
                            <x-icon name="upload" />
                            Upload to library
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Library</h2>
                    <p class="admin-card__meta">Search by name, path or description. In-use files cannot be deleted.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <form method="GET" action="{{ route('admin.media.index') }}" class="admin-toolbar" role="search">
                    <x-form.input
                        name="q"
                        label="Search"
                        type="search"
                        :value="request('q')"
                        placeholder="Name, path or alt text"
                    />

                    <button class="btn btn--ghost btn--sm" type="submit">
                        <x-icon name="search" />
                        Search
                    </button>

                    @if (filled(request('q')))
                        <a class="btn btn--ghost btn--sm" href="{{ route('admin.media.index') }}">Clear</a>
                    @endif
                </form>
            </div>

            @if ($media->isEmpty())
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="image" />
                        <h3>No media yet</h3>
                        <p>Upload the first image above. Project covers, profile pictures and floating logos all live here.</p>
                    </div>
                </div>
            @else
                <div class="admin-card__body">
                    <div class="media-grid">
                        @foreach ($media as $item)
                            <article class="media-card">
                                <div class="media-card__visual">
                                    <img
                                        src="{{ $item->url(false) }}"
                                        alt="{{ $item->alt ?: $item->name }}"
                                        loading="lazy"
                                        width="320"
                                        height="200"
                                    >
                                </div>

                                <div class="media-card__body">
                                    <h3 class="media-card__title">{{ $item->name }}</h3>
                                    <p class="media-card__path mono">{{ $item->path }}</p>
                                    <p class="media-card__meta">
                                        {{ $item->dimensions() ? $item->dimensions().' · ' : '' }}{{ $item->humanSize() }}
                                        @if (($item->usage_count ?? 0) > 0)
                                            · <span class="badge badge--accent">{{ $item->usage_count }} in use</span>
                                        @else
                                            · <span class="badge badge--muted">Unused</span>
                                        @endif
                                    </p>

                                    <div class="media-card__actions">
                                        <button
                                            class="btn btn--ghost btn--sm"
                                            type="button"
                                            data-copy-value="{{ $item->url() }}"
                                        >
                                            <x-icon name="external-link" class="icon--sm" />
                                            Copy URL
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.media.destroy', $item) }}"
                                            data-confirm="Delete “{{ $item->name }}” from the library? This cannot be undone."
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                class="btn btn--ghost btn--sm btn--danger"
                                                type="submit"
                                                @disabled(($item->usage_count ?? 0) > 0)
                                            >
                                                <x-icon name="trash" class="icon--sm" />
                                                Delete
                                            </button>
                                        </form>
                                    </div>

                                    <details class="media-card__details">
                                        <summary>Edit details</summary>

                                        <form method="POST" action="{{ route('admin.media.update', $item) }}">
                                            @csrf
                                            @method('PUT')

                                            <x-form.input name="name" label="Name" :value="$item->name" required />
                                            <x-form.input
                                                name="alt"
                                                label="Alt text"
                                                :value="$item->alt"
                                                hint="Describes the image for screen readers."
                                            />

                                            <button class="btn btn--ghost btn--sm" type="submit">
                                                <x-icon name="check" class="icon--sm" />
                                                Save details
                                            </button>
                                        </form>
                                    </details>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                @if ($media->hasPages())
                    <div class="admin-card__body">
                        {{ $media->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
