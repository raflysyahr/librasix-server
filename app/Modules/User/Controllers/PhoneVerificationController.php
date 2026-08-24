<?php

namespace App\Modules\User\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhoneVerificationController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        return view('user.phone-verify', compact('user'));
    }

    public function sendCode(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:10|max:20'
        ]);

        $user = Auth::user();

        if (User::isTemporaryPhone($request->phone)) {
            return back()->with('error', __('invalid_phone_number'));
        }

        $user->update(['phone' => $request->phone]);
        $user->sendPhoneVerificationCode();

        return back()->with('success', __('verification_code_sent'));
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6'
        ]);

        $user = Auth::user();

        if (strtoupper($request->code) !== strtoupper($user->phone_verify_code)) {
            return back()->with('error', __('verification_code_incorrect'));
        }

        if (!$user->phone_verify_expires_at || !$user->phone_verify_expires_at->isFuture()) {
            return back()->with('error', __('verification_code_expired'));
        }

        $user->update([
            'phone_verified' => true,
            'phone_verify_code' => null,
            'phone_verify_expires_at' => null,
        ]);

        return back()->with('success', __('phone_verified'));
    }

    public function resend()
    {
        $user = Auth::user();

        if (!$user->phone) {
            return back()->with('error', __('enter_phone_first'));
        }

        $user->sendPhoneVerificationCode();

        return back()->with('success', __('new_code_sent'));
    }
}
