<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EventModel.php';

/** M6 · Événements : liste/filtres, calendrier, inscription, organisateur, admin, stats. */
class EventController
{
    private const PER_PAGE = 9;
    private const ADMIN_PER_PAGE = 10;
    private const SELECT = 'SELECT e.*, c.titre AS campaign_titre, u.username AS organisateur_nom
                            FROM events e JOIN campaigns c ON c.id = e.campaign_id JOIN users u ON u.id = e.organisateur_id';

    private PDO $db;

    public function __construct() { $this->db = Database::getConnexion(); }

    // ---------- Outils ----------
    /** État affiché : annule / passe / complet / ouvert. */
    public static function state(EventModel $e): string
    {
        if ($e->getStatut() === 'annule') { return 'annule'; }
        if (strtotime($e->getDateEvent() . ' ' . $e->getHeure()) < time()) { return 'passe'; }
        if ($e->getNbInscrits() >= $e->getCapacite()) { return 'complet'; }
        return 'ouvert';
    }

    public function findById(int $id): ?EventModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? EventModel::fromArray($row) : null;
    }

    public function byCampaign(int $campaignId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.campaign_id = :c ORDER BY e.date_event ASC, e.heure ASC');
        $stmt->execute(['c' => $campaignId]);
        return array_map(fn(array $r) => EventModel::fromArray($r), $stmt->fetchAll());
    }

    private function allCampaigns(): array
    {
        return $this->db->query('SELECT id, titre, date_debut, date_fin FROM campaigns ORDER BY date_debut DESC')->fetchAll();
    }

    private function queryEvents(array $where, array $params, string $order, int $page, int $per): array
    {
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->prepare('SELECT COUNT(*) FROM events e' . $w);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $stmt = $this->db->prepare(self::SELECT . $w . " ORDER BY $order LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->bindValue('lim', $per, PDO::PARAM_INT);
        $stmt->bindValue('off', ($page - 1) * $per, PDO::PARAM_INT);
        $stmt->execute();
        return [array_map(fn(array $r) => EventModel::fromArray($r), $stmt->fetchAll()), $total];
    }

    /** Ownership : admin, ou organisateur propriétaire de l'événement. */
    private function assertOwner(EventModel $e): void
    {
        if (($_SESSION['role'] ?? '') !== 'admin' && $e->getOrganisateurId() !== (int) $_SESSION['user_id']) { forbidden(); }
    }

    // ---------- Front : lecture publique ----------
    public function index(): void
    {
        $f = [
            'campaign' => (int) get_str('campaign'),
            'ville'    => get_str('ville'),
            'when'     => in_array(get_str('when'), ['a_venir', 'passes', 'tous'], true) ? get_str('when') : 'a_venir',
            'page'     => max(1, (int) get_str('page')),
        ];
        $where = ["e.statut = 'publie'"]; $params = [];
        if ($f['campaign'] > 0) { $where[] = 'e.campaign_id = :c'; $params['c'] = $f['campaign']; }
        if ($f['ville'] !== '') { $where[] = 'e.ville = :v'; $params['v'] = $f['ville']; }
        if ($f['when'] === 'a_venir') { $where[] = 'TIMESTAMP(e.date_event, e.heure) >= :now'; $params['now'] = date('Y-m-d H:i:s'); }
        if ($f['when'] === 'passes')  { $where[] = 'TIMESTAMP(e.date_event, e.heure) < :now';  $params['now'] = date('Y-m-d H:i:s'); }
        $order = $f['when'] === 'passes' ? 'e.date_event DESC, e.heure DESC' : 'e.date_event ASC, e.heure ASC';
        [$events, $total] = $this->queryEvents($where, $params, $order, $f['page'], self::PER_PAGE);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $villes = $this->db->query("SELECT DISTINCT ville FROM events WHERE ville IS NOT NULL AND ville <> '' ORDER BY ville")->fetchAll(PDO::FETCH_COLUMN);
        $campaigns = $this->allCampaigns();
        render_view('frontoffice/community/events', compact('events', 'total', 'pages', 'f', 'villes', 'campaigns'));
    }

    public function show(): void
    {
        $e = $this->findById((int) get_str('id'));
        if (!$e) { not_found(); }
        $registered = false;
        if (UserController::isAuthenticated()) {
            $q = $this->db->prepare('SELECT 1 FROM event_registrations WHERE event_id = :e AND user_id = :u');
            $q->execute(['e' => $e->getId(), 'u' => (int) $_SESSION['user_id']]);
            $registered = (bool) $q->fetchColumn();
        }
        $days = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($e->getDateEvent()))->format('%r%a');
        $canManage = UserController::isAuthenticated()
            && in_array($_SESSION['role'] ?? '', ['professional', 'admin'], true)
            && (($_SESSION['role'] ?? '') === 'admin' || $e->getOrganisateurId() === (int) $_SESSION['user_id']);
        render_view('frontoffice/community/event', compact('e', 'registered', 'days', 'canManage'));
    }

    /** Calendrier mensuel généré côté serveur (aucune librairie, compatible CSP). */
    public function calendar(): void
    {
        $month = get_str('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) { $month = date('Y-m'); }
        $first = new DateTimeImmutable($month . '-01');
        $daysInMonth = (int) $first->format('t');
        $offset = (int) $first->format('N') - 1;
        $stmt = $this->db->prepare("SELECT id, titre, date_event, heure FROM events WHERE statut = 'publie' AND date_event BETWEEN :a AND :b ORDER BY date_event, heure");
        $stmt->execute(['a' => $month . '-01', 'b' => $month . '-' . sprintf('%02d', $daysInMonth)]);
        $byDay = [];
        foreach ($stmt->fetchAll() as $r) { $byDay[$r['date_event']][] = $r; }
        $prev = $first->modify('-1 month')->format('Y-m');
        $next = $first->modify('+1 month')->format('Y-m');
        $label = MONTHS_FR[$first->format('m')] . ' ' . $first->format('Y');
        render_view('frontoffice/community/calendar', compact('month', 'daysInMonth', 'offset', 'byDay', 'prev', 'next', 'label'));
    }

    // ---------- Front : inscription ----------
    /** Visiteur : on mémorise l'événement voulu, puis retour dessus après connexion. */
    public function loginRedirect(): void
    {
        $id = (int) get_str('id');
        if (UserController::isAuthenticated()) { redirect('event', ['id' => $id]); }
        if ($id > 0) { $_SESSION['return_event'] = $id; }
        flash('warning', "Connecte-toi (ou crée un compte) pour t'inscrire : tu reviendras sur l'événement.");
        redirect('login');
    }

    public function register(): void
    {
        UserController::requireAuth();
        require_csrf_post('events');
        $id = (int) post_str('id');
        $db = $this->db;
        try {
            $db->beginTransaction();
            $st = $db->prepare('SELECT * FROM events WHERE id = :id FOR UPDATE');   // verrou : deux personnes, dernière place
            $st->execute(['id' => $id]);
            $row = $st->fetch();
            $err = null;
            if (!$row) {
                $err = 'Événement introuvable.';
            } elseif ($row['statut'] !== 'publie') {
                $err = 'Cet événement est annulé.';
            } elseif (strtotime($row['date_event'] . ' ' . $row['heure']) < time()) {
                $err = 'Cet événement est déjà passé.';
            } elseif ((int) $row['nb_inscrits'] >= (int) $row['capacite']) {
                $err = 'Désolé, cet événement est complet.';
            } else {
                $q = $db->prepare('SELECT 1 FROM event_registrations WHERE event_id = :e AND user_id = :u');
                $q->execute(['e' => $id, 'u' => (int) $_SESSION['user_id']]);
                if ($q->fetchColumn()) {
                    $err = 'Tu es déjà inscrit(e).';
                } else {
                    $db->prepare('INSERT INTO event_registrations (event_id, user_id) VALUES (:e, :u)')->execute(['e' => $id, 'u' => (int) $_SESSION['user_id']]);
                    $db->prepare('UPDATE events SET nb_inscrits = nb_inscrits + 1 WHERE id = :id')->execute(['id' => $id]);
                }
            }
            if ($err) {
                $db->rollBack();
                flash('error', $err);
            } else {
                $db->commit();
                app_log((int) $_SESSION['user_id'], 'm6_event_register', '#' . $id);
                flash('success', 'Inscription confirmée !');
            }
        } catch (Throwable $ex) {
            if ($db->inTransaction()) { $db->rollBack(); }
            error_log($ex->getMessage());
            flash('error', "Une erreur est survenue, réessaie.");
        }
        redirect('event', ['id' => $id]);
    }

    public function unregister(): void
    {
        UserController::requireAuth();
        require_csrf_post('my_events');
        $id = (int) post_str('id');
        $e = $this->findById($id);
        if (!$e) { flash('error', 'Événement introuvable.'); redirect('my_events'); }
        if (self::state($e) === 'passe') { flash('error', 'Cet événement est passé.'); redirect('my_events'); }
        $this->db->beginTransaction();
        $del = $this->db->prepare('DELETE FROM event_registrations WHERE event_id = :e AND user_id = :u');
        $del->execute(['e' => $id, 'u' => (int) $_SESSION['user_id']]);
        if ($del->rowCount() > 0) {
            $this->db->prepare('UPDATE events SET nb_inscrits = GREATEST(nb_inscrits - 1, 0) WHERE id = :id')->execute(['id' => $id]);
            app_log((int) $_SESSION['user_id'], 'm6_event_unregister', '#' . $id);
            flash('success', 'Inscription annulée.');
        }
        $this->db->commit();
        redirect(post_str('from') === 'list' ? 'my_events' : 'event', post_str('from') === 'list' ? [] : ['id' => $id]);
    }

    public function mine(): void
    {
        UserController::requireAuth();
        $stmt = $this->db->prepare(self::SELECT . ' JOIN event_registrations r ON r.event_id = e.id WHERE r.user_id = :me ORDER BY e.date_event ASC, e.heure ASC');
        $stmt->execute(['me' => (int) $_SESSION['user_id']]);
        $upcoming = []; $past = [];
        foreach ($stmt->fetchAll() as $r) {
            $e = EventModel::fromArray($r);
            if (self::state($e) === 'passe') { $past[] = $e; } else { $upcoming[] = $e; }
        }
        render_view('frontoffice/community/my_events', compact('upcoming', 'past'));
    }

    // ---------- Front : organisateur (professionnel validé ou admin) ----------
    public function organized(): void
    {
        UserController::requireRole('professional', 'admin');
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.organisateur_id = :me ORDER BY e.date_event DESC, e.heure DESC');
        $stmt->execute(['me' => (int) $_SESSION['user_id']]);
        $events = array_map(fn(array $r) => EventModel::fromArray($r), $stmt->fetchAll());
        render_view('frontoffice/community/organized', compact('events'));
    }

    public function create(): void { $this->formAction(false, false); }
    public function edit(): void   { $this->formAction(false, true); }
    public function adminCreate(): void { $this->formAction(true, false); }
    public function adminEdit(): void   { $this->formAction(true, true); }

    private function formAction(bool $back, bool $editing): void
    {
        if ($back) { UserController::requireRole('admin'); } else { UserController::requireRole('professional', 'admin'); }
        $dest = $back ? 'admin_events' : 'organized';
        $event = null;
        if ($editing) {
            $event = $this->findById((int) get_str('id'));
            if (!$event) { flash('error', 'Événement introuvable.'); redirect($dest); }
            $this->assertOwner($event);
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->processSave($event);
            if (!$errors) { flash('success', $editing ? 'Événement modifié.' : 'Événement créé.'); redirect($dest); }
        }
        render_view(($back ? 'backoffice' : 'frontoffice') . '/community/event_form', ['event' => $event, 'errors' => $errors, 'campaigns' => $this->allCampaigns()]);
    }

    private function processSave(?EventModel $ex): array
    {
        if (!UserController::checkCsrf()) { return ['Jeton de sécurité invalide.']; }
        $cid = (int) post_str('campaign_id'); $titre = post_str('titre'); $desc = post_str('description');
        $date = post_str('date_event'); $heure = post_str('heure'); $lieu = post_str('lieu'); $ville = post_str('ville'); $cap = post_str('capacite');
        $err = [];
        $camp = (new CampaignController())->findById($cid);
        if (!$camp) { $err[] = 'Choisis une campagne.'; }
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) { $err[] = 'Titre : 3 à 150 caractères.'; }
        if (mb_strlen($desc) > 2000) { $err[] = 'Description : 2000 caractères maximum.'; }
        if (mb_strlen($lieu) < 2 || mb_strlen($lieu) > 150) { $err[] = 'Lieu : 2 à 150 caractères.'; }
        if (mb_strlen($ville) > 100) { $err[] = 'Ville : 100 caractères maximum.'; }
        $dOk = valid_date($date); $hOk = valid_time($heure);
        if (!$dOk) { $err[] = 'Date invalide.'; }
        if (!$hOk) { $err[] = 'Heure invalide (HH:MM).'; }
        if ($dOk && $camp && ($date < $camp->getDateDebut() || $date > $camp->getDateFin())) {
            $err[] = "L'événement doit tomber dans la période de la campagne (" . fmt_date($camp->getDateDebut()) . ' → ' . fmt_date($camp->getDateFin()) . ').';
        }
        if ($dOk && $hOk) {
            $changed = !$ex || $date !== $ex->getDateEvent() || substr($heure, 0, 5) !== substr($ex->getHeure(), 0, 5);
            if ($changed && strtotime("$date $heure") < time()) { $err[] = 'La date et l\'heure ne peuvent pas être dans le passé.'; }
        }
        if (!ctype_digit($cap) || (int) $cap < 1 || (int) $cap > 10000) {
            $err[] = 'Capacité : un nombre entier entre 1 et 10 000.';
        } elseif ($ex && (int) $cap < $ex->getNbInscrits()) {
            $err[] = 'La capacité ne peut pas être inférieure au nombre d\'inscrits (' . $ex->getNbInscrits() . ').';
        }
        if ($ex && $ex->getStatut() === 'annule') { $err[] = 'Un événement annulé ne peut plus être modifié.'; }
        if ($err) { return $err; }

        $p = ['c' => $cid, 't' => $titre, 'd' => $desc !== '' ? $desc : null, 'dt' => $date, 'h' => $heure, 'l' => $lieu, 'v' => $ville !== '' ? $ville : null, 'cap' => (int) $cap];
        if ($ex) {
            $p['id'] = $ex->getId();
            $this->db->prepare('UPDATE events SET campaign_id = :c, titre = :t, description = :d, date_event = :dt, heure = :h, lieu = :l, ville = :v, capacite = :cap WHERE id = :id')->execute($p);
            app_log((int) $_SESSION['user_id'], 'm6_event_update', '#' . $ex->getId() . ' ' . $titre);
        } else {
            $p['o'] = (int) $_SESSION['user_id'];   // l'organisateur vient toujours de la session
            $this->db->prepare('INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id) VALUES (:c, :t, :d, :dt, :h, :l, :v, :cap, :o)')->execute($p);
            app_log((int) $_SESSION['user_id'], 'm6_event_create', '#' . $this->db->lastInsertId() . ' ' . $titre);
        }
        return [];
    }

    public function cancel(): void
    {
        UserController::requireRole('professional', 'admin');
        $back = post_str('from') === 'admin' && ($_SESSION['role'] ?? '') === 'admin';
        $dest = $back ? 'admin_events' : 'organized';
        require_csrf_post($dest);
        $e = $this->findById((int) post_str('id'));
        if (!$e) { flash('error', 'Événement introuvable.'); redirect($dest); }
        $this->assertOwner($e);
        if ($e->getStatut() === 'annule') { flash('warning', 'Cet événement est déjà annulé.'); redirect($dest); }
        $this->db->prepare("UPDATE events SET statut = 'annule' WHERE id = :id")->execute(['id' => $e->getId()]);
        $q = $this->db->prepare('SELECT u.email, u.username FROM event_registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = :e');
        $q->execute(['e' => $e->getId()]);
        $n = 0;
        foreach ($q->fetchAll() as $r) {
            log_mail($r['email'], 'Khotwa - Événement annulé', "Bonjour {$r['username']},\nL'événement « {$e->getTitre()} » du " . fmt_date($e->getDateEvent()) . " a été annulé par l'organisateur.");
            $n++;
        }
        app_log((int) $_SESSION['user_id'], 'm6_event_cancel', '#' . $e->getId() . ' ' . $e->getTitre());
        flash('success', "Événement annulé ($n inscrit(s) prévenu(s)).");
        redirect($dest);
    }

    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        require_csrf_post('admin_events');
        $e = $this->findById((int) post_str('id'));
        if ($e) {
            $this->db->prepare('DELETE FROM events WHERE id = :id')->execute(['id' => $e->getId()]);
            app_log((int) $_SESSION['user_id'], 'm6_event_delete', '#' . $e->getId() . ' ' . $e->getTitre());
            flash('success', 'Événement supprimé.');
        }
        redirect('admin_events');
    }

    // ---------- Inscrits (pseudos seulement) ----------
    private function registrantRows(int $eventId): array
    {
        $st = $this->db->prepare('SELECT u.username, r.created_at FROM event_registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = :e ORDER BY r.id');
        $st->execute(['e' => $eventId]);
        return $st->fetchAll();
    }

    private function registrantsView(bool $back): void
    {
        if ($back) { UserController::requireRole('admin'); } else { UserController::requireRole('professional', 'admin'); }
        $e = $this->findById((int) get_str('id'));
        if (!$e) { flash('error', 'Événement introuvable.'); redirect($back ? 'admin_events' : 'organized'); }
        $this->assertOwner($e);
        $rows = $this->registrantRows($e->getId());
        render_view(($back ? 'backoffice' : 'frontoffice') . '/community/registrants', compact('e', 'rows'));
    }

    public function registrants(): void { $this->registrantsView(false); }
    public function adminRegistrants(): void { $this->registrantsView(true); }

    public function export(): void
    {
        UserController::requireRole('professional', 'admin');
        $e = $this->findById((int) get_str('id'));
        if (!$e) { flash('error', 'Événement introuvable.'); redirect('organized'); }
        $this->assertOwner($e);
        $rows = $this->registrantRows($e->getId());
        app_log((int) $_SESSION['user_id'], 'm6_event_export', '#' . $e->getId() . ' ' . count($rows) . ' lignes');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="khotwa_inscrits_event' . $e->getId() . '_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Evenement', 'Pseudo', 'Inscrit le'], ';', '"', '\\');
        foreach ($rows as $r) {
            fputcsv($out, array_map([$this, 'csvSafe'], [$e->getTitre(), $r['username'], $r['created_at']]), ';', '"', '\\');
        }
        fclose($out);
        exit;
    }

    private function csvSafe($v): string
    {
        $v = (string) $v;
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    // ---------- Back : liste admin + stats ----------
    public function adminList(): void
    {
        UserController::requireRole('admin');
        $f = [
            'q'        => get_str('q'),
            'campaign' => (int) get_str('campaign'),
            'statut'   => in_array(get_str('statut'), ['publie', 'annule'], true) ? get_str('statut') : '',
            'page'     => max(1, (int) get_str('page')),
        ];
        $where = []; $params = [];
        if ($f['q'] !== '') { $where[] = 'e.titre LIKE :q'; $params['q'] = '%' . addcslashes($f['q'], '%_\\') . '%'; }
        if ($f['campaign'] > 0) { $where[] = 'e.campaign_id = :c'; $params['c'] = $f['campaign']; }
        if ($f['statut'] !== '') { $where[] = 'e.statut = :s'; $params['s'] = $f['statut']; }
        [$events, $total] = $this->queryEvents($where, $params, 'e.date_event DESC, e.heure DESC', $f['page'], self::ADMIN_PER_PAGE);
        $pages = max(1, (int) ceil($total / self::ADMIN_PER_PAGE));
        $campaigns = $this->allCampaigns();
        render_view('backoffice/community/events', compact('events', 'total', 'pages', 'f', 'campaigns'));
    }

    public function adminStats(): void
    {
        UserController::requireRole('admin');
        $one = fn(string $sql): int => (int) $this->db->query($sql)->fetchColumn();
        $months = [];
        for ($i = 5; $i >= 0; $i--) { $months[date('Y-m', strtotime("first day of -$i month"))] = 0; }
        $q = $this->db->query("SELECT DATE_FORMAT(date_event, '%Y-%m') m, COUNT(*) c FROM events
                               WHERE statut = 'publie' AND date_event >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                               GROUP BY DATE_FORMAT(date_event, '%Y-%m')");
        foreach ($q as $r) { if (isset($months[$r['m']])) { $months[$r['m']] = (int) $r['c']; } }
        $cap = $one("SELECT COALESCE(SUM(capacite), 0) FROM events WHERE statut = 'publie'");
        $ins = $one("SELECT COALESCE(SUM(nb_inscrits), 0) FROM events WHERE statut = 'publie'");
        $stats = [
            'campaigns' => $one('SELECT COUNT(*) FROM campaigns'),
            'en_cours'  => $one('SELECT COUNT(*) FROM campaigns WHERE CURDATE() BETWEEN date_debut AND date_fin'),
            'events'    => $one("SELECT COUNT(*) FROM events WHERE statut = 'publie'"),
            'annules'   => $one("SELECT COUNT(*) FROM events WHERE statut = 'annule'"),
            'inscrits'  => $one('SELECT COUNT(*) FROM event_registrations'),
            'fill'      => $cap > 0 ? (int) round($ins / $cap * 100) : 0,
            'months'    => $months,
            'top'       => $this->db->query("SELECT titre, nb_inscrits, capacite, ROUND(nb_inscrits / capacite * 100) AS taux FROM events WHERE statut = 'publie' ORDER BY taux DESC, nb_inscrits DESC LIMIT 5")->fetchAll(),
        ];
        render_view('backoffice/community/stats', compact('stats'));
    }
}
