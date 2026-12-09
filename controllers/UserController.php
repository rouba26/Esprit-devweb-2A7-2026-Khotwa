<?php
declare(strict_types=1);

class UserController
{
    public const SPECIALITES = ['Psychologue', 'Addictologue', 'Psychiatre', 'Médecin généraliste',
                                'Infirmier(ère)', 'Assistant(e) social(e)', 'Autre'];
    private const ROLES          = ['user', 'professional', 'admin'];
    private const MAX_ATTEMPTS   = 5;
    private const LOCK_MINUTES   = 15;
    private const PER_PAGE       = 10;
    private const LOGS_PER_PAGE  = 15;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            flash('warning', 'Connecte-toi pour accéder à cette page.');
            redirect('login');
        }
        $stmt = Database::getConnexion()->prepare('SELECT role, actif FROM users WHERE id = :id');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch();
        if (!$row || !(int) $row['actif']) {
            self::endSession();
            flash('error', "Ton compte n'est plus disponible.");
            redirect('login');
        }
        $_SESSION['role'] = $row['role'];
    }

    // Only users with one of these roles can see the page
    // (variadic since the integration: M2 calls requireRole('user', 'professional'))
    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
            http_response_code(403);
            self::view('errors/403');
            exit;
        }
    }

    private static function endSession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Checks the security token sent by the form
    // (public since the integration: the M2 controllers use it)
    public static function checkCsrf(): bool
    {
        if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])) {
            return false;
        }
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    // Was the form sent?
    private function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    private function requirePost(string $backTo): void
    {
        if (!$this->isPost() || !self::checkCsrf()) {
            flash('error', 'Requête invalide ou jeton de sécurité expiré.');
            redirect($backTo);
        }
    }

    private function render(string $view, array $data = []): void
    {
        // the back office menu shows the number of professionals waiting
        if (substr($view, 0, 11) === 'backoffice/') {
            $data['pendingPros'] = $this->countPendingPros();
        }
        self::view($view, $data);
    }

    private static function view(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        include __DIR__ . '/../views/' . $view . '.php';
    }

    private function log(?int $userId, string $action, string $details = ''): void
    {
        $ip = '';
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        $stmt = $this->db->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)');
        $stmt->execute(['u' => $userId, 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $ip]);
    }

    // Id of the connected user
    private function me(): int
    {
        return (int) $_SESSION['user_id'];
    }

    // Value from the URL (trimmed), or '' if missing
    private function get(string $key): string
    {
        if (isset($_GET[$key]) && is_string($_GET[$key])) {
            return trim($_GET[$key]);
        }
        return '';
    }

    // Value from the form (trimmed), or '' if missing
    private function post(string $key): string
    {
        if (isset($_POST[$key]) && is_string($_POST[$key])) {
            return trim($_POST[$key]);
        }
        return '';
    }

    // Value from the form NOT trimmed (for passwords), or '' if missing
    private function postPassword(string $key): string
    {
        if (isset($_POST[$key]) && is_string($_POST[$key])) {
            return $_POST[$key];
        }
        return '';
    }

    // Value from an array as a trimmed string, or '' if missing
    private function field(array $data, string $key): string
    {
        if (isset($data[$key])) {
            return trim((string) $data[$key]);
        }
        return '';
    }

    private function checkIdentity(string $username, string $email): array
    {
        $err = [];
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $err[] = 'Pseudo : 3 à 50 caractères (lettres, chiffres, _ ou -).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $err[] = 'Adresse e-mail invalide.';
        }
        return $err;
    }

    private function checkPassword(string $p): array
    {
        if (strlen($p) < 8 || strlen($p) > 72) {
            return ['Mot de passe : entre 8 et 72 caractères.'];
        }
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return ['Mot de passe : au moins une lettre et un chiffre.'];
        }
        return [];
    }

    private function checkPro(array $p, bool $horaires): array
    {
        $err = [];

        $specialite = '';
        if (isset($p['specialite'])) {
            $specialite = $p['specialite'];
        }
        if (!in_array($specialite, self::SPECIALITES, true)) {
            $err[] = 'Choisis une spécialité.';
        }

        $ville = $this->field($p, 'ville');
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100) {
            $err[] = 'Ville : 2 à 100 caractères.';
        }

        $telephone = $this->field($p, 'telephone');
        if (!preg_match('/^[0-9 +]{8,20}$/', $telephone)) {
            $err[] = 'Téléphone invalide (chiffres, espaces ou +).';
        }

        $ordre = $this->field($p, 'numero_ordre');
        if (mb_strlen($ordre) < 3 || mb_strlen($ordre) > 50) {
            $err[] = "Numéro d'ordre / diplôme : 3 à 50 caractères.";
        }

        $description = $this->field($p, 'description');
        if (mb_strlen($description) > 500) {
            $err[] = 'Description : 500 caractères maximum.';
        }

        if ($horaires) {
            $format = '/^([01]\d|2[0-3]):[0-5]\d$/';   // HH:MM
            $debut = $this->field($p, 'horaire_debut');
            $fin = $this->field($p, 'horaire_fin');
            if (!preg_match($format, $debut) || !preg_match($format, $fin) || $debut >= $fin) {
                $err[] = 'Horaires invalides (début < fin, format HH:MM).';
            }
        }
        return $err;
    }

    private function applyPro(UserModel $u, array $p, bool $horaires): void
    {
        $u->setSpecialite((string) $p['specialite']);
        $u->setVille(trim((string) $p['ville']));
        $u->setTelephone(trim((string) $p['telephone']));
        $u->setNumeroOrdre(trim((string) $p['numero_ordre']));
        $description = $this->field($p, 'description');
        if ($description === '') {
            $u->setDescription(null);
        } else {
            $u->setDescription($description);
        }
        if ($horaires) {
            $u->setHoraireDebut(trim((string) $p['horaire_debut']));
            $u->setHoraireFin(trim((string) $p['horaire_fin']));
        }
    }

    private function newCaptcha(): string
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $_SESSION['captcha'] = $a + $b;
        return "$a + $b";
    }

    private function checkCaptcha(string $answer): bool
    {
        $ok = false;
        if (isset($_SESSION['captcha']) && $answer !== '' && ctype_digit($answer)) {
            if ((int) $answer === $_SESSION['captcha']) {
                $ok = true;
            }
        }
        unset($_SESSION['captcha']);   // one captcha = one try
        return $ok;
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return UserModel::fromArray($row);
    }

    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :e LIMIT 1');
        $stmt->execute(['e' => $email]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return UserModel::fromArray($row);
    }

    private function takenMessage(string $email, string $username, int $excludeId = 0): ?string
    {
        $stmt = $this->db->prepare('SELECT email, username FROM users WHERE (email = :e OR username = :u) AND id <> :id LIMIT 1');
        $stmt->execute(['e' => $email, 'u' => $username, 'id' => $excludeId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if (strcasecmp($row['email'], $email) === 0) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }
        return 'Ce pseudo est déjà pris.';
    }

    private function insertUser(UserModel $u): int
    {
        // default opening hours
        $debut = $u->getHoraireDebut();
        if ($debut === null) {
            $debut = '09:00';
        }
        $fin = $u->getHoraireFin();
        if ($fin === null) {
            $fin = '17:00';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, actif, valide, specialite, ville, telephone, description, numero_ordre, horaire_debut, horaire_fin)
             VALUES (:username, :email, :password, :role, :actif, :valide, :specialite, :ville, :telephone, :description, :ordre, :hd, :hf)'
        );
        $stmt->execute([
            'username' => $u->getUsername(), 'email' => $u->getEmail(), 'password' => $u->getPassword(),
            'role' => $u->getRole(), 'actif' => $u->getActif(), 'valide' => $u->getValide(),
            'specialite' => $u->getSpecialite(), 'ville' => $u->getVille(), 'telephone' => $u->getTelephone(),
            'description' => $u->getDescription(), 'ordre' => $u->getNumeroOrdre(),
            'hd' => $debut, 'hf' => $fin,
        ]);
        return (int) $this->db->lastInsertId();
    }

    private function updateUser(UserModel $u): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, email = :email, role = :role, actif = :actif, valide = :valide,
                    specialite = :specialite, ville = :ville, telephone = :telephone, description = :description,
                    numero_ordre = :ordre, horaire_debut = :hd, horaire_fin = :hf, photo = :photo
             WHERE id = :id'
        );
        $stmt->execute([
            'username' => $u->getUsername(), 'email' => $u->getEmail(), 'role' => $u->getRole(),
            'actif' => $u->getActif(), 'valide' => $u->getValide(), 'specialite' => $u->getSpecialite(),
            'ville' => $u->getVille(), 'telephone' => $u->getTelephone(), 'description' => $u->getDescription(),
            'ordre' => $u->getNumeroOrdre(), 'hd' => $u->getHoraireDebut(), 'hf' => $u->getHoraireFin(),
            'photo' => $u->getPhoto(), 'id' => $u->getId(),
        ]);
    }

    private function setPassword(int $id, string $plain): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password = :p, tentatives = 0, bloque_jusqu_a = NULL, reset_token = NULL, reset_expire = NULL WHERE id = :id');
        $stmt->execute(['p' => password_hash($plain, PASSWORD_DEFAULT), 'id' => $id]);
    }

    // Runs a "SELECT COUNT(*)" query and returns the number
    private function countQuery(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }

    private function countPendingPros(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
    }

    private function sendMail(string $to, string $subject, string $body): void
    {

        $line = '[' . date('Y-m-d H:i:s') . "] To: $to | Subject: $subject\n$body\n" . str_repeat('-', 60) . "\n";
        file_put_contents(__DIR__ . '/../storage/mails.log', $line, FILE_APPEND | LOCK_EX);
        // in debug mode, mails are only written in storage/mails.log
        if (!APP_DEBUG) {
            @mail($to, $subject, $body, 'Content-Type: text/plain; charset=UTF-8');
        }
    }

    public function landing(): void
    {
        $this->render('frontoffice/index');
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404');
    }

    public function register(): void
    {
        if (self::isAuthenticated()) {
            redirect('dashboard');
        }
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processRegister();
            if (count($errors) == 0) {
                if ($this->post('type') === 'professional') {
                    flash('success', "Demande envoyée ! Un administrateur va vérifier ton profil avant d'activer ton compte.");
                } else {
                    flash('success', 'Compte créé avec succès, tu peux te connecter.');
                }
                redirect('login');
            }
        }
        $captcha = $this->newCaptcha();
        $this->render('frontoffice/user/register', ['errors' => $errors, 'captcha' => $captcha]);
    }

    private function processRegister(): array
    {
        if (!self::checkCsrf()) {
            return ['Jeton de sécurité invalide. Recharge la page.'];
        }
        $username = $this->post('username');
        $email = mb_strtolower($this->post('email'));
        $pw = $this->postPassword('password');
        $pw2 = $this->postPassword('password_confirm');
        $isPro = false;
        if ($this->post('type') === 'professional') {
            $isPro = true;
        }

        $err = array_merge($this->checkIdentity($username, $email), $this->checkPassword($pw));
        if ($pw !== $pw2) {
            $err[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($isPro) {
            $err = array_merge($err, $this->checkPro($_POST, false));
        }
        if (!$this->checkCaptcha($this->post('captcha'))) {
            $err[] = 'Réponse incorrecte à la question anti-robot.';
        }
        if (count($err) > 0) {
            return $err;
        }

        $msg = $this->takenMessage($email, $username);
        if ($msg !== null) {
            return [$msg];
        }

        $u = new UserModel();
        $u->setUsername($username);
        $u->setEmail($email);
        $u->setPassword(password_hash($pw, PASSWORD_DEFAULT));
        if ($isPro) {
            // a professional must be validated by an admin first
            $u->setRole('professional');
            $u->setValide(0);
            $this->applyPro($u, $_POST, false);
        } else {
            $u->setRole('user');
            $u->setValide(1);
        }
        $id = $this->insertUser($u);
        $this->log($id, 'register', $u->getRole());
        return [];
    }

    public function login(): void
    {
        if (self::isAuthenticated()) {
            redirect('dashboard');
        }
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processLogin();
            if (count($errors) == 0) {
                // back to the page that asked for a login (ex: "Prendre rendez-vous")
                $next = $_SESSION['after_login'] ?? '';
                unset($_SESSION['after_login']);
                // M6 : retour sur l'événement auquel le visiteur voulait s'inscrire
                $returnEvent = (int) ($_SESSION['return_event'] ?? 0);
                unset($_SESSION['return_event']);
                if ($returnEvent > 0) {
                    redirect('event', ['id' => $returnEvent]);
                }
                if ($next === 'medical_network' && ($_SESSION['role'] ?? '') === 'user') {
                    redirect('medical_network');
                }
                redirect('dashboard');
            }
        }
        $this->render('frontoffice/user/login', ['errors' => $errors]);
    }

    private function processLogin(): array
    {
        if (!self::checkCsrf()) {
            return ['Jeton de sécurité invalide. Recharge la page.'];
        }
        $email = mb_strtolower($this->post('email'));
        $pw = $this->postPassword('password');
        if ($email === '' || $pw === '') {
            return ['Saisis ton e-mail et ton mot de passe.'];
        }

        // same message for wrong e-mail and wrong password (more secure)
        $generic = ['E-mail ou mot de passe incorrect.'];
        $user = $this->findByEmail($email);
        if (!$user) {
            $this->log(null, 'login_failed', 'email inconnu');
            return $generic;
        }

        // account locked after too many tries
        if ($user->getBloqueJusquA() !== null && strtotime($user->getBloqueJusquA()) > time()) {
            $min = (int) ceil((strtotime($user->getBloqueJusquA()) - time()) / 60);
            return ["Trop de tentatives. Réessaie dans $min minute(s)."];
        }
        if (!password_verify($pw, $user->getPassword())) {
            $this->registerFailure($user);
            return $generic;
        }
        if (!$user->getActif()) {
            return ["Ce compte a été désactivé. Contacte l'équipe Khotwa."];
        }
        if ($user->isPro() && !$user->getValide()) {
            return ["Ton compte professionnel est en attente de validation par l'équipe."];
        }

        // login OK: new session id, then save the user in the session
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();
        $stmt = $this->db->prepare('UPDATE users SET tentatives = 0, bloque_jusqu_a = NULL, derniere_connexion = :d WHERE id = :id');
        $stmt->execute(['d' => date('Y-m-d H:i:s'), 'id' => $user->getId()]);
        $this->log($user->getId(), 'login_success');
        return [];
    }

    private function registerFailure(UserModel $user): void
    {
        $n = $user->getTentatives() + 1;
        $lock = null;
        if ($n >= self::MAX_ATTEMPTS) {
            $lock = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
            $n = 0;
        }
        $stmt = $this->db->prepare('UPDATE users SET tentatives = :n, bloque_jusqu_a = :l WHERE id = :id');
        $stmt->execute(['n' => $n, 'l' => $lock, 'id' => $user->getId()]);
        $this->log($user->getId(), 'login_failed', 'mot de passe incorrect');
        if ($lock) {
            $this->log($user->getId(), 'account_locked', 'verrouille ' . self::LOCK_MINUTES . ' min');
        }
    }

    public function logout(): void
    {
        if (self::isAuthenticated()) {
            $this->log($this->me(), 'logout');
        }
        self::endSession();
        flash('success', 'Tu es déconnecté. À bientôt !');
        redirect('login');
    }

    public function forgot(): void
    {
        if (self::isAuthenticated()) {
            redirect('dashboard');
        }
        $errors = [];
        $devLink = null;
        $sent = false;
        if ($this->isPost()) {
            $email = mb_strtolower($this->post('email'));
            if (!self::checkCsrf()) {
                $errors[] = 'Jeton de sécurité invalide.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Adresse e-mail invalide.';
            } else {
                $user = $this->findByEmail($email);
                if ($user && $user->getActif()) {
                    $token = bin2hex(random_bytes(32));
                    $stmt = $this->db->prepare('UPDATE users SET reset_token = :t, reset_expire = :x WHERE id = :id');
                    $stmt->execute(['t' => hash('sha256', $token), 'x' => date('Y-m-d H:i:s', time() + 3600), 'id' => $user->getId()]);
                    $link = BASE_URL . '/index.php?action=reset&token=' . $token;
                    $this->sendMail($email, 'Khotwa - Réinitialisation du mot de passe',
                        "Bonjour,\nClique sur ce lien (valable 1 heure) pour choisir un nouveau mot de passe :\n$link\nSi tu n'es pas à l'origine de cette demande, ignore ce message.");
                    $this->log($user->getId(), 'password_reset_request');
                    if (APP_DEBUG) {
                        $devLink = $link;   // show the link on the page while developing
                    }
                }
                // always say "sent" so nobody can know if an e-mail exists
                $sent = true;
            }
        }
        $this->render('frontoffice/user/forgot', ['errors' => $errors, 'sent' => $sent, 'devLink' => $devLink]);
    }

    public function reset(): void
    {
        $token = $this->get('token');
        $user = null;
        if (strlen($token) === 64 && ctype_xdigit($token)) {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE reset_token = :t AND reset_expire > :now LIMIT 1');
            $stmt->execute(['t' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]);
            $row = $stmt->fetch();
            if ($row) {
                $user = UserModel::fromArray($row);
            }
        }
        $errors = [];
        if ($user && $this->isPost()) {
            $pw = $this->postPassword('password');
            $pw2 = $this->postPassword('password_confirm');
            if (!self::checkCsrf()) {
                $errors[] = 'Jeton de sécurité invalide.';
            }
            $errors = array_merge($errors, $this->checkPassword($pw));
            if ($pw !== $pw2) {
                $errors[] = 'Les deux mots de passe ne correspondent pas.';
            }
            if (count($errors) == 0) {
                $this->setPassword($user->getId(), $pw);
                $this->log($user->getId(), 'password_reset');
                flash('success', 'Mot de passe modifié, tu peux te connecter.');
                redirect('login');
            }
        }
        $this->render('frontoffice/user/reset', ['valid' => $user !== null, 'token' => $token, 'errors' => $errors]);
    }

    public function dashboard(): void
    {
        self::requireAuth();
        if ($_SESSION['role'] === 'admin') {
            redirect('admin');
        }
        $user = $this->findById($this->me());
        $this->render('frontoffice/user/dashboard', [
            'user' => $user,
            'history' => $this->lastLogins($this->me(), 3),
            'workspace' => $this->appointmentWorkspace($user),
        ]);
    }

    // M2: summary of the appointments shown in "Mon espace"
    private function appointmentWorkspace(UserModel $user): array
    {
        $column = $user->isPro() ? 'professional_id' : 'user_id';
        $stmt = $this->db->prepare("SELECT date_rdv, heure, mode, statut FROM appointments WHERE $column = :id ORDER BY date_rdv, heure");
        $stmt->execute(['id' => $this->me()]);
        $workspace = ['pending' => 0, 'today' => 0, 'completed' => 0, 'next' => []];
        $now = date('Y-m-d H:i:s');
        $max = $user->isPro() ? 4 : 3;
        foreach ($stmt->fetchAll() as $rdv) {
            if ($rdv['statut'] === 'en_attente') {
                $workspace['pending']++;
            }
            if ($rdv['statut'] === 'termine') {
                $workspace['completed']++;
            }
            if ($rdv['statut'] === 'confirme') {
                if ($rdv['date_rdv'] === date('Y-m-d')) {
                    $workspace['today']++;
                }
                if ($rdv['date_rdv'] . ' ' . $rdv['heure'] >= $now && count($workspace['next']) < $max) {
                    $workspace['next'][] = $rdv;
                }
            }
        }
        return $workspace;
    }

    private function lastLogins(int $userId, int $n): array
    {
        $stmt = $this->db->prepare("SELECT created_at, ip FROM logs WHERE user_id = :u AND action = 'login_success' ORDER BY id DESC LIMIT :n");
        $stmt->bindValue('u', $userId, PDO::PARAM_INT);
        $stmt->bindValue('n', $n, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function profile(): void
    {
        self::requireAuth();
        $user = $this->findById($this->me());
        $this->render('frontoffice/user/profile', ['user' => $user, 'history' => $this->lastLogins($this->me(), 5)]);
    }

    public function profileEdit(): void
    {
        self::requireAuth();
        $user = $this->findById($this->me());
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processProfile($user);
            if (count($errors) == 0) {
                flash('success', 'Profil mis à jour.');
                redirect('profile');
            }
        }
        $this->render('frontoffice/user/profile_edit', ['user' => $user, 'errors' => $errors, 'pwdErrors' => []]);
    }

    private function processProfile(UserModel $u): array
    {
        if (!self::checkCsrf()) {
            return ['Jeton de sécurité invalide.'];
        }
        $username = $this->post('username');
        $email = mb_strtolower($this->post('email'));
        $err = $this->checkIdentity($username, $email);
        if ($u->isPro()) {
            $err = array_merge($err, $this->checkPro($_POST, true));
        }
        if (count($err) == 0) {
            $msg = $this->takenMessage($email, $username, $u->getId());
            if ($msg !== null) {
                $err[] = $msg;
            }
        }

        // new profile picture
        $newPhoto = null;
        if (count($err) == 0) {
            $file = [];
            if (isset($_FILES['photo'])) {
                $file = $_FILES['photo'];
            }
            $upload = $this->handlePhoto($file, $u->getPhoto());
            $newPhoto = $upload[0];
            if ($upload[1]) {
                $err[] = $upload[1];
            }
        }
        if (count($err) > 0) {
            return $err;
        }

        $u->setUsername($username);
        $u->setEmail($email);
        if ($u->isPro()) {
            $this->applyPro($u, $_POST, true);
        }
        if ($newPhoto !== null) {
            $u->setPhoto($newPhoto);
        } elseif (!empty($_POST['remove_photo'])) {
            $this->deletePhotoFile($u->getPhoto());
            $u->setPhoto(null);
        }
        $this->updateUser($u);
        $_SESSION['username'] = $username;
        $this->log($u->getId(), 'profile_update');
        return [];
    }

    // Saves the uploaded photo
    // Returns [new file name or null, error message or null]
    private function handlePhoto(array $file, ?string $old): array
    {
        // no photo sent
        if (count($file) == 0 || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, "Échec de l'envoi de la photo."];
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            return [null, 'Photo trop lourde (2 Mo maximum).'];
        }

        // check the real type of the file (not the name)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $ext = null;
        if ($mime === 'image/jpeg') {
            $ext = 'jpg';
        } elseif ($mime === 'image/png') {
            $ext = 'png';
        } elseif ($mime === 'image/webp') {
            $ext = 'webp';
        }
        if (!$ext || !@getimagesize($file['tmp_name'])) {
            return [null, 'Photo invalide (JPG, PNG ou WEBP uniquement).'];
        }

        // random name so nobody can guess it
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../img/uploads/' . $name)) {
            return [null, "Impossible d'enregistrer la photo."];
        }
        $this->deletePhotoFile($old);
        return [$name, null];
    }

    private function deletePhotoFile(?string $name): void
    {
        if ($name) {
            $path = __DIR__ . '/../img/uploads/' . basename($name);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function changePassword(): void
    {
        self::requireAuth();
        $user = $this->findById($this->me());
        if (!$this->isPost()) {
            redirect('profile_edit');
        }
        $old = $this->postPassword('old_password');
        $new = $this->postPassword('password');
        $new2 = $this->postPassword('password_confirm');
        $err = [];
        if (!self::checkCsrf()) {
            $err[] = 'Jeton de sécurité invalide.';
        }
        if (!password_verify($old, $user->getPassword())) {
            $err[] = 'Ancien mot de passe incorrect.';
        }
        $err = array_merge($err, $this->checkPassword($new));
        if ($new !== $new2) {
            $err[] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }
        if ($old === $new && $new !== '') {
            $err[] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }
        if (count($err) > 0) {
            $this->render('frontoffice/user/profile_edit', ['user' => $user, 'errors' => [], 'pwdErrors' => $err]);
            return;
        }
        $this->setPassword($user->getId(), $new);
        session_regenerate_id(true);
        $this->log($user->getId(), 'password_change');
        flash('success', 'Mot de passe modifié.');
        redirect('profile');
    }

    public function deleteAccount(): void
    {
        self::requireAuth();
        $this->requirePost('profile_edit');
        $user = $this->findById($this->me());
        $password = $this->postPassword('password');
        if (!password_verify($password, $user->getPassword())) {
            flash('error', 'Mot de passe incorrect : compte non supprimé.');
            redirect('profile_edit');
        }
        // the last admin cannot delete his account
        $nbAdmins = $this->countQuery("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        if ($user->getRole() === 'admin' && $nbAdmins <= 1) {
            flash('error', 'Tu es le dernier administrateur : impossible de supprimer ce compte.');
            redirect('profile_edit');
        }
        $this->deletePhotoFile($user->getPhoto());
        $this->log(null, 'account_delete', 'compte #' . $user->getId() . ' (' . $user->getUsername() . ')');
        $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $user->getId()]);
        self::endSession();
        flash('success', 'Ton compte et tes données ont été supprimés.');
        redirect('login');
    }

    public function adminDashboard(): void
    {
        self::requireRole('admin');
        $this->render('backoffice/dashboard', ['stats' => $this->getStats(), 'user' => $this->findById($this->me())]);
    }

    private function getStats(): array
    {
        // number of users for each role
        $byRole = ['user' => 0, 'professional' => 0, 'admin' => 0];
        foreach ($this->db->query('SELECT role, COUNT(*) c FROM users GROUP BY role') as $r) {
            $byRole[$r['role']] = (int) $r['c'];
        }

        // new users in the last 6 months
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
        }
        $q = $this->db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) c FROM users
                               WHERE created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
                               GROUP BY DATE_FORMAT(created_at, '%Y-%m')");
        foreach ($q as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']] = (int) $r['c'];
            }
        }

        // logins in the last 7 days
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-$i day"))] = 0;
        }
        $q = $this->db->query("SELECT DATE(created_at) d, COUNT(*) c FROM logs
                               WHERE action = 'login_success' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                               GROUP BY DATE(created_at)");
        foreach ($q as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']] = (int) $r['c'];
            }
        }

        return [
            'total'    => array_sum($byRole),
            'byRole'   => $byRole,
            'actifs'   => $this->countQuery('SELECT COUNT(*) FROM users WHERE actif = 1'),
            'bloques'  => $this->countQuery('SELECT COUNT(*) FROM users WHERE actif = 0'),
            'pending'  => $this->countPendingPros(),
            'months'   => $months,
            'days'     => $days,
            'echecs24' => $this->countQuery("SELECT COUNT(*) FROM logs WHERE action = 'login_failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"),
        ];
    }

    private function readFilters(): array
    {
        // only accept known values (the sort column goes directly in the SQL)
        $role = $this->get('role');
        if (!in_array($role, self::ROLES, true)) {
            $role = '';
        }

        $etat = $this->get('etat');
        if (!in_array($etat, ['actif', 'bloque', 'attente'], true)) {
            $etat = '';
        }

        $sort = $this->get('sort');
        $sorts = ['id', 'username', 'email', 'role', 'created_at', 'derniere_connexion'];
        if (!in_array($sort, $sorts, true)) {
            $sort = 'id';
        }

        $dir = 'ASC';
        if ($this->get('dir') === 'desc') {
            $dir = 'DESC';
        }

        $page = (int) $this->get('page');
        if ($page < 1) {
            $page = 1;
        }

        return [
            'q' => $this->get('q'),
            'role' => $role,
            'etat' => $etat,
            'sort' => $sort,
            'dir' => $dir,
            'page' => $page,
        ];
    }

    private function listUsers(array $f, bool $paginate = true): array
    {
        $where = [];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(username LIKE :q1 OR email LIKE :q2)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($f['role'] !== '') {
            $where[] = 'role = :role';
            $params['role'] = $f['role'];
        }
        if ($f['etat'] === 'actif') {
            $where[] = 'actif = 1';
        }
        if ($f['etat'] === 'bloque') {
            $where[] = 'actif = 0';
        }
        if ($f['etat'] === 'attente') {
            $where[] = "role = 'professional' AND valide = 0";
        }

        $sqlWhere = '';
        if (count($where) > 0) {
            $sqlWhere = 'WHERE ' . implode(' AND ', $where);
        }

        $count = $this->db->prepare("SELECT COUNT(*) FROM users $sqlWhere");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $sql = "SELECT * FROM users $sqlWhere ORDER BY " . $f['sort'] . ' ' . $f['dir'];
        if ($paginate) {
            $sql = $sql . ' LIMIT :lim OFFSET :off';
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        if ($paginate) {
            $stmt->bindValue('lim', self::PER_PAGE, PDO::PARAM_INT);
            $stmt->bindValue('off', ($f['page'] - 1) * self::PER_PAGE, PDO::PARAM_INT);
        }
        $stmt->execute();

        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return [$users, $total];
    }

    public function adminUsers(): void
    {
        self::requireRole('admin');
        $f = $this->readFilters();
        $result = $this->listUsers($f);
        $users = $result[0];
        $total = $result[1];
        $pages = (int) ceil($total / self::PER_PAGE);
        if ($pages < 1) {
            $pages = 1;
        }
        $this->render('backoffice/users/list', ['users' => $users, 'total' => $total, 'pages' => $pages, 'f' => $f]);
    }

    public function adminUserCreate(): void
    {
        self::requireRole('admin');
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processAdminSave(null);
            if (count($errors) == 0) {
                flash('success', 'Utilisateur créé.');
                redirect('admin_users');
            }
        }
        $this->render('backoffice/users/create', ['user' => null, 'errors' => $errors]);
    }

    public function adminUserEdit(): void
    {
        self::requireRole('admin');
        $user = $this->findById((int) $this->get('id'));
        if (!$user) {
            flash('error', 'Utilisateur introuvable.');
            redirect('admin_users');
        }
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processAdminSave($user);
            if (count($errors) == 0) {
                flash('success', 'Utilisateur modifié.');
                redirect('admin_users');
            }
        }
        $this->render('backoffice/users/edit', ['user' => $user, 'errors' => $errors]);
    }

    // Create ($existing = null) or edit a user from the admin form
    private function processAdminSave(?UserModel $existing): array
    {
        if (!self::checkCsrf()) {
            return ['Jeton de sécurité invalide.'];
        }
        $username = $this->post('username');
        $email = mb_strtolower($this->post('email'));

        $role = $this->post('role');
        if (!in_array($role, self::ROLES, true)) {
            $role = 'user';
        }

        $actif = 0;
        if (!empty($_POST['actif'])) {
            $actif = 1;
        }

        $pw = $this->postPassword('password');

        $isSelf = false;   // is the admin editing his own account?
        $existingId = 0;
        if ($existing !== null) {
            $existingId = $existing->getId();
            if ($existingId === $this->me()) {
                $isSelf = true;
            }
        }

        $err = $this->checkIdentity($username, $email);
        // password required for a new user, optional when editing
        if ($existing === null || $pw !== '') {
            $err = array_merge($err, $this->checkPassword($pw));
        }
        if ($role === 'professional') {
            $err = array_merge($err, $this->checkPro($_POST, $existing !== null));
        }
        if ($isSelf && ($role !== 'admin' || !$actif)) {
            $err[] = 'Tu ne peux pas modifier ton propre rôle ni te désactiver.';
        }
        if (count($err) == 0) {
            $msg = $this->takenMessage($email, $username, $existingId);
            if ($msg !== null) {
                $err[] = $msg;
            }
        }
        if (count($err) > 0) {
            return $err;
        }

        if ($existing !== null) {
            $u = $existing;
        } else {
            $u = new UserModel();
        }
        $u->setUsername($username);
        $u->setEmail($email);
        $u->setRole($role);
        $u->setActif($actif);
        $u->setValide(1);
        if ($role === 'professional') {
            $this->applyPro($u, $_POST, $existing !== null);
        }
        if ($existing) {
            $this->updateUser($u);
            if ($pw !== '') {
                $this->setPassword($u->getId(), $pw);
            }
            $this->log($this->me(), 'admin_user_update', '#' . $u->getId() . ' ' . $username);
        } else {
            $u->setPassword(password_hash($pw, PASSWORD_DEFAULT));
            $id = $this->insertUser($u);
            $this->log($this->me(), 'admin_user_create', '#' . $id . ' ' . $username . ' (' . $role . ')');
        }
        return [];
    }

    public function adminUserToggle(): void
    {
        self::requireRole('admin');
        $this->requirePost('admin_users');
        $id = (int) $this->post('id');
        if ($id === $this->me()) {
            flash('error', 'Tu ne peux pas bloquer ton propre compte.');
            redirect('admin_users');
        }
        $this->db->prepare('UPDATE users SET actif = 1 - actif WHERE id = :id')->execute(['id' => $id]);
        $this->log($this->me(), 'admin_user_toggle', '#' . $id);
        flash('success', "État du compte #$id modifié.");
        // go back to the same list (same filters and page)
        $params = [];
        $filters = ['q' => $this->post('q'), 'role' => $this->post('role_f'), 'etat' => $this->post('etat'), 'page' => $this->post('page')];
        foreach ($filters as $key => $value) {
            if ($value) {
                $params[$key] = $value;
            }
        }
        redirect('admin_users', $params);
    }

    public function adminUserRole(): void
    {
        self::requireRole('admin');
        $this->requirePost('admin_users');
        $id = (int) $this->post('id');
        $role = $this->post('role');
        if ($id === $this->me()) {
            flash('error', 'Tu ne peux pas changer ton propre rôle.');
            redirect('admin_users');
        }
        if (!in_array($role, self::ROLES, true)) {
            flash('error', 'Rôle invalide.');
            redirect('admin_users');
        }
        $this->db->prepare('UPDATE users SET role = :r WHERE id = :id')->execute(['r' => $role, 'id' => $id]);
        $this->log($this->me(), 'admin_user_role', "#$id => $role");
        flash('success', "Rôle du compte #$id : " . role_label($role) . '.');
        redirect('admin_users');
    }

    public function adminUserDelete(): void
    {
        self::requireRole('admin');
        $this->requirePost('admin_users');
        $id = (int) $this->post('id');
        if ($id === $this->me()) {
            flash('error', 'Tu ne peux pas supprimer ton propre compte ici.');
            redirect('admin_users');
        }
        $u = $this->findById($id);
        if ($u) {
            $this->deletePhotoFile($u->getPhoto());
            $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            $this->log($this->me(), 'admin_user_delete', '#' . $id . ' ' . $u->getUsername());
            flash('success', 'Utilisateur supprimé.');
        }
        redirect('admin_users');
    }

    public function adminPros(): void
    {
        self::requireRole('admin');
        $rows = $this->db->query("SELECT * FROM users WHERE role = 'professional' AND valide = 0 ORDER BY created_at ASC")->fetchAll();
        $pending = [];
        foreach ($rows as $row) {
            $pending[] = UserModel::fromArray($row);
        }
        $validated = $this->countQuery("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 1");
        $this->render('backoffice/professionals/validation', ['pending' => $pending, 'validated' => $validated]);
    }

    public function adminProDecision(): void
    {
        self::requireRole('admin');
        $this->requirePost('admin_pros');
        $u = $this->findById((int) $this->post('id'));
        if (!$u || !$u->isPro() || $u->getValide()) {
            flash('error', 'Demande introuvable.');
            redirect('admin_pros');
        }
        if ($this->post('decision') === 'valider') {
            $this->db->prepare('UPDATE users SET valide = 1 WHERE id = :id')->execute(['id' => $u->getId()]);
            $this->sendMail($u->getEmail(), 'Khotwa - Compte validé', "Bonjour {$u->getUsername()},\nTon compte professionnel est validé : tu peux te connecter.");
            $this->log($this->me(), 'admin_pro_validate', '#' . $u->getId() . ' ' . $u->getUsername());
            flash('success', $u->getUsername() . ' est maintenant visible dans le réseau.');
        } else {
            $this->sendMail($u->getEmail(), 'Khotwa - Demande refusée', "Bonjour {$u->getUsername()},\nTa demande n'a pas pu être validée.");
            $this->deletePhotoFile($u->getPhoto());
            $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $u->getId()]);
            $this->log($this->me(), 'admin_pro_refuse', '#' . $u->getId() . ' ' . $u->getUsername());
            flash('success', 'Demande refusée et compte supprimé.');
        }
        redirect('admin_pros');
    }

    public function adminLogs(): void
    {
        self::requireRole('admin');
        $action = $this->get('type');
        $page = (int) $this->get('page');
        if ($page < 1) {
            $page = 1;
        }

        // filter by type of action
        $where = '';
        if ($action !== '') {
            $where = 'WHERE l.action = :a';
        }

        $c = $this->db->prepare("SELECT COUNT(*) FROM logs l $where");
        if ($action !== '') {
            $c->execute(['a' => $action]);
        } else {
            $c->execute();
        }
        $total = (int) $c->fetchColumn();

        $stmt = $this->db->prepare("SELECT l.*, u.username FROM logs l LEFT JOIN users u ON u.id = l.user_id $where ORDER BY l.id DESC LIMIT :lim OFFSET :off");
        if ($action !== '') {
            $stmt->bindValue('a', $action);
        }
        $stmt->bindValue('lim', self::LOGS_PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue('off', ($page - 1) * self::LOGS_PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll();
        $types = $this->db->query('SELECT DISTINCT action FROM logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
        $pages = (int) ceil($total / self::LOGS_PER_PAGE);
        if ($pages < 1) {
            $pages = 1;
        }
        $this->render('backoffice/logs/list', [
            'logs' => $logs,
            'types' => $types,
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
            'action' => $action,
        ]);
    }

    public function adminExport(): void
    {
        self::requireRole('admin');
        // all the users of the list (no pages)
        $result = $this->listUsers($this->readFilters(), false);
        $users = $result[0];
        $this->log($this->me(), 'admin_export', count($users) . ' lignes');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="khotwa_utilisateurs_' . date('Ymd_His') . '.csv"');
        echo "\xEF\xBB\xBF";   // so Excel reads the accents correctly
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Pseudo', 'E-mail', 'Rôle', 'Actif', 'Validé', 'Spécialité', 'Ville', 'Inscription', 'Dernière connexion'], ';', '"', '\\');
        foreach ($users as $u) {
            $actif = 'non';
            if ($u->getActif()) {
                $actif = 'oui';
            }
            $valide = 'non';
            if ($u->getValide()) {
                $valide = 'oui';
            }
            $line = [
                $u->getId(), $u->getUsername(), $u->getEmail(), $u->getRole(), $actif,
                $valide, $u->getSpecialite(), $u->getVille(), $u->getCreatedAt(), $u->getDerniereConnexion(),
            ];
            $safeLine = [];
            foreach ($line as $value) {
                $safeLine[] = $this->csvSafe($value);
            }
            fputcsv($out, $safeLine, ';', '"', '\\');
        }
        fclose($out);
        exit;
    }

    // Protects against "CSV injection" (a cell that starts with = + - @ is a formula in Excel)
    private function csvSafe($v): string
    {
        $v = (string) $v;
        if (preg_match('/^[=+\-@\t\r]/', $v)) {
            return "'" . $v;
        }
        return $v;
    }
}
