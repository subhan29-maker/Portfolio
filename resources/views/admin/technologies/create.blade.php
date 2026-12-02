@extends('layouts.admin')

@section('title', 'New floating object')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.technologies.index') }}">Back to objects</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.technologies.store') }}" enctype="multipart/form-data" data-save-form>
        @csrf
        @include('admin.technologies._form', ['technology' => null])
    </form>
@endsection
