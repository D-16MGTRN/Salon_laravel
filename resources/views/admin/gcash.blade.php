@extends('layouts.admin')

@section('title', 'GCash payment')
@section('topbar', 'GCash payment')
@section('content')
    <x-page-heading title="GCash payment" subtitle="Customers pay to this account before they can submit a booking." />
    @unless ($account)
        <div class="alert alert-danger" role="alert">Online booking stays closed until you save your GCash details here.</div>
    @endunless
    <section class="content-card gcash-settings">
        <form method="POST" action="{{ route('admin.gcash.update') }}" enctype="multipart/form-data">@csrf
            <label class="form-label" for="gcash-number">GCash number</label>
            <input class="form-control @error('number') is-invalid @enderror" id="gcash-number" name="number" value="{{ old('number', $account?->number) }}" inputmode="numeric" placeholder="09XX XXX XXXX" required>
            @error('number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <label class="form-label mt-3" for="gcash-name">Account name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="gcash-name" name="name" value="{{ old('name', $account?->name) }}" placeholder="Name shown in GCash" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <label class="form-label mt-3" for="gcash-qr">QR code image {{ $account?->qr_path ? '(choose a file to replace it)' : '' }}</label>
            @if ($account?->qr_path)
                <img class="gcash-qr mb-3" src="{{ asset('storage/'.$account->qr_path) }}" alt="Current GCash QR code">
            @endif
            <input class="form-control @error('qr') is-invalid @enderror" type="file" id="gcash-qr" name="qr" accept="image/png,image/jpeg,image/webp">
            @error('qr')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <p class="table-subtitle mt-2">In the GCash app, open your QR code and save it as an image, then upload it here.</p>
            <button class="btn btn-salon mt-3" type="submit">Save GCash details</button>
        </form>
    </section>
@endsection
