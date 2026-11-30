<?php
/** @var string|null $status */
/** @var string|null $error */
/** @var array<string, string|list<string>>|null $errors */
$status = $status ?? session('status') ?? session('profile_success');
$error = $error ?? session('error');
$errList = $errors ?? session('errors', []);

$firstError = null;
if (is_array($errList) && $errList !== []) {
    $first = reset($errList);
    $firstError = is_array($first) ? reset($first) : (string) $first;
}
?>
<?php if ($firstError !== null || !empty($error) || !empty($status)): ?>
    <div class="toast-popup-container" id="toast-popup-container" aria-live="polite">
        <?php if ($firstError !== null): ?>
            <div class="toast-popup toast-popup--danger" role="alert" data-auto-dismiss-toast>
                <span class="toast-popup__icon">{!! App\Support\Icons::render('alert', 18) !!}</span>
                <div class="toast-popup__content">
                    <div class="toast-popup__title">Please correct the highlighted fields</div>
                    <div class="toast-popup__text">{{ $firstError }}</div>
                </div>
                <button type="button" class="toast-popup__close" data-dismiss-toast aria-label="Dismiss message">&times;</button>
            </div>
        <?php elseif (!empty($error)): ?>
            <div class="toast-popup toast-popup--danger" role="alert" data-auto-dismiss-toast>
                <span class="toast-popup__icon">{!! App\Support\Icons::render('alert', 18) !!}</span>
                <div class="toast-popup__content">
                    <div class="toast-popup__title">Error</div>
                    <div class="toast-popup__text">{{ $error }}</div>
                </div>
                <button type="button" class="toast-popup__close" data-dismiss-toast aria-label="Dismiss message">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($status)): ?>
            <div class="toast-popup toast-popup--success" role="status" data-auto-dismiss-toast>
                <span class="toast-popup__icon">{!! App\Support\Icons::render('checkCircle', 18) !!}</span>
                <div class="toast-popup__content">
                    <div class="toast-popup__title">Success</div>
                    <div class="toast-popup__text">{{ $status }}</div>
                </div>
                <button type="button" class="toast-popup__close" data-dismiss-toast aria-label="Dismiss message">&times;</button>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
