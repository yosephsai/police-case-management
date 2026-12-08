@php
    $variants = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'awaiting_assignment' => 'warning',
        'assigned' => 'info',
        'under_investigation' => 'info',
        'pending_review' => 'warning',
        'further_investigation' => 'danger',
        'submitted_to_prosecutor' => 'success',
        'pending_court' => 'info',
        'concluded' => 'neutral',
        // Labels kept for status history written before the status model change.
        'open' => 'info',
        'closed' => 'success',
        'accepted' => 'success',
        'returned' => 'danger',
        'active' => 'success',
        'inactive' => 'danger',
    ];

    $badgeVariant = $variant ?? ($variants[$status] ?? 'neutral');
    $badgeLabel = __($label ?? (\App\Models\PoliceCase::STATUSES[$status] ?? ucwords(str_replace('_', ' ', (string) $status))));
@endphp

<span class="badge badge--{{ $badgeVariant }}">{{ $badgeLabel }}</span>
