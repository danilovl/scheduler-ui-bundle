<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Service;

final class HandledMessageCollector
{
    /**
     * @var list<object>
     */
    public array $messages = [];

    public function add(object $message): void
    {
        $this->messages[] = $message;
    }
}
