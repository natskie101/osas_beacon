@extends('layouts.app')
@section('content')
    <?php
    /** @var array<string, mixed> $item */
    /** @var array<string, mixed> $values */
    /** @var array<string, mixed>|null $imageFile */
    /** @var array<string, string> $errors */
    $errorFor = static fn(string $field): ?string => $errors[$field] ?? null;
    $invalid = static fn(string $field): string => isset($errors[$field]) ? ' input--error' : '';
    ?><div class="page-head">
        <div>
            <div class="page-head__eyebrow"><a href="{!! url('/student/lost-found') !!}">Lost and Found</a> / <a
                    href="{!! url('/student/lost-found/' . $item['public_id']) !!}">{{ $item['public_id'] }}</a> / Edit</div>
            <h2 class="page-head__title">{{ $pageTitle }}</h2>
            <p class="page-head__sub">{{ $pageSubtitle }}</p>
        </div><a class="btn btn--ghost" href="{!! url('/student/lost-found/' . $item['public_id']) !!}">Cancel</a>
    </div>
    <form class="card form-card" method="POST" action="{!! url('/student/lost-found/' . $item['public_id']) !!}" enctype="multipart/form-data">
        {!! csrf_field() !!}{!! method_field('PUT') !!}
        <section class="form-section">
            <div class="section-title">{!! App\Support\Icons::render('search', 14) !!} Item Report</div>
            <div class="form-grid">
                <div class="form-grid form-grid--2">
                    <div class="field"><label for="type">What are you reporting?</label><select class="input"
                            id="type" name="type"><?php foreach (['Lost', 'Found'] as $type): ?><option
                                value="{{ $type }}"{!! ($values['type'] ?? '') === $type ? ' selected' : '' !!}>{{ $type }}</option>
                            <?php endforeach; ?></select></div>
                    <div class="field"><label for="category">Category</label><input class="input{!! $invalid('category') !!}"
                            id="category" name="category" value="{{ $values['category'] ?? '' }}"
                            placeholder="e.g. Electronics" autocomplete="off" required><?php if ($errorFor('category')): ?><div
                            class="form-error">{{ $errorFor('category') }}</div><?php endif; ?></div>
                </div>
                <div class="field"><label for="title">Item title <span class="req">*</span></label><input
                        class="input{!! $invalid('title') !!}" id="title" name="title"
                        value="{{ $values['title'] ?? '' }}" placeholder="e.g. Black Jansport backpack"
                        required><?php if ($errorFor('title')): ?><div class="form-error">{{ $errorFor('title') }}</div>
                    <?php endif; ?></div>
                <div class="field"><label for="description">Description <span class="req">*</span></label>
                    <textarea class="input{!! $invalid('description') !!}" id="description" name="description" rows="5" required
                        placeholder="e.g. Black Jansport backpack with a blue water bottle, left at the library 2nd floor around 4 PM.">{{ $values['description'] ?? '' }}</textarea><?php if ($errorFor('description')): ?><div class="form-error">{{ $errorFor('description') }}
                    </div><?php endif; ?><div class="help-text">Describe the item without revealing every detail if it
                        is a found item.</div>
                </div>
                <div class="field">
                    <label for="image">Item photo</label>
                    <label class="upload-drop" for="image">
                        <span class="upload-drop__icon">{!! App\Support\Icons::render('upload', 24) !!}</span>
                        <span data-upload-prompt><strong>Click to upload a new item photo</strong> or drag and drop</span>
                        <small data-upload-prompt>JPG or PNG &middot; up to 5 MB &middot; replaces the current photo</small>
                        <span class="upload-drop__filename" data-upload-filename aria-live="polite" hidden></span>
                    </label>
                    <input class="upload-drop__input" id="image" name="image" type="file"
                        accept="image/jpeg,image/png">
                    <?php if ($errorFor('image')): ?><div class="form-error">{{ $errorFor('image') }}</div><?php endif; ?>
                    <?php if ($imageFile !== null): ?>
                    <div class="attachment-list attachment-list--rows">
                        <div class="file-row">
                            <span class="file-row__icon">{!! App\Support\Icons::render('eye', 18) !!}</span>
                            <div class="file-row__body">
                                <div class="cell-title">{{ $imageFile['original_name'] ?? 'Item photo' }}</div>
                                <div class="cell-sub">{{ format_bytes((int) ($imageFile['size_bytes'] ?? 0)) }} &middot;
                                    Current photo</div>
                            </div>
                            <a class="btn btn--ghost btn--sm" href="{!! url('/student/lost-found/' . $item['public_id'] . '/image') !!}" target="_blank"
                                rel="noopener">{!! App\Support\Icons::render('eye', 13) !!} View</a>
                        </div>
                    </div>
                    <div class="help-text">Leave the field empty to keep the photo you have now.</div>
                    <?php endif; ?>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field"><label for="location">Location lost or found</label><input
                            class="input{!! $invalid('location') !!}" id="location" name="location"
                            value="{{ $values['location'] ?? '' }}" placeholder="e.g. Library 2nd floor"
                            required><?php if ($errorFor('location')): ?><div class="form-error">{{ $errorFor('location') }}</div>
                        <?php endif; ?></div>
                    <div class="field"><label for="date_occurred">Date and time</label><input
                            class="input{!! $invalid('date_occurred') !!}" id="date_occurred" name="date_occurred"
                            type="datetime-local" value="{{ $values['date_occurred'] ?? '' }}"><?php if ($errorFor('date_occurred')): ?><div
                            class="form-error">{{ $errorFor('date_occurred') }}</div><?php endif; ?></div>
                </div>
                <div class="field"><label for="contact">Contact details</label><input
                        class="input{!! $invalid('contact') !!}" id="contact" name="contact"
                        value="{{ $values['contact'] ?? '' }}" placeholder="name@uc.edu.ph or +63 9XX XXX XXXX"
                        required><?php if ($errorFor('contact')): ?><div class="form-error">{{ $errorFor('contact') }}</div>
                    <?php endif; ?><div class="help-text">Your email or phone number so OSAS can reach you.</div>
                </div>
            </div>
        </section>
        <div class="form-actions"><a class="btn btn--ghost" href="{!! url('/student/lost-found/' . $item['public_id']) !!}">Cancel</a><button
                class="btn btn--primary" type="submit" data-confirm="Save changes to this report?">Save Changes</button>
        </div>
    </form>
@endsection
