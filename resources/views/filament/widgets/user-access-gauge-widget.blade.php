<section class="sabo-bo-widget" style="--sabo-gauge-value: {{ $activePercentage }}%;">
    <div class="sabo-bo-widget__header">
        <div>
            <p class="sabo-bo-widget__eyebrow">{{ __('backoffice.dashboard.widgets.user_access.eyebrow') }}</p>
            <h3 class="sabo-bo-widget__title">{{ __('backoffice.dashboard.widgets.user_access.heading') }}</h3>
        </div>
        <div class="sabo-bo-widget__total">
            <span>{{ __('backoffice.dashboard.widgets.user_access.total') }}</span>
            <strong>{{ number_format($totalUsers) }}</strong>
        </div>
    </div>

    <div class="sabo-gauge-widget">
        <div class="sabo-gauge-widget__dial">
            <div class="sabo-gauge-widget__core">
                <strong>{{ $activePercentage }}%</strong>
                <span>{{ __('backoffice.dashboard.widgets.user_access.active_ratio') }}</span>
            </div>
        </div>

        <div class="sabo-gauge-widget__legend">
            <article class="sabo-gauge-widget__stat">
                <span class="sabo-gauge-widget__stat-label">{{ __('backoffice.dashboard.widgets.user_access.active') }}</span>
                <strong>{{ number_format($activeUsers) }}</strong>
            </article>
            <article class="sabo-gauge-widget__stat sabo-gauge-widget__stat--danger">
                <span class="sabo-gauge-widget__stat-label">{{ __('backoffice.dashboard.widgets.user_access.restricted') }}</span>
                <strong>{{ number_format($restrictedUsers) }}</strong>
            </article>
        </div>
    </div>
</section>
