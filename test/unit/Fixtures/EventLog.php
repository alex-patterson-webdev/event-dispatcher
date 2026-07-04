<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Fixtures;

final class EventLog
{
    /**
     * @var list<string>
     */
    private array $events = [];

    public function record(string $event): void
    {
        $this->events[] = $event;
    }

    public function clear(): void
    {
        $this->events = [];
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return $this->events;
    }
}
