<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Account Profile');
        $response->assertSee('Back to Dashboard');
        $response->assertSee('Verified name and email are locked and cannot be changed.');
        $response->assertSee('readonly', false);
        $response->assertSee('disabled', false);
        $response->assertSee('id="contact-counter"', false);
        $response->assertSee('placeholder="e.g. 09987654321"', false);
        $response->assertSee('11-digit PH mobile (09... or +639...).');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();
        $originalName = $user->name;
        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'contact_number' => '0917-555-1234',
                'purok' => 'Purok 2 - Proper',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('09175551234', $user->contact_number);
        $this->assertSame('Purok 2 - Proper', $user->purok);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
    }

    public function test_locked_name_and_email_cannot_be_changed_via_profile_update(): void
    {
        $user = User::factory()->create();
        $originalName = $user->name;
        $originalEmail = $user->email;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Tampered Name',
                'email' => 'tampered@example.com',
                'contact_number' => '0917-889-4521',
                'purok' => 'Purok 3 - Riverside',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('09178894521', $user->contact_number);
        $this->assertSame('Purok 3 - Riverside', $user->purok);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_profile_contact_and_purok_validation_rules_apply(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
            'purok' => 'Purok 1',
        ]);

        // Oversized values fail validation
        $invalidResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'contact_number' => str_repeat('1', 21),
                'purok' => str_repeat('a', 51),
            ]);

        $invalidResponse
            ->assertSessionHasErrors(['contact_number', 'purok'])
            ->assertRedirect('/profile');

        // Nullable values are accepted cleanly
        $nullResponse = $this
            ->actingAs($user)
            ->patch('/profile', [
                'contact_number' => null,
                'purok' => null,
            ]);

        $nullResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertNull($user->contact_number);
        $this->assertNull($user->purok);
    }

    public function test_profile_normalizes_plus63_and_rejects_invalid_philippine_mobile_numbers(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09171112222',
        ]);

        $validPlus63 = $this
            ->actingAs($user)
            ->patch('/profile', [
                'contact_number' => '+63 997-324-3678',
                'purok' => 'Purok 1',
            ]);

        $validPlus63
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('09973243678', $user->fresh()->contact_number);

        $invalidNumbers = [
            '123456',
            '0917123456',
            '091712345678',
            '08171234567',
            '+638171234567',
            '639171234567',
            '0917abc4567',
        ];

        foreach ($invalidNumbers as $invalidNumber) {
            $response = $this
                ->actingAs($user)
                ->from('/profile')
                ->patch('/profile', [
                    'contact_number' => $invalidNumber,
                    'purok' => 'Purok 1',
                ]);

            $response
                ->assertSessionHasErrors([
                    'contact_number' => 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).',
                ])
                ->assertRedirect('/profile');

            $this->assertSame('09973243678', $user->fresh()->contact_number);
        }
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNull(User::find($user->id));
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
