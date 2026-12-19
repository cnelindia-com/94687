{{--
    Credits this generation will use, shown inside a Generate button.
    Usage: @include('fashion-studio::components.credit-pill', ['credits' => $generateCredits])
    Kept 20px tall (the height of the button's text line) so the button keeps its normal height.
--}}
@if (isset($credits) && $credits !== null)
    @php($credits = (int) $credits)
    <span
        aria-hidden="true"
        style="display:inline-block;width:1px;height:16px;margin:0 4px;background:currentColor;opacity:.3"
    ></span>
    <span
        class="rounded-full bg-primary-foreground/15 font-medium"
        style="display:inline-flex;align-items:center;gap:4px;height:20px;padding:0 10px;font-size:12px;line-height:20px;white-space:nowrap"
    >
        <x-tabler-bolt
            class="fill-current"
            style="width:12px;height:12px"
        />
        {{ $credits }} {{ $credits === 1 ? __('Credit') : __('Credits') }}
    </span>
@endif
