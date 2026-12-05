<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Exception;

use RuntimeException;

final class TaskNotFoundException extends RuntimeException
{
    public static function create(string $scheduleName, string $taskId): self
    {
        $message = sprintf('Task "%s" was not found in schedule "%s".', $taskId, $scheduleName);

        return new self($message);
    }
}
