@extends('layouts.app')
@section('content')
    <?php
    /** @var array<string, mixed> $event */
    /** @var list<array<string, mixed>> $attachments */
    ?><div class="page-head">
        <div>
            <div class="page-head__eyebrow"><a href="{!! url('/admin/events') !!}">Events & Activities</a> /
                {{ $event['public_id'] }}</div>
            <h2 class="page-head__title">{{ $event['title'] }}</h2>
            <p class="page-head__sub">{{ $event['category'] }} · {{ fmt_datetime($event['start_at']) }} ·
                {{ $event['status'] }}</p>
        </div>
        <div class="page-head__actions"><a class="btn btn--outline" href="{!! url('/admin/events/' . $event['public_id'] . '/edit') !!}">{!! App\Support\Icons::render('edit', 14) !!}
                Edit</a><?php if ($event['status'] !== 'Cancelled'): ?><form method="POST" action="{!! url('/admin/events/' . $event['public_id'] . '/cancel') !!}">
                {!! csrf_field() !!}<button class="btn btn--ghost" type="submit">Cancel Event</button></form>
            <?php endif; ?><form method="POST" action="{!! url('/admin/events/' . $event['public_id'] . '/delete') !!}"
                data-confirm="Delete this event permanently? Attachments will be removed; attendance history is kept.">
                {!! csrf_field() !!}<button class="btn btn--outline" type="submit">{!! App\Support\Icons::render('trash', 14) !!}
                    Delete</button></form>
        </div>
    </div>
    <div class="detail-grid">
        <div class="detail-grid__main">
            <section class="card panel-card">
                <div class="panel-card__head">
                    <div>
                        <div class="panel-title">Event Overview</div>
                    </div><span class="badge {{ status_class($event['status']) }}">{{ $event['status'] }}</span>
                </div>
                <p class="content-lede">{!! nl2br(e($event['description'] ?: 'No description has been provided.')) !!}</p>
                <div class="event-facts">
                    <div><span>Starts</span><strong>{{ fmt_datetime($event['start_at']) }}</strong></div>
                    <div><span>Ends</span><strong>{{ fmt_datetime($event['end_at']) }}</strong></div>
                    <div><span>Venue</span><strong>{{ $event['venue'] }}</strong></div>
                    <div><span>Mode</span><strong>{{ $event['mode'] }}</strong></div>
                    <div><span>Audience</span><strong>{{ $event['audience'] }}</strong></div>
                    <div><span>Capacity</span><strong>{!! number_format((int) $event['capacity']) !!}</strong></div>
                </div>
            </section>
        </div>
        <aside class="detail-grid__side">
            <section class="card panel-card">
                <div class="panel-title">Organizer</div>
                <dl class="detail-list">
                    <div>
                        <dt>Reference</dt>
                        <dd class="mono">{{ $event['public_id'] }}</dd>
                    </div>
                    <div>
                        <dt>Organizer</dt>
                        <dd>{{ $event['organizer'] }}</dd>
                    </div>
                    <div>
                        <dt>Verification</dt>
                        <dd>{{ $event['verification'] }}</dd>
                    </div>
                    <div>
                        <dt>Registered</dt>
                        <dd>{!! number_format((int) $event['registered']) !!} / {!! number_format((int) $event['capacity']) !!}</dd>
                    </div>
                    <div>
                        <dt>Updated</dt>
                        <dd>{{ fmt_datetime($event['updated_at']) }}</dd>
                    </div>
                </dl>
            </section><?php if ($attachments !== []): ?><section class="card panel-card">
                <div class="panel-title">Attachments</div><?php foreach ($attachments as $attachment): ?><?php if (!empty($attachment['file_id'])): ?><a class="attachment-chip"
                    href="{!! url('/admin/events/' . $event['public_id'] . '/attachment/' . (int) $attachment['file_id']) !!}">{!! App\Support\Icons::render('download', 14) !!}<span>{{ $attachment['name'] ?? 'Attachment' }}</span><em>Download{!! !empty($attachment['size']) ? ' · ' . e($attachment['size']) : '' !!}</em></a><?php else: ?>
                <div class="attachment-chip">
                    {!! App\Support\Icons::render('fileText', 14) !!}<span>{{ $attachment['name'] ?? 'Attachment' }}</span><em>{{ $attachment['size'] ?? '' }}</em>
                </div><?php endif; ?><?php endforeach; ?>
            </section><?php endif; ?>
        </aside>
    </div>
@endsection
