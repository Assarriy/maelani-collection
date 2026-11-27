<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_a_customer_password_manually(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'password' => 'old-customer-password',
        ]);
        $customer->setRememberToken('existing-remember-token');
        $customer->save();

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callAction(TestAction::make('reset_password')->table($customer), [
                'password' => 'customer-friendly-password',
                'password_confirmation' => 'customer-friendly-password',
            ])
            ->assertSuccessful();

        app(NotificationMailbox::class)->flush();
        $notification = app(NotificationMailbox::class)->pull()[0];

        $this->assertSame('Sandi berhasil direset', $notification['title']);
        $this->assertSame(
            "Sandi akun {$customer->name} berhasil diperbarui. Sampaikan sandi baru secara langsung kepada pemilik akun.",
            $notification['body'],
        );
        $this->assertTrue(Hash::check('customer-friendly-password', $customer->fresh()->password));
        $this->assertNotSame('existing-remember-token', $customer->fresh()->getRememberToken());
    }

    public function test_admin_cannot_set_a_customer_password_without_matching_confirmation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'password' => 'old-customer-password',
        ]);

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callAction(TestAction::make('reset_password')->table($customer), [
                'password' => 'customer-friendly-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertHasFormErrors(['password_confirmation']);

        $this->assertTrue(Hash::check('old-customer-password', $customer->fresh()->password));
    }

    public function test_admin_cannot_set_a_customer_password_shorter_than_eight_characters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'password' => 'old-customer-password',
        ]);

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->callAction(TestAction::make('reset_password')->table($customer), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertHasFormErrors(['password']);

        $this->assertTrue(Hash::check('old-customer-password', $customer->fresh()->password));
    }

    public function test_customer_cannot_use_admin_password_reset_action(): void
    {
        $customer = User::factory()->create();
        $target = User::factory()->create([
            'role' => User::ROLE_MITRA,
            'password' => 'old-customer-password',
        ]);

        $this->actingAs($customer)
            ->get(route('filament.admin.resources.users.index'))
            ->assertForbidden();

        $this->assertTrue(Hash::check('old-customer-password', $target->fresh()->password));
    }
}
