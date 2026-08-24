<?php
namespace App\Modules\User\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $rules = [
            'username' => 'required|string|max:50|unique:users|alpha_dash',
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
        ];

        // reCAPTCHA hanya wajib di mode online (konsisten dengan LoginController)
        if (env('ASSET_MODE') !== 'offline') {
            $rules['g-recaptcha-response'] = 'required|recaptchav3:login,0.7';
        }

        $request->validate($rules, [
            'g-recaptcha-response.required' => __('recaptcha_token_missing'),
            'g-recaptcha-response.recaptchav3' => __('recaptcha_verification_failed'),
        ]);

        $formTime = $request->input('form_time', 0);
        if (time() - $formTime < 3) {
            return back()->withErrors(['email' => __('too_fast')]);
        }

        $user = User::create([
            'username' => $request->username,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
        ]);

        $user->sendEmailVerificationNotification();

        Auth::login($user);
        return redirect()->route('verification.notice')->with('success', __('account_created_successfully'));
    }
}
