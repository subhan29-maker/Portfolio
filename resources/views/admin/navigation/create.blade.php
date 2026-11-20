@extends('layouts.admin')

@section('title', 'New navigation item')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.navigation.index') }}">Back to navigation</a>
@endsection

@section('content')
    <section class="admin-section">
        <form method="POST" action="{{ route('admin.navigation.store') }}" data-save-form>
            @csrf
            @include('admin.navigation._form', ['item' => null])
        </form>
    </section>
@endsection
