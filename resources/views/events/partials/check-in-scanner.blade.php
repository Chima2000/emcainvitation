<div class="emca-scanner-panel">
    <div class="emca-scanner-stage" data-scanner-stage>
        <video data-scanner playsinline muted hidden></video>
        <div class="emca-scanner-placeholder" data-scanner-placeholder>
            <i class="fi fi-rr-qrcode" aria-hidden="true"></i>
            <span>{{ __('Hold the QR in the frame') }}</span>
        </div>
        <div class="emca-scanner-frame" aria-hidden="true">
            <span class="emca-scanner-corner emca-scanner-corner-top-left"></span>
            <span class="emca-scanner-corner emca-scanner-corner-top-right"></span>
            <span class="emca-scanner-corner emca-scanner-corner-bottom-left"></span>
            <span class="emca-scanner-corner emca-scanner-corner-bottom-right"></span>
        </div>
        <span class="emca-scanner-line" data-scanner-line hidden></span>
        <div class="emca-scanner-verdict" data-scanner-verdict hidden>
            <i class="fi" data-scanner-icon aria-hidden="true"></i>
        </div>
    </div>

    <p class="emca-scanner-status small mb-0" role="status" aria-live="polite" data-scanner-status hidden></p>

    <div class="emca-scanner-controls">
        <x-button
            type="button"
            class="btn-sm"
            aria-pressed="false"
            data-scanner-start
            data-scanner-start-label="{{ __('Open camera') }}"
            data-scanner-stop-label="{{ __('Close camera') }}"
            data-scanner-insecure="{{ __('Open this site with https to use the camera, or type the card number.') }}"
            data-scanner-denied="{{ __('Allow the camera, or type the card number.') }}"
            data-scanner-looking="{{ __('Point the camera at the invitation code.') }}"
        >
            <i class="fi fi-rr-camera" aria-hidden="true"></i>
            <span data-scanner-label>{{ __('Open camera') }}</span>
        </x-button>

        <x-field name="code" label="{{ __('Card number or code') }}" class="mb-0">
            <x-input class="form-control-sm" name="code" data-check-in-code value="{{ old('code') }}" autocomplete="off" required />
        </x-field>

        <x-button variant="secondary" class="btn-sm">
            <i class="fi fi-rr-check me-1" aria-hidden="true"></i>{{ __('Check in') }}
        </x-button>
    </div>
</div>
