<?php
/** @var array<string, mixed> $user */
/** @var string $role */
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var string $pageKey */
/** @var string $content */
$portal = $role === 'Student' ? 'student' : 'admin';
$navItems = config('navigation.' . $portal, []);

if ($portal === 'admin') {
    $navItems = array_values(array_filter($navItems, static fn(array $item): bool => in_array($role, $item['roles'] ?? [], true)));
}

$portalLabel = match ($role) {
    'Administrator' => 'Technical Console',
    'Student' => 'Student Portal',
    default => 'Coordinator Portal',
};
$initials = initials($user['first_name'] ?? '', $user['last_name'] ?? '');
$profilePhotoFile = $profilePhotoFile ?? (in_array($role, ['Coordinator', 'Student'], true) ? App\Models\File::latestForEntity('user_profile_photo', (string) ($user['id'] ?? '')) : null);
if ($profilePhotoFile !== null) {
    // Only legacy rows can be judged by the local disk. An R2-backed row
    // keeps no local copy by design (FileStorage::path() returns a path that
    // does not exist), so testing is_file() here used to delete a perfectly
    // healthy row on every page render -- which is how all three profile
    // photos disappeared in the first place. The object is served by a
    // presigned redirect from /profile/photo instead.
    $storedName = (string) ($profilePhotoFile['stored_name'] ?? '');
    $isRemote = str_starts_with($storedName, App\Services\R2Storage::PREFIX);

    if ($isRemote) {
        if (!App\Services\R2Storage::configured()) {
            $profilePhotoFile = null;
        }
    } else {
        $photoPath = App\Services\FileStorage::path($profilePhotoFile);
        if (!is_file($photoPath) && empty($profilePhotoFile['file_data'])) {
            @DB::table('files')->where('id', (int) $profilePhotoFile['id'])->delete();
            $profilePhotoFile = null;
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? 'OSAS Portal' }} · BEACON OSAS Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Crimson+Pro:wght@400;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{!! asset('css/app.css') !!}?v={!! filemtime(BASE_PATH . '/public/assets/css/app.css') !!}">
    <link rel="stylesheet" href="{!! asset('css/app-php.css') !!}?v={!! filemtime(BASE_PATH . '/public/assets/css/app-php.css') !!}">
    <?php if ($role === 'Administrator' && ($pageKey ?? '') === 'system-overview'): ?>
    <link rel="stylesheet" href="{!! asset('css/technical-admin.css') !!}?v={!! filemtime(BASE_PATH . '/public/assets/css/technical-admin.css') !!}">
    <?php endif; ?>
</head>

<body data-page="{{ $pageKey ?? '' }}" data-portal="{{ $portal }}" data-role="{{ $role }}">
    <div class="app">
        @include(
            'partials/sidebar',
            compact('navItems', 'pageKey', 'portalLabel', 'user', 'initials', 'profilePhotoFile'))
        <div class="main">
            @include(
                'partials/topbar',
                compact('pageTitle', 'pageSubtitle', 'user', 'role', 'initials', 'profilePhotoFile'))
            <main class="content" id="page-content">
                @include('partials/flash', [
                    'status' => session('status') ?: session('profile_success'),
                    'error' => session('error'),
                    'errors' => $errors ?? session('errors', []),
                ])
                <?php if ($role === 'Administrator' && ($pageKey ?? '') === 'system-overview'): ?>
                <div id="technical-overview">@yield('content')</div>
                <?php else: ?>
                @yield('content')
                <?php endif; ?>
            </main>
            <footer class="app-foot">
                <span>BEACON OSAS Portal / {{ config('app.institution.department') }}</span>
                <span>{{ config('app.institution.name') }} / {{ config('app.institution.academic_year') }}</span>
            </footer>
        </div>
    </div>
    <div id="modal-root" class="modal-root"></div>
    <div id="toast-root" class="toast-root"></div>
    @include('partials/command-palette', compact('portal', 'role'))
    <?php if ($role === 'Administrator' && ($pageKey ?? '') === 'system-overview'): ?>
    <script src="{!! asset('js/chart.umd.js') !!}?v={!! filemtime(BASE_PATH . '/public/assets/js/chart.umd.js') !!}"></script>
    <script src="{!! asset('js/technical-overview.js') !!}?v={!! filemtime(BASE_PATH . '/public/assets/js/technical-overview.js') !!}"></script>
    <?php endif; ?>
    <script src="{!! asset('js/app.js') !!}?v={!! filemtime(BASE_PATH . '/public/assets/js/app.js') !!}"></script>
</body>

</html>
