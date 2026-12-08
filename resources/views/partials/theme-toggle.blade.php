<button type="button" class="icon-button theme-toggle" data-theme-toggle
        aria-label="{{ __('Switch theme') }}" title="{{ __('Switch theme') }}">
    @include('partials.icon', ['name' => 'sun', 'class' => 'theme-icon--sun'])
    @include('partials.icon', ['name' => 'moon', 'class' => 'theme-icon--moon'])
</button>
