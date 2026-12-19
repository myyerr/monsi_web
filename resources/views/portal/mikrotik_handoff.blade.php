<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Menyambungkan ke Wi-Fi Lab...</title>
</head>
<body onload="document.getElementById('mikrotikForm').submit();" style="font-family:sans-serif;padding:2rem;text-align:center;">
    <p>Menyambungkan ke MikroTik Hotspot...</p>
    <form id="mikrotikForm" method="POST" action="{{ $linkLoginOnly }}">
        <input type="hidden" name="username" value="{{ $username }}">
        <input type="hidden" name="password" value="{{ $password }}">
        <input type="hidden" name="dst" value="{{ $linkOrig }}">
        <input type="hidden" name="popup" value="true">
        <noscript><button type="submit">Lanjutkan</button></noscript>
    </form>
</body>
</html>
