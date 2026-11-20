@extends('layouts.admin')

@section('title', 'New experience entry')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.experience.index') }}">Back to experience</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.experience.store') }}" data-save-form>
            @csrf
            @include('admin.experience._form', ['experience' => null])
        </form>
    </section>
@endsection
