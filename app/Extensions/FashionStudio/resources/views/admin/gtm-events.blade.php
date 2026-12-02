@extends('panel.layout.settings', ['layout' => 'wide'])
@section('title', __('GTM Event Tester'))
@section('titlebar_actions', '')
@section('titlebar_subtitle', __('Manually trigger tracking events for Facebook Ads / GTM testing'))

@section('settings')
    <div x-data="gtmEventTester()">

        @if(! $enabled)
            <div class="alert alert-warning mb-4">
                <strong>{{ __('GTM Not Configured') }}</strong> —
                {{ __('No Google Container ID is set. Events will be queued but will not fire in the browser until GTM is configured in') }}
                <a href="{{ route('dashboard.admin.config.seo.index') }}">{{ __('SEO Settings') }}</a>.
            </div>
        @else
            <div class="alert alert-info mb-4">
                {{ __('GTM is active. Firing an event will queue it for your account. It will fire in the browser on your next page load — open the browser console or GTM Preview to confirm.') }}
            </div>
        @endif

        {{-- Success / error feedback --}}
        <div x-show="feedback" x-cloak class="alert mb-4" :class="feedbackType === 'success' ? 'alert-success' : 'alert-danger'" x-html="feedback"></div>

        @php
            $categories = collect($events)->groupBy('category');
        @endphp

        @foreach($categories as $category => $categoryEvents)
            <h3 class="mb-3 mt-4 text-[16px] font-semibold uppercase tracking-wide text-muted">{{ $category }}</h3>

            <div class="row mb-2">
                @foreach($categoryEvents as $event)
                    <div class="col-md-6 mb-3">
                        <x-card class="h-full" size="lg">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="mb-1 font-semibold">{{ $event['label'] }}</p>
                                    <p class="mb-0 text-sm text-muted">{{ $event['description'] }}</p>
                                    <code class="mt-1 block break-all text-xs text-primary">{{ $event['key'] }}</code>
                                </div>
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm flex-shrink-0"
                                    :disabled="firing === '{{ $event['key'] }}'"
                                    @click="fireEvent('{{ $event['key'] }}', '{{ $event['label'] }}')"
                                >
                                    <span x-show="firing !== '{{ $event['key'] }}'">{{ __('Fire') }}</span>
                                    <span x-show="firing === '{{ $event['key'] }}'">{{ __('Firing…') }}</span>
                                </button>
                            </div>
                        </x-card>
                    </div>
                @endforeach
            </div>
        @endforeach

        {{-- Event payload preview --}}
        <div x-show="lastPayload" x-cloak class="mt-4">
            <h4 class="mb-2 text-[14px] font-semibold">{{ __('Last Fired Payload') }}</h4>
            <pre class="rounded bg-foreground/5 p-4 text-xs" x-text="JSON.stringify(lastPayload, null, 2)"></pre>
        </div>
    </div>
@endsection

@push('script')
<script>
function gtmEventTester() {
    return {
        firing: null,
        feedback: null,
        feedbackType: 'success',
        lastPayload: null,

        async fireEvent(key, label) {
            this.firing = key;
            this.feedback = null;

            try {
                const res = await fetch('{{ route('dashboard.admin.config.gtm-test.fire') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ event: key }),
                });

                const data = await res.json();

                if (data.success) {
                    this.feedbackType = 'success';
                    this.feedback = data.message;
                    this.lastPayload = data.payload;

                    // Push directly to dataLayer so it fires immediately in this browser tab.
                    if (window.dataLayer && data.payload) {
                        window.dataLayer.push(data.payload);
                    }
                } else {
                    this.feedbackType = 'danger';
                    this.feedback = data.message ?? 'Failed to fire event.';
                }
            } catch (e) {
                this.feedbackType = 'danger';
                this.feedback = 'Request failed: ' + e.message;
            } finally {
                this.firing = null;
            }
        },
    };
}
</script>
@endpush
