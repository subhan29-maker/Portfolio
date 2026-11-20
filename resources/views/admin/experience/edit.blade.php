@extends('layouts.admin')

@section('title', 'Edit experience entry')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.experience.index') }}">Back to experience</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.experience.update', $experience) }}" data-save-form>
            @csrf
            @method('PUT')
            @include('admin.experience._form', ['experience' => $experience])
        </form>
    </section>
@endsection
