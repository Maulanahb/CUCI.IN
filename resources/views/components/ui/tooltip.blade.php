@props([
    'standalone' => false,
])

<div
    id="cuciin-tooltip"
    role="tooltip"
    hidden
    class="fixed pointer-events-none z-[70] max-w-xs rounded-lg border border-brand-800/30 bg-brand-950 px-2.5 py-1.5 text-xs font-medium leading-snug text-white shadow-sm print:hidden"
></div>

@if ($standalone)
    <script>
        (function () {
            if (window.__cuciinTooltipInit) return;
            window.__cuciinTooltipInit = true;
            var active = null;
            var tip = document.getElementById('cuciin-tooltip');
            if (!tip) return;
            function hide() {
                tip.hidden = true;
                active = null;
            }
            function show(el) {
                var text = (el.getAttribute('data-tooltip') || '').trim();
                if (!text) return;
                active = el;
                tip.textContent = text;
                tip.hidden = false;
                var r = el.getBoundingClientRect();
                var tr = tip.getBoundingClientRect();
                var top = r.top - tr.height - 8;
                if (top < 8) top = r.bottom + 8;
                var left = Math.max(8, Math.min(r.left + (r.width - tr.width) / 2, window.innerWidth - tr.width - 8));
                tip.style.top = Math.round(top) + 'px';
                tip.style.left = Math.round(left) + 'px';
            }
            document.addEventListener('pointerover', function (e) {
                if (e.pointerType === 'touch' || !(e.target instanceof Element)) return;
                var el = e.target.closest('[data-tooltip]');
                if (el && el !== active) show(el);
            });
            document.addEventListener('pointerout', function (e) {
                if (!active) return;
                if (e.relatedTarget instanceof Element && active.contains(e.relatedTarget)) return;
                hide();
            });
            document.addEventListener('focusin', function (e) {
                if (!(e.target instanceof Element)) return;
                var el = e.target.closest('[data-tooltip]');
                if (el) show(el);
            });
            document.addEventListener('focusout', hide);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && active) {
                    e.stopPropagation();
                    hide();
                }
            }, true);
            window.addEventListener('scroll', hide, true);
            window.addEventListener('resize', hide);
        })();
    </script>
@endif
