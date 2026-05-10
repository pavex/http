<?php

/**
 * Pavex HTTP v3 - Session
 *
 * Simple session wrapper with magic property access.
 * Session name is configurable via the constructor.
 * Requires PHP 8.0+.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http;


class Session
{

    const DEFAULT_SESSION_NAME = 'pavex-session';


    public function __construct(string $name = self::DEFAULT_SESSION_NAME)
    {
        session_name($name);
        session_start();
    }


    /**
     * Stores a value in the session.
     * Passing null removes the key entirely.
     */
    public function __set(string $name, mixed $value): void
    {
        if ($value === null) {
            unset($_SESSION[$name]);
            return;
        }
        $_SESSION[$name] = $value;
    }


    /**
     * Retrieves a value from the session.
     * Returns null when the key does not exist.
     */
    public function __get(string $name): mixed
    {
        return $_SESSION[$name] ?? null;
    }


    /**
     * Returns true when the key exists in the session.
     */
    public function __isset(string $name): bool
    {
        return isset($_SESSION[$name]);
    }


    /**
     * Removes a key from the session.
     */
    public function __unset(string $name): void
    {
        unset($_SESSION[$name]);
    }


}
