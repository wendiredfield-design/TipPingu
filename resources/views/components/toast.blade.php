<div
    id="sk-toast-container"
    aria-live="polite"
    aria-atomic="false"
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2.5 sm:right-6 sm:bottom-6"
></div>
<script>
(() => {
    if (window.tpNotify) return;
    window.tpNotify = (message, type = 'info') => {
        const container = document.getElementById('sk-toast-container');
        if (!container || !message) return;
        const styles = {
            success: 'border-emerald-500/50 bg-[#0D1A13]/95 text-emerald-200',
            error: 'border-sk-red-bright/60 bg-[#210C0E]/95 text-[#FF9BA3]',
            warning: 'border-sk-pending/50 bg-[#1E1A0D]/95 text-[#FDE047]',
            info: 'border-sk-border bg-[#151518]/95 text-sk-text',
        };
        const el = document.createElement('div');
        el.setAttribute('role', 'status');
        el.className = 'pointer-events-auto rounded-xl border px-4 py-3 text-xs font-medium shadow-xl backdrop-blur-md transition-all duration-300 ' + (styles[type] || styles.info);
        el.style.opacity = '0';
        el.style.transform = 'translateY(10px)';
        el.textContent = String(message);
        container.appendChild(el);
        requestAnimationFrame(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        });
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            setTimeout(() => el.remove(), 300);
        }, 4200);
    };
})();
</script>
