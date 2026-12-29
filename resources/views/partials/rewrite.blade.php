<?php
$rewrites = [];
foreach (\App\Item::ofType('tag')->whereNotNull('description')->with('children')->get() as $tag) {
    $config = $tag->getconfig();
    if (! empty($config->when) && ! empty($config->rules)) {
        $rewrites[] = ['when' => $config->when, 'rules' => $config->rules, 'urls' => $tag->children->pluck('url')->unique()->values()];
    }
}
$labels = ['lan' => __('app.apps.rewrite_at_lan'), 'remote' => __('app.apps.rewrite_at_remote')];
?>
@if(count($rewrites) > 0)
<script id="tag-rewrites">
    // "On the LAN" = the dashboard itself was opened on a private, loopback or link-local address or a local name.
    // Tailscale's addresses (100.64.0.0/10, fd7a:115c:a1e0::/48) are not the LAN.
    (function (tags, labels) {
        var host = location.hostname.replace(/^\[|\]$/g, '').toLowerCase();
        var lan = !/^fd7a:115c:a1e0:/.test(host) && /^(localhost$|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.|::1$|f[cd][0-9a-f]{2}:|fe80:)/.test(host)
            || /\.(local|lan|internal|home\.arpa)$/.test(host);
        // The switch button overrides that for this browser tab: the address says nothing about where you are when a
        // public name is opened at home.
        var key = 'tag-rewrites-lan', chosen = null;
        try { chosen = sessionStorage.getItem(key); } catch (e) {}
        var detected = lan;
        if (chosen !== null) lan = chosen === '1';
        function rewrite(link) {
            var url = link.dataset.url || link.getAttribute('href');
            if (!url) return;
            var target = url;
            tags.some(function (tag) {
                if ((tag.when === 'lan') !== lan || tag.urls.indexOf(url) === -1) return false;
                return tag.rules.split(/\r?\n/).some(function (line) {
                    var rule = line.split('=>').map(function (part) { return part.trim(); });
                    if (rule.length !== 2 || !rule[0] || url.indexOf(rule[0]) === -1) return false;
                    target = url.replace(rule[0], rule[1]);
                    return true;
                });
            });
            if (target === link.getAttribute('href')) return;
            link.dataset.url = url;
            link.setAttribute('href', target);
        }
        var tiles = document.querySelectorAll('.item-container a.link');
        tiles.forEach(rewrite);
        // Links built elsewhere (the quick launcher) are rewritten as they are clicked.
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a[href]');
            if (link) rewrite(link);
        }, true);

        var bar = document.getElementById('config-buttons');
        if (!bar || !tiles.length) return;
        var button = document.createElement('a');
        button.id = 'rewrite-switch';
        button.className = 'config';
        button.href = '#';
        button.setAttribute('role', 'button');
        button.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path/></svg><div class="tooltip left"></div>';
        function show() {
            // A house for the LAN, a globe for elsewhere; coloured while it differs from what the address says.
            button.querySelector('path').setAttribute('d', lan
                ? 'M3 11 12 3l9 8M5 9.5V21h14V9.5M10 21v-6h4v6'
                : 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM3 12h18M12 3c5 5 5 13 0 18M12 3c-5 5-5 13 0 18');
            button.style.color = lan === detected ? '' : '#ffc107';
            button.lastChild.textContent = lan ? labels.lan : labels.remote;
            button.setAttribute('aria-label', button.lastChild.textContent);
        }
        button.addEventListener('click', function (event) {
            event.preventDefault();
            lan = !lan;
            try {
                if (lan === detected) sessionStorage.removeItem(key);
                else sessionStorage.setItem(key, lan ? '1' : '0');
            } catch (e) {}
            tiles.forEach(rewrite);
            show();
            button.blur();
        });
        show();
        bar.insertBefore(button, bar.firstChild);
    })(@json($rewrites), @json($labels));
</script>
@endif
