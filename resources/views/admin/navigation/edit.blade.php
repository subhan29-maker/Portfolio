@extends('layouts.admin')

@section('title', 'Edit navigation item')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.navigation.index') }}">Back to navigation</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.navigation.update', $item) }}" data-save-form>
            @csrf
            @method('PUT')
            @include('admin.navigation._form', ['item' => $item])
        </form>
    </section>
@endsection
