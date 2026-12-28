<?php
/** Model = données seulement (attributs privés + getters/setters). */
class CampaignModel
{
    private int $id = 0;
    private string $titre = '';
    private ?string $description = null;
    private ?string $image = null;
    private string $dateDebut = '';
    private string $dateFin = '';
    private string $createdAt = '';
    private string $statut = 'planifiee';   // calculé selon les dates (non stocké en base)
    private int $nbEvents = 0;              // champ d'affichage (sous-requête)
    private int $supportGoal = 100;         // objectif de soutiens (barre de progression)
    private int $nbSupports = 0;            // champ d'affichage (sous-requête)
    private bool $supportedByMe = false;    // champ d'affichage (membre connecté)

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function setDateDebut(string $dateDebut): void { $this->dateDebut = $dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function setDateFin(string $dateFin): void { $this->dateFin = $dateFin; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getNbEvents(): int { return $this->nbEvents; }
    public function setNbEvents(int $nbEvents): void { $this->nbEvents = $nbEvents; }

    public function getSupportGoal(): int { return $this->supportGoal; }
    public function setSupportGoal(int $supportGoal): void { $this->supportGoal = max(1, $supportGoal); }
    public function getNbSupports(): int { return $this->nbSupports; }
    public function setNbSupports(int $nbSupports): void { $this->nbSupports = $nbSupports; }
    public function isSupportedByMe(): bool { return $this->supportedByMe; }
    public function setSupportedByMe(bool $supportedByMe): void { $this->supportedByMe = $supportedByMe; }
    public function getSupportPercent(): int { return min(100, (int) round($this->nbSupports / max(1, $this->supportGoal) * 100)); }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int) ($row['id'] ?? 0));
        $c->setTitre((string) ($row['titre'] ?? ''));
        $c->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $c->setImage(isset($row['image']) ? (string) $row['image'] : null);
        $c->setDateDebut((string) ($row['date_debut'] ?? ''));
        $c->setDateFin((string) ($row['date_fin'] ?? ''));
        $c->setCreatedAt((string) ($row['created_at'] ?? ''));
        $c->setNbEvents((int) ($row['nb_events'] ?? 0));
        $c->setSupportGoal((int) ($row['support_goal'] ?? 100));
        $c->setNbSupports((int) ($row['nb_supports'] ?? 0));
        $c->setSupportedByMe(!empty($row['supported_by_me']));
        return $c;
    }
}
