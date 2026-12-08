@php
    // Strings used by public/js/app.js, translated for the current locale.
    $jsStrings = [
        'Confirm Action', 'Confirm', 'Cancel', 'Approve', 'Reject', 'Accept', 'Return',
        'Are you sure you want to continue?', 'Working…', 'Show Preview', 'Hide Preview',
        'Switch to light theme', 'Switch to dark theme',
        '(required for rejection)', '(optional for approval, required for rejection)',
        'Selected: :name (:size MB)',
        ':name (:size MB) exceeds the server upload limit (:max MB). Please choose a smaller file.',
    ];
    $jsTranslations = collect($jsStrings)->mapWithKeys(fn ($key) => [$key => __($key)]);
@endphp
<script>window.PCMS_I18N = @json($jsTranslations);</script>
