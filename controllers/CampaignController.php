<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CampaignModel.php';

/** M6 · Campagnes : lecture publique + CRUD admin. Le statut est calculé selon les dates. */
class CampaignController
{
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
        $stmt = $this->db->prepare('SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id) AS nb_events FROM campaigns c WHERE c.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    private function all(): array
    {
        $rows = $this->db->query("SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.campaign_id = c.id AND e.statut = 'publie') AS nb_events FROM campaigns c ORDER BY c.date_debut DESC")->fetchAll();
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
            if (!$campaign) { flash('error', 'Campagne introuvable.'); redirect($dest); }
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->processSave($campaign);
            if (!$errors) { flash('success', $editing ? 'Campagne modifiée.' : 'Campagne créée.'); redirect($dest); }
        }
        render_view(($back ? 'backoffice' : 'frontoffice') . '/community/campaign_form', compact('campaign', 'errors'));
    }

    private function processSave(?CampaignModel $existing): array
    {
        if (!UserController::checkCsrf()) { return ['Jeton de sécurité invalide.']; }
        $titre = post_str('titre'); $desc = post_str('description');
        $d1 = post_str('date_debut'); $d2 = post_str('date_fin');
        $err = [];
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) { $err[] = 'Titre : 3 à 150 caractères.'; }
        if (mb_strlen($desc) > 2000) { $err[] = 'Description : 2000 caractères maximum.'; }
        if (!valid_date($d1) || !valid_date($d2)) {
            $err[] = 'Dates invalides.';
        } elseif ($d2 < $d1) {
            $err[] = 'La date de fin doit être après (ou égale à) la date de début.';
        } elseif ($existing) {
            $q = $this->db->prepare('SELECT COUNT(*) FROM events WHERE campaign_id = :c AND (date_event < :a OR date_event > :b)');
            $q->execute(['c' => $existing->getId(), 'a' => $d1, 'b' => $d2]);
            if ((int) $q->fetchColumn() > 0) { $err[] = 'Des événements de cette campagne tombent hors de la nouvelle période.'; }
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
        if ($newImage !== null) {
            $c->setImage($newImage);
        } elseif ($existing && !empty($_POST['remove_image'])) {
            delete_image($c->getImage());
            $c->setImage(null);
        }
        if ($existing) {
            $stmt = $this->db->prepare('UPDATE campaigns SET titre = :t, description = :d, image = :i, date_debut = :a, date_fin = :b WHERE id = :id');
            $stmt->execute(['t' => $c->getTitre(), 'd' => $c->getDescription(), 'i' => $c->getImage(), 'a' => $d1, 'b' => $d2, 'id' => $c->getId()]);
            app_log((int) $_SESSION['user_id'], 'm6_campaign_update', '#' . $c->getId() . ' ' . $titre);
        } else {
            $stmt = $this->db->prepare('INSERT INTO campaigns (titre, description, image, date_debut, date_fin) VALUES (:t, :d, :i, :a, :b)');
            $stmt->execute(['t' => $c->getTitre(), 'd' => $c->getDescription(), 'i' => $c->getImage(), 'a' => $d1, 'b' => $d2]);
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
        if (!$c) { flash('error', 'Campagne introuvable.'); redirect('admin_campaigns'); }
        if ($c->getNbEvents() > 0) {
            flash('error', 'Cette campagne contient ' . $c->getNbEvents() . ' événement(s) : supprime-les d\'abord.');
            redirect('admin_campaigns');
        }
        delete_image($c->getImage());
        $this->db->prepare('DELETE FROM campaigns WHERE id = :id')->execute(['id' => $c->getId()]);
        app_log((int) $_SESSION['user_id'], 'm6_campaign_delete', '#' . $c->getId() . ' ' . $c->getTitre());
        flash('success', 'Campagne supprimée.');
        redirect('admin_campaigns');
    }
}
