<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'manifestation_interet')]
#[ORM\UniqueConstraint(name: 'UNIQ_MI_MISSION_TIH', columns: ['mission_id', 'tih_id'])]
class ManifestationInteret
{
    public const CONSENT_VERSION = 'gnut06-interest-v2-20261026';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Mission::class)]
    #[ORM\JoinColumn(name: 'mission_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Mission $mission;

    #[ORM\ManyToOne(targetEntity: Tih::class)]
    #[ORM\JoinColumn(name: 'tih_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Tih $tih;

    #[ORM\Column(type: Types::TEXT)]
    private string $message;

    #[ORM\Column(name: 'professional_name', length: 160)]
    private string $professionalName;

    #[ORM\Column(name: 'professional_email', length: 180)]
    private string $professionalEmail;

    #[ORM\Column(name: 'professional_phone', length: 30, nullable: true)]
    private ?string $professionalPhone;

    #[ORM\Column(name: 'transmission_agreed', type: Types::BOOLEAN)]
    private bool $transmissionAgreed = true;

    #[ORM\Column(name: 'consent_version', length: 50)]
    private string $consentVersion = self::CONSENT_VERSION;

    #[ORM\Column(name: 'consent_given_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $consentGivenAt;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'submitted_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $submittedAt;

    #[ORM\Column(name: 'withdrawn_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $withdrawnAt = null;

    public function __construct(
        Mission $mission,
        Tih $tih,
        string $message,
        string $professionalName,
        string $professionalEmail,
        ?string $professionalPhone
    ) {
        $now = new \DateTimeImmutable();
        $this->mission = $mission;
        $this->tih = $tih;
        $this->createdAt = $now;
        $this->setSubmission($message, $professionalName, $professionalEmail, $professionalPhone, $now);
    }

    public function resend(
        string $message,
        string $professionalName,
        string $professionalEmail,
        ?string $professionalPhone
    ): void {
        if ($this->isActive()) {
            throw new \DomainException('Une manifestation active existe déjà pour cette mission.');
        }

        $this->setSubmission(
            $message,
            $professionalName,
            $professionalEmail,
            $professionalPhone,
            new \DateTimeImmutable()
        );
    }

    public function withdraw(): void
    {
        if (!$this->isActive()) {
            throw new \DomainException('Cette manifestation a déjà été retirée.');
        }

        $this->withdrawnAt = new \DateTimeImmutable();
    }

    private function setSubmission(
        string $message,
        string $professionalName,
        string $professionalEmail,
        ?string $professionalPhone,
        \DateTimeImmutable $now
    ): void {
        $this->message = trim($message);
        $this->professionalName = trim($professionalName);
        $this->professionalEmail = trim($professionalEmail);
        $this->professionalPhone = $professionalPhone === null ? null : trim($professionalPhone);
        $this->professionalPhone = $this->professionalPhone === '' ? null : $this->professionalPhone;
        $this->transmissionAgreed = true;
        $this->consentVersion = self::CONSENT_VERSION;
        $this->consentGivenAt = $now;
        $this->submittedAt = $now;
        $this->withdrawnAt = null;
    }

    public function getId(): ?int { return $this->id; }
    public function getMission(): Mission { return $this->mission; }
    public function getTih(): Tih { return $this->tih; }
    public function getMessage(): string { return $this->message; }
    public function getProfessionalName(): string { return $this->professionalName; }
    public function getProfessionalEmail(): string { return $this->professionalEmail; }
    public function getProfessionalPhone(): ?string { return $this->professionalPhone; }
    public function isTransmissionAgreed(): bool { return $this->transmissionAgreed; }
    public function getConsentVersion(): string { return $this->consentVersion; }
    public function getConsentGivenAt(): \DateTimeImmutable { return $this->consentGivenAt; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getSubmittedAt(): \DateTimeImmutable { return $this->submittedAt; }
    public function getWithdrawnAt(): ?\DateTimeImmutable { return $this->withdrawnAt; }
    public function isActive(): bool { return $this->withdrawnAt === null; }
}
