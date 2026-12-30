# Module M6 · Awareness & Community (Campaign + Event)

## 1. Copier les fichiers (nouveaux, rien à fusionner)
Copie le contenu du dossier dans la racine du projet (`khotwa-final/`) en **remplaçant** les fichiers vides :
- `models/CampaignModel.php`, `models/EventModel.php`
- `controllers/CampaignController.php`, `controllers/EventController.php`
- `config/helpers_community.php`, `js/community.js`
- `views/frontoffice/community/*`, `views/backoffice/community/*`
- `database/m6_community.sql` → à exécuter dans phpMyAdmin (une seule fois) puis coller à la fin de `database/khotwa.sql`

## 2. Petites modifications dans les fichiers partagés (faire `git pull` avant, commit + push tout de suite)

### index.php
Après `require_once __DIR__ . '/controllers/UserController.php';` ajouter :
```php
require_once __DIR__ . '/config/helpers_community.php';
require_once __DIR__ . '/controllers/CampaignController.php';
require_once __DIR__ . '/controllers/EventController.php';
$campaign = new CampaignController();
$event    = new EventController();
```
Dans le `case 'info':` juste après le test `is_string(...)`/`in_array(...)` (avant le `require`), ajouter :
```php
if ($infoPage === 'community') { redirect('campaigns'); }
```
Avant le `default:` du switch ajouter :
```php
    // ----- M6 · Awareness & Community -----
    case 'campaigns':               $campaign->index();            break;
    case 'campaign':                $campaign->show();             break;
    case 'events':                  $event->index();               break;
    case 'event':                   $event->show();                break;
    case 'calendar':                $event->calendar();            break;
    case 'event_login':             $event->loginRedirect();       break;
    case 'event_register':          $event->register();            break;
    case 'event_unregister':        $event->unregister();          break;
    case 'my_events':               $event->mine();                break;
    case 'organized':               $event->organized();           break;
    case 'event_create':            $event->create();              break;
    case 'event_edit':              $event->edit();                break;
    case 'event_cancel':            $event->cancel();              break;
    case 'event_registrants':       $event->registrants();         break;
    case 'event_export':            $event->export();              break;
    case 'admin_campaigns':         $campaign->adminList();        break;
    case 'admin_campaign_create':   $campaign->adminCreate();      break;
    case 'admin_campaign_edit':     $campaign->adminEdit();        break;
    case 'admin_campaign_delete':   $campaign->adminDelete();      break;
    case 'admin_events':            $event->adminList();           break;
    case 'admin_event_create':      $event->adminCreate();         break;
    case 'admin_event_edit':        $event->adminEdit();           break;
    case 'admin_event_delete':      $event->adminDelete();         break;
    case 'admin_event_registrants': $event->adminRegistrants();    break;
    case 'admin_community_stats':   $event->adminStats();          break;
```
(attention : `$user`, `$campaign`, `$event` sont des noms de variables du routeur ; les vues ont leurs propres variables, pas de conflit.)

### controllers/UserController.php
1. `private static function checkCsrf()` → `public static function checkCsrf()` (déjà prévu dans le plan de l'équipe).
2. Dans `login()`, remplacer `if (!$errors) { redirect('dashboard'); }` par :
```php
if (!$errors) {
    $ev = (int) ($_SESSION['return_event'] ?? 0);   // M6 : retour sur l'événement voulu
    unset($_SESSION['return_event']);
    if ($ev > 0) { redirect('event', ['id' => $ev]); }
    redirect('dashboard');
}
```

### views/frontoffice/includes/navbar.php
- Visiteur : remplacer `<a class="nav-link soon" href="#" title="Bientôt">Événements</a>` par
  `<a class="nav-link <?= $active('events') ?>" href="index.php?action=events">Événements</a>`
- Connecté (non admin) : ajouter après « Communauté » le même lien `Événements`.
- Professionnel : ajouter (dans le `if ($logged ...)`) `<?php if ($role === 'professional'): ?><a class="nav-link" href="index.php?action=organized">Mes événements organisés</a><?php endif; ?>`

### views/backoffice/includes/sidebar.php
Remplacer la ligne `<a class="soon" href="#">M6 · Awareness</a>` par :
```php
<a class="<?= $on('campaigns') ?>" href="index.php?action=admin_campaigns">M6 · Campagnes</a>
<a class="<?= $on('events') ?>" href="index.php?action=admin_events">M6 · Événements</a>
<a class="<?= $on('stats') ?>" href="index.php?action=admin_community_stats">M6 · Statistiques</a>
```

### css/front.css
Coller le contenu de `css/front_m6_append.css` à la fin.

### Dashboard utilisateur (optionnel)
Dans `views/frontoffice/user/dashboard.php`, ajouter une carte
`<a class="card link" href="index.php?action=my_events"><h3>Mes événements</h3><p>Tes inscriptions.</p></a>`.

## 3. Rôles / sécurité (règles d'or du PDF)
| Page | Protection |
|---|---|
| Lecture campagnes / événements / calendrier | publique |
| Inscription / désinscription | `requireAuth()` + POST + CSRF, capacité revérifiée dans une transaction (`FOR UPDATE`) |
| Créer / modifier / annuler / inscrits / CSV | `requireRole('professional','admin')` + ownership (`organisateur_id = session`, sauf admin) |
| Back (campagnes, événements, stats) | `requireRole('admin')` |

L'organisateur vient toujours de la session ; seuls les pseudos sont affichés/exportés.

## 4. À valider avec le professeur
- La table `event_registrations` (inscriptions) : sans elle on ne peut pas savoir qui est inscrit, ni empêcher la double inscription.
- Suppression d'une campagne : choix fait = refusée tant qu'elle contient des événements.
- « Professionnel validé » : le login bloque déjà les pros non validés.
