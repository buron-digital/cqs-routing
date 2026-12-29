<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\Test\Domain\Tasks\WriteSide\CreateTask;

use BuronDigital\CQSRouting\Command\Command;
use Symfony\Component\Serializer\Attribute\Ignore;

final readonly class CreateTaskWithMethodAttributeCommand implements Command
{
    public function __construct(
        public string $title,
    ) {
    }

    #[Ignore]
    public function getTitleInUppercase(): string
    {
        return strtoupper($this->title);
    }
}
