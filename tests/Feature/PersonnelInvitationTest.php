<?php

namespace Tests\Feature;

use App\Mail\PersonnelInvitationMail;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PersonnelInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): array
    {
        return [
            'admin' => Role::firstOrCreate(['role_name' => 'Administrator'], ['description' => 'System admin']),
            'official' => Role::firstOrCreate(['role_name' => 'Barangay Official'], ['description' => 'Official']),
            'staff' => Role::firstOrCreate(['role_name' => 'Barangay Staff'], ['description' => 'Staff']),
            'tanod' => Role::firstOrCreate(['role_name' => 'Tanod / Crew'], ['description' => 'Tanod']),
            'resident' => Role::firstOrCreate(['role_name' => 'Resident'], ['description' => 'Resident']),
        ];
    }

    public function test_staff_dashboard_renders_invite_personnel_section_and_invitable_roles_only(): void
    {
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'name' => 'Secretary Maria',
            'email' => 'sec.maria@dahican.ph',
            'contact_number' => '09171110001',
            'account_status' => 'Active',
        ]);

        $tanod = User::factory()->create([
            'role_id' => $roles['tanod']->role_id,
            'name' => 'Tanod Pedro',
            'email' => 'tanod.pedro@dahican.ph',
            'contact_number' => '09171110002',
            'account_status' => 'Active',
        ]);

        $official = User::factory()->create([
            'role_id' => $roles['official']->role_id,
            'name' => 'Kapitan Jose',
            'email' => 'kap.jose@dahican.ph',
            'contact_number' => '09171110003',
            'account_status' => 'Active',
        ]);

        $resident = User::factory()->create([
            'role_id' => $roles['resident']->role_id,
            'name' => 'Resident Hidden',
            'email' => 'resident.hidden@dahican.ph',
            'account_status' => 'Active',
        ]);

        $response = $this->actingAs($staff)->get(route('staff.dashboard'));

        $response->assertOk();
        $response->assertSee('Invite Personnel');
        $response->assertSee('Invite Barangay Personnel');
        $response->assertSee('Active Personnel Directory (3)');
        $response->assertSee($staff->name);
        $response->assertSee($staff->email);
        $response->assertSee($staff->contact_number);
        $response->assertSee($tanod->name);
        $response->assertSee($tanod->email);
        $response->assertSee($tanod->contact_number);
        $response->assertSee($official->name);
        $response->assertSee($official->email);
        $response->assertSee($official->contact_number);
        $response->assertViewHas('personnel', fn ($personnel) => ! $personnel->contains('id', $resident->id));
        $personnelDirectoryHtml = strstr(strstr($response->getContent(), 'Active Personnel Directory (3)') ?: '', '</main>', true);
        $this->assertIsString($personnelDirectoryHtml);
        $this->assertStringNotContainsString($resident->email, $personnelDirectoryHtml);
        $response->assertSee('Default password:');
        $response->assertSee('123456');
        $response->assertSee('Send Invitation');
        $response->assertSee(route('staff.invitePersonnel'), false);
        $response->assertSee('Tanod / Crew');
        $response->assertSee('Barangay Official');
        $response->assertSee('Barangay Staff');
        $response->assertDontSee('<option value="' . $roles['admin']->role_id . '"', false);
        $response->assertDontSee('<option value="' . $roles['resident']->role_id . '"', false);
    }

    public function test_staff_can_invite_personnel_and_send_credentials_email(): void
    {
        Mail::fake();
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);

        $targets = [
            ['email' => 'tanod.new@dahican.ph', 'name' => 'Pedro Reyes', 'role' => $roles['tanod'], 'contact' => '09987654321'],
            ['email' => 'official.new@dahican.ph', 'name' => 'Kagawad Ana', 'role' => $roles['official'], 'contact' => null],
            ['email' => 'staff.new@dahican.ph', 'name' => 'Clerk Jose', 'role' => $roles['staff'], 'contact' => '0917-555-0001'],
        ];

        foreach ($targets as $target) {
            $response = $this
                ->actingAs($staff)
                ->from(route('staff.dashboard'))
                ->post(route('staff.invitePersonnel'), [
                    'name' => $target['name'],
                    'email' => strtoupper($target['email']),
                    'role_id' => $target['role']->role_id,
                    'contact_number' => $target['contact'],
                ]);

            $response
                ->assertRedirect(route('staff.dashboard'))
                ->assertSessionHas('success', "Invitation sent to {$target['email']} as {$target['role']->role_name}.");

            $invited = User::where('email', $target['email'])->firstOrFail();

            $this->assertSame($target['name'], $invited->name);
            $this->assertSame($target['role']->role_id, $invited->role_id);
            $this->assertSame($target['contact'], $invited->contact_number);
            $this->assertSame('Active', $invited->account_status);
            $this->assertNotNull($invited->email_verified_at);
            $this->assertTrue(Hash::check('123456', $invited->password));

            $this->assertTrue(
                AuditLog::where('user_id', $staff->id)
                    ->where('action', 'PERSONNEL_INVITED')
                    ->where('details', 'like', "%{$target['email']}%")
                    ->exists()
            );

            Mail::assertSent(PersonnelInvitationMail::class, function (PersonnelInvitationMail $mail) use ($invited, $target) {
                if (! $mail->hasTo($invited->email)) {
                    return false;
                }

                $html = $mail->render();
                $mail->assertSeeInHtml($invited->name);
                $mail->assertSeeInHtml($target['role']->role_name);
                $mail->assertSeeInHtml($invited->email);
                $mail->assertSeeInHtml('123456');
                $mail->assertSeeInHtml(route('login'));
                $mail->assertSeeInHtml('Account Profile');
                $mail->assertSeeInText($invited->name);
                $mail->assertSeeInText($target['role']->role_name);
                $mail->assertSeeInText($invited->email);
                $mail->assertSeeInText('123456');

                return $mail->hasSubject('Welcome to e-Tugon – Your Barangay Portal Account')
                    && ! str_contains($html, '<img');
            });
        }

        Mail::assertSent(PersonnelInvitationMail::class, count($targets));
    }

    public function test_administrator_can_invite_and_non_staff_roles_are_forbidden(): void
    {
        Mail::fake();
        $roles = $this->seedRoles();

        foreach (['resident', 'tanod', 'official'] as $blockedKey) {
            $blockedUser = User::factory()->create([
                'role_id' => $roles[$blockedKey]->role_id,
                'account_status' => 'Active',
            ]);

            $this->actingAs($blockedUser)
                ->post(route('staff.invitePersonnel'), [
                    'name' => 'Blocked Attempt',
                    'email' => "{$blockedKey}.attempt@dahican.ph",
                    'role_id' => $roles['tanod']->role_id,
                ])
                ->assertForbidden();
        }

        Config::set('app.admin_email', 'etugon.official@gmail.com');

        $admin = User::factory()->create([
            'role_id' => $roles['admin']->role_id,
            'email' => 'etugon.official@gmail.com',
            'account_status' => 'Active',
        ]);

        $this->actingAs($admin)
            ->from(route('staff.dashboard'))
            ->post(route('staff.invitePersonnel'), [
                'name' => 'Admin Invited Tanod',
                'email' => 'admin.invited@dahican.ph',
                'role_id' => $roles['tanod']->role_id,
            ])
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('success', 'Invitation sent to admin.invited@dahican.ph as Tanod / Crew.');

        Mail::assertSent(PersonnelInvitationMail::class, 1);
    }

    public function test_staff_cannot_invite_administrator_or_resident_or_duplicate_email(): void
    {
        Mail::fake();
        $roles = $this->seedRoles();

        $staff = User::factory()->create([
            'role_id' => $roles['staff']->role_id,
            'account_status' => 'Active',
        ]);

        foreach (['admin', 'resident'] as $disallowedKey) {
            $email = "blocked.{$disallowedKey}@dahican.ph";

            $response = $this
                ->actingAs($staff)
                ->from(route('staff.dashboard'))
                ->post(route('staff.invitePersonnel'), [
                    'name' => 'Not Allowed',
                    'email' => $email,
                    'role_id' => $roles[$disallowedKey]->role_id,
                ]);

            $response
                ->assertRedirect(route('staff.dashboard'))
                ->assertSessionHasErrors('role_id');

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        $duplicateResponse = $this
            ->actingAs($staff)
            ->from(route('staff.dashboard'))
            ->post(route('staff.invitePersonnel'), [
                'name' => 'Duplicate Email',
                'email' => $staff->email,
                'role_id' => $roles['tanod']->role_id,
            ]);

        $duplicateResponse
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertSame(0, AuditLog::where('action', 'PERSONNEL_INVITED')->count());
    }
}
