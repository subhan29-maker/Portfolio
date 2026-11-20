@extends('layouts.admin')

@section('title', 'New skill')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">Back to skills</a>
@endsection

@section('content')
    <section class="admin-section">
        @if ($categories->isEmpty())
            <div class="admin-card">
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="layers" />
                        <h3>Create a category first</h3>
                        <p>Every skill belongs to a category panel.</p>
                        <a class="btn btn--primary btn--sm" href="{{ route('admin.skill-categories.create') }}">
                            <x-icon name="plus" />
                            New category
                        </a>
                    </div>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('admin.skills.store') }}" data-save-form>
                @csrf
                @include('admin.skills._form', ['skill' => null])
            </form>
        @endif
    </section>
@endsection
