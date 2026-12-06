<?php
declare(strict_types=1);

class ConsultationModel
{
    private int $id = 0;
    private int $appointmentId = 0;
    private string $motif = '';
    private string $symptomes = '';
    private string $diagnostic = '';
    private string $traitement = '';
    private string $dateConsultation = '';

    public function __construct() {}

    public function getId(): int { return $this->id; }
    public function setId(int $v): void { $this->id = $v; }
    public function getAppointmentId(): int { return $this->appointmentId; }
    public function setAppointmentId(int $v): void { $this->appointmentId = $v; }
    public function getMotif(): string { return $this->motif; }
    public function setMotif(string $v): void { $this->motif = $v; }
    public function getSymptomes(): string { return $this->symptomes; }
    public function setSymptomes(string $v): void { $this->symptomes = $v; }
    public function getDiagnostic(): string { return $this->diagnostic; }
    public function setDiagnostic(string $v): void { $this->diagnostic = $v; }
    public function getTraitement(): string { return $this->traitement; }
    public function setTraitement(string $v): void { $this->traitement = $v; }
    public function getDateConsultation(): string { return $this->dateConsultation; }
    public function setDateConsultation(string $v): void { $this->dateConsultation = $v; }

    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setId((int)($row['id'] ?? 0));
        $item->setAppointmentId((int)($row['appointment_id'] ?? 0));
        $item->setMotif((string)($row['motif'] ?? ''));
        $item->setSymptomes((string)($row['symptomes'] ?? ''));
        $item->setDiagnostic((string)($row['diagnostic'] ?? ''));
        $item->setTraitement((string)($row['traitement'] ?? ''));
        $item->setDateConsultation((string)($row['date_consultation'] ?? ''));
        return $item;
    }
}
