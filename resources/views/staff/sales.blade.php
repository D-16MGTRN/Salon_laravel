@extends('layouts.staff')

@section('title', 'My sales')
@section('topbar', 'My sales')
@section('content')
    <x-page-heading title="My sales" subtitle="Your completed appointments and personal sales records." />
    <div class="content-card" style="margin-bottom: 24px;">
        <div class="sales-summary">
            <span class="summary-icon"><i class="bi bi-wallet2"></i></span>
            <div>
                <span class="summary-label">PERSONAL SALES</span>
                <strong>₱{{ number_format($salesTotal, 2) }}</strong>
            </div>
        </div>
    </div>
    <section class="content-card section-gap" data-filterable>
        <div class="table-responsive">
            <table class="table salon-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>SERVICE</th>
                        <th>CLIENT</th>
                        <th class="text-end">AMOUNT</th>
                    <th>DETAILS</th></tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td>{{ $sale->sold_at->format('M j, Y · g:i A') }}</td>
                            <td class="fw-semibold">{{ $sale->appointment->serviceNamesFor($sale->staff_id) }}</td>
                            <td>{{ $sale->appointment->customer->name }}</td>
                            <td class="text-end fw-semibold">₱{{ number_format($sale->amount, 2) }}</td>
                        <td><x-appointment-details :appointment="$sale->appointment" :only-staff-id="auth()->id()" /></td></tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-receipt" title="No sales recorded yet" message="Your completed service sales will appear here." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $sales->links() }}</div>
    </section>
@endsection
