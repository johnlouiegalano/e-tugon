<meta name="description" content="e-Tugon: Official community service request and real-time ticket tracking portal for Barangay Dahican, City of Mati, Davao Oriental.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="e-Tugon • Barangay Dahican">
<meta property="og:title" content="@yield('og_title', 'e-Tugon — Barangay Dahican Community Service Portal')">
<meta property="og:description" content="Report non-emergency barangay concerns, pin locations, and track live ticket updates from Barangay Dahican staff and Tanod.">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/barangay-dahican-hall.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="e-Tugon — Barangay Dahican Community Service Portal">
<meta name="twitter:description" content="Report non-emergency barangay concerns and track live ticket updates in Barangay Dahican, City of Mati.">
<meta name="twitter:image" content="{{ asset('images/barangay-dahican-hall.jpg') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#1A2F65">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="e-Tugon">
<link rel="apple-touch-icon" href="{{ asset('images/etugon-icon-192.png') }}">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
