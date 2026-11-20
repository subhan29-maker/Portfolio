@extends('layouts.app')

@section('title', 'Request too large')
@section('meta_description', 'The request exceeded the server upload limit and was not saved.')

@section('content')
    <section class="error-page" data-code="413">
        <div class="error-page__ribbons" data-ribbons data-ribbons-shape="comet" data-ribbons-opacity="0.55" aria-hidden="true"></div>

        <div class="container error-page__inner">
            <p class="error-page__code">Error — 413</p>

            <h1 class="error-page__title" data-split>
                Request <em>too large</em>
            </h1>

            <p class="error-page__lead" data-text-reveal>{{ $message }}</p>

            <div class="error-page__actions" data-reveal="up" data-reveal-delay="120">
                @if ($isProfileUpload)
                    <a class="btn btn--accent" href="{{ route('admin.profile.edit') }}">
                        <span class="btn__label">Return to profile settings</span>
                        <x-icon name="arrow-right" />
                    </a>
                @else
                    <a class="btn btn--accent" href="{{ route('home') }}">
                        <span class="btn__label">Back to home</span>
                        <x-icon name="arrow-right" />
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection
