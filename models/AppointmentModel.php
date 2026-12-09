<?php

class AppointmentModel
{
    private int $id = 0;
    private int $userId = 0;
    private int $professionalId = 0;
    private string $dateRdv = '';
    private string $heure = '';
    private ?string $motif = null;
    private string $mode = 'presentiel';
    private string $statut = 'en_attente';
    private ?string $meetingUrl = null;
    private string $createdAt = '';

    // Constructeur
    public function __construct()
    {
    }

    // Getters et Setters

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getProfessionalId(): int
    {
        return $this->professionalId;
    }

    public function setProfessionalId(int $professionalId): void
    {
        $this->professionalId = $professionalId;
    }

    public function getDateRdv(): string
    {
        return $this->dateRdv;
    }

    public function setDateRdv(string $dateRdv): void
    {
        $this->dateRdv = $dateRdv;
    }

    public function getHeure(): string
    {
        return $this->heure;
    }

    public function setHeure(string $heure): void
    {
        $this->heure = $heure;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function setMotif(?string $motif): void
    {
        $this->motif = $motif;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getMeetingUrl(): ?string
    {
        return $this->meetingUrl;
    }

    public function setMeetingUrl(?string $meetingUrl): void
    {
        $this->meetingUrl = $meetingUrl;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    // Transformer une ligne SQL en objet

    public static function fromArray(array $row): self
    {
        $appointment = new self();

        $appointment->setId((int) ($row['id'] ?? 0));
        $appointment->setUserId((int) ($row['user_id'] ?? 0));
        $appointment->setProfessionalId((int) ($row['professional_id'] ?? 0));
        $appointment->setDateRdv((string) ($row['date_rdv'] ?? ''));
        $appointment->setHeure((string) ($row['heure'] ?? ''));
        $appointment->setMotif($row['motif'] ?? null);
        $appointment->setMode((string) ($row['mode'] ?? 'presentiel'));
        $appointment->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $appointment->setMeetingUrl($row['meeting_url'] ?? null);
        $appointment->setCreatedAt((string) ($row['created_at'] ?? ''));

        return $appointment;
    }

    // Méthodes métier

    public function isOnline(): bool
    {
        return $this->mode === 'en_ligne';
    }

    public function isPending(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function isConfirmed(): bool
    {
        return $this->statut === 'confirme';
    }

    public function isCompleted(): bool
    {
        return $this->statut === 'termine';
    }
}
 
