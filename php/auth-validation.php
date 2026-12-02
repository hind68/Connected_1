<?php
declare(strict_types=1);

function registrationError(mixed $name, mixed $email, mixed $password, mixed $confirmation): string
{
    if (!is_string($name) || !is_string($email) || !is_string($password) || !is_string($confirmation)) {
        return 'Les champs du formulaire doivent contenir du texte.';
    }
    $length = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    if ($length < 2 || $length > 80) return 'Le nom complet doit contenir entre 2 et 80 caractères.';
    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Saisissez une adresse e-mail valide.';
    if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        return 'Le mot de passe doit contenir entre 8 et 72 octets de texte, sans caractère nul.';
    }
    if (!hash_equals($password, $confirmation)) return 'Les deux mots de passe ne correspondent pas.';
    return '';
}

function loginValidationError(mixed $email, mixed $password): string
{
    return !is_string($email) || !is_string($password) || strlen($email) > 255
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || str_contains($password, "\0")
        ? 'Saisissez une adresse e-mail valide et votre mot de passe.'
        : '';
}
