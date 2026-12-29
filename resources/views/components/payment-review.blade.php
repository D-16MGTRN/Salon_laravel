@props(['appointment', 'action'])
@if ($appointment->payment_status === 'pending')
    <form class="action-group mt-2" method="POST" action="{{ $action }}">@csrf
        <button class="btn btn-xs btn-outline-salon" name="payment_status" value="verified">Confirm payment</button>
        <button class="btn btn-xs btn-outline-muted" name="payment_status" value="rejected" data-confirm="Mark this payment as not received? The customer will be asked to send it again.">Not received</button>
    </form>
@endif
