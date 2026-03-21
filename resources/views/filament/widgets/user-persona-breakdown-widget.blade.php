<section class="sabo-bo-widget">
    <div class="sabo-bo-widget__header">
        <div>
            <p class="sabo-bo-widget__eyebrow">{{ __('backoffice.dashboard.widgets.personas.eyebrow') }}</p>
            <h3 class="sabo-bo-widget__title">{{ __('backoffice.dashboard.widgets.personas.heading') }}</h3>
        </div>
        <div class="sabo-bo-widget__total">
            <span>{{ __('backoffice.dashboard.widgets.personas.total') }}</span>
            <strong>{{ number_format($totalSegmentedUsers) }}</strong>
        </div>
    </div>

    <div class="sabo-persona-widget">
        <article class="sabo-persona-widget__stat">
            <div class="sabo-persona-widget__labels">
                <span>{{ __('backoffice.dashboard.widgets.personas.delivery') }}</span>
                <strong>{{ number_format($deliveryUsers) }}</strong>
            </div>
            <div class="sabo-persona-widget__bar">
                <span style="width: {{ $deliveryShare }}%"></span>
            </div>
            <small>{{ $deliveryShare }}%</small>
        </article>

        <article class="sabo-persona-widget__stat sabo-persona-widget__stat--business">
            <div class="sabo-persona-widget__labels">
                <span>{{ __('backoffice.dashboard.widgets.personas.business') }}</span>
                <strong>{{ number_format($businessUsers) }}</strong>
            </div>
            <div class="sabo-persona-widget__bar">
                <span style="width: {{ $businessShare }}%"></span>
            </div>
            <small>{{ $businessShare }}%</small>
        </article>
    </div>
</section>
