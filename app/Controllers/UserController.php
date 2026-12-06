<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Repositories\UserRepository;
use PDOException;

final class UserController extends BaseController
{
    private const ROLES = ['ADMIN', 'MANAGER', 'TECHNICIAN', 'VIEWER'];

    public function index(): void
    {
        $repo = new UserRepository($this->db);
        $search = trim((string) $this->request->query('search', ''));
        $result = $repo->paginate($search, $this->page(), $this->perPage());

        $this->render('users/index', [
            'title' => 'User accounts',
            'pageTitle' => 'User accounts',
            'pageSubtitle' => 'Roles, access and account status',
            'users' => $result['items'],
            'pagination' => $result,
            'search' => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('users/form', [
            'title' => 'New user',
            'pageTitle' => 'Create user account',
            'pageSubtitle' => 'Grant access to the maintenance system',
            'user' => null,
            'roles' => self::ROLES,
        ]);
    }

    public function store(): void
    {
        $data = $this->formData(true);
        $errors = $this->validate($data, null, true);

        if ($errors !== []) {
            $this->failBack($errors, $data, '/users/create');
        }

        $repo = new UserRepository($this->db);
        try {
            $repo->create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'full_name' => $data['full_name'],
                'role' => $data['role'],
                'is_active' => $data['is_active'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['username' => 'That username or email is already in use.'], $data, '/users/create');
            }
            throw $e;
        }

        $this->flash('success', 'User account created.');
        $this->redirect('/users');
    }

    public function edit(array $params): void
    {
        $user = (new UserRepository($this->db))->find((int) $params['id']);
        if ($user === null) {
            $this->abort(404, 'User not found.');
        }

        $this->render('users/form', [
            'title' => 'Edit user',
            'pageTitle' => 'Edit user account',
            'pageSubtitle' => $user['full_name'],
            'user' => $user,
            'roles' => self::ROLES,
        ]);
    }

    public function update(array $params): void
    {
        $repo = new UserRepository($this->db);
        $user = $repo->find((int) $params['id']);
        if ($user === null) {
            $this->abort(404, 'User not found.');
        }

        $data = $this->formData(false);
        $errors = $this->validate($data, (int) $user['user_id'], false);

        if ((int) $user['user_id'] === $this->userId() && !$data['is_active']) {
            $errors['is_active'] = 'You cannot deactivate your own account.';
        }

        if ($user['role'] === 'ADMIN'
            && (int) $user['is_active'] === 1
            && ($data['role'] !== 'ADMIN' || !$data['is_active'])
            && $repo->countActiveAdmins() <= 1) {
            $errors['role'] = 'At least one active administrator must remain.';
        }

        if ($errors !== []) {
            $this->failBack($errors, $data, '/users/' . $user['user_id'] . '/edit');
        }

        try {
            $repo->update((int) $user['user_id'], [
                'username' => $data['username'],
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'role' => $data['role'],
                'is_active' => $data['is_active'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->failBack(['username' => 'That username or email is already in use.'], $data, '/users/' . $user['user_id'] . '/edit');
            }
            throw $e;
        }

        $this->flash('success', 'User account updated.');
        $this->redirect('/users');
    }

    public function resetPassword(array $params): void
    {
        $user = (new UserRepository($this->db))->find((int) $params['id']);
        if ($user === null) {
            $this->abort(404, 'User not found.');
        }

        $password = (string) $this->input('password', '');
        $confirm = (string) $this->input('password_confirmation', '');

        $validator = new Validator([
            'password' => $password,
            'password_confirmation' => $confirm,
        ]);
        $validator->required('password', 'New password')->password('password', 8);
        $validator->required('password_confirmation', 'Confirm password');
        $validator->confirmed('password', 'password_confirmation', 'New password');

        if ($validator->fails()) {
            $this->failBack($validator->errors(), [], '/users/' . $user['user_id'] . '/edit');
        }

        (new UserRepository($this->db))->updatePassword((int) $user['user_id'], password_hash($password, PASSWORD_DEFAULT));
        $this->flash('success', 'Password reset for ' . $user['full_name'] . '.');
        $this->redirect('/users/' . $user['user_id'] . '/edit');
    }

    private function formData(bool $withPassword): array
    {
        $data = [
            'username' => trim($this->string('username')),
            'email' => trim($this->string('email')),
            'full_name' => trim($this->string('full_name')),
            'role' => strtoupper($this->string('role', 'VIEWER')),
            'is_active' => $this->boolean('is_active'),
        ];

        if ($withPassword) {
            $data['password'] = (string) $this->input('password', '');
            $data['password_confirmation'] = (string) $this->input('password_confirmation', '');
        }

        return $data;
    }

    private function validate(array $data, ?int $excludeId, bool $withPassword): array
    {
        $validator = new Validator($data);
        $validator->required('username', 'Username')->min('username', 3)->max('username', 60);
        $validator->required('email', 'Email')->email('email')->max('email', 150);
        $validator->required('full_name', 'Full name')->max('full_name', 120);
        $validator->in('role', self::ROLES);

        if ($withPassword) {
            $validator->required('password', 'Password')->password('password', 8);
            $validator->required('password_confirmation', 'Confirm password');
            $validator->confirmed('password', 'password_confirmation', 'Password');
        }

        $errors = $validator->errors();
        $repo = new UserRepository($this->db);

        if ($data['username'] !== '' && $repo->usernameExists($data['username'], $excludeId)) {
            $errors['username'] = 'This username is already taken.';
        }
        if ($data['email'] !== '' && $repo->emailExists($data['email'], $excludeId)) {
            $errors['email'] = 'This email address is already registered.';
        }

        return $errors;
    }
}
