@extends('layouts.admin')

@section('title', 'Edit skill category')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">Back to skills</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.skill-categories.update', $category) }}" data-save-form>
            @csrf
            @method('PUT')
            @include('admin.skills.categories._form', ['category' => $category])
        </form>
    </section>
@endsection
