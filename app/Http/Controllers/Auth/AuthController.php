<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Contracts\PasswordHasherInterface;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        protected AccountRepositoryInterface $accounts,
        protected PasswordHasherInterface $hasher
    ) {}

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('account.profile');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($request->input('username'));
        $password = $request->input('password');
        $isEmail = str_contains($loginInput, '@');
        $invalid = fn () => throw ValidationException::withMessages([
            'username' => ['These credentials do not match our records.'],
        ]);

        // 1. Resolve exactly one identity. Username matches win; an email only counts when it is
        //    unambiguous, because rAthena allows many game accounts to share one (e.g. a@a.com).
        $localUser = User::where('username', $loginInput)->first();
        if (!$localUser && $isEmail) {
            $byEmail = User::where('email', $loginInput)->limit(2)->get();
            $localUser = $byEmail->count() === 1 ? $byEmail->first() : null;
        }

        $gameAccount = null;
        if ($localUser && $localUser->account_id) {
            // A linked web account always uses its own game account and is never re-linked
            $gameAccount = $this->accounts->findById((int) $localUser->account_id);
        } elseif ($localUser) {
            // An unlinked web account may only pair with the game account of the same username
            $gameAccount = $this->accounts->findByUsername($localUser->username);
        } else {
            // No web account yet: a game username, or an email used by exactly one game account
            $gameAccount = $this->accounts->findByUsername($loginInput);
            if (!$gameAccount && $isEmail) {
                $count = $this->accounts->countByEmail($loginInput);
                if ($count > 1) {
                    throw ValidationException::withMessages([
                        'username' => ['Several game accounts use this email. Please sign in with your username.'],
                    ]);
                }
                $gameAccount = $count === 1 ? $this->accounts->findByEmail($loginInput) : null;
            }
            // A game account that already belongs to a web account logs in as that web account
            if ($gameAccount) {
                $localUser = User::where('account_id', $gameAccount->account_id)->first();
            }
        }

        if (!$gameAccount && !$localUser) {
            $invalid();
        }

        // Check account suspension / ban if game account exists
        if ($gameAccount && ($gameAccount->state > 0 || ($gameAccount->unban_time > 0 && $gameAccount->unban_time > time()))) {
            throw ValidationException::withMessages([
                'username' => ['This account is currently suspended or banned.'],
            ]);
        }

        // 2. Verify the password against that identity only
        $passwordValid = ($gameAccount && $this->hasher->verify($password, $gameAccount->user_pass))
            || ($localUser && Hash::check($password, $localUser->password));

        if (!$passwordValid) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        // 3. Role: only the emulator's admin group is promoted to web admin
        $user = $localUser;
        $role = $localUser?->role ?? 'user';
        if ($gameAccount && (int) $gameAccount->group_id >= (int) config('emulator.admin_group_threshold', 99)) {
            $role = 'admin';
        }

        if (!$user && $gameAccount) {
            $user = User::create([
                'account_id' => $gameAccount->account_id,
                'username' => $gameAccount->userid,
                'name' => $gameAccount->userid,
                'email' => $gameAccount->email ?: ($gameAccount->userid . '@game.local'),
                'password' => Hash::make($password),
                'role' => $role,
                'is_active' => true,
                'last_login_ip' => $request->ip(),
                'last_login_at' => now(),
            ]);
        } else {
            $updateData = [
                'last_login_ip' => $request->ip(),
                'last_login_at' => now(),
                'role' => $role,
            ];
            if ($gameAccount && !$user->account_id) {
                $updateData['account_id'] = $gameAccount->account_id;
            }
            $user->update($updateData);
        }

        // Update emulator login metrics
        if ($gameAccount) {
            $this->accounts->updateLastLogin($gameAccount->account_id, $request->ip());
        }

        // Log in session
        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        ActivityLog::log('auth.login', "User {$user->username} logged in successfully.", $user->account_id);

        return redirect()->intended(route('account.profile'))->with('success', "Welcome back, {$user->username}!");
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('account.profile');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $minUser = (int) config('emulator.registration.min_username', 4);
        $maxUser = (int) config('emulator.registration.max_username', 23);
        $minPass = (int) config('emulator.registration.min_password', 6);
        $maxPass = (int) config('emulator.registration.max_password', 32);

        $request->validate([
            'username' => [
                'required',
                'string',
                "min:{$minUser}",
                "max:{$maxUser}",
                'regex:/^[a-zA-Z0-9_]+$/',
            ],
            'password' => [
                'required',
                'string',
                "min:{$minPass}",
                "max:{$maxPass}",
                'confirmed',
            ],
            'email' => 'required|email|max:100',
            'gender' => 'required|in:M,F',
            'birthdate' => 'nullable|date',
        ]);

        $username = trim($request->input('username'));
        $email = trim($request->input('email'));
        $password = $request->input('password');

        // Check if username already exists in emulator
        if ($this->accounts->usernameExists($username) || User::where('username', $username)->exists()) {
            throw ValidationException::withMessages([
                'username' => ['This username is already taken.'],
            ]);
        }

        // Check duplicate email rule
        if (!config('emulator.registration.allow_duplicate_emails', false)) {
            if ($this->accounts->emailExists($email) || User::where('email', $email)->exists()) {
                throw ValidationException::withMessages([
                    'email' => ['This email address is already registered.'],
                ]);
            }
        }

        // 1. Hash password with emulator hasher
        $hashedGamePassword = $this->hasher->hash($password);

        // 2. Insert into Ragnarok login table
        $accountId = $this->accounts->create([
            'username' => $username,
            'password' => $hashedGamePassword,
            'email' => $email,
            'gender' => $request->input('gender'),
            'birthdate' => $request->input('birthdate', date('Y-m-d')),
            'ip' => $request->ip(),
        ]);

        // 3. Create AetherCP web user
        $user = User::create([
            'account_id' => $accountId,
            'username' => $username,
            'name' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'user',
            'is_active' => true,
            'last_login_ip' => $request->ip(),
            'last_login_at' => now(),
        ]);

        // 4. Log in new user
        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::log('auth.register', "New account registered: {$username} (ID: {$accountId})", $accountId);

        return redirect()->route('account.profile')->with('success', 'Your account has been registered successfully! Welcome to the server.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLog::log('auth.logout', "User logged out.", Auth::user()->account_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }
}

