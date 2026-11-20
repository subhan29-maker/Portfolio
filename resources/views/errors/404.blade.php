@extends('layouts.app')

@section('title', 'Page not found')
@section('meta_description', 'The page you were looking for could not be found on this site.')

@section('content')
    <section class="error-page" data-code="404">
        <div class="error-page__ribbons" data-ribbons data-ribbons-shape="comet" data-ribbons-opacity="0.55" aria-hidden="true"></div>

        <div class="container error-page__inner">
            <p class="error-page__code">Error — 404</p>

            <h1 class="error-page__title" data-split>
                That page <em>doesn't exist</em>
            </h1>

            <p class="error-page__lead" data-text-reveal>
                The link may be out of date, or the address may have a typo in it.
                Everything else is still where you left it.
            </p>

            <div class="error-page__actions" data-reveal="up" data-reveal-delay="120">
                <a class="btn btn--accent" href="{{ route('home') }}">
                    <span class="btn__label">Back to home</span>
                    <x-icon name="arrow-right" />
                </a>
                <a class="btn btn--ghost" href="{{ route('projects.index') }}">
                    <span class="btn__label">Browse projects</span>
                </a>
            </div>

            <nav class="error-page__links" aria-label="Useful pages" data-reveal="up" data-reveal-delay="200">
                <a class="link-arrow" href="{{ route('about') }}">About <x-icon name="arrow-up-right" class="icon--sm" /></a>
                <a class="link-arrow" href="{{ route('skills') }}">Skills <x-icon name="arrow-up-right" class="icon--sm" /></a>
                <a class="link-arrow" href="{{ route('contact') }}">Contact <x-icon name="arrow-up-right" class="icon--sm" /></a>
            </nav>
        </div>
    </section>
@endsection
