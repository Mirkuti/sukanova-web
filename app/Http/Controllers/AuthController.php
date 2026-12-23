<?php

namespace App\Http\Controllers;

use App\Services\FirebaseAuthClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Sign in, sign out and the forgot-password link. Port of login_page.dart. */
class AuthController extends Controller
{
    public function __construct(private readonly FirebaseAuthClient $auth)
    {
    }

    public function show()
    {
        if (session()->has('firebase.id_token')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function signIn(Request $request)
    {
        // The app validates the same two things in the same order, with
        // the same wording, before it ever calls Firebase.
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Enter your email',
            'email.email' => 'Enter a valid email',
            'password.required' => 'Enter your password',
        ]);

        $result = $this->auth->signIn($data['email'], $data['password']);

        if (! $result['ok']) {
            // Thrown rather than returned so the message lands in the same
            // error bag as the validation failures above and the view has
            // one place to look.
            throw ValidationException::withMessages(['email' => $result['error']]);
        }

        // Rotate the session id on sign-in, so a session fixed by an
        // attacker before login cannot be reused after it.
        $request->session()->regenerate();
        $request->session()->put('firebase', $result['user']);

        return redirect()->route('dashboard');
    }

    public function signOut(Request $request)
    {
        $request->session()->flush();
        $request->session()->regenerate();

        return redirect()->route('login');
    }

    public function forgotPassword(Request $request)
    {
        $email = (string) $request->input('email');

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'email' => 'Enter your email above first, then tap Forgot password?',
            ])->withInput();
        }

        $result = $this->auth->sendPasswordReset($email);

        if (! $result['ok']) {
            return back()->withErrors(['email' => $result['error']])->withInput();
        }

        return back()
            ->with('status', 'Password reset email sent to '.$email)
            ->withInput();
    }
}
