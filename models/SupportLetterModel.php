<?php
declare(strict_types=1);

/**
 * M4 · Feature 1: Mes Mots — saved letter model.
 * Data only; SQL and ownership checks live in MesMotsController.
 */
class SupportLetterModel
{
    public const RECIPIENTS = [
        'parent'       => 'Parent or family member',
        'friend'       => 'Friend',
        'professional' => 'Professional',
    ];

    public const GOALS = [
        'listen'     => 'Listen to me',
        'help'       => 'Help me',
        'understand' => 'Understand me',
    ];

    private int $id = 0;
    private int $userId = 0;
    private string $recipientType = 'parent';
    private string $body = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function getRecipientType(): string { return $this->recipientType; }
    public function setRecipientType(string $recipientType): void { $this->recipientType = $recipientType; }
    public function getBody(): string { return $this->body; }
    public function setBody(string $body): void { $this->body = $body; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function recipientLabel(): string
    {
        return self::RECIPIENTS[$this->recipientType] ?? $this->recipientType;
    }

    public static function fromArray(array $row): self
    {
        $l = new self();
        $l->setId((int) ($row['id'] ?? 0));
        $l->setUserId((int) ($row['user_id'] ?? 0));
        $l->setRecipientType((string) ($row['recipient_type'] ?? 'parent'));
        $l->setBody((string) ($row['body'] ?? ''));
        $l->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $l;
    }
}
