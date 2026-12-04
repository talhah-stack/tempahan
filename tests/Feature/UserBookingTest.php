<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBookingTest extends TestCase
{
    use RefreshDatabase;

    private function room(int $status = 1): Room
    {
        return Room::create(['name' => 'Bilik A', 'size' => 10, 'status' => $status]);
    }

    public function test_user_can_book_available_room_with_remark(): void
    {
        $user = User::factory()->create();
        $room = $this->room();
        $date = now()->addDay()->format('Y-m-d');

        $this->actingAs($user)
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => $date, 'remark' => 'Mesyuarat unit'])
            ->assertRedirect(route('user.room.index'));

        $this->assertDatabaseHas('bookings', ['room_id' => $room->id, 'user_id' => $user->id, 'remark' => 'Mesyuarat unit']);
    }

    public function test_room_cannot_be_double_booked_on_same_date(): void
    {
        $room = $this->room();
        $date = now()->addDay()->format('Y-m-d');
        $this->actingAs(User::factory()->create())
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => $date]);

        $this->actingAs(User::factory()->create())
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => $date])
            ->assertSessionHasErrors('booking_date');

        $this->assertSame(1, Booking::count());
    }

    public function test_rejected_booking_does_not_block_the_date(): void
    {
        $room = $this->room();
        $date = now()->addDay()->format('Y-m-d');
        $this->actingAs(User::factory()->create())
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => $date]);
        Booking::query()->update(['status' => 2]);

        $this->actingAs(User::factory()->create())
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => $date])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }

    public function test_past_date_is_rejected(): void
    {
        $room = $this->room();

        $this->actingAs(User::factory()->create())
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => now()->subDay()->format('Y-m-d')])
            ->assertSessionHasErrors('booking_date');

        $this->assertSame(0, Booking::count());
    }

    public function test_inactive_room_cannot_be_booked(): void
    {
        $room = $this->room(0);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('user.room.booking', $room->id))->assertNotFound();
        $this->actingAs($user)
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => now()->addDay()->format('Y-m-d')])
            ->assertNotFound();

        $this->assertSame(0, Booking::count());
    }

    public function test_cancel_soft_deletes_pending_booking(): void
    {
        $user = User::factory()->create();
        $room = $this->room();
        $this->actingAs($user)
            ->post(route('user.room.booking.post', $room->id), ['booking_date' => now()->addDay()->format('Y-m-d')]);
        $booking = Booking::first();

        $this->actingAs($user)->get(route('user.booking.cancel', $booking->id));

        $this->assertSoftDeleted('bookings', ['id' => $booking->id]);
    }
}
