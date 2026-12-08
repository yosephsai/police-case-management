<form method="POST" action="{{ route('locale.switch') }}" class="lang-switcher">
    @csrf
    <label for="app-locale-{{ $idSuffix ?? 'main' }}" class="sr-only">{{ __('Language') }}</label>
    <select id="app-locale-{{ $idSuffix ?? 'main' }}"
            name="locale"
            class="lang-select"
            aria-label="{{ __('Language') }}"
            onchange="this.form.submit()">
        <option value="en" @selected(app()->getLocale() === 'en')>English</option>
        <option value="om" @selected(app()->getLocale() === 'om')>Afaan Oromoo</option>
        <option value="am" @selected(app()->getLocale() === 'am')>አማርኛ (Amharic)</option>
    </select>
</form>
