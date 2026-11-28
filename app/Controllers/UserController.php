<?php

declare(strict_types=1);

namespace App\Controllers;

use Glow\Auth\Authenticator;
use Glow\Http\Request;
use Glow\Http\Response;
use Glow\Session\Store;
use Glow\Validation\ValidationException;
use Glow\Validation\Validator;

class UserController
{
    public function __construct(
        protected Authenticator $auth,
        protected Validator $validator,
        protected Store $session,
    ) {
    }

    public function show(Request $request, string $id): Response
    {
        $user = db()->table('users')->where('id', '=', $id)->first();

        if ($user === null) {
            return Response::json(['error' => 'User not found'], 404);
        }

        return Response::json($user);
    }

    public function profile(Request $request): Response
    {
        $user = $this->auth->user();

        return Response::html(view('profile', ['user' => $user]));
    }

    public function loginForm(Request $request): Response
    {
        if ($this->auth->check()) {
            return Response::redirect('/dashboard/profile');
        }

        return Response::html(view('login', [
            'errors' => $this->session->getFlash('errors', []),
            'csrfToken' => csrf_token(),
        ]));
    }

    public function login(Request $request): Response
    {
        try {
            $credentials = $this->validator->validate($request->input(), [
                'email' => 'required|email',
                'password' => 'required',
            ]);
        } catch (ValidationException $exception) {
            $this->session->flash('errors', $exception->errors());
            $this->session->flashOld($request->only(['email']));

            return Response::redirect('/login');
        }

        if (!$this->auth->attempt((string) $credentials['email'], (string) $credentials['password'])) {
            $this->session->flash('errors', ['email' => ['Invalid credentials.']]);
            $this->session->flashOld($request->only(['email']));

            return Response::redirect('/login');
        }

        events()->dispatch('user.logged_in', $this->auth->user());

        return Response::redirect('/dashboard/profile');
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return Response::redirect('/');
    }
}
