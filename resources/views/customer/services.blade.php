@extends('layouts.customer')

@section('title', 'Browse services')
@section('topbar', 'Browse services')
@section('content')
    <x-page-heading title="Our services" subtitle="Thoughtful treatments, tailored to help you feel your best." />
    @if ($services->count() > 1)
        <div class="table-tools" data-card-filter="#service-list">
            <div class="table-search"><i class="bi bi-search"></i><input type="search" class="form-control" placeholder="Search services" aria-label="Search services"></div>
            <div class="choice-filters" role="group" aria-label="Filter by category">
                <button type="button" class="choice-filter" data-filter="" aria-pressed="true">All</button>
                @foreach ($services->pluck('category')->unique() as $category)
                    <button type="button" class="choice-filter" data-filter="{{ $category }}" aria-pressed="false">{{ $category }}</button>
                @endforeach
            </div>
        </div>
    @endif
    <div class="service-grid" id="service-list">
        @forelse ($services as $service)
            <article class="service-card" data-category="{{ $service->category }}">
                @if ($service->image_path)
                    <img class="service-photo" src="{{ asset('storage/'.$service->image_path) }}" alt="{{ $service->name }}">
                @endif
                <div class="service-card-top">
                    <span class="service-icon">
                        <i class="bi {{ match(strtolower($service->category)) { 'nails' => 'bi-hand-index-thumb', 'skin' => 'bi-brightness-high', 'makeup' => 'bi-palette', default => 'bi-scissors' } }}"></i>
                    </span>
                    <span class="category-pill">{{ $service->category }}</span>
                </div>
                <h2>{{ $service->name }}</h2>
                <p>{{ $service->description ?: 'A little time just for you, with care from our salon team.' }}</p>
                <div class="service-meta">
                    <span><i class="bi bi-clock"></i> {{ $service->duration_minutes }} min</span>
                    <strong>₱{{ number_format($service->price, 2) }}</strong>
                </div>
                <a class="btn btn-outline-salon w-100 mt-3" href="{{ route('customer.booking', ['service_id' => $service->id]) }}">Book this service <i class="bi bi-arrow-right"></i></a>
            </article>
        @empty
            <div class="content-card service-empty">
                <x-empty-state icon="bi-scissors" title="Services coming soon" message="Please check back soon for our salon service menu." />
            </div>
        @endforelse
        <p class="grid-none" hidden>No services match. Try another word or category.</p>
    </div>
@endsection
