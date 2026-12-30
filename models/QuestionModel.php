<?php
declare(strict_types=1);

class QuestionModel
{
    private int $id = 0;
    private ?string $code = null;
    private string $texte = '';
    private ?string $aide = null;
    private string $categorie = 'general';
    private string $type = 'echelle';
    private string $dimension = 'stress';
    private string $niveau = 'depistage';
    private ?string $groupe = null;
    private float $coefficient = 1.0;

    private array $options = [];
    private int $ordre = 1;
    private int $actif = 1;
    private ?int $conditionQuestionId = null;
    private ?string $conditionOperateur = null;
    private ?int $conditionValeur = null;
    private string $createdAt = '';

    private int $usage = 0;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getCode(): ?string { return $this->code; }
    public function setCode(?string $code): void { $this->code = $code; }
    public function getTexte(): string { return $this->texte; }
    public function setTexte(string $texte): void { $this->texte = $texte; }
    public function getAide(): ?string { return $this->aide; }
    public function setAide(?string $aide): void { $this->aide = $aide; }
    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }
    public function getDimension(): string { return $this->dimension; }
    public function setDimension(string $dimension): void { $this->dimension = $dimension; }
    public function getNiveau(): string { return $this->niveau; }
    public function setNiveau(string $niveau): void { $this->niveau = $niveau; }
    public function getGroupe(): ?string { return $this->groupe; }
    public function setGroupe(?string $groupe): void { $this->groupe = $groupe; }
    public function getCoefficient(): float { return $this->coefficient; }
    public function setCoefficient(float $coefficient): void { $this->coefficient = $coefficient; }
    public function getOptions(): array { return $this->options; }
    public function setOptions(array $options): void { $this->options = array_values($options); }
    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): void { $this->ordre = $ordre; }
    public function getActif(): int { return $this->actif; }
    public function setActif(int $actif): void { $this->actif = $actif; }
    public function getConditionQuestionId(): ?int { return $this->conditionQuestionId; }
    public function setConditionQuestionId(?int $id): void { $this->conditionQuestionId = $id; }
    public function getConditionOperateur(): ?string { return $this->conditionOperateur; }
    public function setConditionOperateur(?string $op): void { $this->conditionOperateur = $op; }
    public function getConditionValeur(): ?int { return $this->conditionValeur; }
    public function setConditionValeur(?int $v): void { $this->conditionValeur = $v; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function getUsage(): int { return $this->usage; }
    public function setUsage(int $usage): void { $this->usage = $usage; }

    public function isScored(): bool { return $this->coefficient > 0; }
    public function hasCondition(): bool { return $this->conditionQuestionId !== null; }

    // Biggest value among the answer options (0 if there is no option)
    public function getMaxValeur(): int
    {
        if (count($this->options) == 0) {
            return 0;
        }
        $max = (int) $this->options[0]['valeur'];
        foreach ($this->options as $option) {
            if ((int) $option['valeur'] > $max) {
                $max = (int) $option['valeur'];
            }
        }
        return $max;
    }

    // Smallest value among the answer options (0 if there is no option)
    public function getMinValeur(): int
    {
        if (count($this->options) == 0) {
            return 0;
        }
        $min = (int) $this->options[0]['valeur'];
        foreach ($this->options as $option) {
            if ((int) $option['valeur'] < $min) {
                $min = (int) $option['valeur'];
            }
        }
        return $min;
    }

    public function findOption(int $valeur): ?array
    {
        foreach ($this->options as $o) {
            if ((int) $o['valeur'] === $valeur) { return $o; }
        }
        return null;
    }

    public static function fromArray(array $row): self
    {
        $q = new self();
        $q->setId((int) get_value($row, 'id', 0));
        $q->setCode(isset($row['code']) ? (string) $row['code'] : null);
        $q->setTexte((string) get_value($row, 'texte', ''));
        $q->setAide(isset($row['aide']) && $row['aide'] !== '' ? (string) $row['aide'] : null);
        $q->setCategorie((string) get_value($row, 'categorie', 'general'));
        $q->setType((string) get_value($row, 'type', 'echelle'));
        $q->setDimension((string) get_value($row, 'dimension', 'stress'));
        $q->setNiveau((string) get_value($row, 'niveau', 'depistage'));
        $q->setGroupe(isset($row['groupe']) && $row['groupe'] !== '' ? (string) $row['groupe'] : null);
        $q->setCoefficient((float) get_value($row, 'coefficient', 1));
        // The options are saved in the database as JSON text
        $options = [];
        if (isset($row['options'])) {
            if (is_array($row['options'])) {
                $options = $row['options'];
            } else {
                $decoded = json_decode((string) $row['options'], true);
                if ($decoded) {
                    $options = $decoded;
                }
            }
        }
        $q->setOptions($options);
        $q->setOrdre((int) get_value($row, 'ordre', 1));
        $q->setActif((int) get_value($row, 'actif', 1));
        $q->setConditionQuestionId(isset($row['condition_question_id']) ? (int) $row['condition_question_id'] : null);
        $q->setConditionOperateur(isset($row['condition_operateur']) ? (string) $row['condition_operateur'] : null);
        $q->setConditionValeur(isset($row['condition_valeur']) ? (int) $row['condition_valeur'] : null);
        $q->setCreatedAt((string) get_value($row, 'created_at', ''));
        $q->setUsage((int) get_value($row, 'usage_count', 0));
        return $q;
    }
}
