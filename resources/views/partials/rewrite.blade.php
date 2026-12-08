<?php
$rewrites = [];
foreach (\App\Item::ofType('tag')->whereNotNull('description')->with('children')->get() as $tag) {
    $config = $tag->getconfig();
    if (! empty($config->when) && ! empty($config->rules)) {
        $rewrites[] = ['when' => $config->when, 'rules' => $config->rules, 'urls' => $tag->children->pluck('url')->unique()->values()];
    }
}
?>
@if(count($rewrites) > 0)
<script id="tag-rewrites">
    // "On the LAN" = the dashboard itself was opened on a private, loopback or link-local address or a local name.
    // Tailscale's addresses (100.64.0.0/10, fd7a:115c:a1e0::/48) are not the LAN.
    (function (tags) {
        var host = location.hostname.replace(/^\[|\]$/g, '').toLowerCase();
        var lan = !/^fd7a:115c:a1e0:/.test(host) && /^(localhost$|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|169\.254\.|::1$|f[cd][0-9a-f]{2}:|fe80:)/.test(host)
            || /\.(local|lan|internal|home\.arpa)$/.test(host);
        function rewrite(link) {
            var url = link.getAttribute('href');
            if (!url || link.dataset.rewritten) return;
            link.dataset.rewritten = '1';
            tags.some(function (tag) {
                if ((tag.when === 'lan') !== lan || tag.urls.indexOf(url) === -1) return false;
                return tag.rules.split(/\r?\n/).some(function (line) {
                    var rule = line.split('=>').map(function (part) { return part.trim(); });
                    if (rule.length !== 2 || !rule[0] || url.indexOf(rule[0]) === -1) return false;
                    link.setAttribute('href', url.replace(rule[0], rule[1]));
                    return true;
                });
            });
        }
        document.querySelectorAll('.item-container a.link').forEach(rewrite);
        // Links built elsewhere (the quick launcher) are rewritten as they are clicked.
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a[href]');
            if (link) rewrite(link);
        }, true);
    })(@json($rewrites));
</script>
@endif
