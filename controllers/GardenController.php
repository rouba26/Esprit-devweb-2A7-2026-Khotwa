<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GardenModel.php';

/** M3 · Back office: suggested goals. */
class GardenController
{
    private PDO $db;
    private GardenModel $garden;
    public function __construct() { $this->db = Database::getConnexion(); $this->garden = new GardenModel($this->db); }
    private function postOnly(string $back): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) { flash('error', 'Invalid request. Please try again.'); redirect($back); }
    }
    private function render(string $view, array $data = []): void { extract($data, EXTR_SKIP); require __DIR__ . '/../views/' . $view . '.php'; }

    // ---------------- back office (French)
    public function adminTemplates(): void
    {
        UserController::requireRole('admin');
        $edit = isset($_GET['edit']) ? $this->garden->findTemplate((int) $_GET['edit'], false) : null;
        $this->render('backoffice/recovery/templates', ['pageTitle' => 'M3 · Objectifs proposés', 'templates' => $this->garden->allTemplatesWithUse(), 'edit' => $edit, 'errors' => $_SESSION['m3_template_errors'] ?? [], 'old' => $_SESSION['m3_template_old'] ?? null]);
        unset($_SESSION['m3_template_errors'], $_SESSION['m3_template_old']);
    }
    public function adminTemplateSave(): void
    {
        UserController::requireRole('admin');
        $this->postOnly('m3_admin_templates');
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        $d = [
            'titre' => trim((string) ($_POST['titre'] ?? '')), 'description' => trim((string) ($_POST['description'] ?? '')),
            'type' => (string) ($_POST['type'] ?? ''), 'categorie' => (string) ($_POST['categorie'] ?? ''),
            'valeur_depart' => (string) ($_POST['valeur_depart'] ?? ''), 'valeur_cible' => (string) ($_POST['valeur_cible'] ?? ''),
            'unite' => trim((string) ($_POST['unite'] ?? '')), 'duree_jours' => (int) ($_POST['duree_jours'] ?? 0),
            'ordre' => (int) ($_POST['ordre'] ?? 0), 'actif' => empty($_POST['actif']) ? 0 : 1,
        ];
        $e = [];
        if ($d['titre'] === '' || mb_strlen($d['titre']) > 120) $e[] = 'Title: required, 120 characters at most.';
        if ($d['description'] === '' || mb_strlen($d['description']) > 600) $e[] = 'Description: required, 600 characters at most.';
        if (!in_array($d['type'], ['reduire', 'arreter', 'maintenir'], true)) $e[] = 'Choose a type.';
        if (!in_array($d['categorie'], ['alcool', 'drogues', 'tabac', 'autre'], true)) $e[] = 'Choose a topic.';
        if (!is_numeric($d['valeur_depart']) || !is_numeric($d['valeur_cible']) || (float) $d['valeur_depart'] < 0 || (float) $d['valeur_cible'] < 0 || (float) $d['valeur_depart'] > 9999 || (float) $d['valeur_cible'] > 9999) $e[] = 'Start and target: numbers between 0 and 9999.';
        elseif ($d['type'] === 'reduire' && (float) $d['valeur_cible'] >= (float) $d['valeur_depart']) $e[] = 'To reduce, the target must be lower than the start.';
        elseif ($d['type'] === 'arreter' && ((float) $d['valeur_cible'] !== 0.0 || (float) $d['valeur_depart'] <= 0)) $e[] = 'To stop, the target must be 0 and the start above 0.';
        if ($d['unite'] === '' || mb_strlen($d['unite']) > 30) $e[] = 'Unit: required, 30 characters at most.';
        if ($d['duree_jours'] < 1 || $d['duree_jours'] > 365) $e[] = 'Length: between 1 and 365 days.';
        if ($d['ordre'] < 0 || $d['ordre'] > 999) $e[] = 'Position: between 0 and 999.';
        if ($id && !$this->garden->findTemplate($id, false)) $e[] = 'This goal was not found.';
        if ($e) {
            $_SESSION['m3_template_errors'] = $e; $_SESSION['m3_template_old'] = $d + ['id' => $id];
            redirect('m3_admin_templates', $id ? ['edit' => $id] : []);
        }
        $this->garden->saveTemplate($id, $d);
        flash('success', $id ? 'Goal saved.' : 'Goal added.');
        redirect('m3_admin_templates');
    }
    public function adminTemplateToggle(): void
    {
        UserController::requireRole('admin');
        $this->postOnly('m3_admin_templates');
        $this->garden->toggleTemplate((int) ($_POST['id'] ?? 0));
        flash('success', 'Goal updated.');
        redirect('m3_admin_templates');
    }
    public function adminTemplateDelete(): void
    {
        UserController::requireRole('admin');
        $this->postOnly('m3_admin_templates');
        $this->garden->deleteTemplate((int) ($_POST['id'] ?? 0));
        flash('success', 'Goal deleted. Goals already started by members are kept.');
        redirect('m3_admin_templates');
    }
}
