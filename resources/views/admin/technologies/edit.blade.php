@extends('layouts.admin')

@section('title', 'Edit floating object')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.technologies.index') }}">Back to objects</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.technologies.update', $technology) }}" enctype="multipart/form-data" data-save-form>
        @csrf
        @method('PUT')
        @include('admin.technologies._form', ['technology' => $technology])
    </form>
@endsection
