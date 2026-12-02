<div class="staff-toast @if ($message !== '') is-visible @endif" data-toast role="alert" aria-live="assertive" @if ($message === '') hidden @endif>
    <svg class="staff-toast-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 3 2.8 19a1.5 1.5 0 0 0 1.3 2.2h15.8a1.5 1.5 0 0 0 1.3-2.2L12 3Z"></path>
        <path d="M12 9v4"></path>
        <path d="M12 17h.01"></path>
    </svg>
    <p data-toast-message>{{ $message }}</p>
    <button class="staff-toast-close" type="button" aria-label="Tutup notifikasi" data-toast-close>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="m18 6-12 12M6 6l12 12"></path>
        </svg>
    </button>
</div>
