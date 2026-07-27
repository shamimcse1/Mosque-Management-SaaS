{{-- Navigation shimmer + top progress bar. Self-contained (no build step). --}}
<style>
    /* Unify form-control sizing to one modern scale (text-sm + consistent padding),
       so labeled inputs and inline inputs render at the same height everywhere.
       `.mm-app input` (0,1,1) outranks both the @tailwindcss/forms element base and inline `text-sm`. */
    .mm-app input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]):not([type=color]),
    .mm-app select,
    .mm-app textarea {
        font-size: .875rem;
        line-height: 1.25rem;
    }
    .mm-app input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]):not([type=color]),
    .mm-app textarea {
        padding: .5rem .75rem;
    }
    /* Selects keep the plugin's right padding for the dropdown chevron. */
    .mm-app select {
        padding-top: .5rem;
        padding-bottom: .5rem;
        padding-inline-start: .75rem;
    }

    /* Unify the form focus accent to emerald across old & new inputs. */
    .mm-app input:not([type=checkbox]):not([type=radio]):focus,
    .mm-app select:focus, .mm-app textarea:focus {
        border-color: #10b981 !important;
        --tw-ring-color: rgba(16,185,129,.45) !important;
        box-shadow: 0 0 0 3px rgba(16,185,129,.25) !important;
        outline: none;
    }
    .mm-app [type=checkbox]:checked, .mm-app [type=radio]:checked { background-color: #059669; border-color: #059669; }

    @keyframes mm-shimmer { 100% { transform: translateX(100%); } }
    .mm-sk { position: relative; overflow: hidden; background: #e8ebf0; border-radius: 8px; }
    .mm-sk::after { content: ''; position: absolute; inset: 0; transform: translateX(-100%);
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.65), transparent);
        animation: mm-shimmer 1.4s infinite; }

    #mm-loading { position: fixed; inset: 0; z-index: 60; background: #f8fafc; display: none; padding: 28px 32px; overflow: hidden; }
    #mm-loading.mm-show { display: block; }
    @media (min-width: 1024px) { #mm-loading { left: 16rem; } }

    #mm-bar { position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 70;
        background: linear-gradient(90deg, #059669, #14b8a6); box-shadow: 0 0 8px rgba(16,185,129,.6);
        transition: width .3s ease, opacity .3s ease; opacity: 0; }
    @media (min-width: 1024px) { #mm-bar { left: 16rem; } }
</style>

<div id="mm-bar"></div>

<div id="mm-loading" aria-hidden="true">
    <div class="mm-sk" style="height:22px;width:180px;margin-bottom:24px;"></div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:24px;">
        <div class="mm-sk" style="height:96px;"></div>
        <div class="mm-sk" style="height:96px;"></div>
        <div class="mm-sk" style="height:96px;"></div>
    </div>
    <div class="mm-sk" style="height:16px;width:100%;margin-bottom:14px;"></div>
    <div class="mm-sk" style="height:14px;width:92%;margin-bottom:12px;"></div>
    <div class="mm-sk" style="height:14px;width:96%;margin-bottom:12px;"></div>
    <div class="mm-sk" style="height:14px;width:88%;margin-bottom:12px;"></div>
    <div class="mm-sk" style="height:14px;width:94%;margin-bottom:12px;"></div>
    <div class="mm-sk" style="height:14px;width:70%;"></div>
</div>

<script>
    (function () {
        var overlay = document.getElementById('mm-loading');
        var bar = document.getElementById('mm-bar');
        var timer, safety;

        function start() {
            overlay.classList.add('mm-show');
            bar.style.opacity = '1';
            bar.style.width = '35%';
            clearTimeout(timer);
            timer = setTimeout(function () { bar.style.width = '75%'; }, 250);
            // Safety: never leave the shimmer stuck (e.g. file downloads that don't navigate).
            clearTimeout(safety);
            safety = setTimeout(stop, 10000);
        }
        function stop() {
            overlay.classList.remove('mm-show');
            bar.style.width = '0';
            bar.style.opacity = '0';
            clearTimeout(timer); clearTimeout(safety);
        }

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a');
            if (!a) return;
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#' || a.target === '_blank' || a.hasAttribute('download')) return;
            if (href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0 || href.indexOf('javascript:') === 0) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            if (a.origin && a.origin !== location.origin) return;
            start();
        }, true);

        // Show while a normal (non-download) form navigates.
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (f.getAttribute('target') === '_blank') return;
            start();
        }, true);

        // Restore when returning via back/forward cache.
        window.addEventListener('pageshow', stop);
    })();
</script>
