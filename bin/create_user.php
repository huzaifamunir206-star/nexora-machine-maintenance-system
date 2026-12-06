<?php

declare(strict_types=1);

/**
 * Create a single application user from the command line.
 *
 * Usage:
 *   php bin/create_user.php
 *   php bin/create_user.php --username=admin --email=admin@example.local --name="System Administrator" --role=ADMIN
 *
 * The password is prompted locally (input is visible in the terminal).
 */

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Repositories\UserRepository;

function prompt(string $label, string $default = ''): string
{
    $suffix = $default !== '' ? " [{$default}]" : '';
    fwrite(STDOUT, $label . $suffix . ': ');
    $line = fgets(STDIN);
    $value = $line === false ? '' : trim($line);
    return $value !== '' ? $value : $default;
}

$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-zA-Z0-9_-]+)=(.*)$/', $arg, $m)) {
        $options[$m[1]] = $m[2];
    }
}

$username = $options['username'] ?? prompt('Username');
$email = $options['email'] ?? prompt('Email');
$fullName = $options['name'] ?? prompt('Full name');
$role = strtoupper($options['role'] ?? prompt('Role (ADMIN/MANAGER/TECHNICIAN/VIEWER)', 'VIEWER'));

if (!in_array($role, ['ADMIN', 'MANAGER', 'TECHNICIAN', 'VIEWER'], true)) {
    fwrite(STDERR, "Invalid role.\n");
    exit(1);
}

$password = prompt('Password (minimum 8 characters; input is visible)');
$confirm = prompt('Confirm password');

if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}
if ($password !== $confirm) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$repo = new UserRepository(\App\Core\Database::pdo());

if ($repo->usernameExists($username) || $repo->emailExists($email)) {
    fwrite(STDERR, "That username or email already exists.\n");
    exit(1);
}

$id = $repo->create([
    'username' => $username,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'full_name' => $fullName,
    'role' => $role,
    'is_active' => true,
]);

fwrite(STDOUT, "Created user #{$id} ({$username}) with role {$role}.\n");
