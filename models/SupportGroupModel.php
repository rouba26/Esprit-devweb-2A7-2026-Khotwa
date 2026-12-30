<?php
/** Groupe de soutien (M4). Model = données seulement. */
class SupportGroupModel
{
    public const THEMES = ['alcool' => 'Alcohol', 'drogues' => 'Drugs', 'famille' => 'Family and loved ones',
                           'general' => 'General', 'rechute' => 'Relapse'];

    private int $id = 0;
    private string $nom = '';
    private ?string $description = null;
    private string $theme = 'general';
    private ?string $regles = null;
    private string $statut = 'actif';
    private ?int $animateurId = null;
    private string $createdAt = '';
    private ?string $animateurNom = null;   // jointure users (lecture seule)
    private int $nbPosts = 0;               // agrégat (lecture seule)

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function getTheme(): string { return $this->theme; }
    public function setTheme(string $theme): void { $this->theme = $theme; }
    public function getRegles(): ?string { return $this->regles; }
    public function setRegles(?string $regles): void { $this->regles = $regles; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getAnimateurId(): ?int { return $this->animateurId; }
    public function setAnimateurId(?int $animateurId): void { $this->animateurId = $animateurId; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function getAnimateurNom(): ?string { return $this->animateurNom; }
    public function setAnimateurNom(?string $animateurNom): void { $this->animateurNom = $animateurNom; }
    public function getNbPosts(): int { return $this->nbPosts; }
    public function setNbPosts(int $nbPosts): void { $this->nbPosts = $nbPosts; }

    public static function fromArray(array $row): self
    {
        $g = new self();
        $g->setId((int) ($row['id'] ?? 0));
        $g->setNom((string) ($row['nom'] ?? ''));
        $g->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $g->setTheme((string) ($row['theme'] ?? 'general'));
        $g->setRegles(isset($row['regles']) ? (string) $row['regles'] : null);
        $g->setStatut((string) ($row['statut'] ?? 'actif'));
        $g->setAnimateurId(isset($row['animateur_id']) ? (int) $row['animateur_id'] : null);
        $g->setCreatedAt((string) ($row['created_at'] ?? ''));
        $g->setAnimateurNom(isset($row['animateur_nom']) ? (string) $row['animateur_nom'] : null);
        $g->setNbPosts((int) ($row['nb_posts'] ?? 0));
        return $g;
    }

    public function isActive(): bool { return $this->statut === 'actif'; }
    public function themeLabel(): string { return self::THEMES[$this->theme] ?? $this->theme; }
}
