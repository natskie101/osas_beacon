@extends('layouts.app')
@section('content')
    <?php
    /** @var array<string, mixed>|null $event */
    /** @var list<array<string, mixed>> $attachments */
    /** @var array<string, mixed> $values */
    /** @var array<string, string> $errors */
    $isEdit = $event !== null;
    $errorFor = static fn(string $field): ?string => $errors[$field] ?? null;
    $invalid = static fn(string $field): string => isset($errors[$field]) ? ' input--error' : '';
    $action = $isEdit ? url('/admin/events/' . $event['public_id']) : url('/admin/events');
    ?><div class="page-head">
        <div>
            <div class="page-head__eyebrow"><a href="{!! url('/admin/events') !!}">Events & Activities</a> /
                {!! $isEdit ? 'Edit' : 'Create' !!}</div>
            <h2 class="page-head__title">{{ $pageTitle }}</h2>
            <p class="page-head__sub">{{ $pageSubtitle }}</p>
        </div><a class="btn btn--ghost" href="{!! $isEdit ? url('/admin/events/' . $event['public_id']) : url('/admin/events') !!}">Cancel</a>
    </div>
    <form class="card form-card" method="POST" action="{{ $action }}" enctype="multipart/form-data">
        {!! csrf_field() !!}<?php if ($isEdit): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
        <section class="form-section">
            <div class="section-title">{!! App\Support\Icons::render('calendar', 14) !!} Event Details</div>
            <div class="form-grid">
                <div class="field"><label for="title">Event title <span class="req">*</span></label><input
                        class="input{!! $invalid('title') !!}" id="title" name="title"
                        value="{{ $values['title'] ?? '' }}" required></div>
                <div class="form-grid form-grid--3">
                    <div class="field"><label for="category">Category</label><select class="input{!! $invalid('category') !!}"
                            id="category" name="category" required>
                            <option value="">Select a category</option><?php $eventCategoryOptions = ['Student Life', 'Seminar', 'Sports', 'Cultural', 'Career', 'Community Service', 'Orientation'];
                            $currentEventCategory = (string) ($values['category'] ?? ''); ?><?php foreach ($eventCategoryOptions as $category): ?><option
                                value="{{ $category }}"{!! $currentEventCategory === $category ? ' selected' : '' !!}>{{ $category }}</option>
                            <?php endforeach; ?><?php if ($currentEventCategory !== '' && !in_array($currentEventCategory, $eventCategoryOptions, true)): ?><option value="{{ $currentEventCategory }}" selected>
                                {{ $currentEventCategory }}</option><?php endif; ?>
                        </select><?php if ($errorFor('category')): ?><div class="form-error">{{ $errorFor('category') }}</div>
                        <?php endif; ?></div>
                    <div class="field"><label for="status">Status</label><select class="input" id="status"
                            name="status"><?php foreach (['Scheduled', 'Ongoing', 'Completed', 'Cancelled'] as $status): ?><option value="{{ $status }}"{!! ($values['status'] ?? '') === $status ? ' selected' : '' !!}>
                                {{ $status }}</option><?php endforeach; ?></select></div>
                    <div class="field"><label for="mode">Mode</label><select class="input" id="mode"
                            name="mode"><?php foreach (['On-campus', 'Online', 'Hybrid', 'Off-campus'] as $mode): ?><option value="{{ $mode }}"{!! ($values['mode'] ?? '') === $mode ? ' selected' : '' !!}>
                                {{ $mode }}</option><?php endforeach; ?></select></div>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field"><label for="start_at">Start date and time <span
                                class="req">*</span></label><input class="input{!! $invalid('start_at') !!}" id="start_at"
                            name="start_at" type="datetime-local" value="{{ $values['start_at'] ?? '' }}" required></div>
                    <div class="field"><label for="end_at">End date and time</label><input
                            class="input{!! $invalid('end_at') !!}" id="end_at" name="end_at" type="datetime-local"
                            value="{{ $values['end_at'] ?? '' }}"></div>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field"><label for="venue">Venue</label><input class="input" id="venue"
                            name="venue" value="{{ $values['venue'] ?? '' }}" required></div>
                    <div class="field"><label for="audience">Audience</label><input class="input" id="audience"
                            name="audience" value="{{ $values['audience'] ?? 'All Students' }}"></div>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field"><label for="capacity">Capacity</label><input class="input" id="capacity"
                            name="capacity" type="number" min="0" value="{{ $values['capacity'] ?? 100 }}"></div>
                    <div class="field"><label for="registered">Registered</label><input class="input" id="registered"
                            name="registered" type="number" min="0" value="{{ $values['registered'] ?? 0 }}">
                        <div class="help-text">Kept for reporting; event registration is not enabled in the portal.</div>
                    </div>
                </div>
                <div class="field"><label for="description">Description</label>
                    <textarea class="input" id="description" name="description" rows="5">{{ $values['description'] ?? '' }}</textarea>
                </div>
            </div>
        </section>
        <section class="form-section">
            <div class="section-title">{!! App\Support\Icons::render('fileText', 14) !!} Event Materials</div>
            <p class="section-note">Attach a PDF, PNG or JPG file, up to 5 MB. Files are stored securely and available to
                students and coordinators.</p>
            <div class="field">
                <label for="attachment">Upload a file</label>
                <input class="input{!! $invalid('attachment') !!}" id="attachment" name="attachment" type="file"
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <?php if ($errorFor('attachment')): ?><div class="form-error">{{ $errorFor('attachment') }}</div><?php endif; ?>
            </div>
            <?php if ($attachments !== []): ?>
            <div class="attachment-list attachment-list--rows">
                <?php foreach ($attachments as $attachment): ?>
                <div class="file-row">
                    <span class="file-row__icon">{!! App\Support\Icons::render('fileText', 18) !!}</span>
                    <div class="file-row__body">
                        <div class="cell-title">{{ $attachment['name'] ?? 'Attachment' }}</div>
                        <div class="cell-sub">{{ $attachment['size'] ?? '' }}</div>
                    </div>
                    <?php if (!empty($attachment['file_id']) && $event !== null): ?>
                    <a class="btn btn--ghost btn--sm" href="{!! url('/admin/events/' . $event['public_id'] . '/attachment/' . (int) $attachment['file_id']) !!}">Download</a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
        <section class="form-section">
            <div class="section-title">{!! App\Support\Icons::render('shield', 14) !!} Organizer</div>
            <div class="form-grid form-grid--2">
                <div class="field"><label for="organizer">Organizer</label><input class="input" id="organizer"
                        name="organizer" value="{{ $values['organizer'] ?? '' }}"></div>
                <div class="field"><label for="verification">Verification note</label><input class="input"
                        id="verification" name="verification" value="{{ $values['verification'] ?? '' }}"></div>
            </div>
        </section>
        <div class="form-actions"><a class="btn btn--ghost" href="{!! $isEdit ? url('/admin/events/' . $event['public_id']) : url('/admin/events') !!}">Cancel</a><button
                class="btn btn--primary" type="submit" {!! $isEdit ? 'data-confirm="Save changes to this event?"' : '' !!}>{!! $isEdit ? 'Save Changes' : 'Create Event' !!}</button></div>
    </form>
@endsection
