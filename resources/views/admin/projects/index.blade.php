@extends('layouts.admin')

@section('title', 'Projects')

@section('actions')
    <a class="btn btn--primary btn--sm" href="{{ route('admin.projects.create') }}">
        <x-icon name="plus" />
        New project
    </a>
@endsection

@section('content')
    @php
        $hasFilters = filled(request('q')) || filled(request('status')) || filled(request('category'));
        $statuses = \App\Enums\ProjectStatus::options();
        $liveStatuses = \App\Enums\ProjectLiveStatus::options();
    @endphp

    <section class="admin-section">
        <form method="POST" action="{{ route('admin.projects.section.update') }}" data-save-form>
            @csrf
            @method('PUT')

            <div class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2 class="admin-card__title">Portfolio section</h2>
                        <p class="admin-card__meta">
                            The heading above the selected projects on the homepage. Clear it to hide the heading.
                        </p>
                    </div>
                </div>

                <div class="admin-card__body">
                    <x-form.input
                        name="title"
                        label="Portfolio Section Title"
                        :value="$work['title'] ?? ''"
                        placeholder="Application"
                        hint="Shown above the selected projects when at least one project is published."
                    />
                </div>
            </div>

            <x-admin.save-bar
                cancel-href="{{ route('admin.projects.index') }}"
                label="Save section title"
            />
        </form>
    </section>

    <section class="admin-section">
        <form id="projects-bulk-form" method="POST" action="{{ route('admin.projects.bulk') }}" data-save-form>
            @csrf
            @method('PUT')

            <x-admin.save-bar cancel-href="{{ route('admin.dashboard') }}" />
        </form>
    </section>

    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Project library</h2>
                    <p class="admin-card__meta">
                        {{ $projects->total() }} {{ Str::plural('project', $projects->total()) }} in the collection.
                        Edit the visible page inline and press Save Changes; open a project for its full story, media and links.
                    </p>
                </div>

                <span class="badge {{ $hasFilters ? 'badge--accent' : 'badge--muted' }}">
                    {{ $hasFilters ? 'Filtered' : 'All records' }}
                </span>
            </div>

            <form method="GET" action="{{ route('admin.projects.index') }}" class="admin-toolbar" role="search">
                <x-form.input
                    name="q"
                    label="Search"
                    type="search"
                    :value="request('q')"
                    placeholder="Title, summary or category"
                />

                <x-form.select
                    name="status"
                    label="Status"
                    wrapper-class="field--narrow"
                    :options="['' => 'Any status'] + \App\Enums\ProjectStatus::options()"
                    :value="request('status')"
                />

                <x-form.select
                    name="category"
                    label="Category"
                    wrapper-class="field--narrow"
                    :options="['' => 'Any category'] + $categories->mapWithKeys(fn ($category) => [$category => $category])->all()"
                    :value="request('category')"
                />

                <div class="admin-toolbar__actions">
                    <button class="btn btn--primary btn--sm" type="submit">
                        <x-icon name="search" />
                        Filter
                    </button>

                    @if ($hasFilters)
                        <a class="btn btn--ghost btn--sm" href="{{ route('admin.projects.index') }}">Clear</a>
                    @endif
                </div>
            </form>

            @if ($projects->isEmpty())
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="layers" />
                        @if ($hasFilters)
                            <h3>Nothing matches those filters</h3>
                            <p>Try a different search term, or clear the filters to see every project.</p>
                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.projects.index') }}">Clear filters</a>
                        @else
                            <h3>No projects yet</h3>
                            <p>Add your first project, then publish it when you are ready for it to appear on the public portfolio.</p>
                            <a class="btn btn--primary btn--sm" href="{{ route('admin.projects.create') }}">
                                <x-icon name="plus" />
                                Add a project
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table admin-table--bulk">
                        <thead>
                            <tr>
                                <th scope="col"><span class="sr-only">Preview</span></th>
                                <th scope="col">Project</th>
                                <th scope="col">Status / Live</th>
                                <th scope="col">Position</th>
                                <th scope="col">Updated</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($projects as $project)
                                <tr>
                                    <td data-label="Preview">
                                        @if ($project->coverUrl(false))
                                            <img class="admin-table__thumb" src="{{ $project->coverUrl(false) }}" alt="" loading="lazy">
                                        @endif
                                    </td>

                                    <td data-label="Project">
                                        <input
                                            type="hidden"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][id]"
                                            value="{{ $project->id }}"
                                        >
                                        <input
                                            class="input admin-table__input"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][title]"
                                            value="{{ old('projects.'.$project->id.'.title', $project->title) }}"
                                            aria-label="Title for {{ $project->title }}"
                                        >
                                        @error('projects.'.$project->id.'.title')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <input
                                            class="input admin-table__input admin-table__input--tight"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][summary]"
                                            value="{{ old('projects.'.$project->id.'.summary', $project->summary) }}"
                                            placeholder="Short summary"
                                            aria-label="Summary for {{ $project->title }}"
                                        >
                                        @error('projects.'.$project->id.'.summary')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <p class="admin-table__meta">
                                            /{{ $project->slug }}
                                            @if ($project->isDemo())
                                                <span class="badge badge--demo">Demo</span>
                                            @endif
                                        </p>
                                    </td>

                                    <td data-label="Status">
                                        <select
                                            class="select admin-table__input"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][status]"
                                            aria-label="Status for {{ $project->title }}"
                                        >
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected(old('projects.'.$project->id.'.status', $project->status->value) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('projects.'.$project->id.'.status')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <select
                                            class="select admin-table__input"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][live_status]"
                                            aria-label="Live status for {{ $project->title }}"
                                        >
                                            @foreach ($liveStatuses as $value => $label)
                                                <option value="{{ $value }}" @selected(old('projects.'.$project->id.'.live_status', $project->liveStatus()->value) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('projects.'.$project->id.'.live_status')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <p class="admin-table__meta">Shows {{ $project->liveStatusLabel() }}</p>

                                        <select
                                            class="select admin-table__input"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][is_featured]"
                                            aria-label="Featured for {{ $project->title }}"
                                        >
                                            <option value="1" @selected((string) old('projects.'.$project->id.'.is_featured', (int) $project->is_featured) === '1')>Featured</option>
                                            <option value="0" @selected((string) old('projects.'.$project->id.'.is_featured', (int) $project->is_featured) === '0')>Not featured</option>
                                        </select>
                                        @error('projects.'.$project->id.'.is_featured')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td data-label="Position">
                                        <input
                                            class="input admin-table__input"
                                            form="projects-bulk-form"
                                            name="projects[{{ $project->id }}][sort_order]"
                                            type="number"
                                            min="0"
                                            max="99999"
                                            value="{{ old('projects.'.$project->id.'.sort_order', $project->sort_order) }}"
                                            aria-label="Position for {{ $project->title }}"
                                            required
                                        >
                                        @error('projects.'.$project->id.'.sort_order')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>

                                    <td class="admin-table__meta" data-label="Updated">{{ $project->updated_at->diffForHumans() }}</td>

                                    <td data-label="Actions">
                                        <div class="admin-table__actions">
                                            @if ($project->isPublished())
                                                <a class="btn btn--ghost btn--sm" href="{{ route('projects.show', $project->slug) }}" target="_blank" rel="noopener">
                                                    <x-icon name="eye" />
                                                    View
                                                </a>
                                            @endif

                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.projects.edit', $project) }}">Edit</a>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.projects.destroy', $project) }}"
                                                data-confirm="Delete {{ $project->title }} permanently? This also removes its uploaded images. This cannot be undone."
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--ghost btn--sm btn--danger" type="submit">
                                                    <x-icon name="trash" />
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

                {{ $projects->links() }}
            @endif
        </div>
    </section>
@endsection
