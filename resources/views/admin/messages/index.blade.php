@extends('layouts.admin')

@section('title', 'Contact Messages')

@section('content')
    <section class="admin-section">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h1 class="admin-card__title">Contact messages</h1>
                    <p class="admin-card__meta">Every enquiry sent through the public contact form.</p>
                </div>

                <span class="badge {{ ($unreadCount ?? 0) > 0 ? 'badge--warning' : 'badge--muted' }}">
                    {{ $unreadCount ?? 0 }} unread
                </span>
            </div>

            @if ($messages->isEmpty())
                <div class="admin-card__body">
                    <div class="empty-state">
                        <x-icon name="inbox" />
                        <h3>No messages yet</h3>
                        <p>Messages from the contact form will appear here.</p>
                    </div>
                </div>
            @else
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Status</th>
                                <th scope="col">From</th>
                                <th scope="col">Subject</th>
                                <th scope="col">Received</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($messages as $msg)
                                <tr class="{{ is_null($msg->read_at) ? 'is-unread' : '' }}">
                                    <td data-label="Status">
                                        @if (is_null($msg->read_at))
                                            <span class="badge badge--warning">New</span>
                                        @else
                                            <span class="badge badge--muted">Read</span>
                                        @endif
                                    </td>
                                    <td data-label="From">
                                        <div class="admin-table__main">
                                            <div class="admin-table__title">{{ $msg->name }}</div>
                                            <div class="admin-table__meta">{{ $msg->email }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Subject">
                                        <a href="{{ route('admin.messages.show', $msg) }}">{{ Str::limit($msg->subject, 60) }}</a>
                                        @if (filled($msg->budget))
                                            <div class="admin-table__meta">Budget · {{ $msg->budgetLabel() }}</div>
                                        @endif
                                    </td>
                                    <td class="admin-table__meta" data-label="Received">{{ $msg->created_at->diffForHumans() }}</td>
                                    <td data-label="Actions">
                                        <div class="admin-table__actions">
                                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.messages.show', $msg) }}">
                                                <x-icon name="mail" />
                                                View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="admin-card__body" style="padding-block: 8px;">
                    {{ $messages->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
