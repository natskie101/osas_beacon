@extends('layouts.app')
@section('content')
    <?php
    /** @var array<string, mixed> $module */
    /** @var list<string> $objectives */
    /** @var array<string, mixed>|null $mediaFile */
    /** @var array<string, mixed>|null $quiz */
    /** @var int $quizQuestionCount */
    ?><div class="page-head">
        <div>
            <div class="page-head__eyebrow"><a href="{!! url('/admin/orientation') !!}">Orientation Content</a> /
                {{ $module['public_id'] }}</div>
            <h2 class="page-head__title">{{ $module['title'] }}</h2>
            <p class="page-head__sub">{{ $module['category'] }} · {{ $module['audience'] }} · {{ $module['status'] }}</p>
        </div>
        <div class="page-head__actions">
            <?php if ($module['verification_method'] === 'Quiz Assessment'): ?>
            <a class="btn btn--outline" href="{!! url('/admin/orientation/' . $module['public_id'] . '/quiz') !!}">{!! App\Support\Icons::render('fileText', 14) !!} Manage Quiz</a>
            <?php endif; ?>
            <a class="btn btn--outline" href="{!! url('/admin/orientation/' . $module['public_id'] . '/edit') !!}">{!! App\Support\Icons::render('edit', 14) !!} Edit</a>
            <?php if ($module['status'] !== 'Published'): ?>
            <form method="POST" action="{!! url('/admin/orientation/' . $module['public_id'] . '/publish') !!}">{!! csrf_field() !!}<button class="btn btn--primary"
                    type="submit">{!! App\Support\Icons::render('send', 14) !!} Publish</button></form>
            <?php endif; ?>
            <?php if ($module['status'] !== 'Archived'): ?>
            <form method="POST" action="{!! url('/admin/orientation/' . $module['public_id'] . '/archive') !!}">{!! csrf_field() !!}<button class="btn btn--ghost"
                    type="submit">Archive</button></form>
            <?php endif; ?>
            <form method="POST" action="{!! url('/admin/orientation/' . $module['public_id'] . '/delete') !!}"
                data-confirm="Delete this module permanently? Student progress and quiz attempts cannot be recovered.">
                {!! csrf_field() !!}<button class="btn btn--outline" type="submit">{!! App\Support\Icons::render('trash', 14) !!}
                    Delete</button></form>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-grid__main">
            <section class="card panel-card">
                <div class="panel-card__head">
                    <div>
                        <div class="panel-title">Module Content</div>
                        <p class="panel-card__sub">Student-facing orientation material.</p>
                    </div>
                    <span class="badge {{ status_class($module['status']) }}">{{ $module['status'] }}</span>
                </div>
                <?php if (!empty($module['description'])): ?>
                <p class="content-lede">{{ $module['description'] }}</p>
                <?php endif; ?>
                <?php if ($objectives !== []): ?>
                <div class="objective-list">
                    <div class="section-title">Learning Objectives</div>
                    <ul>
                        <?php foreach ($objectives as $objective): ?>
                        <li>{!! App\Support\Icons::render('check', 13) !!} {{ $objective }}</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <div class="content-detail">{!! body_html($module['body']) !!}</div>
                <?php if ($mediaFile !== null): ?>
                <div class="attachment-list attachment-list--rows">
                    <div class="file-row">
                        <span class="file-row__icon">{!! App\Support\Icons::render('fileText', 18) !!}</span>
                        <div class="file-row__body">
                            <div class="cell-title">{{ $mediaFile['original_name'] ?? 'Module media' }}</div>
                            <div class="cell-sub">{{ format_bytes((int) ($mediaFile['size_bytes'] ?? 0)) }} /
                                {{ $module['content_type'] }}</div>
                        </div>
                        <a class="btn btn--ghost btn--sm" href="{!! url('/admin/orientation/' . $module['public_id'] . '/media') !!}">{!! App\Support\Icons::render('download', 13) !!}
                            Download</a>
                    </div>
                </div>
                <?php endif; ?>
            </section>
            <?php if ($module['verification_method'] === 'Quiz Assessment'): ?>
            <section class="card panel-card">
                <div class="panel-card__head">
                    <div>
                        <div class="panel-title">Quiz Assessment</div>
                        <p class="panel-card__sub">Multiple-choice questions feeding the student assessment.</p>
                    </div>
                    <a class="btn btn--outline btn--sm" href="{!! url('/admin/orientation/' . $module['public_id'] . '/quiz') !!}">Manage Questions</a>
                </div>
                <dl class="detail-list">
                    <div>
                        <dt>Status</dt>
                        <dd>{!! $quiz !== null ? e($quiz['status']) : 'Not created' !!}</dd>
                    </div>
                    <div>
                        <dt>Questions</dt>
                        <dd>{!! number_format($quizQuestionCount) !!}</dd>
                    </div>
                    <div>
                        <dt>Passing rate</dt>
                        <dd>{!! number_format((float) $module['passing_rate'], 0) !!}%</dd>
                    </div>
                    <div>
                        <dt>Time limit</dt>
                        <dd>{!! $quiz !== null ? number_format((int) $quiz['time_limit_minutes']) . ' minutes' : '20 minutes' !!}</dd>
                    </div>
                </dl>
            </section>
            <?php endif; ?>
        </div>

        <aside class="detail-grid__side">
            <section class="card panel-card">
                <div class="panel-title">Module Facts</div>
                <dl class="detail-list">
                    <div>
                        <dt>Reference</dt>
                        <dd class="mono">{{ $module['public_id'] }}</dd>
                    </div>
                    <div>
                        <dt>Category</dt>
                        <dd>{{ $module['category'] }}</dd>
                    </div>
                    <div>
                        <dt>Content type</dt>
                        <dd>{{ $module['content_type'] }}</dd>
                    </div>
                    <div>
                        <dt>Video link</dt>
                        <dd>{!! !empty($module['video_url'])
                            ? '<a class="link" href="' . e($module['video_url']) . '" target="_blank" rel="noopener">Open link</a>'
                            : 'Not set' !!}</dd>
                    </div>
                    <div>
                        <dt>Version</dt>
                        <dd>{{ $module['version'] }}</dd>
                    </div>
                    <div>
                        <dt>Duration</dt>
                        <dd>{!! (int) $module['duration_minutes'] !!} minutes</dd>
                    </div>
                    <div>
                        <dt>Requirement</dt>
                        <dd>{!! $module['mandatory'] ? 'Mandatory' : 'Optional' !!}</dd>
                    </div>
                    <div>
                        <dt>Verification</dt>
                        <dd>{{ $module['verification_method'] }}</dd>
                    </div>
                    <div>
                        <dt>Passing rate</dt>
                        <dd>{!! (int) $module['passing_rate'] !!}%</dd>
                    </div>
                    <div>
                        <dt>Deadline</dt>
                        <dd>{{ $module['compliance_deadline'] ?: 'Not set' }}</dd>
                    </div>
                    <div>
                        <dt>Learners</dt>
                        <dd>{!! number_format((int) $module['learners']) !!}</dd>
                    </div>
                    <div>
                        <dt>Completions</dt>
                        <dd>{!! number_format((int) $module['completions']) !!}</dd>
                    </div>
                    <div>
                        <dt>Completion rate</dt>
                        <dd>{!! number_format((float) $module['completion_rate'], 1) !!}%</dd>
                    </div>
                    <div>
                        <dt>Updated</dt>
                        <dd>{{ fmt_datetime($module['updated_at']) }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
