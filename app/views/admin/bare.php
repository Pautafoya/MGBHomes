<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Site admin — MGB Custom Homes</title>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,200..700&amp;family=Inter:wght@400;500;600&amp;display=swap">
<link rel="icon" href="<?= e(url('assets/img/logo.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</head>
<body class="bare">
<!-- data: <?= DATA_OUTSIDE ? 'outside the web folder' : 'inside the web folder' ?> -->
<?= $content ?>
</body>
</html>
