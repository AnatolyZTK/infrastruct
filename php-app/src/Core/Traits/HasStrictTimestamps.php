<?php

namespace App\Core\Traits;

use DateTime;

trait HasStrictTimestamps
{
    /**
     * Дата создания.
     */
    #[ORM\Column(name: 'created_at', type: 'datetime', nullable: false)]
    #[Groups(['list', 'detail', 'with-timestamps'])]
    public DateTime $createdAt;

    /**
     * Дата изменения.
     */
    #[ORM\Column(name: 'updated_at', type: 'datetime', nullable: false)]
    #[Groups(['list', 'detail', 'with-timestamps'])]
    public DateTime $updatedAt;

    #[ORM\PrePersist]
    public function onPrePersistTimestamps(): void
    {
        $this->createdAt = new DateTime();
        $this->updatedAt = $this->createdAt;
    }

    #[ORM\PreUpdate]
    public function onPreUpdateTimestamps(): void
    {
        $this->updatedAt = new DateTime();
    }
}