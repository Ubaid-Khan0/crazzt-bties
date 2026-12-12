<x-layouts.app title="Order History">
    <section class="content-header"><div><span class="eyebrow">Sales records</span><h1>Order history</h1><p>Open any order to view, print, reprint, or cancel it.</p></div><a class="button primary" href="{{ route('shop.orders.create') }}">New order</a></section>
    <section class="card owner-form"><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Date</th><th>Type</th><th>Payment</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody>
        @forelse($orders as $order)<tr><td><strong>{{ $order->reference }}</strong></td><td>{{ $order->created_at->format('d M Y H:i') }}</td><td>{{ str_replace('_',' ',$order->type) }}</td><td>{{ ucfirst($order->payment_method) }} / {{ $order->payment_status }}</td><td><span class="badge {{ $order->status === 'cancelled' ? 'inactive':'active' }}">{{ $order->status }}</span></td><td class="money">PKR {{ number_format($order->total_cents/100,2) }}</td><td><a class="button small ghost" href="{{ route('shop.orders.show',$order) }}">Open</a></td></tr>
        @empty<tr><td colspan="7"><div class="empty">No orders saved yet.</div></td></tr>@endforelse
    </tbody></table></div><div>{{ $orders->links() }}</div></section>
</x-layouts.app>
