@extends('layouts.admin')

@section('title', 'Edit skill')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">Back to skills</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.skills.update', $skill) }}" data-save-form>
            @csrf
            @method('PUT')
            @include('admin.skills._form', ['skill' => $skill])
        </form>
    </section>
@endsection
