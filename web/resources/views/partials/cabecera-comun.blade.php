<link rel="icon" type="image/jpeg" href="{{ asset('img/escudo.jpg') }}">
<meta name="theme-color" content="#861117">
<script>
    (() => {
        const guardado = localStorage.getItem('tema');
        const tema = guardado || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', tema);
        document.documentElement.setAttribute('data-estilo', localStorage.getItem('estilo') || 'cristal');
        document.documentElement.style.setProperty('--fondo-app', 'url("{{ asset('img/fondo-titulares.jpg') }}")');
    })();
</script>
