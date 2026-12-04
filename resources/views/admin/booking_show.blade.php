@extends('layouts.system')

@section('title')
<span>
	VIEW BOOKING DETAILS
</span>
@endsection

@section('content')

	<table class="table table-bordered">
		<tr><td>User</td><td>{{ $booking->user->name }} ({{ $booking->user->email }})</td></tr>
		<tr><td>Room</td><td>{{ $booking->room->name }}</td></tr>
		<tr><td>Date</td><td>{{ $booking->booking_date }}</td></tr>
		<tr><td>Remark</td><td>{{ $booking->remark ?: '-' }}</td></tr>
		<tr><td>Status</td><td>
			@if($booking->status == 0) Pending
			@elseif($booking->status == 1) Approved
			@elseif($booking->status == 2) Rejected
			@endif
		</td></tr>
	</table>

	<ul>
	@foreach($booking->audits()->with('user')->get() as $audit)
		<li>Booking has been <b>{{ $audit->event }}</b> by <b>{{ $audit->user->name }}</b> on {{ $audit->created_at->diffForHumans() }}</li>
	@endforeach
	</ul>

@endsection