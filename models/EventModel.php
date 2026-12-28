<?php
/** Model = données seulement (attributs privés + getters/setters). */
class EventModel
{
    private int $id = 0;
    private int $campaignId = 0;
    private string $titre = '';
    private ?string $description = null;
    private string $dateEvent = '';
    private string $heure = '00:00:00';
    private string $format = 'in_person';   // in_person | online
    private string $lieu = '';
    private ?string $ville = null;
    private int $capacite = 1;
    private int $nbInscrits = 0;
    private int $organisateurId = 0;
    private string $statut = 'publie';
    private string $createdAt = '';
    private string $campaignTitre = '';      // champs d'affichage (jointures)
    private string $organisateurNom = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getCampaignId(): int { return $this->campaignId; }
    public function setCampaignId(int $campaignId): void { $this->campaignId = $campaignId; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function getDateEvent(): string { return $this->dateEvent; }
    public function setDateEvent(string $dateEvent): void { $this->dateEvent = $dateEvent; }
    public function getHeure(): string { return $this->heure; }
    public function setHeure(string $heure): void { $this->heure = $heure; }
    public function getFormat(): string { return $this->format; }
    public function setFormat(string $format): void { $this->format = $format === 'online' ? 'online' : 'in_person'; }
    public function isOnline(): bool { return $this->format === 'online'; }
    public function getLieu(): string { return $this->lieu; }
    public function setLieu(string $lieu): void { $this->lieu = $lieu; }
    public function getVille(): ?string { return $this->ville; }
    public function setVille(?string $ville): void { $this->ville = $ville; }
    public function getCapacite(): int { return $this->capacite; }
    public function setCapacite(int $capacite): void { $this->capacite = $capacite; }
    public function getNbInscrits(): int { return $this->nbInscrits; }
    public function setNbInscrits(int $nbInscrits): void { $this->nbInscrits = $nbInscrits; }
    public function getOrganisateurId(): int { return $this->organisateurId; }
    public function setOrganisateurId(int $organisateurId): void { $this->organisateurId = $organisateurId; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function getCampaignTitre(): string { return $this->campaignTitre; }
    public function setCampaignTitre(string $campaignTitre): void { $this->campaignTitre = $campaignTitre; }
    public function getOrganisateurNom(): string { return $this->organisateurNom; }
    public function setOrganisateurNom(string $organisateurNom): void { $this->organisateurNom = $organisateurNom; }

    public static function fromArray(array $row): self
    {
        $e = new self();
        $e->setId((int) ($row['id'] ?? 0));
        $e->setCampaignId((int) ($row['campaign_id'] ?? 0));
        $e->setTitre((string) ($row['titre'] ?? ''));
        $e->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $e->setDateEvent((string) ($row['date_event'] ?? ''));
        $e->setHeure((string) ($row['heure'] ?? '00:00:00'));
        $e->setFormat((string) ($row['format'] ?? 'in_person'));
        $e->setLieu((string) ($row['lieu'] ?? ''));
        $e->setVille(isset($row['ville']) ? (string) $row['ville'] : null);
        $e->setCapacite((int) ($row['capacite'] ?? 1));
        $e->setNbInscrits((int) ($row['nb_inscrits'] ?? 0));
        $e->setOrganisateurId((int) ($row['organisateur_id'] ?? 0));
        $e->setStatut((string) ($row['statut'] ?? 'publie'));
        $e->setCreatedAt((string) ($row['created_at'] ?? ''));
        $e->setCampaignTitre((string) ($row['campaign_titre'] ?? ''));
        $e->setOrganisateurNom((string) ($row['organisateur_nom'] ?? ''));
        return $e;
    }
}
