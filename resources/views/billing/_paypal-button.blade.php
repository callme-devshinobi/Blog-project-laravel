@php($paypal = app(\App\Support\PayPal::class))
@if($paypal->enabled() && auth()->check() && ! $paypal->blockedFor(auth()->user()))
    <form method="POST" action="{{ route('billing.paypal.checkout') }}" style="margin-top:12px">
        @csrf
        <button type="submit" class="btn btn-outline" style="width:100%">
            Pay {{ $paypal->currency() }} {{ $paypal->price() }} with PayPal
        </button>
        <p style="font-size:12px;opacity:.7;margin:6px 0 0">
            One payment gives you {{ $paypal->months() }} month(s) of Pro. Cards accepted via PayPal.
        </p>
    </form>
@endif
