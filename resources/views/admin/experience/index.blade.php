@extends('layouts.admin')

@section('title', 'Experience')

@section('actions')
    <a class="btn btn--primary btn--sm" href="{{ route('admin.experience.create') }}">
        <x-icon name="plus" />
        New entry
    </a>
@endsection

@section('content')
    <section class="admin-section">
        <form id="experience-bulk-form" method="POST" action="{{ route('admin.experience.bulk') }}" data-save-form>
            @csrf
            @method('PUT')

            <x-admin.save-bar cancel-href="{{ route('admin.dashboard') }}" />
        </form>
    </section>

    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Timeline entries</h2>
                    <p class="admin-card__meta">
                        Edit titles, labels, companies, dates, positions and visibility inline, then press Save Changes.
                        Hidden entries remain editable but are not published.
                    </p>
                </div>

                <a class="btn btn--ghost btn--sm" href="{{ route('about') }}" target="_blank" rel="noopener">
                    <x-icon name="external-link" />
                    View About page
                </a>
            </div>

            @if ($entries->isEmpty())
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="briefcase" />
                        <h3>No timeline entries yet</h3>
                        <p>Add the first stage of your journey. Both public timelines use the same list.</p>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.experience.create') }}">
                            <x-icon name="plus" />
                            Add an entry
                        </a>
                    </div>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table admin-table--bulk">
                        <thead>
                            <tr>
                                <th scope="col">Entry</th>
                                <th scope="col">Period</th>
                                <th scope="col">Position</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($entries as $experience)
                                <tr>
                                    <td data-label="Entry">
                                        <input
                                            type="hidden"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][id]"
                                            value="{{ $experience->id }}"
                                        >
                                        <input
                                            class="input admin-table__input"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][title]"
                                            value="{{ old('entries.'.$experience->id.'.title', $experience->title) }}"
                                            aria-label="Title for {{ $experience->title }}"
                                        >
                                        @error('entries.'.$experience->id.'.title')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <input
                                            class="input admin-table__input admin-table__input--tight"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][step]"
                                            value="{{ old('entries.'.$experience->id.'.step', $experience->step) }}"
                                            placeholder="Step label"
                                            aria-label="Step label for {{ $experience->title }}"
                                        >
                                        @error('entries.'.$experience->id.'.step')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <input
                                            class="input admin-table__input admin-table__input--tight"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][company]"
                                            value="{{ old('entries.'.$experience->id.'.company', $experience->company) }}"
                                            placeholder="Company or context"
                                            aria-label="Company for {{ $experience->title }}"
                                        >
                                        @error('entries.'.$experience->id.'.company')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Period">
                                        <div class="admin-bulk-date">
                                            <input
                                                class="input admin-table__input"
                                                form="experience-bulk-form"
                                                name="entries[{{ $experience->id }}][start_date]"
                                                type="date"
                                                value="{{ old('entries.'.$experience->id.'.start_date', $experience->start_date?->format('Y-m-d')) }}"
                                                aria-label="Start date for {{ $experience->title }}"
                                            >
                                            <input
                                                class="input admin-table__input"
                                                form="experience-bulk-form"
                                                name="entries[{{ $experience->id }}][end_date]"
                                                type="date"
                                                value="{{ old('entries.'.$experience->id.'.end_date', $experience->end_date?->format('Y-m-d')) }}"
                                                aria-label="End date for {{ $experience->title }}"
                                            >
                                        </div>
                                        @error('entries.'.$experience->id.'.start_date')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                        @error('entries.'.$experience->id.'.end_date')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <select
                                            class="select admin-table__input"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][is_current]"
                                            aria-label="Current role for {{ $experience->title }}"
                                        >
                                            <option value="1" @selected((string) old('entries.'.$experience->id.'.is_current', (int) $experience->is_current) === '1')>Current role</option>
                                            <option value="0" @selected((string) old('entries.'.$experience->id.'.is_current', (int) $experience->is_current) === '0')>Past role</option>
                                        </select>
                                        @error('entries.'.$experience->id.'.is_current')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Position">
                                        <input
                                            class="input admin-table__input"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][sort_order]"
                                            type="number"
                                            min="0"
                                            max="9999"
                                            value="{{ old('entries.'.$experience->id.'.sort_order', $experience->sort_order) }}"
                                            aria-label="Position for {{ $experience->title }}"
                                            required
                                        >
                                        @error('entries.'.$experience->id.'.sort_order')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Status">
                                        <select
                                            class="select admin-table__input"
                                            form="experience-bulk-form"
                                            name="entries[{{ $experience->id }}][is_enabled]"
                                            aria-label="Visibility for {{ $experience->title }}"
                                        >
                                            <option value="1" @selected((string) old('entries.'.$experience->id.'.is_enabled', (int) $experience->is_enabled) === '1')>Visible</option>
                                            <option value="0" @selected((string) old('entries.'.$experience->id.'.is_enabled', (int) $experience->is_enabled) === '0')>Hidden</option>
                                        </select>
                                        @error('entries.'.$experience->id.'.is_enabled')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Actions">
                                        <div class="admin-table__actions">
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.experience.edit', $experience) }}">Edit</a>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.experience.destroy', $experience) }}"
                                                data-confirm="Delete {{ $experience->title }}? This cannot be undone."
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
            @endif
        </div>
    </section>
@endsection
