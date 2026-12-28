<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\LoginGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login_type' => ['required', 'in:staff,customer'],
            'login' => ['required', 'string', 'max:140'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(LoginGuard $guard): void
    {
        $login = trim($this->string('login')->toString());
        $user = $this->string('login_type')->toString() === 'customer'
            ? User::where('username', $login)->where('user_type', 'customer_portal')->first()
            : User::where('email', $login)->first();

        if ($message = $guard->blockedMessage($this, $user)) {
            throw ValidationException::withMessages(['login' => $message]);
        }

        if (!$guard->passwordMatches($user, $this->string('password')->toString()) || !$user->is_active) {
            $guard->failed($this, $user);

            throw ValidationException::withMessages(['login' => 'Giriş bilgileri hatalı.']);
        }

        Auth::login($user, $this->boolean('remember'));
        $guard->succeeded($this, $user);
    }
}
