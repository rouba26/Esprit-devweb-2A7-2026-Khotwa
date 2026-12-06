<?php
declare(strict_types=1);
/**
 * Helpers du module M6 (Awareness & Community).
 * Fichier separe pour ne pas creer de conflit Git sur config/helpers.php.
 */

const MONTHS_FR = ['01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril', '05' => 'Mai', '06' => 'Juin',
                   '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'];

/** Charge une vue ; pour le backoffice, ajoute le compteur de pros en attente (sidebar). */
function render_view(string $view, array $data = []): void
{
    if (str_starts_with($view, 'backoffice/')) {
        $data['pendingPros'] = (int) Database::getConnexion()->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
    }
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/' . $view . '.php';
}

function get_str(string $k): string  { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function post_str(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}

function valid_time(string $t): bool { return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t); }

function fmt_date(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

/** Toute modification : POST + jeton CSRF, sinon retour avec message. */
function require_csrf_post(string $backTo, array $params = []): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) {
        flash('error', 'Requête invalide ou jeton de sécurité expiré.');
        redirect($backTo, $params);
    }
}

function forbidden(): void
{
    http_response_code(403);
    require __DIR__ . '/../views/errors/403.php';
    exit;
}

function not_found(): void
{
    (new UserController())->notFound();
    exit;
}

function app_log(?int $userId, string $action, string $details = ''): void
{
    $stmt = Database::getConnexion()->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)');
    $stmt->execute(['u' => $userId, 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
}

/** E-mail simule (meme principe que le module User : storage/mails.log). */
function log_mail(string $to, string $subject, string $body): void
{
    $line = '[' . date('Y-m-d H:i:s') . "] To: $to | Subject: $subject\n$body\n" . str_repeat('-', 60) . "\n";
    file_put_contents(__DIR__ . '/../storage/mails.log', $line, FILE_APPEND | LOCK_EX);
}

/** Upload image securise (type MIME reel, 2 Mo, nom aleatoire). Retourne [nom|null, erreur|null]. */
function upload_image(array $file, ?string $old = null): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return [null, null]; }
    if ($file['error'] !== UPLOAD_ERR_OK) { return [null, "Échec de l'envoi de l'image."]; }
    if ($file['size'] > 2 * 1024 * 1024) { return [null, 'Image trop lourde (2 Mo maximum).']; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($file['tmp_name'])) { return [null, 'Image invalide (JPG, PNG ou WEBP uniquement).']; }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../img/uploads/' . $name)) { return [null, "Impossible d'enregistrer l'image."]; }
    delete_image($old);
    return [$name, null];
}

function delete_image(?string $name): void
{
    if ($name) {
        $path = __DIR__ . '/../img/uploads/' . basename($name);
        if (is_file($path)) { @unlink($path); }
    }
}

function upload_url(?string $name): string { return $name ? 'img/uploads/' . rawurlencode(basename($name)) : ''; }

function campaign_status_label(string $s): string
{
    return ['planifiee' => 'Planifiée', 'en_cours' => 'En cours', 'terminee' => 'Terminée'][$s] ?? $s;
}

function event_state_label(string $s): string
{
    return ['ouvert' => 'Inscriptions ouvertes', 'complet' => 'Complet', 'annule' => 'Annulé', 'passe' => 'Terminé'][$s] ?? $s;
}
