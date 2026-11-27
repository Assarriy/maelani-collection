<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_profile(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil')
            ->assertSee('Alamat Lengkap Default')
            ->assertSee('Ubah Sandi');
    }

    public function test_user_can_update_name_and_default_address(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'address' => 'Kota Lama',
            'address_detail' => 'Alamat Lama',
        ]);

        $response = $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'address' => 'Bandung, Jawa Barat',
                'address_detail' => 'Jl. Merdeka No. 10',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertSame('Bandung, Jawa Barat', $user->fresh()->address);
        $this->assertSame('Jl. Merdeka No. 10', $user->fresh()->address_detail);
    }

    public function test_user_can_change_password_after_verifying_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secure-password']);

        $response = $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'current_password' => 'old-secure-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success', 'Profil berhasil diperbarui.');
        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_user_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secure-password']);

        $response = $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Nama Tidak Tersimpan',
                'current_password' => 'incorrect-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHasErrors([
            'current_password' => 'Sandi sementara atau sandi saat ini tidak sesuai.',
        ]);
        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertTrue(Hash::check('old-secure-password', $user->fresh()->password));
    }
}
