<?php
declare(strict_types=1);

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrfIsValid(mixed $token): bool
{
    return is_string($token) && hash_equals(csrfToken(), $token);
}
