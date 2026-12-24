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
        $this->params = $params;
    }

    /**
     * @param list<mixed> $params
     */
    public function removeParams(array $params = []): void
    {
        if (empty($params)) {
            $this->params = [];

            return;
        }

        foreach (array_map($this->resolveName(...), $params) as $name) {
            $this->removeParam($name);
        }
    }

    /**
     * @return list<string>
     */
    public function getKeys(): array
    {
        return array_map(strval(...), array_keys($this->params));
    }

    public function getValues(): array
    {
        return array_values($this->params);
    }

    public function offsetExists(mixed $offset): bool
    {
        return $this->hasParam($this->resolveName($offset));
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
        return $this->getParam($this->resolveName($offset));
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
        $this->setParam($this->resolveName($offset), $value);
    }

    public function setParam(string $name, mixed $value): void
    {
        $this->params[$name] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->removeParam($this->resolveName($offset));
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
     * @return \ArrayIterator<array-key, mixed>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->params);
    }

    /**
     * PHP turns numeric string array keys into integers, so an integer is accepted as the same parameter name.
     *
     * @throws \InvalidArgumentException
     */
    private function resolveName(mixed $name): string
    {
        if (is_string($name) || is_int($name)) {
            return (string) $name;
        }

        throw new \InvalidArgumentException(
            sprintf(
                'Parameter keys must be strings; %s key provided',
                get_debug_type($name),
            ),
        );
    }
}
