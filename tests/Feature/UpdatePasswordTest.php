<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdatePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_is_redirected_from_legacy_change_password_page(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->get(route('password.edit'));

        $response->assertRedirect(route('profile.edit'));
    }

    public function test_guest_is_redirected_from_change_password_page(): void
    {
        $response = $this->get(route('password.edit'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_change_password_after_verifying_temporary_password(): void
    {
        $customer = User::factory()->create(['password' => 'temporary-password']);

        $response = $this->actingAs($customer)
            ->put(route('password.update'), [
                'current_password' => 'temporary-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('success', 'Sandi berhasil diperbarui.');
        $this->assertTrue(Hash::check('new-secure-password', $customer->fresh()->password));
    }

    public function test_customer_cannot_change_password_with_incorrect_temporary_password(): void
    {
        $customer = User::factory()->create(['password' => 'temporary-password']);

        $response = $this->actingAs($customer)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'incorrect-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHasErrors([
            'current_password' => 'Sandi sementara atau sandi saat ini tidak sesuai.',
        ]);
        $this->assertTrue(Hash::check('temporary-password', $customer->fresh()->password));
    }

    public function test_customer_must_choose_a_new_password_with_at_least_eight_characters(): void
    {
        $customer = User::factory()->create(['password' => 'temporary-password']);

        $response = $this->actingAs($customer)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'temporary-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHasErrors(['password']);
        $this->assertTrue(Hash::check('temporary-password', $customer->fresh()->password));
    }

    public function test_customer_must_confirm_the_new_password(): void
    {
        $customer = User::factory()->create(['password' => 'temporary-password']);

        $response = $this->actingAs($customer)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'temporary-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'different-secure-password',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHasErrors([
            'password' => 'Konfirmasi sandi baru tidak sesuai.',
        ]);
        $this->assertTrue(Hash::check('temporary-password', $customer->fresh()->password));
    }
}
