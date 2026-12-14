<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rumah Batik Wijaya</title>
<style>
body{font-family:system-ui,sans-serif;max-width:960px;margin:0 auto;padding:16px;color:#2b2118;background:#fbf8f3}
a{color:#8a5a12}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px}
.card{background:#fff;border:1px solid #e8dfd0;border-radius:8px;padding:12px}.card img{width:100%;aspect-ratio:1;object-fit:cover}
input{width:100%;box-sizing:border-box;padding:8px;margin:4px 0 12px}
button{background:#8a5a12;color:#fff;border:0;border-radius:6px;padding:10px 18px;cursor:pointer}.err{color:#a00}
</style>
</head>
<body>
<h1><a href="{{ route('toko.index') }}">Rumah Batik Wijaya</a></h1>
@yield('isi')
</body>
</html>
