<?php
$pageTitle = 'My profile';
$currentPage = 'profile';
$homeLook = true;
$place = 'home';

// readable date, e.g. "16 Dec 2026, 21:12"
function profile_date(?string $value, bool $withTime = true): string
{
    if ($value === null || $value === '') {
        return 'Not filled in';
    }
    $time = strtotime($value);
    if ($time === false) {
        return $value;
    }
    return date($withTime ? 'j M Y, H:i' : 'j M Y', $time);
}

$description = $user->getDescription();
if ($description === null || trim($description) === '') {
    $description = 'You have not introduced yourself yet.';
}

$facts = [['Email', $user->getEmail()], ['Member since', profile_date($user->getCreatedAt(), false)], ['Last login', profile_date($user->getDerniereConnexion())]];
if ($user->isPro()) {
    $facts[] = ['Specialty', speciality_label($user->getSpecialite())];
    $facts[] = ['City', (string) $user->getVille()];
    $facts[] = ['Phone', (string) $user->getTelephone()];
    $facts[] = ['Hours', substr((string) $user->getHoraireDebut(), 0, 5) . ' to ' . substr((string) $user->getHoraireFin(), 0, 5)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="hm" id="main">
  <?php render_flashes(); ?>
  <article class="hm-card">
    <div class="hm-card-top"><span>KHOTWA</span><span><?= e(role_label($user->getRole())) ?></span></div>
    <img src="<?= e(avatar_url($user->getPhoto())) ?>" alt="My photo">
    <div><h1><?= e($user->getUsername()) ?></h1>
      <dl><?php foreach ($facts as $f): ?><div><dt><?= e($f[0]) ?></dt><dd><?= e($f[1] !== '' ? $f[1] : 'Not filled in') ?></dd></div><?php endforeach; ?></dl></div>
    <?php if ($user->isPro()): ?><p class="hm-about"><?= nl2br(e($description)) ?></p><?php endif; ?>
  </article>
  <div class="or-acts hm-after"><a class="btn btn-primary" href="index.php?action=profile_edit">Edit my profile</a><a class="or-link" href="index.php?action=dashboard">Go to my space</a></div>
  <?php require __DIR__ . '/_logins.php'; ?>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
