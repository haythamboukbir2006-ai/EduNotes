<?php require_once __DIR__.'/bootstrap.php'; ?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>EduNotes</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"></head>
<body><nav class="navbar navbar-expand-lg navbar-dark"><div class="container"><a class="navbar-brand fw-bold" href="index.php">EduNotes</a><div class="navbar-nav ms-auto">
<?php if(user()): ?><span class="nav-link"><?=h(user()['prenom'].' '.user()['nom'])?> · <?=h(user()['role'])?></span><a class="nav-link" href="?page=dashboard">Dashboard</a><a class="nav-link" href="?page=logout">Déconnexion</a><?php endif;?>
</div></div></nav><main class="container py-4">
<?php if($f=get_flash()):?><div class="alert alert-success"><?=h($f)?></div><?php endif;?>
