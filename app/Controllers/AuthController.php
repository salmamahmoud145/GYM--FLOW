<?php
declare(strict_types=1);

namespace GymFlow\Controllers;

use GymFlow\Core\Auth;
use GymFlow\Core\Config;
use GymFlow\Core\Controller;
use GymFlow\Core\Database;
use GymFlow\Core\DomainError;
use GymFlow\Core\Mailer;
use GymFlow\Core\Request;
use GymFlow\Core\Validator;
use GymFlow\Models\MemberModel;
use GymFlow\Models\NotificationModel;
use GymFlow\Models\PasswordResetModel;
use GymFlow\Models\PlanModel;
use GymFlow\Models\SubscriptionModel;
use GymFlow\Models\UserModel;


final class AuthController extends Controller
{
    public function showLogin(Request $r): void
    {
        $this->render('auth/login', [
            'pageTitle' => 'Member Log in — GymFlow', 'pageScripts' => [asset('js/auth.js')],
            'redirect' => safe_redirect_target((string) $r->query('redirect', '')) ?? '',
        ], 'public');
    }

    public function showRegister(Request $r): void
    {
        $this->render('auth/register', [
            'pageTitle' => 'Join GymFlow', 'pageScripts' => [asset('js/auth.js')],
            'plans' => (new PlanModel())->listForDisplay(), 'selectedPlan' => $r->str('plan', 'premium'),
        ], 'public');
    }

    public function showForgot(Request $r): void
    {
        $this->render('auth/forgot-password', ['pageTitle' => 'Reset Password — GymFlow', 'pageScripts' => [asset('js/forgot-password.js')]], 'public');
    }

    public function showReset(Request $r): void
    {
        $this->render('auth/reset-password', [
            'pageTitle' => 'Choose a New Password — GymFlow', 'pageScripts' => [asset('js/reset-password.js')], 'token' => $r->str('token'),
        ], 'public');
    }

    public function login(Request $r): void
    {
        try {
            $email = Validator::email($r->str('email'));
            $password = (string) $r->input('password', '');
            if ($password === '') {
                throw new DomainError('Please enter both your email and password.', 422);
            }
            if (strlen($password) > 72) {
                throw new DomainError('Password must be at most 72 characters long.', 422);
            }
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }

        $users = new UserModel();
        $user = $users->findByEmail($email);
        $max = (int) Config::get('app.login_max_attempts', 5);
        $lockFor = (int) Config::get('app.login_lock_seconds', 60);

        if ($user && ($left = $users->lockRemainingSeconds((int) $user['id'])) > 0) {
            $this->fail("Account temporarily locked due to too many failed attempts. Please retry in {$left}s.", 429, ['locked' => true, 'retry_after' => $left]);
        }

        
        $hash = $user['password_hash'] ?? '$2y$10$7lYQDkmoeMGVySWkN3sVIOQ1XS1p3LeHsbseSR5H5wb428Dlj2x3S';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            if ($user) {
                $fails = (int) $user['failed_logins'] + 1;
                if ($fails >= $max) {
                    $users->recordFailedLogin((int) $user['id'], $fails, $lockFor);
                    $this->fail("Too many failed attempts. Security lock engaged for {$lockFor} seconds.", 429, ['locked' => true, 'retry_after' => $lockFor, 'attempts' => $fails, 'max_attempts' => $max]);
                }
                $users->recordFailedLogin((int) $user['id'], $fails, null);
                $this->fail("Invalid email address or password. ({$fails}/{$max} attempts)", 401, ['attempts' => $fails, 'max_attempts' => $max]);
            }
            $this->fail('Invalid email address or password.', 401);
        }

        $users->clearFailedLogins((int) $user['id']);
        Auth::login((int) $user['id']);
        $target = safe_redirect_target((string) $r->input('redirect', ''));
        $role = (string) $user['role'];
        
        $this->json(['user' => Auth::user(), 'redirect' => $target ?? role_home($role), 'csrf' => \GymFlow\Core\Csrf::token()]);
    }

    public function register(Request $r): void
    {
        try {
            $name = Validator::maxLength(Validator::required($r->str('full_name', $r->str('name')), 'Please enter your full name.'), 120, 'Name');
            $email = Validator::email($r->str('email'));
            $phone = Validator::phone(Validator::maxLength($r->str('phone'), 30, 'Phone'));
            $password = (string) $r->input('password', '');
            $passwordConfirm = (string) $r->input('password_confirm', '');
            Validator::password($password, $passwordConfirm);
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }
        $users = new UserModel();
        if ($users->emailTaken($email)) {
            $this->fail('An account with this email already exists. Please sign in.', 409);
        }
        $plans = new PlanModel();
        $plan = $plans->find($r->str('plan', 'premium')) ?? $plans->firstActive();
        if (!$plan) {
            $this->fail('No active membership plan available.', 500);
        }

        try {
            $userId = (int) Database::transaction(function () use ($users, $email, $name, $phone, $plan, $password): int {
                $id = $users->create($email, password_hash($password, PASSWORD_DEFAULT), 'member');
                (new MemberModel())->create($id, $name, $phone !== '' ? $phone : null, 0, 'active');
                (new SubscriptionModel())->subscribe($id, $plan, 'card', 'Online Registration', false);
                (new NotificationModel())->add($id, 'ok', "Welcome to GymFlow, {$name}! Your {$plan['name']} membership is now active.");
                return $id;
            });
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {      
                $this->fail('An account with this email already exists. Please sign in.', 409);
            }
            throw $e;
        }
        Auth::login($userId);
        $this->json(['user' => Auth::user(), 'redirect' => role_home('member'), 'csrf' => \GymFlow\Core\Csrf::token()], 201);
    }

    public function logout(Request $r): void
    {
        Auth::logout();
        $this->redirect(url());
    }

    public function forgotPassword(Request $r): void
    {
        try {
            $email = Validator::email($r->str('email'));
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }
        $user = (new UserModel())->findByEmail($email);
        $resetUrl = null;
        if ($user) {
            $token = (new PasswordResetModel())->issue((int) $user['id'], (int) Config::get('app.reset_token_ttl_minutes', 60));
            $path = 'reset-password?token=' . $token;
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            Mailer::send($email, 'Reset your GymFlow password', "Use this link within 1 hour to choose a new password:\n{$scheme}://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path));
            
            $resetUrl = Config::get('app.env') === 'production' ? null : url($path);
        }
        
        $this->json(['message' => 'If an account matches that email, password reset instructions have been prepared.', 'reset_url' => $resetUrl]);
    }

    public function resetPassword(Request $r): void
    {
        $token = $r->str('token');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $this->fail('Missing or invalid reset token. Please request a new reset link.', 400);
        }
        try {
            $password = (string) $r->input('password', '');
            $passwordConfirm = (string) $r->input('password_confirm', '');
            Validator::password($password, $passwordConfirm, 'New password');
        } catch (DomainError $e) {
            $this->fail($e->getMessage(), 422);
        }
        $resets = new PasswordResetModel();
        $reset = $resets->findValid($token);
        if (!$reset) {
            $this->fail('This password reset link is invalid or has expired.', 400);
        }
        Database::transaction(function () use ($reset, $resets, $password): void {
            (new UserModel())->updatePassword((int) $reset['user_id'], password_hash($password, PASSWORD_DEFAULT));
            $resets->markUsed((int) $reset['id']);
        });
        $this->json(['message' => 'Your password has been successfully updated.']);
    }
}
