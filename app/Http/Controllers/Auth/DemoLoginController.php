<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DemoLoginController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const DEMO_ACCOUNTS = [
        'admin' => 'admin@sewaalat.test',
        'petugas' => 'petugas@sewaalat.test',
        'penyewa' => 'penyewa@sewaalat.test',
    ];

    public function store(Request $request): RedirectResponse
    {
        if (! config('app.demo_mode', false)) {
            abort(403, 'Mode demo tidak diaktifkan pada lingkungan ini.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(self::DEMO_ACCOUNTS))],
        ]);

        $email = self::DEMO_ACCOUNTS[(string) $validated['role']];
        $user = User::query()
            ->where('email', $email)
            ->where('is_active', true)
            ->first();

        if ($user === null) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Akun demo belum tersedia di database. Jalankan seeder terlebih dahulu.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
