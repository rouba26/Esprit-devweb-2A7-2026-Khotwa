# M4 · Intégration (6 petites modifications dans des fichiers existants)

Dans ce dépôt, l'intégration du code (routes, contrôleurs et liens front-office) est déjà effectuée. Pour activer les groupes de soutien sur une installation, exécuter `database/m4_support.sql` une fois dans la base `khotwa_final`.

Copier les dossiers `models/ controllers/ views/ css/ js/ database/` du ZIP à la racine du projet, puis :

## 1. controllers/UserController.php  (1 mot)
```php
-    private static function checkCsrf(): bool
+    public static function checkCsrf(): bool
```

## 2. index.php  (routes)
Avec les autres `require_once` :
```php
require_once __DIR__ . '/controllers/SupportGroupController.php';
require_once __DIR__ . '/controllers/PostController.php';
```
Après `$user = new UserController();` :
```php
$support = new SupportGroupController();
$posts   = new PostController();
```
Dans le `switch`, avant `default:` :
```php
    // ---- M4 · Emotional & Social Support ----
    case 'support_groups':             $support->index();           break;
    case 'support_group':              $support->show();            break;
    case 'post_create':                $posts->create();            break;
    case 'post_edit':                  $posts->edit();              break;
    case 'post_delete':                $posts->delete();            break;
    case 'post_report':                $posts->report();            break;
    case 'support_mine':               $posts->mine();              break;
    case 'support_capsules':           $posts->capsules();          break;
    case 'support_futur':              $posts->futur();             break;
    case 'admin_support_groups':       $support->adminList();       break;
    case 'admin_support_group_create': $support->adminCreate();     break;
    case 'admin_support_group_edit':   $support->adminEdit();       break;
    case 'admin_support_group_toggle': $support->adminToggle();     break;
    case 'admin_support_group_delete': $support->adminDelete();     break;
    case 'admin_support_stats':        $support->adminStats();      break;
    case 'admin_support_moderation':   $posts->adminModeration();   break;
    case 'admin_post_decision':        $posts->adminDecision();     break;
```

## 3. views/backoffice/includes/sidebar.php
Remplacer `<a class="soon" href="#">M4 · Emotional Support</a>` par :
```php
      <a class="<?= $on('support_groups') ?>" href="index.php?action=admin_support_groups">♥ M4 · Groupes de soutien</a>
      <a class="<?= $on('support_moderation') ?>" href="index.php?action=admin_support_moderation">⚑ M4 · Modération</a>
      <a class="<?= $on('support_stats') ?>" href="index.php?action=admin_support_stats">▥ M4 · Statistiques</a>
```

## 4. views/frontoffice/includes/navbar.php
Connecté (non admin) : remplacer `<a class="nav-link soon" href="#" title="Bientôt">Communauté</a>` par
```php
<a class="nav-link <?= $active('community') ?>" href="index.php?action=support_groups">Communauté</a>
```
Visiteur : ajouter la même ligne dans le bloc `elseif (!$logged)`, avant « Devenir partenaire ».

## 5. views/frontoffice/includes/public_nav.php  (page d'accueil)
Après le lien « Prevention » :
```php
<li><a class="nav-link" href="index.php?action=support_groups">Community</a></li>
```

## 6. database/khotwa.sql
Coller le contenu de `database/m4_support.sql` à la fin (ou l'exécuter seul dans phpMyAdmin, une seule fois).

Optionnel : remplacer `views/frontoffice/info/emotional-support.php` par `patches/emotional-support.php` (ajoute le bouton « Visit the community »).
