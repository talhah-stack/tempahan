<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function booking(User $user, Room $room, string $date, int $status): Booking
    {
        $booking = new Booking;
        $booking->user_id = $user->id;
        $booking->room_id = $room->id;
        $booking->booking_date = $date;
        $booking->status = $status;
        $booking->save();

        return $booking;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_only_own_bookings_and_correct_counts(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $roomA = Room::create(['name' => 'Bilik Alpha', 'size' => 10, 'status' => 1]);
        $roomB = Room::create(['name' => 'Bilik Beta', 'size' => 5, 'status' => 1]);
        Room::create(['name' => 'Bilik Tutup', 'size' => 5, 'status' => 0]);

        $tomorrow = now()->addDay()->format('Y-m-d');
        $this->booking($user, $roomA, $tomorrow, 1);                               // lulus, akan datang
        $this->booking($user, $roomB, now()->addDays(3)->format('Y-m-d'), 0);      // menunggu
        $this->booking($user, $roomA, now()->subDays(3)->format('Y-m-d'), 1);      // lulus, lepas
        $this->booking($user, $roomB, now()->addDays(5)->format('Y-m-d'), 2);      // ditolak
        $this->booking($other, $roomB, now()->format('Y-m-d'), 1);                 // orang lain, hari ini

        $response = $this->actingAs($user)->get(route('user.dashboard'))->assertOk();

        $response->assertViewHas('stats', [
            'upcoming_approved' => 1,
            'pending' => 1,
            'total' => 4,
        ]);
        $response->assertViewHas('upcoming', fn ($upcoming) => $upcoming->count() === 2
            && $upcoming->every(fn ($b) => $b->user_id === $user->id));
        $response->assertViewHas('next', fn ($next) => $next->booking_date === $tomorrow);

        // Beta ditempah orang lain hari ini; bilik tidak aktif tidak dipaparkan.
        $response->assertViewHas('availableToday', fn ($rooms) => $rooms->pluck('name')->all() === ['Bilik Alpha']);
        $response->assertSee('Bilik Alpha');
    }

    public function test_dashboard_renders_with_no_bookings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('You have no upcoming bookings.');
    }
}
