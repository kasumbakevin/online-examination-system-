<?php
/** Layout header. Set $pageTitle before including. For public pages set $publicPage = true. */
$pageTitle = $pageTitle ?? 'Examination Portal';
$publicPage = $publicPage ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Muteesa I Royal University</title>
  <link href="<?= url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="<?= e(($publicPage ? 'public-page' : 'app-page') . (empty($bodyExtraClass) ? '' : ' ' . $bodyExtraClass)) ?>">
<?php if (!$publicPage) { include __DIR__ . '/navbar.php'; echo '<div class="app-shell">'; include __DIR__ . '/sidebar.php'; echo '<main class="app-main container-fluid py-4">'; } ?>
