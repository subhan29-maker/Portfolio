@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = str(auth()->user()->name)->before(' ')->title();
    $publishedShare = $counts['total'] > 0 ? (int) round(($counts['published'] / $counts['total']) * 100) : 0;
@endphp

@section('actions')
    <a class="btn btn--primary btn--sm" href="{{ route('admin.projects.create') }}">
        <x-icon name="plus" />
        New project
    </a>
@endsection

@section('content')
    <section class="admin-spotlight" aria-labelledby="admin-greeting">
        <div class="admin-spotlight__copy">
            <p class="admin-spotlight__eyebrow">
                <span class="status-dot" aria-hidden="true"></span>
                Portfolio control room
            </p>

            <h2 class="admin-spotlight__title" id="admin-greeting">
                {{ $greeting }}, <em>{{ $firstName }}</em>.
            </h2>

            <p class="admin-spotlight__lead">
                @if ($unreadMessagesCount > 0)
                    {{ $unreadMessagesCount }} {{ Str::plural('message', $unreadMessagesCount) }} waiting for a reply,
                @else
                    No unread messages,
                @endif
                {{ $counts['published'] }} published {{ Str::plural('project', $counts['published']) }}
                and {{ $counts['draft'] }} {{ Str::plural('draft', $counts['draft']) }} in progress.
            </p>

            <div class="chip-list">
                <a class="btn btn--primary btn--sm" href="{{ route('admin.messages.index') }}">
                    <x-icon name="inbox" />
                    Open inbox
                </a>
                <a class="btn btn--ghost btn--sm" href="{{ route('admin.projects.index') }}">
                    <x-icon name="briefcase" />
                    Manage projects
                </a>
                <a class="btn btn--ghost btn--sm" href="{{ route('admin.home.edit') }}">
                    <x-icon name="sparkle" />
                    Home / Hero
                </a>
                <a class="btn btn--ghost btn--sm" href="{{ route('admin.about.edit') }}">
                    <x-icon name="info" />
                    About content
                </a>
                <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">
                    <x-icon name="layers" />
                    Skills
                </a>
                <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <x-icon name="external-link" />
                    View portfolio
                </a>
            </div>
        </div>

        <div class="admin-meter" style="--value: {{ $publishedShare }}%" role="img"
             aria-label="{{ $counts['published'] }} of {{ $counts['total'] }} projects published">
            <div class="admin-meter__ring">
                <span class="admin-meter__value">{{ $publishedShare }}<span>%</span></span>
                <span class="admin-meter__label">published</span>
            </div>
            <p class="admin-meter__foot">
                {{ $counts['published'] }} of {{ $counts['total'] }} {{ Str::plural('project', $counts['total']) }}
            </p>
        </div>
    </section>

    <section class="admin-section" aria-label="Portfolio totals" style="margin-top: clamp(18px, 2.4vw, 28px);">
        <div class="admin-kpis">
            <a class="admin-kpi admin-kpi--ok" href="{{ route('admin.projects.index') }}">
                <span class="admin-kpi__icon" aria-hidden="true"><x-icon name="eye" /></span>
                <span class="admin-kpi__body">
                    <span class="admin-kpi__label">Published</span>
                    <span class="admin-kpi__value">{{ $counts['published'] }}</span>
                    <span class="admin-kpi__note">Visible on the public portfolio</span>
                </span>
                <x-icon name="arrow-up-right" class="admin-kpi__go" />
            </a>

            <a class="admin-kpi admin-kpi--warn" href="{{ route('admin.projects.index') }}">
                <span class="admin-kpi__icon" aria-hidden="true"><x-icon name="layers" /></span>
                <span class="admin-kpi__body">
                    <span class="admin-kpi__label">Drafts</span>
                    <span class="admin-kpi__value">{{ $counts['draft'] }}</span>
                    <span class="admin-kpi__note">Unpublished · never shown to visitors</span>
                </span>
                <x-icon name="arrow-up-right" class="admin-kpi__go" />
            </a>

            <a class="admin-kpi admin-kpi--accent" href="{{ route('admin.projects.index') }}">
                <span class="admin-kpi__icon" aria-hidden="true"><x-icon name="briefcase" /></span>
                <span class="admin-kpi__body">
                    <span class="admin-kpi__label">Total projects</span>
                    <span class="admin-kpi__value">{{ $counts['total'] }}</span>
                    <span class="admin-kpi__note">{{ $counts['featured'] }} featured · {{ $counts['placeholders'] }} demo</span>
                </span>
                <x-icon name="arrow-up-right" class="admin-kpi__go" />
            </a>

            <a class="admin-kpi" href="{{ route('admin.messages.index') }}">
                <span class="admin-kpi__icon" aria-hidden="true"><x-icon name="inbox" /></span>
                <span class="admin-kpi__body">
                    <span class="admin-kpi__label">Unread mail</span>
                    <span class="admin-kpi__value">{{ $unreadMessagesCount }}</span>
                    <span class="admin-kpi__note">{{ $counts['unpublished'] }} unpublished {{ Str::plural('project', $counts['unpublished']) }}</span>
                </span>
                <x-icon name="arrow-up-right" class="admin-kpi__go" />
            </a>
        </div>
    </section>

    <div class="admin-split">
        <section class="admin-section" aria-label="Recent messages">
            <div class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2 class="admin-card__title">Inbox</h2>
                        <p class="admin-card__meta">The five most recent contact-form submissions.</p>
                    </div>

                    <div class="chip-list">
                        <span class="badge {{ $unreadMessagesCount > 0 ? 'badge--warning' : 'badge--muted' }}">
                            {{ $unreadMessagesCount }} unread
                        </span>
                        <a class="link-arrow" href="{{ route('admin.messages.index') }}">
                            All messages
                            <x-icon name="arrow-right" />
                        </a>
                    </div>
                </div>

                @if ($recentMessages->isEmpty())
                    <div class="admin-card__body">
                        <div class="empty-state">
                            <x-icon name="inbox" />
                            <h3 class="empty-state__title">No messages yet</h3>
                            <p>Messages sent through the contact form will land here.</p>
                        </div>
                    </div>
                @else
                    <ul class="admin-mail">
                        @foreach ($recentMessages as $message)
                            <li class="admin-mail__item {{ is_null($message->read_at) ? 'is-unread' : '' }}">
                                <a class="admin-mail__link" href="{{ route('admin.messages.show', $message) }}">
                                    <span class="admin-mail__avatar" aria-hidden="true">
                                        {{ str($message->name)->substr(0, 1)->upper() }}
                                    </span>

                                    <span class="admin-mail__main">
                                        <span class="admin-mail__top">
                                            <span class="admin-mail__from">{{ $message->name }}</span>
                                            <span class="admin-mail__time">{{ $message->created_at->diffForHumans() }}</span>
                                        </span>
                                        <span class="admin-mail__subject">{{ $message->subject }}</span>
                                        @if (filled($message->budget))
                                            <span class="admin-mail__budget">Budget · {{ $message->budgetLabel() }}</span>
                                        @endif
                                        <span class="admin-mail__excerpt">{{ Str::limit($message->message, 90) }}</span>
                                    </span>

                                    @if (is_null($message->read_at))
                                        <span class="badge badge--warning">New</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="admin-section" aria-label="Recent activity">
            <div class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2 class="admin-card__title">Recently updated</h2>
                        <p class="admin-card__meta">The latest changes to your project records.</p>
                    </div>
                    <a class="link-arrow" href="{{ route('admin.projects.index') }}">
                        All projects
                        <x-icon name="arrow-right" />
                    </a>
                </div>

                @if ($recentlyUpdated->isEmpty())
                    <div class="admin-card__body">
                        <div class="empty-state">
                            <x-icon name="layers" />
                            <h3 class="empty-state__title">No projects yet</h3>
                            <p>Add your first project to see it here and on the public portfolio.</p>
                            <a class="btn btn--primary btn--sm" href="{{ route('admin.projects.create') }}">
                                <x-icon name="plus" />
                                Add a project
                            </a>
                        </div>
                    </div>
                @else
                    <ul class="admin-list">
                        @foreach ($recentlyUpdated as $project)
                            <li class="admin-list__item">
                                <div class="admin-list__main">
                                    <p class="admin-list__title">
                                        <a href="{{ route('admin.projects.edit', $project) }}">{{ $project->title }}</a>

                                        @if ($project->isDemo())
                                            <span class="badge badge--demo">Demo placeholder</span>
                                        @endif
                                    </p>
                                    <p class="admin-list__meta">
                                        Updated {{ $project->updated_at->diffForHumans() }}
                                        · <span class="badge {{ $project->status->badgeModifier() }}">{{ $project->status->label() }}</span>
                                    </p>
                                </div>

                                <div class="admin-table__actions">
                                    <a class="btn btn--ghost btn--sm" href="{{ route('admin.projects.edit', $project) }}">Edit</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>

    <section class="admin-section" aria-label="Quick actions">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Quick actions</h2>
                    <p class="admin-card__meta">The jobs you reach for most often.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <div class="chip-list">
                    <a class="btn btn--primary btn--sm" href="{{ route('admin.projects.create') }}">
                        <x-icon name="plus" />
                        Add a project
                    </a>

                    <a class="btn btn--ghost btn--sm" href="{{ route('admin.profile.edit') }}">
                        <x-icon name="user" />
                        Edit profile settings
                    </a>

                    <a class="btn btn--ghost btn--sm" href="{{ route('admin.messages.index') }}">
                        <x-icon name="inbox" />
                        Read messages
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
