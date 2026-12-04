@extends('layouts.system_user')

@section('title')
<span>
	{{ __('DASHBOARD') }}
</span>
@endsection

@section('content')
@php
	$statusBadge = function ($status) {
		return match ((int) $status) {
			0 => '<span class="badge bg-warning text-dark">'.e(__('Pending')).'</span>',
			1 => '<span class="badge bg-success">'.e(__('Approved')).'</span>',
			2 => '<span class="badge bg-danger">'.e(__('Rejected')).'</span>',
			default => '',
		};
	};
	$fmt = fn ($date) => \Carbon\Carbon::parse($date)->translatedFormat('d M Y (l)');
@endphp

<h5 class="mb-3">{{ __('Welcome') }}, {{ $user->name }}</h5>

{{-- Statistik --}}
<div class="row g-3 mb-4">
	<div class="col-md-4">
		<div class="card bg-success text-white h-100">
			<div class="card-body text-center">
				<h1 class="mb-0">{{ $stats['upcoming_approved'] }}</h1>
				{{ __('Upcoming Approved') }}
			</div>
		</div>
	</div>
	<div class="col-md-4">
		<div class="card bg-warning h-100">
			<div class="card-body text-center">
				<h1 class="mb-0">{{ $stats['pending'] }}</h1>
				{{ __('Awaiting Approval') }}
			</div>
		</div>
	</div>
	<div class="col-md-4">
		<div class="card bg-primary text-white h-100">
			<div class="card-body text-center">
				<h1 class="mb-0">{{ $stats['total'] }}</h1>
				{{ __('Total Bookings') }}
			</div>
		</div>
	</div>
</div>

{{-- Tempahan seterusnya --}}
@if($next)
<div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
	<div>
		<strong>{{ __('Your next booking') }}:</strong>
		{{ $next->room->name }} — {{ $fmt($next->booking_date) }}
		@if(\Carbon\Carbon::parse($next->booking_date)->isToday())
			<span class="badge bg-dark">{{ __('Today') }}</span>
		@endif
	</div>
</div>
@endif

<div class="row g-3">

	{{-- Tempahan akan datang --}}
	<div class="col-lg-7">
		<div class="card h-100">
			<div class="card-header d-flex justify-content-between align-items-center">
				<strong>{{ __('Upcoming Bookings') }}</strong>
				<a href="{{ route('user.room.index') }}" class="btn btn-sm btn-outline-primary">{{ __('View all') }}</a>
			</div>
			<div class="card-body p-0">
				@if($upcoming->isEmpty())
					<p class="text-muted p-3 mb-0">{{ __('You have no upcoming bookings.') }}</p>
				@else
				<table class="table mb-0">
					<thead>
						<tr>
							<th>{{ __('Date') }}</th>
							<th>{{ __('Room') }}</th>
							<th>{{ __('Status') }}</th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					@foreach($upcoming as $booking)
						<tr>
							<td>{{ $fmt($booking->booking_date) }}</td>
							<td>{{ $booking->room->name }}</td>
							<td>{!! $statusBadge($booking->status) !!}</td>
							<td class="text-end">
								@if($booking->status == 0)
								<a href="{{ route('user.booking.cancel', $booking->id) }}" onclick="return confirm('{{ __('Are you sure to cancel this booking?') }}');" class="btn btn-danger btn-sm">{{ __('Cancel') }}</a>
								@endif
							</td>
						</tr>
					@endforeach
					</tbody>
				</table>
				@endif
			</div>
		</div>
	</div>

	{{-- Bilik kosong hari ini --}}
	<div class="col-lg-5">
		<div class="card h-100">
			<div class="card-header">
				<strong>{{ __('Rooms Available Today') }}</strong>
			</div>
			<ul class="list-group list-group-flush">
				@forelse($availableToday as $room)
				<li class="list-group-item d-flex justify-content-between align-items-center">
					<span>
						{{ $room->name }}
						<small class="text-muted">· {{ $room->size }} {{ __('people') }}</small>
					</span>
					<a href="{{ route('user.room.booking', $room->id) }}" class="btn btn-sm btn-primary">{{ __('Book Now') }}</a>
				</li>
				@empty
				<li class="list-group-item text-muted">{{ __('All rooms are fully booked today.') }}</li>
				@endforelse
			</ul>
		</div>
	</div>

</div>

{{-- Keputusan terkini --}}
<div class="card mt-3">
	<div class="card-header">
		<strong>{{ __('Recent Decisions') }}</strong>
	</div>
	<ul class="list-group list-group-flush">
		@forelse($recentDecisions as $booking)
		<li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
			<span>{{ $booking->room->name }} — {{ $fmt($booking->booking_date) }}</span>
			<span>
				{!! $statusBadge($booking->status) !!}
				<small class="text-muted ms-2">{{ $booking->updated_at->diffForHumans() }}</small>
			</span>
		</li>
		@empty
		<li class="list-group-item text-muted">{{ __('No decisions yet.') }}</li>
		@endforelse
	</ul>
</div>

@endsection
