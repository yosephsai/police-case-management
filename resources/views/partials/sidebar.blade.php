<aside class="sidebar" id="appSidebar" aria-label="{{ __('Main navigation') }}">
    <a class="sidebar-brand" href="{{ route('role.dashboard', ['rolePath' => auth()->user()->roleSlug()]) }}">
        <span class="sidebar-brand-mark">@include('partials.icon', ['name' => 'shield'])</span>
        <span class="sidebar-brand-text">
            <span class="sidebar-brand-name">{{ __('Police Case Management') }}</span>
            <span class="sidebar-brand-sub">{{ __('Case administration') }}</span>
        </span>
    </a>

    <button type="button" class="sidebar-close" data-sidebar-close aria-label="{{ __('Close navigation') }}">
        @include('partials.icon', ['name' => 'close'])
    </button>

    <nav class="sidebar-nav" aria-label="{{ __('Primary') }}">
        <div class="sidebar-section">
            <p class="sidebar-section-title">{{ __('Overview') }}</p>
            <a class="nav-item {{ request()->routeIs('dashboard', 'role.dashboard') ? 'active' : '' }}"
               href="{{ route('role.dashboard', ['rolePath' => auth()->user()->roleSlug()]) }}">
                @include('partials.icon', ['name' => 'dashboard'])
                <span class="nav-label">{{ __('Dashboard') }}</span>
            </a>
        </div>

        <div class="sidebar-section">
            <p class="sidebar-section-title">{{ __('Records') }}</p>
            <a class="nav-item {{ request()->routeIs('complaints.*') ? 'active' : '' }}"
               href="{{ route('complaints.index') }}">
                @include('partials.icon', ['name' => 'complaints'])
                <span class="nav-label">{{ __('Complaints') }}</span>
            </a>
            @if(auth()->user()->hasCaseAccess())
                <a class="nav-item {{ request()->routeIs('cases.*') && request('status') !== 'pending_review' ? 'active' : '' }}"
                   href="{{ route('cases.index') }}">
                    @include('partials.icon', ['name' => 'cases'])
                    <span class="nav-label">{{ __('Cases') }}</span>
                </a>
            @endif
            @can('review-report')
                <a class="nav-item {{ request()->routeIs('cases.index') && request('status') === 'pending_review' ? 'active' : '' }}"
                   href="{{ route('cases.index', ['status' => 'pending_review']) }}">
                    @include('partials.icon', ['name' => 'reports'])
                    <span class="nav-label">{{ __('Pending Reviews') }}</span>
                </a>
            @endcan
        </div>

        @can('view-reports')
            <div class="sidebar-section">
                <p class="sidebar-section-title">{{ __('Reporting') }}</p>
                <a class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}"
                   href="{{ route('reports.summary') }}">
                    @include('partials.icon', ['name' => 'print'])
                    <span class="nav-label">{{ __('Summary Reports') }}</span>
                </a>
            </div>
        @endcan

        @can('view-audit-logs')
            <div class="sidebar-section">
                <p class="sidebar-section-title">{{ __('Oversight') }}</p>
                <a class="nav-item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}"
                   href="{{ route('audit-logs.index') }}">
                    @include('partials.icon', ['name' => 'audit'])
                    <span class="nav-label">{{ __('Audit Log') }}</span>
                </a>
            </div>
        @endcan

        <div class="sidebar-section">
            <p class="sidebar-section-title">{{ __('Administration') }}</p>
            @can('manage-staff')
                <a class="nav-item {{ request()->routeIs('staff.index', 'staff.create', 'staff.edit', 'staff.destroy', 'staff.toggle') ? 'active' : '' }}"
                   href="{{ route('staff.index') }}">
                    @include('partials.icon', ['name' => 'users'])
                    <span class="nav-label">{{ __('User Management') }}</span>
                </a>
            @endcan
            @can('manage-permissions')
                <a class="nav-item {{ request()->routeIs('permissions.*') ? 'active' : '' }}"
                   href="{{ route('permissions.index') }}">
                    @include('partials.icon', ['name' => 'shield'])
                    <span class="nav-label">{{ __('Permissions') }}</span>
                </a>
            @endcan
            <a class="nav-item {{ request()->routeIs('two-factor.*') ? 'active' : '' }}"
               href="{{ route('two-factor.show') }}">
                @include('partials.icon', ['name' => 'shield'])
                <span class="nav-label">{{ __('System Settings') }}</span>
            </a>
        </div>
    </nav>

</aside>

<div class="sidebar-overlay" data-sidebar-overlay aria-hidden="true"></div>
