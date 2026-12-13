<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class AuthAndSeedTest extends TestCase
{
    private function teacher(): User
    {
        $school = School::create(['name' => 'S']);

        return User::create(['school_id' => $school->id, 'name' => 'T', 'email' => 't@t.test', 'password' => 'right-password', 'role' => 'TEACHER']);
    }

    public function test_login_regenerates_session_and_logout_invalidates_it(): void
    {
        $this->teacher();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 't@t.test', 'password' => 'right-password'])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertNotSame($before, session()->getId());

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_and_unknown_email_get_the_same_error_and_login_is_rate_limited(): void
    {
        $this->teacher();
        $this->post('/login', ['email' => 'nobody@t.test', 'password' => 'x'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 't@t.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        RateLimiter::clear('t@t.test|127.0.0.1');
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 't@t.test', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 't@t.test', 'password' => 'right-password'])
            ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.']);
        $this->assertGuest();
    }

    public function test_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);

        try {
            $this->app->call([new DatabaseSeeder, "run"]); // bypasses db:seed's own production prompt
        } finally {
            $this->assertSame(0, School::count());
        }
    }

    public function test_seeder_builds_demo_data_outside_production(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, School::count());
        $this->assertSame(6, \App\Models\CorrectionRequest::count());
        $this->assertSame(4, \App\Models\DecisionAudit::count());
    }
}
