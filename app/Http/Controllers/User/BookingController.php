<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Room;
use App\Models\Booking;

use Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = Auth::User();
        $rooms = Room::where('status',1)->orderBy('name','ASC')->get();
        $bookings = Booking::where('user_id', $user->id)->orderBy('booking_date', 'ASC')->get();
        return view('user.room_index', compact('rooms', 'bookings'));
    }

    public function booking($id)
    {
        $room = Room::where('status', 1)->findOrFail($id);
        $user = Auth::User();
        return view('user.room_booking', compact('room','user'));
    }

    public function bookingPost(Request $request, $id)
    {
        $room = Room::where('status', 1)->findOrFail($id);

        $this->validate($request, [
            'booking_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'remark' => 'nullable|string|max:1000',
        ], [
            'booking_date.after_or_equal' => __('Booking date cannot be in the past.'),
        ]);

        $user = Auth::User();

        $created = DB::transaction(function () use ($room, $user, $request) {

            // Kunci baris bilik supaya dua permohonan serentak tidak boleh
            // menempah bilik yang sama pada tarikh yang sama.
            Room::whereKey($room->id)->lockForUpdate()->first();

            $taken = Booking::where('room_id', $room->id)
                ->whereDate('booking_date', $request['booking_date'])
                ->whereIn('status', [0, 1])
                ->exists();

            if ($taken) {
                return false;
            }

            $booking = new Booking;
            $booking->user_id = $user->id;
            $booking->room_id = $room->id;
            $booking->booking_date = $request['booking_date'];
            $booking->remark = $request['remark'];
            $booking->save();

            return true;
        });

        if (! $created) {
            return back()->withInput()->withErrors([
                'booking_date' => __('This room is already booked on the selected date.'),
            ]);
        }

        return redirect()->route('user.room.index');

    }

    public function bookingCancel($id)
    {
        $user = Auth::User();
        $booking = Booking::where('user_id', $user->id)->where('id', $id)->where('status',0)->first();

        if($booking){
            $booking->delete();
        }

        return redirect()->route('user.room.index');

    }
}
