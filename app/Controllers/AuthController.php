<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Services\AuthService;

/** Module 1: administrator sign-in and sign-out (UC-4). */
final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if ((new AuthService())->verifyAdmin()) {
            $this->redirect('admin');
        }
        $this->render('auth/login', ['title' => 'Administrator sign-in', 'username' => '', 'error' => null]);
    }

    public function login(): void
    {
        if (!Session::checkCsrf($_POST['_csrf'] ?? null)) {
            throw new HttpException(403, 'Your sign-in form expired. Please reload the page and try again.');
        }
        $username = (string) $this->input('username', '');
        $password = (string) ($_POST['password'] ?? '');
        if ((new AuthService())->login($username, $password)) {
            Session::flash('success', 'Signed in. Welcome back.');
            $this->redirect('admin');
        }
        http_response_code(401);
        $this->render('auth/login', ['title' => 'Administrator sign-in', 'username' => $username, 'error' => AuthService::GENERIC_ERROR]);
    }

    public function logout(): void
    {
        if (!Session::checkCsrf($_POST['_csrf'] ?? null)) {
            throw new HttpException(403, 'Your session form expired. Please reload the page and try again.');
        }
        (new AuthService())->logout();
        Session::start();
        Session::flash('success', 'You have signed out.');
        $this->redirect('admin/login');
    }
}
