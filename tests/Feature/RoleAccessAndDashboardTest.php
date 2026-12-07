<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('registration saves identity fields and always assigns penyewa role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Penyewa Baru',
        'email' => 'penyewa-baru@sewaalat.test',
        'nik_identitas' => '3171099999990001',
        'no_hp' => '081234567890',
        'alamat' => 'Jl. Merdeka No. 12, Jakarta',
        'role' => 'admin',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'penyewa-baru@sewaalat.test')->firstOrFail();

    expect($user->role)->toBe('penyewa');
    expect($user->is_active)->toBeTrue();
    expect($user->nik_identitas)->toBe('3171099999990001');
    expect($user->no_hp)->toBe('081234567890');
    expect($user->alamat)->toBe('Jl. Merdeka No. 12, Jakarta');
});

test('profile update saves nik_identitas, no_hp, and alamat', function () {
    $user = User::factory()->penyewa()->create();

    $response = $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Nama Diperbarui',
        'email' => $user->email,
        'nik_identitas' => '3171099999990002',
        'no_hp' => '081298765432',
        'alamat' => 'Jl. Sudirman No. 45',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->nik_identitas)->toBe('3171099999990002');
    expect($user->no_hp)->toBe('081298765432');
    expect($user->alamat)->toBe('Jl. Sudirman No. 45');
});

test('dashboard renders role-specific Inertia page and shares auth role and flash', function (string $role, string $component) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)
        ->withSession(['success' => 'Selamat datang!'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('auth.user.role', $role)
            ->where('auth.user.is_active', true)
            ->where('flash.success', 'Selamat datang!')
        );
})->with([
    'admin' => ['admin', 'Admin/Dashboard'],
    'petugas' => ['petugas', 'Petugas/Dashboard'],
    'penyewa' => ['penyewa', 'Penyewa/Dashboard'],
]);

test('role middleware enforces access boundaries across admin, petugas, and penyewa routes', function () {
    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $penyewa = User::factory()->penyewa()->create();

    $this->actingAs($admin)->get(route('admin.kategori.index'))->assertOk();
    $this->actingAs($admin)->get(route('petugas.antrean.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('penyewa.katalog.index'))->assertForbidden();

    $this->actingAs($petugas)->get(route('petugas.scanner.index'))->assertOk();
    $this->actingAs($petugas)->get(route('admin.kategori.index'))->assertForbidden();
    $this->actingAs($petugas)->get(route('penyewa.katalog.index'))->assertForbidden();

    $this->actingAs($penyewa)->get(route('penyewa.katalog.index'))->assertOk();
    $this->actingAs($penyewa)->get(route('admin.kategori.index'))->assertForbidden();
    $this->actingAs($penyewa)->get(route('petugas.scanner.index'))->assertForbidden();
});

test('inactive user is logged out and redirected to login with error flash', function () {
    $inactiveUser = User::factory()->penyewa()->inactive()->create();

    $response = $this->actingAs($inactiveUser)->get(route('dashboard'));

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});
