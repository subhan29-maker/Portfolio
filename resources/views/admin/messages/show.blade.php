@extends('layouts.admin')

@section('title', 'View Message')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.messages.index') }}">
        <x-icon name="arrow-left" />
        Back to messages
    </a>
@endsection

@section('content')
    <div class="admin-mail-detail">
        <section class="admin-card admin-mail-detail__main" aria-labelledby="message-subject">
            <div class="admin-mail-detail__head">
                <span class="admin-mail__avatar admin-mail__avatar--lg" aria-hidden="true">
                    {{ str($message->name)->substr(0, 1)->upper() }}
                </span>

                <div class="admin-mail-detail__heading">
                    <div class="chip-list">
                        @if (is_null($message->read_at))
                            <span class="badge badge--warning">Unread</span>
                        @else
                            <span class="badge badge--ok">Read</span>
                        @endif

                        @if (filled($message->status))
                            <span class="badge badge--muted">{{ ucfirst($message->status) }}</span>
                        @endif
                    </div>

                    <h2 class="admin-mail-detail__subject" id="message-subject">{{ $message->subject }}</h2>

                    <p class="admin-mail-detail__meta">
                        From <strong>{{ $message->name }}</strong>
                        &lt;<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>&gt;
                        · {{ $message->created_at->toDayDateTimeString() }}
                    </p>
                </div>
            </div>

            <div class="admin-message-body">
                {!! nl2br(e($message->message)) !!}
            </div>

            <div class="admin-mail-detail__reply">
                <div class="admin-card__head admin-card__head--flush">
                    <div>
                        <h2 class="admin-card__title">Reply to {{ $message->name }}</h2>
                        <p class="admin-card__meta">Your reply is sent to {{ $message->email }} and the message is marked as replied.</p>
                    </div>
                </div>

                @if (in_array(config('mail.default'), ['log', 'array'], true))
                    <div class="admin-note admin-note--warning">
                        <x-icon name="alert" class="icon--sm" />
                        <span>
                            Email delivery is not configured yet (<code>MAIL_MAILER={{ config('mail.default') }}</code>).
                            Set up SMTP in <code>.env</code> before sending replies.
                        </span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.messages.reply', $message) }}">
                    @csrf

                    <x-form.textarea
                        name="reply"
                        label="Your reply"
                        :value="old('reply')"
                        :rows="7"
                        required
                        maxlength="10000"
                        placeholder="Write your reply…"
                    />

                    <div class="chip-list">
                        <button class="btn btn--primary" type="submit">
                            <x-icon name="send" />
                            Send reply
                        </button>
                        <a class="btn btn--ghost" href="mailto:{{ $message->email }}?subject=Re: {{ rawurlencode($message->subject) }}">
                            <x-icon name="mail" />
                            Reply by email instead
                        </a>
                    </div>
                </form>
            </div>
        </section>

        <aside class="admin-column admin-column--narrow">
            <div class="admin-card">
                <div class="admin-card__head">
                    <h2 class="admin-card__title">Contact details</h2>
                </div>

                <div class="admin-card__body">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>Name</dt>
                            <dd>{{ $message->name }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                        </div>
                        @if ($message->phone)
                            <div>
                                <dt>Phone</dt>
                                <dd><a href="tel:{{ $message->phone }}">{{ $message->phone }}</a></dd>
                            </div>
                        @endif
                        @if (filled($message->budget))
                            <div>
                                <dt>Budget</dt>
                                <dd>{{ $message->budgetLabel() }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>Received</dt>
                            <dd>{{ $message->created_at->toDayDateTimeString() }}</dd>
                        </div>
                        <div>
                            <dt>Read</dt>
                            <dd>{{ $message->read_at ? $message->read_at->toDayDateTimeString() : 'Not opened yet' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="admin-card__foot admin-mail-detail__actions">
                    @if (is_null($message->read_at))
                        <form method="POST" action="{{ route('admin.messages.read', $message) }}">
                            @csrf
                            <button class="btn btn--ghost btn--sm" type="submit">
                                <x-icon name="check" />
                                Mark as read
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.messages.unread', $message) }}">
                            @csrf
                            <button class="btn btn--ghost btn--sm" type="submit">
                                <x-icon name="eye-off" />
                                Mark as unread
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.messages.destroy', $message) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn--ghost btn--sm btn--danger" type="submit" data-confirm="Delete this message permanently?">
                            <x-icon name="trash" />
                            Delete
                        </button>
                    </form>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card__head">
                    <h2 class="admin-card__title">Request context</h2>
                </div>
                <div class="admin-card__body">
                    <dl class="admin-detail-list">
                        <div>
                            <dt>IP address</dt>
                            <dd>{{ $message->ip_address ?: 'Not recorded' }}</dd>
                        </div>
                        <div>
                            <dt>Owner notified</dt>
                            <dd>{{ $message->notified_owner ? 'Yes' : 'No' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </aside>
    </div>
@endsection
