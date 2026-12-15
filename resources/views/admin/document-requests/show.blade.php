@extends('layouts.app')
@section('content')
    <?php
    /** @var array<string, mixed> $requestRecord */
    /** @var list<array<string, mixed>> $timeline */
    ?><div class="page-head">
        <div>
            <div class="page-head__eyebrow"><a href="{!! url('/admin/document-requests') !!}">Document Requests</a> /
                {{ $requestRecord['public_id'] }}</div>
            <h2 class="page-head__title">{{ $requestRecord['document_type'] }}</h2>
            <p class="page-head__sub">{{ $requestRecord['student_name'] }} · {{ $requestRecord['student_id'] }} ·
                {{ $requestRecord['status'] }}</p>
        </div><span class="badge {{ status_class($requestRecord['status']) }}">{{ $requestRecord['status'] }}</span>
    </div>
    <div class="detail-grid">
        <div class="detail-grid__main">
            @include('partials/document-request-stepper', ['requestRecord' => $requestRecord])
            <section class="card panel-card">
                <div class="panel-card__head">
                    <div>
                        <div class="panel-title">Request Details</div>
                    </div>
                </div>
                <div class="event-facts">
                    <div><span>Student</span><strong>{{ $requestRecord['student_name'] }}</strong></div>
                    <div><span>Student ID</span><strong>{{ $requestRecord['student_id'] }}</strong></div>
                    <div><span>Program</span><strong>{{ $requestRecord['program'] }}</strong></div>
                    <div><span>Year level</span><strong>{{ $requestRecord['year_level'] }}</strong></div>
                    <div><span>Copies</span><strong>{!! (int) $requestRecord['copies'] !!}</strong></div>
                    <div><span>Delivery</span><strong>{{ $requestRecord['delivery_mode'] }}</strong></div>
                </div>
                <div class="detail-note"><strong>Purpose</strong>
                    <p>{!! nl2br(e($requestRecord['purpose'])) !!}</p>
                </div><?php if (!empty($requestRecord['remarks'])): ?><div class="detail-note"><strong>Remarks</strong>
                    <p>{!! nl2br(e($requestRecord['remarks'])) !!}</p>
                </div><?php endif; ?>
            </section>
            <section class="card panel-card">
                <div class="panel-card__head">
                    <div>
                        <div class="panel-title">Process Request</div>
                        <p class="panel-card__sub">Update the status and leave a note for the student.</p>
                    </div>
                </div>
                <form method="POST" action="{!! url('/admin/document-requests/' . $requestRecord['public_id'] . '/status') !!}" class="form-grid">{!! csrf_field() !!}<div
                        class="form-grid form-grid--2">
                        <div class="field"><label for="status">Status</label><select class="input" id="status"
                                name="status"><?php foreach (App\Models\DocumentRequest::statuses() as $status): ?><option
                                    value="{{ $status }}"{!! $requestRecord['status'] === $status ? ' selected' : '' !!}>{{ $status }}</option>
                                <?php endforeach; ?></select></div>
                        <div class="field"><label for="processed_by">Processed by</label><input class="input"
                                id="processed_by" name="processed_by" value="{{ $requestRecord['processed_by'] }}"></div>
                    </div>
                    <div class="field"><label for="remarks">Remarks</label>
                        <textarea class="input" id="remarks" name="remarks" rows="3"
                            placeholder="Optional note shown in the request timeline."></textarea>
                    </div><button class="btn btn--primary" type="submit"
                        data-confirm="Save this request status and remarks?">Save Status</button>
                </form>
            </section>
        </div>
        <aside class="detail-grid__side">
            <section class="card panel-card">
                <div class="panel-title">Timeline</div>
                <div class="timeline"><?php foreach ($timeline as $event): ?><div class="timeline__item"><span class="timeline__dot"></span>
                        <div><strong>{{ $event['status'] }}</strong><span>{{ $event['note'] }}</span><em>{{ $event['by_name'] }}
                                · {{ fmt_datetime($event['created_at']) }}</em></div>
                    </div><?php endforeach; ?></div>
            </section>
            <section class="card panel-card">
                <div class="panel-title">Record</div>
                <dl class="detail-list">
                    <div>
                        <dt>Reference</dt>
                        <dd class="mono">{{ $requestRecord['public_id'] }}</dd>
                    </div>
                    <div>
                        <dt>Priority</dt>
                        <dd>{{ $requestRecord['priority'] }}</dd>
                    </div>
                    <div>
                        <dt>Requested</dt>
                        <dd>{{ fmt_datetime($requestRecord['requested_at']) }}</dd>
                    </div>
                    <div>
                        <dt>Released</dt>
                        <dd>{{ fmt_datetime($requestRecord['released_at']) }}</dd>
                    </div>
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $requestRecord['student_email'] }}</dd>
                    </div>
                    <div>
                        <dt>Attachment</dt>
                        <dd>{{ $requestRecord['attachment'] ?: 'None' }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
