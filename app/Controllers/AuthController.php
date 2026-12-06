<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Repositories\UserRepository;

final class AuthController extends BaseController
{
    public function showLogin(): void
    {
        $this->render('auth/login', [
            'title' => 'Sign in',
            'errors' => [],
            'old' => [],
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $login = trim($this->string('login'));
        $password = (string) $this->input('password', '');

        $validator = new Validator(['login' => $login, 'password' => $password]);
        $validator->required('login', 'Username or email')->max('login', 150);
        $validator->required('password', 'Password');

        if ($validator->fails()) {
            $this->render('auth/login', [
                'title' => 'Sign in',
                'errors' => $validator->errors(),
                'old' => ['login' => $login],
            ], 'layouts/auth');
            return;
        }

        $result = Auth::attempt($login, $password);
        if (!$result['ok']) {
            $this->render('auth/login', [
                'title' => 'Sign in',
                'errors' => ['login' => $result['message']],
                'old' => ['login' => $login],
            ], 'layouts/auth');
            return;
        }

        $intended = Session::get('_intended');
        Session::remove('_intended');
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            $this->redirect($intended);
        }

        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start($this->config);
        Session::flash('success', 'You have been signed out.');
        $this->redirect('/login');
    }

    public function showProfile(): void
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }

        $this->render('profile/index', [
            'title' => 'My profile',
            'pageTitle' => 'My profile',
            'pageSubtitle' => 'Account details and password security',
            'user' => $user,
        ]);
    }

    public function updatePassword(): void
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }

        $current = (string) $this->input('current_password', '');
        $new = (string) $this->input('new_password', '');
        $confirm = (string) $this->input('new_password_confirmation', '');

        $validator = new Validator([
            'current_password' => $current,
            'new_password' => $new,
            'new_password_confirmation' => $confirm,
        ]);
        $validator->required('current_password', 'Current password');
        $validator->required('new_password', 'New password')->password('new_password', 8);
        $validator->required('new_password_confirmation', 'Confirm password');
        $validator->confirmed('new_password', 'new_password_confirmation', 'New password');

        if ($validator->fails()) {
            $this->failBack($validator->errors(), [], '/profile');
        }

        $users = new UserRepository($this->db);
        $record = $users->findWithHash($this->userId());
        if ($record === null || !password_verify($current, (string) $record['password_hash'])) {
            $this->failBack(['current_password' => 'Your current password is incorrect.'], [], '/profile');
        }

        $users->updatePassword($this->userId(), password_hash($new, PASSWORD_DEFAULT));
        Auth::refresh();
        $this->flash('success', 'Your password has been updated.');
        $this->redirect('/profile');
    }
}
