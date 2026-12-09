<?php
declare(strict_types=1);

class AssessmentModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $categorie = 'complet';
    private float $score = 0;
    private float $scoreMax = 0;
    private float $pourcentage = 0;
    private string $niveau = 'faible';
    private int $alerte = 0;
    private ?string $recommandation = null;

    private array $profil = [];
    private int $nbQuestions = 0;
    private float $seuilModere = 35;
    private float $seuilEleve = 65;
    private ?int $dureeSecondes = null;
    private string $submitToken = '';
    private string $createdAt = '';

    private array $answers = [];

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
    public function getScore(): float { return $this->score; }
    public function setScore(float $score): void { $this->score = $score; }
    public function getScoreMax(): float { return $this->scoreMax; }
    public function setScoreMax(float $scoreMax): void { $this->scoreMax = $scoreMax; }
    public function getPourcentage(): float { return $this->pourcentage; }
    public function setPourcentage(float $p): void { $this->pourcentage = $p; }
    public function getNiveau(): string { return $this->niveau; }
    public function setNiveau(string $niveau): void { $this->niveau = $niveau; }
    public function getAlerte(): int { return $this->alerte; }
    public function setAlerte(int $alerte): void { $this->alerte = $alerte; }
    public function getRecommandation(): ?string { return $this->recommandation; }
    public function setRecommandation(?string $r): void { $this->recommandation = $r; }
    public function getProfil(): array { return $this->profil; }
    public function setProfil(array $profil): void { $this->profil = $profil; }
    public function getNbQuestions(): int { return $this->nbQuestions; }
    public function setNbQuestions(int $n): void { $this->nbQuestions = $n; }
    public function getSeuilModere(): float { return $this->seuilModere; }
    public function setSeuilModere(float $s): void { $this->seuilModere = $s; }
    public function getSeuilEleve(): float { return $this->seuilEleve; }
    public function setSeuilEleve(float $s): void { $this->seuilEleve = $s; }
    public function getDureeSecondes(): ?int { return $this->dureeSecondes; }
    public function setDureeSecondes(?int $d): void { $this->dureeSecondes = $d; }
    public function getSubmitToken(): string { return $this->submitToken; }
    public function setSubmitToken(string $t): void { $this->submitToken = $t; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $c): void { $this->createdAt = $c; }
    public function getAnswers(): array { return $this->answers; }
    public function setAnswers(array $answers): void { $this->answers = $answers; }

    public function getCategoryPercents(): array
    {
        $result = [];
        if (isset($this->profil['categories'])) {
            foreach ($this->profil['categories'] as $category => $data) {
                $result[$category] = $data['pct'];
            }
        }
        return $result;
    }

    public function getDimensionPercents(): array
    {
        $result = [];
        if (isset($this->profil['dimensions'])) {
            foreach ($this->profil['dimensions'] as $dimension => $data) {
                $result[$dimension] = $data['pct'];
            }
        }
        return $result;
    }

    public function getMotivations(): array
    {
        if (isset($this->profil['motivations'])) {
            return $this->profil['motivations'];
        }
        return [];
    }

    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setId((int) get_value($row, 'id', 0));
        $a->setUserId((int) get_value($row, 'user_id', 0));
        $a->setCategorie((string) get_value($row, 'categorie', 'complet'));
        $a->setScore((float) get_value($row, 'score', 0));
        $a->setScoreMax((float) get_value($row, 'score_max', 0));
        $a->setPourcentage((float) get_value($row, 'pourcentage', 0));
        $a->setNiveau((string) get_value($row, 'niveau', 'faible'));
        $a->setAlerte((int) get_value($row, 'alerte', 0));
        $a->setRecommandation(isset($row['recommandation']) ? (string) $row['recommandation'] : null);
        // The profile is saved in the database as JSON text
        $profil = [];
        if (isset($row['profil'])) {
            if (is_array($row['profil'])) {
                $profil = $row['profil'];
            } else {
                $decoded = json_decode((string) $row['profil'], true);
                if ($decoded) {
                    $profil = $decoded;
                }
            }
        }
        $a->setProfil($profil);
        $a->setNbQuestions((int) get_value($row, 'nb_questions', 0));
        $a->setSeuilModere((float) get_value($row, 'seuil_modere', 35));
        $a->setSeuilEleve((float) get_value($row, 'seuil_eleve', 65));
        $a->setDureeSecondes(isset($row['duree_secondes']) ? (int) $row['duree_secondes'] : null);
        $a->setSubmitToken((string) get_value($row, 'submit_token', ''));
        $a->setCreatedAt((string) get_value($row, 'created_at', ''));
        return $a;
    }
}
