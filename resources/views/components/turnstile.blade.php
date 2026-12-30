@props([
    'action' => 'general',
    'id' => 'turnstile-'.uniqid(),
])

@php
    $turnstile = app(\App\Services\Security\TurnstileService::class);
    $enabled = $turnstile->isEnabled();
    $siteKey = $turnstile->siteKey();
@endphp

@if ($enabled && $siteKey)
    @once
        @push('head')
            <script>
                window.tipPinguTurnstileLoaded = function () {
                    document.querySelectorAll('.cf-turnstile:not([data-widget-id])').forEach((widget) => {
                        widget.dataset.widgetId = window.turnstile.render(widget, {
                            sitekey: widget.dataset.sitekey,
                            theme: widget.dataset.theme,
                            action: widget.dataset.action,
                            language: widget.dataset.language,
                            retry: widget.dataset.retry,
                            'retry-interval': widget.dataset.retryInterval,
                            'refresh-expired': widget.dataset.refreshExpired,
                            size: widget.dataset.size,
                        });
                    });
                };
                window.resetTurnstile = function (selector) {
                    const widget = document.querySelector(selector);
                    const widgetId = widget?.dataset.widgetId;
                    if (!widgetId || !window.turnstile) return false;
                    window.turnstile.reset(widgetId);
                    return true;
                };
            </script>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=tipPinguTurnstileLoaded&amp;render=explicit" async defer></script>
        @endpush
    @endonce

    <div class="sk-turnstile-wrap flex flex-col items-center gap-1.5 py-1">
        <div
            id="{{ $id }}"
            class="cf-turnstile"
            data-sitekey="{{ $siteKey }}"
            data-theme="dark"
            data-action="{{ $action }}"
            data-language="id"
            data-retry="auto"
            data-retry-interval="8000"
            data-refresh-expired="auto"
            data-size="flexible"
        ></div>
        @error('cf-turnstile-response')
            <p role="alert" class="text-xs text-[#FF8A93]">{{ $message }}</p>
        @enderror
    </div>
@elseif ($enabled && app()->environment('production'))
    <div role="alert" class="rounded-xl border border-sk-danger/45 bg-sk-red/15 px-3.5 py-2.5 text-center text-xs text-[#FF8A93]">
        Verifikasi keamanan CAPTCHA belum dikonfigurasi oleh administrator.
    </div>
@elseif ($enabled)
    <div class="rounded-xl border border-dashed border-sk-border bg-sk-bg/70 px-3 py-2 text-center text-[11px] text-sk-muted">
        Cloudflare Turnstile siap diaktifkan — tambahkan <span class="font-mono text-sk-secondary">TURNSTILE_SITE_KEY</span> &amp; <span class="font-mono text-sk-secondary">TURNSTILE_SECRET_KEY</span> di <span class="font-mono text-sk-secondary">.env</span>.
    </div>
@endif
