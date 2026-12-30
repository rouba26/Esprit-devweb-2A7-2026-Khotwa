<?php
/* Shared top of the Awareness & Community pages (home look + the module's small menu).
   Expects $pageTitle and $comTab (campaigns, events, calendar, mine, organise). */
$homeLook = true;
$place = 'street';
$currentPage = 'events';
$comTab = $comTab ?? '';
$isOrganiser = in_array($_SESSION['role'] ?? '', ['professional', 'admin'], true);
$comLinks = ['campaigns' => ['campaigns', 'Posters'], 'events' => ['events', 'Events'], 'calendar' => ['calendar', 'Calendar'], 'mine' => ['my_events', 'My tickets']];
if ($isOrganiser) { $comLinks['organise'] = ['organized', 'Organise']; }

if (!function_exists('com_when')) {
    /** "Today", "Tomorrow", "In 5 days"… for upcoming events, '' otherwise. */
    function com_when(EventModel $e): string
    {
        $days = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($e->getDateEvent()))->format('%r%a');
        if ($days < 0 || EventController::state($e) === 'annule') { return ''; }
        return $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : 'In ' . $days . ' days');
    }
    /** "Ends in 5 days", "Starts in 12 days" for a campaign, '' when it is finished. */
    function com_span(CampaignModel $c): string
    {
        $today = strtotime('today');
        $n = static fn(string $d): int => (int) round((strtotime($d) - $today) / 86400);
        if ($c->getStatut() === 'planifiee') { $k = max(0, $n($c->getDateDebut())); return $k === 1 ? 'Starts tomorrow' : 'Starts in ' . $k . ' days'; }
        if ($c->getStatut() !== 'en_cours') { return ''; }
        $k = max(0, $n($c->getDateFin()));
        return $k === 0 ? 'Last day today' : ($k === 1 ? 'Ends tomorrow' : 'Ends in ' . $k . ' days');
    }
    function com_place(EventModel $e): string
    {
        return $e->isOnline() ? 'Online' : ($e->getVille() ?: $e->getLieu());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-street">
<?php require_once FRONT_INC . 'public_nav.php'; ?>
<main class="com" id="main">
  <nav class="pp-tabs com-tabs" aria-label="Awareness and community">
    <?php foreach ($comLinks as $key => [$tabAct, $tabLabel]): ?>
      <a href="index.php?action=<?= $tabAct ?>"<?= $comTab === $key ? ' aria-current="page"' : '' ?>><?= e($tabLabel) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php render_flashes(); ?>
