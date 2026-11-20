@extends('layouts.admin')

@section('title', 'Skills')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.skill-categories.create') }}">
        <x-icon name="plus" />
        New category
    </a>
    <a class="btn btn--primary btn--sm" href="{{ route('admin.skills.create') }}">
        <x-icon name="plus" />
        New skill
    </a>
@endsection

@section('content')
    <section class="admin-section">
        <form id="skills-bulk-form" method="POST" action="{{ route('admin.skills.bulk') }}" data-save-form>
            @csrf
            @method('PUT')

            <x-admin.save-bar cancel-href="{{ route('admin.dashboard') }}" />
        </form>
    </section>

    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Skills library</h2>
                    <p class="admin-card__meta">
                        Edit names, categories, descriptions, positions and visibility inline, then press Save Changes.
                        Hidden items stay in the dashboard but not on the public site.
                    </p>
                </div>

                <a class="btn btn--ghost btn--sm" href="{{ route('skills') }}" target="_blank" rel="noopener">
                    <x-icon name="external-link" />
                    View skills page
                </a>
            </div>
        </div>
    </section>

    @forelse ($categories as $category)
        <section class="admin-section" aria-labelledby="category-{{ $category->id }}">
            <div class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2 class="admin-card__title" id="category-{{ $category->id }}">
                            {{ $category->name }}
                            <span class="badge {{ $category->is_enabled ? 'badge--accent' : 'badge--muted' }}">
                                {{ $category->is_enabled ? 'Visible' : 'Hidden' }}
                            </span>
                        </h2>
                        <p class="admin-card__meta">
                            {{ $category->skills->count() }} {{ Str::plural('skill', $category->skills->count()) }}
                            · key: <span class="mono">{{ $category->slug }}</span>
                        </p>
                    </div>

                    <div class="admin-table__actions">
                        <a class="btn btn--ghost btn--sm" href="{{ route('admin.skill-categories.edit', $category) }}">Edit category</a>
                        <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.create') }}">
                            <x-icon name="plus" />
                            Add skill
                        </a>
                        <form
                            method="POST"
                            action="{{ route('admin.skill-categories.destroy', $category) }}"
                            data-confirm="Delete the {{ $category->name }} category and all of its skills? This cannot be undone."
                        >
                            @csrf
                            @method('DELETE')
                            <button class="btn btn--ghost btn--sm btn--danger" type="submit">
                                <x-icon name="trash" />
                                Delete
                            </button>
                        </form>
                    </div>
                </div>

                <div class="admin-card__body admin-bulk-panel">
                    <div class="admin-bulk-grid">
                        <div class="field">
                            <label class="field__label" for="category-{{ $category->id }}-name">Category name</label>
                            <input
                                type="hidden"
                                form="skills-bulk-form"
                                name="categories[{{ $category->id }}][id]"
                                value="{{ $category->id }}"
                            >
                            <input
                                class="input"
                                id="category-{{ $category->id }}-name"
                                form="skills-bulk-form"
                                name="categories[{{ $category->id }}][name]"
                                value="{{ old('categories.'.$category->id.'.name', $category->name) }}"
                            >
                            @error('categories.'.$category->id.'.name')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="category-{{ $category->id }}-position">Position</label>
                            <input
                                class="input"
                                id="category-{{ $category->id }}-position"
                                form="skills-bulk-form"
                                name="categories[{{ $category->id }}][sort_order]"
                                type="number"
                                min="0"
                                max="9999"
                                value="{{ old('categories.'.$category->id.'.sort_order', $category->sort_order) }}"
                                required
                            >
                            @error('categories.'.$category->id.'.sort_order')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="category-{{ $category->id }}-status">Visibility</label>
                            <select
                                class="select"
                                id="category-{{ $category->id }}-status"
                                form="skills-bulk-form"
                                name="categories[{{ $category->id }}][is_enabled]"
                            >
                                <option value="1" @selected((string) old('categories.'.$category->id.'.is_enabled', (int) $category->is_enabled) === '1')>Visible</option>
                                <option value="0" @selected((string) old('categories.'.$category->id.'.is_enabled', (int) $category->is_enabled) === '0')>Hidden</option>
                            </select>
                            @error('categories.'.$category->id.'.is_enabled')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field admin-bulk-grid__wide">
                            <label class="field__label" for="category-{{ $category->id }}-summary">Summary</label>
                            <textarea
                                class="textarea"
                                id="category-{{ $category->id }}-summary"
                                form="skills-bulk-form"
                                name="categories[{{ $category->id }}][summary]"
                                rows="2"
                            >{{ old('categories.'.$category->id.'.summary', $category->summary) }}</textarea>
                            @error('categories.'.$category->id.'.summary')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                @if ($category->skills->isEmpty())
                    <div class="admin-card__body">
                        <div class="empty-state">
                            <x-icon name="layers" />
                            <h3>No skills in this category</h3>
                            <p>Add the first skill, or hide the category until it is ready.</p>
                            <a class="btn btn--primary btn--sm" href="{{ route('admin.skills.create') }}">
                                <x-icon name="plus" />
                                Add a skill
                            </a>
                        </div>
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table admin-table--bulk">
                            <thead>
                                <tr>
                                    <th scope="col">Skill</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Position</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($category->skills as $skill)
                                    <tr>
                                        <td data-label="Skill">
                                            <input
                                                type="hidden"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][id]"
                                                value="{{ $skill->id }}"
                                            >
                                            <input
                                                class="input admin-table__input"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][name]"
                                                value="{{ old('skills.'.$skill->id.'.name', $skill->name) }}"
                                                aria-label="Name for {{ $skill->name }}"
                                            >
                                            @error('skills.'.$skill->id.'.name')
                                                <p class="field__error">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td data-label="Category">
                                            <select
                                                class="select admin-table__input"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][skill_category_id]"
                                                aria-label="Category for {{ $skill->name }}"
                                            >
                                                @foreach ($categories as $option)
                                                    <option
                                                        value="{{ $option->id }}"
                                                        @selected((string) old('skills.'.$skill->id.'.skill_category_id', $skill->skill_category_id) === (string) $option->id)
                                                    >{{ $option->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('skills.'.$skill->id.'.skill_category_id')
                                                <p class="field__error">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td data-label="Description">
                                            <textarea
                                                class="textarea admin-table__input admin-table__textarea"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][description]"
                                                rows="2"
                                                aria-label="Description for {{ $skill->name }}"
                                            >{{ old('skills.'.$skill->id.'.description', $skill->description) }}</textarea>
                                            @error('skills.'.$skill->id.'.description')
                                                <p class="field__error">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td data-label="Position">
                                            <input
                                                class="input admin-table__input"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][sort_order]"
                                                type="number"
                                                min="0"
                                                max="9999"
                                                value="{{ old('skills.'.$skill->id.'.sort_order', $skill->sort_order) }}"
                                                aria-label="Position for {{ $skill->name }}"
                                                required
                                            >
                                            @error('skills.'.$skill->id.'.sort_order')
                                                <p class="field__error">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td data-label="Status">
                                            <select
                                                class="select admin-table__input"
                                                form="skills-bulk-form"
                                                name="skills[{{ $skill->id }}][is_enabled]"
                                                aria-label="Visibility for {{ $skill->name }}"
                                            >
                                                <option value="1" @selected((string) old('skills.'.$skill->id.'.is_enabled', (int) $skill->is_enabled) === '1')>Visible</option>
                                                <option value="0" @selected((string) old('skills.'.$skill->id.'.is_enabled', (int) $skill->is_enabled) === '0')>Hidden</option>
                                            </select>
                                            @error('skills.'.$skill->id.'.is_enabled')
                                                <p class="field__error">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td data-label="Actions">
                                            <div class="admin-table__actions">
                                                <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.edit', $skill) }}">Edit</a>
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.skills.destroy', $skill) }}"
                                                    data-confirm="Delete {{ $skill->name }}? This cannot be undone."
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
    @empty
        <section class="admin-section">
            <div class="admin-card">
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="layers" />
                        <h3>No skill categories yet</h3>
                        <p>Create a category, then add the skills that belong in it.</p>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.skill-categories.create') }}">
                            <x-icon name="plus" />
                            Add a category
                        </a>
                    </div>
                </div>
            </div>
        </section>
    @endforelse
@endsection
