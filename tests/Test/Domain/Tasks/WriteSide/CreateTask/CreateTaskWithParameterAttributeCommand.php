<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\Test\Domain\Tasks\WriteSide\CreateTask;

use BuronDigital\CQSRouting\Command\Command;

final readonly class CreateTaskWithParameterAttributeCommand implements Command
{
    public string $title;

    public function __construct(
        #[\SensitiveParameter]
        string $title,
    ) {
        $this->title = $title;
    }
}
