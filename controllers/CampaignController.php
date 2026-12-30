<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CampaignModel.php';

/** M6 · Campagnes : lecture publique + CRUD admin. Le statut est calculé selon les dates. */
class CampaignController
{
    /** Nombre de soutiens + soutien du membre connecté (paramètre :me). */
    private const SUPPORT_COLS = '(SELECT COUNT(*) FROM campaign_supports s WHERE s.campaign_id = c.id) AS nb_supports,
        EXISTS(SELECT 1 FROM campaign_supports s2 WHERE s2.campaign_id = c.id AND s2.user_id = :me) AS supported_by_me';

    private PDO $db;

    public function __construct() { $this->db = Database::getConnexion(); }

    public static function computeStatus(string $debut, string $fin): string
    {
        $today = date('Y-m-d');
        return $today < $debut ? 'planifiee' : ($today > $fin ? 'terminee' : 'en_cours');
    }

    private function hydrate(array $row): CampaignModel
    {
        $c = CampaignModel::fromArray($row);
        $c->setStatut(self::computeStatus($c->getDateDebut(), $c->getDateFin()));
        return $c;
    }

    public function findById(int $id): ?CampaignModel
    {
        $stmt = $this->db->prepare('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id) AS nb_events, ' . self::SUPPORT_COLS . ' FROM campaigns c WHERE c.id = :id LIMIT 1');
        $stmt->execute(['id' => $id, 'me' => (int) ($_SESSION['user_id'] ?? 0)]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    private function all(): array
    {
        $stmt = $this->db->prepare("SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id AND e.statut = 'publie') AS nb_events, " . self::SUPPORT_COLS . " FROM campaigns c ORDER BY c.date_debut DESC");
        $stmt->execute(['me' => (int) ($_SESSION['user_id'] ?? 0)]);
        $rows = $stmt->fetchAll();
        return array_map([$this, 'hydrate'], $rows);
    }

    // ---------- Front (public) ----------
    public function index(): void
    {
        $f = in_array(get_str('statut'), ['planifiee', 'en_cours', 'terminee'], true) ? get_str('statut') : '';
        $campaigns = array_values(array_filter($this->all(), fn(CampaignModel $c) => $f === '' || $c->getStatut() === $f));
        render_view('frontoffice/community/campaigns', compact('campaigns', 'f'));
    }

    public function show(): void
    {
        $c = $this->findById((int) get_str('id'));
        if (!$c) { not_found(); }
        $events = (new EventController())->byCampaign($c->getId());
        render_view('frontoffice/community/campaign', ['campaign' => $c, 'events' => $events]);
    }

    /** « I support this » : ajoute ou retire le soutien du membre (campagne en cours ou planifiée). */
    public function support(): void
    {
        UserController::requireAuth();
        $id = (int) post_str('id');
        require_csrf_post('campaign', ['id' => $id]);
        $c = $this->findById($id);
        if (!$c) { flash('error', 'Campaign not found.'); redirect('campaigns'); }
        $back = post_str('from') === 'list' ? ['campaigns', []] : ['campaign', ['id' => $id]];
        $me = (int) $_SESSION['user_id'];
        if ($c->isSupportedByMe()) {
            $this->db->prepare('DELETE FROM campaign_supports WHERE campaign_id = :c AND user_id = :u')->execute(['c' => $id, 'u' => $me]);
            flash('success', 'You no longer support this campaign.');
        } elseif ($c->getStatut() === 'terminee') {
            flash('warning', 'This campaign is over, thank you for your interest.');
        } else {
            $this->db->prepare('INSERT IGNORE INTO campaign_supports (campaign_id, user_id) VALUES (:c, :u)')->execute(['c' => $id, 'u' => $me]);
            app_log($me, 'm6_campaign_support', '#' . $id);
            flash('success', 'Thank you for your support!');
        }
        redirect($back[0], $back[1]);
    }

    public function manage(): void
    {
        UserController::requireRole('professional', 'admin');
        render_view('frontoffice/community/manage_campaigns', ['campaigns' => $this->all()]);
    }

    public function create(): void { $this->form(false, false); }
    public function edit(): void   { $this->form(false, true); }

    // ---------- Back (admin) ----------
    public function adminList(): void
    {
        UserController::requireRole('admin');
        render_view('backoffice/community/campaigns', ['campaigns' => $this->all()]);
    }

    public function adminCreate(): void { $this->form(true, false); }
    public function adminEdit(): void   { $this->form(true, true); }

    private function form(bool $back, bool $editing): void
    {
        if ($back) { UserController::requireRole('admin'); } else { UserController::requireRole('professional', 'admin'); }
        $dest = $back ? 'admin_campaigns' : 'manage_campaigns';
        $campaign = null;
        if ($editing) {
            $campaign = $this->findById((int) get_str('id'));
            if (!$campaign) { flash('error', 'Campaign not found.'); redirect($dest); }
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->processSave($campaign);
            if (!$errors) { flash('success', $editing ? 'Campaign updated.' : 'Campaign created.'); redirect($dest); }
        }
        render_view(($back ? 'backoffice' : 'frontoffice') . '/community/campaign_form', compact('campaign', 'errors'));
    }

    private function processSave(?CampaignModel $existing): array
    {
        if (!UserController::checkCsrf()) { return ['Invalid security token.']; }
        $titre = post_str('titre'); $desc = post_str('description');
        $d1 = post_str('date_debut'); $d2 = post_str('date_fin'); $goal = post_str('support_goal');
        $err = [];
        if ($goal === '') { $goal = '100'; }
        if (!ctype_digit($goal) || (int) $goal < 1 || (int) $goal > 100000) { $err[] = 'Supporter goal: a whole number between 1 and 100,000.'; }
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) { $err[] = 'Title: 3 to 150 characters.'; }
        if (mb_strlen($desc) > 2000) { $err[] = 'Description: 2000 characters maximum.'; }
        if (!valid_date($d1) || !valid_date($d2)) {
            $err[] = 'Invalid dates.';
        } elseif ($d2 < $d1) {
            $err[] = 'The end date must be on or after the start date.';
        } elseif ($existing) {
            $q = $this->db->prepare('SELECT COUNT(*) FROM events WHERE campaign_id = :c AND (date_event < :a OR date_event > :b)');
            $q->execute(['c' => $existing->getId(), 'a' => $d1, 'b' => $d2]);
            if ((int) $q->fetchColumn() > 0) { $err[] = 'Some events of this campaign fall outside the new period.'; }
        }
        $newImage = null;
        if (!$err) {
            [$newImage, $imgErr] = upload_image($_FILES['image'] ?? [], $existing ? $existing->getImage() : null);
            if ($imgErr) { $err[] = $imgErr; }
        }
        if ($err) { return $err; }

        $c = $existing ?? new CampaignModel();
        $c->setTitre($titre);
        $c->setDescription($desc !== '' ? $desc : null);
        $c->setDateDebut($d1);
        $c->setDateFin($d2);
        $c->setSupportGoal((int) $goal);
        if ($newImage !== null) {
            $c->setImage($newImage);
        } elseif ($existing && !empty($_POST['remove_image'])) {
            delete_image($c->getImage());
            $c->setImage(null);
        }
        if ($existing) {
            $stmt = $this->db->prepare('UPDATE campaigns SET titre = :t, description = :d, image = :i, date_debut = :a, date_fin = :b, support_goal = :g WHERE id = :id');
            $stmt->execute(['t' => $c->getTitre(), 'd' => $c->getDescription(), 'i' => $c->getImage(), 'a' => $d1, 'b' => $d2, 'g' => $c->getSupportGoal(), 'id' => $c->getId()]);
            app_log((int) $_SESSION['user_id'], 'm6_campaign_update', '#' . $c->getId() . ' ' . $titre);
        } else {
            $stmt = $this->db->prepare('INSERT INTO campaigns (titre, description, image, date_debut, date_fin, support_goal) VALUES (:t, :d, :i, :a, :b, :g)');
            $stmt->execute(['t' => $c->getTitre(), 'd' => $c->getDescription(), 'i' => $c->getImage(), 'a' => $d1, 'b' => $d2, 'g' => $c->getSupportGoal()]);
            app_log((int) $_SESSION['user_id'], 'm6_campaign_create', '#' . $this->db->lastInsertId() . ' ' . $titre);
        }
        return [];
    }

    /** Règle choisie : on refuse de supprimer une campagne qui contient encore des événements. */
    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        require_csrf_post('admin_campaigns');
        $c = $this->findById((int) post_str('id'));
        if (!$c) { flash('error', 'Campaign not found.'); redirect('admin_campaigns'); }
        if ($c->getNbEvents() > 0) {
            flash('error', 'This campaign has ' . $c->getNbEvents() . ' event(s): delete them first.');
            redirect('admin_campaigns');
        }
        delete_image($c->getImage());
        $this->db->prepare('DELETE FROM campaigns WHERE id = :id')->execute(['id' => $c->getId()]);
        app_log((int) $_SESSION['user_id'], 'm6_campaign_delete', '#' . $c->getId() . ' ' . $c->getTitre());
        flash('success', 'Campaign deleted.');
        redirect('admin_campaigns');
    }
}
