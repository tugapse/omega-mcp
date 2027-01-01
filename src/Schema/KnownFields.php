<?php

namespace Omega\Mcp\Schema;

/** A change to a field that does not exist is a mistake to tell, not to skip. */
final class KnownFields
{
    /**
     * @param array<string, mixed> $changes
     * @param array<string>        $known
     */
    public static function require(array $changes, array $known, string $what): void
    {
        $unknown = array_diff(array_map(strval(...), array_keys($changes)), $known);
        if ($unknown !== []) {
            throw new \InvalidArgumentException("$what has no ".implode(', ', $unknown).'. It has: '.implode(', ', $known).'.');
        }
    }
}
