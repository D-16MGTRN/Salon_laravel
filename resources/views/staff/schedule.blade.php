@extends('layouts.staff')

@section('title', 'My schedule')
@section('topbar', 'My schedule')
@section('content')
    <x-page-heading title="My schedule" subtitle="Your working hours for the week. Ask the salon admin if something needs to change." />
    <section class="content-card">
        <x-week-nav :week-start="$weekStart" route="staff.schedule" />
        <div class="my-week">
            @foreach ($week as $day)
                <div @class(['my-week-day', 'is-today' => $day['date']->isToday()])>
                    <div><strong>{{ $day['date']->format('l') }}</strong><small>{{ $day['date']->format('M j') }}{{ $day['date']->isToday() ? ' · Today' : '' }}</small></div>
                    <div class="shift-chip is-{{ $day['status'] }}"><x-schedule-hours :day="$day" /></div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
