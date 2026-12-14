<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotificationDetailTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function open(User $user, string $type = 'info'): \Illuminate\Testing\TestResponse
    {
        $notification = UserNotification::send($user, $type, 'Judul', 'Isi pesan.');

        return $this->actingAs($user)->get(route('notifications.show', $notification));
    }

    public function test_time_is_shown_in_wib_with_today_and_yesterday_labels(): void
    {
        $user = User::factory()->alumni()->create();

        // 03:30 UTC = 10:30 WIB.
        $this->travelTo(Carbon::parse('2026-12-14 03:30:00', 'UTC'));
        $notification = UserNotification::send($user, 'info', 'Judul', 'Isi pesan.');
        $this->actingAs($user)->get(route('notifications.show', $notification))->assertOk()->assertSee('Hari ini, 10:30 WIB');

        $this->travelTo(Carbon::parse('2026-12-15 03:30:00', 'UTC'));
        $this->get(route('notifications.show', $notification))->assertSee('Kemarin, 10:30 WIB');

        $this->travelTo(Carbon::parse('2026-12-20 03:30:00', 'UTC'));
        $this->assertMatchesRegularExpression('/14 \w+ 2026, 10:30 WIB/', $this->get(route('notifications.show', $notification))->getContent());
    }

    public function test_day_is_decided_in_wib_not_utc(): void
    {
        $user = User::factory()->alumni()->create();

        // 18:00 UTC tanggal 14 sudah jam 01:00 WIB tanggal 15, dan "sekarang" (18:30 UTC) juga sudah tanggal 15 WIB.
        $this->travelTo(Carbon::parse('2026-12-14 18:00:00', 'UTC'));
        $notification = UserNotification::send($user, 'info', 'Judul', 'Isi pesan.');
        $this->travelTo(Carbon::parse('2026-12-14 18:30:00', 'UTC'));

        $this->actingAs($user)->get(route('notifications.show', $notification))->assertSee('Hari ini, 01:00 WIB');
    }

    public function test_mentoring_notification_highlights_the_mentoring_menu_but_others_do_not(): void
    {
        $user = User::factory()->alumni()->create();
        $active = '/href="[^"]*\/mentoring"[^>]*border-primary-dark text-primary-dark/';

        $this->assertMatchesRegularExpression($active, $this->open($user, 'mentoring')->assertOk()->getContent());
        $this->assertDoesNotMatchRegularExpression($active, $this->open($user, 'job_referral')->assertOk()->getContent());
        $this->assertDoesNotMatchRegularExpression($active, $this->get(route('notifications.alumni'))->assertOk()->getContent());
    }
}
