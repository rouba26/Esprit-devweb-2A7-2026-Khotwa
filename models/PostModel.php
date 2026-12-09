<?php
/** Post (M4) : message public, réponse (parent_id), capsule du futur ou « mon futur moi ». */
class PostModel
{
    private int $id = 0;
    private ?int $groupId = null;
    private ?int $parentId = null;
    private int $userId = 0;
    private string $type = 'public';
    private ?string $contenu = null;
    private int $anonyme = 0;
    private int $epingle = 0;
    private string $statut = 'visible';
    private int $nbSignalements = 0;
    private ?string $signaleurs = null;
    private ?string $dateCible = null;
    private ?string $vision = null;
    private ?string $lettre = null;
    private ?string $etapes = null;
    private string $createdAt = '';
    // champs de jointure (lecture seule)
    private ?string $authorName = null;
    private ?string $authorRole = null;
    private int $authorValide = 0;
    private ?string $groupName = null;
    private ?string $groupStatut = null;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getGroupId(): ?int { return $this->groupId; }
    public function setGroupId(?int $groupId): void { $this->groupId = $groupId; }
    public function getParentId(): ?int { return $this->parentId; }
    public function setParentId(?int $parentId): void { $this->parentId = $parentId; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }
    public function getContenu(): ?string { return $this->contenu; }
    public function setContenu(?string $contenu): void { $this->contenu = $contenu; }
    public function getAnonyme(): int { return $this->anonyme; }
    public function setAnonyme(int $anonyme): void { $this->anonyme = $anonyme; }
    public function getEpingle(): int { return $this->epingle; }
    public function setEpingle(int $epingle): void { $this->epingle = $epingle; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getNbSignalements(): int { return $this->nbSignalements; }
    public function setNbSignalements(int $n): void { $this->nbSignalements = $n; }
    public function getSignaleurs(): ?string { return $this->signaleurs; }
    public function setSignaleurs(?string $signaleurs): void { $this->signaleurs = $signaleurs; }
    public function getDateCible(): ?string { return $this->dateCible; }
    public function setDateCible(?string $dateCible): void { $this->dateCible = $dateCible; }
    public function getVision(): ?string { return $this->vision; }
    public function setVision(?string $vision): void { $this->vision = $vision; }
    public function getLettre(): ?string { return $this->lettre; }
    public function setLettre(?string $lettre): void { $this->lettre = $lettre; }
    public function getEtapes(): ?string { return $this->etapes; }
    public function setEtapes(?string $etapes): void { $this->etapes = $etapes; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function getAuthorName(): ?string { return $this->authorName; }
    public function setAuthorName(?string $authorName): void { $this->authorName = $authorName; }
    public function getAuthorRole(): ?string { return $this->authorRole; }
    public function setAuthorRole(?string $authorRole): void { $this->authorRole = $authorRole; }
    public function getAuthorValide(): int { return $this->authorValide; }
    public function setAuthorValide(int $authorValide): void { $this->authorValide = $authorValide; }
    public function getGroupName(): ?string { return $this->groupName; }
    public function setGroupName(?string $groupName): void { $this->groupName = $groupName; }
    public function getGroupStatut(): ?string { return $this->groupStatut; }
    public function setGroupStatut(?string $groupStatut): void { $this->groupStatut = $groupStatut; }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setGroupId(isset($row['group_id']) ? (int) $row['group_id'] : null);
        $p->setParentId(isset($row['parent_id']) ? (int) $row['parent_id'] : null);
        $p->setUserId((int) ($row['user_id'] ?? 0));
        $p->setType((string) ($row['type'] ?? 'public'));
        $p->setContenu(isset($row['contenu']) ? (string) $row['contenu'] : null);
        $p->setAnonyme((int) ($row['anonyme'] ?? 0));
        $p->setEpingle((int) ($row['epingle'] ?? 0));
        $p->setStatut((string) ($row['statut'] ?? 'visible'));
        $p->setNbSignalements((int) ($row['nb_signalements'] ?? 0));
        $p->setSignaleurs(isset($row['signaleurs']) ? (string) $row['signaleurs'] : null);
        $p->setDateCible(isset($row['date_cible']) ? (string) $row['date_cible'] : null);
        $p->setVision(isset($row['vision']) ? (string) $row['vision'] : null);
        $p->setLettre(isset($row['lettre']) ? (string) $row['lettre'] : null);
        $p->setEtapes(isset($row['etapes']) ? (string) $row['etapes'] : null);
        $p->setCreatedAt((string) ($row['created_at'] ?? ''));
        $p->setAuthorName(isset($row['author_name']) ? (string) $row['author_name'] : null);
        $p->setAuthorRole(isset($row['author_role']) ? (string) $row['author_role'] : null);
        $p->setAuthorValide((int) ($row['author_valide'] ?? 0));
        $p->setGroupName(isset($row['group_name']) ? (string) $row['group_name'] : null);
        $p->setGroupStatut(isset($row['group_statut']) ? (string) $row['group_statut'] : null);
        return $p;
    }

    /** Étapes de « Mon futur moi » : liste de ['label' => string, 'done' => bool]. */
    public function getEtapesList(): array
    {
        $raw = json_decode((string) $this->etapes, true);
        $out = [];
        if (is_array($raw)) {
            foreach ($raw as $s) {
                if (is_array($s) && isset($s['label']) && is_string($s['label'])) {
                    $out[] = ['label' => $s['label'], 'done' => !empty($s['done'])];
                }
            }
        }
        return $out;
    }

    public function isReply(): bool { return $this->parentId !== null; }
}
