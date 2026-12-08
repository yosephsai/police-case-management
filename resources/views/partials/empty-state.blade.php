<div class="empty-state">
    @include('partials.icon', ['name' => $icon ?? 'inbox'])
    <strong>{{ $title ?? __('Nothing to show') }}</strong>
    @if(($message ?? null))
        <span>{{ $message }}</span>
    @endif
</div>
