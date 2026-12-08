<?php
declare(strict_types=1);

// Shared request, output, CSRF, and form-validation helpers.
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url = 'index.php'): never
{
    if (!preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|/)~i', $url)) {
        $url = BASE_URL . '/' . $url;
    }
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419);
        exit('Your session token expired. Go back, refresh the page, and try again.');
    }
}

function post_string(string $key, int $max = 255, bool $required = true): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    if ($required && $value === '') {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is required.');
    }
    if (mb_strlen($value) > $max) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is too long.');
    }
    return $value;
}

function post_int(string $key, int $min = 0): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $min) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is invalid.');
    }
    return $value;
}

function post_amount(string $key, float $min = 0): float
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_FLOAT);
    if ($value === false || !is_finite((float)$value) || $value < $min) {
        throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $key)) . ' is invalid.');
    }
    return round((float)$value, 2);
}
