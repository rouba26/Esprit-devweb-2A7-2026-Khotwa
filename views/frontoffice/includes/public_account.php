<?php
// buttons of the account in the menu of the public pages
// "Mon espace" goes to the back office for an admin
$spaceAction = 'dashboard';
if (get_value($_SESSION, 'role') === 'admin') {
    $spaceAction = 'admin';
}
if (empty($_SESSION['user_id'])): ?><a class="btn btn-sm" href="index.php?action=login">Login</a><a class="btn btn-sm btn-primary" href="index.php?action=register">Sign Up</a><?php else: ?><a class="btn btn-sm" href="index.php?action=<?= $spaceAction ?>">Mon espace</a><a class="btn btn-sm" href="index.php?action=profile">Mon profil</a><a class="btn btn-sm btn-primary" href="index.php?action=logout">Déconnexion</a><?php endif; ?>