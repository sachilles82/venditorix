@if($accentKey || $baseKey)
<style id="theme-vars">
    :root {
        @foreach($accentVarsLight as $prop => $value)
        {{ $prop }}: {{ $value }};
        @endforeach
        @if($baseKey && $baseKey !== 'zinc')
        @foreach(range(50, 950) as $shade)
        @if(in_array($shade, [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]))
        --color-zinc-{{ $shade }}: var(--color-{{ $baseKey }}-{{ $shade }});
        @endif
        @endforeach
        @endif
    }
    .dark {
        @foreach($accentVarsDark as $prop => $value)
        {{ $prop }}: {{ $value }};
        @endforeach
    }
</style>
@endif
<script>
    (function() {
        var theme = localStorage.getItem('venditorix-theme');
        if (!theme) return;
        try {
            var t = JSON.parse(theme);
            if (t.accent) Object.entries(t.accent).forEach(function(e) { document.documentElement.style.setProperty(e[0], e[1]); });
            if (t.base) Object.entries(t.base).forEach(function(e) { document.documentElement.style.setProperty(e[0], e[1]); });
        } catch(e) {}
    })();
</script>
