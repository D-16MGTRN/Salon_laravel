@extends('layouts.admin')

@section('title', 'Sales')
@section('topbar', 'Sales')
@section('content')
    <x-page-heading title="Sales" subtitle="Revenue is recorded automatically when a service is completed." />
    <div class="sales-summary">
        <span class="summary-icon"><i class="bi bi-wallet2"></i></span>
        <div>
            <span class="summary-label">TOTAL SALES</span>
            <strong>₱{{ number_format($salesTotal, 2) }}</strong>
        </div>
    </div>
    <section class="content-card section-gap" data-filterable>
        <div class="section-heading"><div><h2>Sales records</h2><p>Completed services and their recorded revenue.</p></div></div>
        <div class="table-responsive"><table class="table salon-table align-middle mb-0"><thead><tr><th>DATE</th><th>SERVICE</th><th>CLIENT</th><th>STAFF</th><th class="text-end">AMOUNT</th><th>DETAILS</th></tr></thead><tbody>
            @forelse ($sales as $sale)
                <tr>
                    <td>{{ $sale->sold_at->format('M j, Y · g:i A') }}</td>
                    <td class="fw-semibold">{{ $sale->appointment->serviceNamesFor($sale->staff_id) }}</td>
                    <td>{{ $sale->appointment->customer->name }}</td>
                    <td>{{ $sale->staff->name }}</td>
                    <td class="text-end fw-semibold">₱{{ number_format($sale->amount, 2) }}</td>
                <td><x-appointment-details :appointment="$sale->appointment" :staff-names="$staffNames" /></td></tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-receipt" title="No sales yet" message="Completed appointment sales will be listed here." /></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="pagination-wrap">{{ $sales->links() }}</div>
    </section>
@endsection