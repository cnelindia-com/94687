@extends('panel.layout.settings', ['layout' => 'wide'])
@section('title', __('Fashion Studio Settings'))
@section('titlebar_actions', '')
@section('titlebar_subtitle', __('Configure Fashion Studio video generation settings'))

@section('settings')
    <form
        method="post"
        action="{{ route('dashboard.admin.fashion-studio.settings.update') }}"
        id="settings_form"
        enctype="multipart/form-data"
    >
        @csrf
        <h3 class="mb-[25px] text-[20px]">{{ __('Video Generation Settings') }}</h3>
        <div class="row">
            <x-card
                class="mb-3 max-md:text-center"
                size="lg"
            >
                <div class="col-md-12">
                    <div class="mb-3">
                        <label class="form-label">{{ __('Default Video Model') }}</label>
                        <select
                            class="form-select"
                            id="fashion-studio-video-default-model"
                            name="fashion-studio-video-default-model"
                        >
                            @foreach ($videoModels as $value => $label)
                                <option
                                    value="{{ $value }}"
                                    @selected($currentVideoModel === $value)
                                >{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-alert class="mt-2">
                            <p>
                                {{ __('Select the default AI model used for image-to-video generation in Fashion Studio.') }}
                            </p>
                        </x-alert>
                    </div>
                </div>
            </x-card>
        </div>
        <button
            class="btn btn-primary w-full"
            type="submit"
        >
            {{ __('Save') }}
        </button>
    </form>

    <div class="row mt-4">
        <div class="col-md-12">
            <x-card class="mb-3" size="lg">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h5 class="mb-1">{{ __('GTM / Facebook Ads Event Tester') }}</h5>
                        <p class="mb-0 text-muted">{{ __('Manually trigger tracking events (purchase, signup, etc.) to test Facebook Ads integration.') }}</p>
                    </div>
                    <a href="{{ route('dashboard.admin.config.gtm-test.index') }}" class="btn btn-secondary">
                        {{ __('Open Event Tester') }}
                    </a>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ custom_theme_url('/assets/js/panel/settings.js') }}"></script>
@endpush
