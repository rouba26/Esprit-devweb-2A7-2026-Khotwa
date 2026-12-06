<?php
$currentPage=$currentPage??''; $role=$_SESSION['role']??null; $logged=!empty($_SESSION['user_id']);
$active=fn(string $p):string=>$currentPage===$p?'active':'';
?>
<header class="header"><div class="container nav">
<a class="logo" href="index.php?action=home"><img src="img/logo.svg" alt="" width="32" height="32"><span>Khotwa</span></a>
<button class="burger" type="button" aria-label="Menu" data-nav-toggle>☰</button>
<nav class="nav-links" id="nav-links">
<?php if($logged && $role==='user'): ?>
<a class="nav-link <?= $active('profile') ?>" href="index.php?action=profile">Mon profil</a>
<a class="nav-link <?= $active('medical_network') ?>" href="index.php?action=my_appointments">Mes rendez-vous</a>
<a class="nav-link" href="index.php?action=medical_network">Prendre un rendez-vous</a>
<?php elseif($logged && $role==='professional'): ?>
<a class="nav-link <?= $active('profile') ?>" href="index.php?action=profile">Mon profil</a>
<a class="nav-link <?= $active('medical_network') ?>" href="index.php?action=professional_appointments">Mes rendez-vous</a>

<a class="nav-link <?= $active('consultations') ?>" href="index.php?action=my_consultations">Mes consultations</a>
<?php elseif(!$logged): ?>
<a class="nav-link <?= $active('home') ?>" href="index.php?action=home">Accueil</a>
<a class="nav-link" href="index.php?action=info&page=medical-network">Medical Network</a>
<a class="nav-link <?= $active('register') ?>" href="index.php?action=register&amp;type=professional">Devenir partenaire</a>
<?php endif; ?>
</nav>
<div class="nav-cta">
<?php if($logged && in_array($role,['user','professional'],true)): ?>


<?php endif; ?>
<?php if($logged): ?>
<?php if($role==='admin'): ?><a class="btn btn-ghost" href="index.php?action=admin">Back Office</a><?php endif; ?>
<a class="nav-link nav-user" href="index.php?action=profile"><?= e($_SESSION['username']??'') ?></a>
<a class="btn btn-primary" href="index.php?action=logout">Déconnexion</a>
<?php else: ?><a class="btn btn-ghost <?= $active('login') ?>" href="index.php?action=login">Connexion</a><a class="btn btn-primary" href="index.php?action=register">S'inscrire</a><?php endif; ?>
</div></div></header>
