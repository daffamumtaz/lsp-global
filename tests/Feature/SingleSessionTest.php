<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SingleSession;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SingleSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_from_second_device_logs_out_first_device(): void
    {
        $admin = User::factory()->admin()->create();

        $this->startSession();
        request()->setLaravelSession(session()->driver());
        $this->actingAs($admin);
        Event::dispatch(new Login('web', $admin, false));

        $device1Token = session(SingleSession::SESSION_KEY);
        $this->assertNotEmpty($device1Token);
        $this->assertSame($device1Token, Cache::get(SingleSession::cacheKey($admin->id)));

        $this->get('/admin')->assertOk();

        // Simulate Device 2 claiming a newer session for the same admin
        Cache::forever(SingleSession::cacheKey($admin->id), 'newer-admin-device-2-token');

        $this->get('/admin')
            ->assertRedirect('/admin/login')
            ->assertSessionHas('status', 'Sesi Anda berakhir karena akun ini masuk di perangkat lain.');
        $this->assertGuest();
    }
}
