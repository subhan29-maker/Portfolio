@extends('layouts.admin')

@section('title', 'New skill category')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">Back to skills</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.skill-categories.store') }}" data-save-form>
            @csrf
            @include('admin.skills.categories._form', ['category' => null])
        </form>
    </section>
@endsection
