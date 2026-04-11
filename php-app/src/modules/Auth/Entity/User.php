<?php

declare(strict_types=1);

namespace App\modules\Auth\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

#[Entity]
#[Table(name: 'users')]
final class User
{
    #[Id]
    #[Column(type: 'integer')]
    #[GeneratedValue]
    private ?int $id = null;

    #[Column(type: 'string', length: 255, unique: true)]
    private string $email;

    #[Column(name: 'display_name', type: 'string', length: 120)]
    private string $displayName;

    #[Column(name: 'password_hash', type: 'string', length: 255)]
    private string $passwordHash;

    #[Column(name: 'registered_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $registeredAt;

    public function __construct(string $email, string $displayName, string $passwordHash)
    {
        $this->email = mb_strtolower(trim($email));
        $this->displayName = trim($displayName);
        $this->passwordHash = $passwordHash;
        $this->registeredAt = new DateTimeImmutable('now');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRegisteredAt(): DateTimeImmutable
    {
        return $this->registeredAt;
    }
}
