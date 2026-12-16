<div
    class="customer-toast customer-toast--{{ $type }}{{ $message !== '' ? ' is-visible' : '' }}"
    data-toast
    @isset($duration)
        data-duration="{{ $duration }}"
    @endisset
    role="{{ $type === 'warning' ? 'alert' : 'status' }}"
    aria-live="{{ $type === 'warning' ? 'assertive' : 'polite' }}"
    @if ($message === '') hidden @endif
>
    <svg class="customer-toast-icon customer-toast-success-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="9"></circle>
        <path d="m8 12 2.5 2.5L16 9"></path>
    </svg>
    <svg class="customer-toast-icon customer-toast-warning-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="9"></circle>
        <path d="M12 8v4m0 4h.01"></path>
    </svg>
    <p data-toast-message>{{ $message }}</p>
</div>
