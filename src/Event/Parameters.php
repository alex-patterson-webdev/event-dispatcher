<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Event;

final class Parameters implements ParametersInterface
{
    /**
     * @param array<array-key, mixed> $params
     */
    public function __construct(private array $params = [])
    {
        $this->setParams($params);
    }

    public function count(): int
    {
        return count($this->params);
    }

    public function isEmpty(): bool
    {
        return empty($this->params);
    }

    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * @param array<array-key, mixed> $params
     */
    public function setParams(array $params): void
    {
        foreach (array_keys($params) as $name) {
            $this->assertStringKey($name);
        }

        $this->removeParams();
        foreach ($params as $name => $value) {
            $this->setParam($name, $value);
        }
    }

    /**
     * @param list<mixed> $params
     */
    public function removeParams(array $params = []): void
    {
        if (empty($params)) {
            $params = $this->getKeys();
        }

        foreach ($params as $name) {
            $this->assertStringKey($name);
            $this->removeParam($name);
        }
    }

    /**
     * @return list<string>
     */
    public function getKeys(): array
    {
        return array_keys($this->params);
    }

    public function getValues(): array
    {
        return array_values($this->params);
    }

    public function offsetExists(mixed $offset): bool
    {
        $this->assertStringKey($offset);

        return $this->hasParam($offset);
    }

    /**
     * @param string $name
     *
     * @return bool
     */
    public function hasParam(string $name): bool
    {
        return array_key_exists($name, $this->params);
    }

    public function offsetGet(mixed $offset): mixed
    {
        $this->assertStringKey($offset);

        return $this->getParam($offset);
    }

    public function getParam(string $name, mixed $default = null): mixed
    {
        if ($this->hasParam($name)) {
            return $this->params[$name];
        }

        return $default;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->assertStringKey($offset);

        $this->setParam($offset, $value);
    }

    public function setParam(string $name, mixed $value): void
    {
        $this->params[$name] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->assertStringKey($offset);

        $this->removeParam($offset);
    }

    public function removeParam(string $name): bool
    {
        if ($this->hasParam($name)) {
            unset($this->params[$name]);
            return true;
        }

        return false;
    }

    /**
     * @return \ArrayIterator<string, mixed>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->params);
    }

    /**
     * @throws \InvalidArgumentException
     *
     * @phpstan-assert string $name
     */
    private function assertStringKey(mixed $name): void
    {
        if (is_string($name)) {
            return;
        }

        throw new \InvalidArgumentException(
            sprintf(
                'Parameter keys must be strings; %s key provided',
                get_debug_type($name),
            ),
        );
    }
}
