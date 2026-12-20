<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Email;
use App\Support\UserSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request, AuditLogger $audit): RedirectResponse
    {
        $raw = $request->input('email');
        $email = is_string($raw) ? Email::normalize($raw) : null;
        $request->merge(['email' => $email]);

        $request->validate(['email' => ['required', 'email', 'max:120']]);

        $user = User::where('email', $email)->first();

        // Always run the broker (even for unknown/inactive addresses) so the
        // response and timing do not reveal which e-mails are registered. The
        // User model suppresses the notification for inactive accounts.
        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            Log::warning('password_reset_mail_failed', ['error_class' => $e::class]);
            $status = null;
        }

        if ($status === Password::RESET_LINK_SENT && $user !== null && $user->is_active) {
            $audit->record(AuditLog::EVENT_PASSWORD_RESET_REQUESTED, $user, ['actor' => null]);
        }

        return back()->with('status', __('messages.reset_link_sent'));
    }

    public function showResetForm(Request $request, string $token): View
    {
        $rawEmail = $request->query('email');

        return view('auth.reset-password', [
            'token' => $token,
            'email' => is_string($rawEmail) ? (string) Email::normalize($rawEmail) : '',
        ]);
    }

    public function reset(Request $request, AuditLogger $audit): RedirectResponse
    {
        $raw = $request->input('email');
        $email = is_string($raw) ? Email::normalize($raw) : null;
        $request->merge(['email' => $email]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])->where('is_active', true)->first();
        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('messages.password_reset_failed')]);
        }

        $resetUser = null;
        $status = Password::reset($data, function (User $user, string $password) use (&$resetUser) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            UserSessions::forgetUser($user->id);
            $resetUser = $user;
        });

        if ($status !== Password::PASSWORD_RESET || $resetUser === null) {
            throw ValidationException::withMessages(['email' => __('messages.password_reset_failed')]);
        }

        $audit->record(AuditLog::EVENT_PASSWORD_RESET, $resetUser, ['actor' => null]);

        return redirect()->route('login')->with('status', __('messages.password_reset_success'));
    }
}
