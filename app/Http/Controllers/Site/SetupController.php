<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-time page for creating the first admin account in the browser, so nobody
 * has to type a password into a terminal. It only works through the signed link
 * printed by `php artisan geckox:install`, and only while no admin exists.
 */
class SetupController extends Controller
{
    public function show()
    {
        abort_if(User::where('role', 'admin')->exists(), 404);

        return view('site.auth.setup');
    }

    public function store(Request $request)
    {
        abort_if(User::where('role', 'admin')->exists(), 404);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:10|confirmed',
        ]);

        $user = User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'password' => bcrypt($data['password']), 'role' => 'admin']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect(admin_url());
    }
}
