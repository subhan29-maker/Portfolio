@extends('layouts.admin')

@section('title', 'Navigation')

@section('actions')
    <a class="btn btn--primary btn--sm" href="{{ route('admin.navigation.create') }}">
        <x-icon name="plus" />
        New item
    </a>
@endsection

@section('content')
    <section class="admin-section">
        <form id="navigation-bulk-form" method="POST" action="{{ route('admin.navigation.bulk') }}" data-save-form>
            @csrf
            @method('PUT')

            <x-admin.save-bar cancel-href="{{ route('admin.dashboard') }}" />
        </form>
    </section>

    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Header navigation</h2>
                    <p class="admin-card__meta">
                        Edit labels, positions and menu visibility inline, then press Save Changes.
                        Every item still points at a real page or an existing home-page section.
                    </p>
                </div>

                <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <x-icon name="external-link" />
                    View homepage
                </a>
            </div>

            @if ($items->isEmpty())
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="route" />
                        <h3>No navigation items</h3>
                        <p>The header will still show the brand. Add an item to link visitors to a section.</p>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.navigation.create') }}">
                            <x-icon name="plus" />
                            Add an item
                        </a>
                    </div>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table admin-table--bulk">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Target</th>
                                <th scope="col">Visibility</th>
                                <th scope="col">Position</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td data-label="Item">
                                        <input
                                            type="hidden"
                                            form="navigation-bulk-form"
                                            name="items[{{ $item->id }}][id]"
                                            value="{{ $item->id }}"
                                        >
                                        <input
                                            class="input admin-table__input"
                                            form="navigation-bulk-form"
                                            name="items[{{ $item->id }}][label]"
                                            value="{{ old('items.'.$item->id.'.label', $item->label) }}"
                                            aria-label="Label for {{ $item->label }}"
                                        >
                                        @error('items.'.$item->id.'.label')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                        <p class="admin-table__meta">{{ $item->url() }}</p>
                                    </td>
                                    <td data-label="Target" class="admin-table__meta">
                                        @if (filled($item->section))
                                            Home · {{ $sections[$item->section] ?? $item->section }}
                                        @else
                                            {{ $routes[$item->route_name] ?? $item->route_name }}
                                        @endif
                                    </td>
                                    <td data-label="Visibility">
                                        <select
                                            class="select admin-table__input"
                                            form="navigation-bulk-form"
                                            name="items[{{ $item->id }}][is_enabled]"
                                            aria-label="Visibility for {{ $item->label }}"
                                        >
                                            <option value="1" @selected((string) old('items.'.$item->id.'.is_enabled', (int) $item->is_enabled) === '1')>Visible</option>
                                            <option value="0" @selected((string) old('items.'.$item->id.'.is_enabled', (int) $item->is_enabled) === '0')>Hidden</option>
                                        </select>
                                        @error('items.'.$item->id.'.is_enabled')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror

                                        <div class="admin-bulk-checks">
                                            <input
                                                type="hidden"
                                                form="navigation-bulk-form"
                                                name="items[{{ $item->id }}][show_desktop]"
                                                value="0"
                                            >
                                            <label class="admin-checkbox admin-checkbox--inline">
                                                <input
                                                    type="checkbox"
                                                    form="navigation-bulk-form"
                                                    name="items[{{ $item->id }}][show_desktop]"
                                                    value="1"
                                                    @checked((string) old('items.'.$item->id.'.show_desktop', (int) $item->show_desktop) === '1')
                                                >
                                                <span class="admin-checkbox__label">Desktop</span>
                                            </label>

                                            <input
                                                type="hidden"
                                                form="navigation-bulk-form"
                                                name="items[{{ $item->id }}][show_mobile]"
                                                value="0"
                                            >
                                            <label class="admin-checkbox admin-checkbox--inline">
                                                <input
                                                    type="checkbox"
                                                    form="navigation-bulk-form"
                                                    name="items[{{ $item->id }}][show_mobile]"
                                                    value="1"
                                                    @checked((string) old('items.'.$item->id.'.show_mobile', (int) $item->show_mobile) === '1')
                                                >
                                                <span class="admin-checkbox__label">Mobile</span>
                                            </label>
                                        </div>
                                        @error('items.'.$item->id.'.show_desktop')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                        @error('items.'.$item->id.'.show_mobile')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Position">
                                        <input
                                            class="input admin-table__input"
                                            form="navigation-bulk-form"
                                            name="items[{{ $item->id }}][sort_order]"
                                            type="number"
                                            min="0"
                                            max="9999"
                                            value="{{ old('items.'.$item->id.'.sort_order', $item->sort_order) }}"
                                            aria-label="Position for {{ $item->label }}"
                                            required
                                        >
                                        @error('items.'.$item->id.'.sort_order')
                                            <p class="field__error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Actions">
                                        <div class="admin-table__actions">
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.navigation.edit', $item) }}">Edit</a>
                                            <form
                                                method="POST"
                                                action="{{ route('admin.navigation.destroy', $item) }}"
                                                data-confirm="Delete the {{ $item->label }} navigation item? This cannot be undone."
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
