<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#F6F5F2">
<title><?= e($titulo ?? '') ?> · Planner</title>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('/icono/32')) ?>?v=<?= version_icono() ?>">
<link rel="apple-touch-icon" href="<?= e(url('/icono/180')) ?>?v=<?= version_icono() ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<meta name="apple-mobile-web-app-title" content="Planner">
<link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>?v=<?= VERSION_APP ?>">
</head>
<body class="simple">
<main class="tarjeta tarjeta--estrecha">
  <div class="marca">Planner</div>
  <?= $contenido ?>
</main>
</body>
</html>
