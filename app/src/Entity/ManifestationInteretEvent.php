<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'manifestation_interet_event')]
class ManifestationInteretEvent
{
    public const ACTION_SENT = 'sent';
    public const ACTION_RESENT = 'resent';
    public const ACTION_WITHDRAWN = 'withdrawn';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ManifestationInteret::class)]
    #[ORM\JoinColumn(name: 'interet_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ManifestationInteret $interet;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'actor_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $actor;

    #[ORM\Column(length: 20)]
    private string $action;

    #[ORM\Column(name: 'occurred_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $occurredAt;

    public function __construct(ManifestationInteret $interet, User $actor, string $action)
    {
        if (!in_array($action, [self::ACTION_SENT, self::ACTION_RESENT, self::ACTION_WITHDRAWN], true)) {
            throw new \InvalidArgumentException('Action inconnue.');
        }

        $this->interet = $interet;
        $this->actor = $actor;
        $this->action = $action;
        $this->occurredAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getInteret(): ManifestationInteret { return $this->interet; }
    public function getActor(): ?User { return $this->actor; }
    public function getAction(): string { return $this->action; }
    public function getOccurredAt(): \DateTimeImmutable { return $this->occurredAt; }
}
