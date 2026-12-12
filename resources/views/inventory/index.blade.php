<x-layouts.app title="Inventory">
    <section class="content-header"><div><span class="eyebrow">Supply stock</span><h1>Inventory</h1><p>Only physical shop supplies are tracked here. Menu products are managed separately.</p></div><a class="button ghost" href="{{ route('shop.products.index') }}">Manage menu</a></section>
    @if(session('status'))<div class="alert success">{{ session('status') }}</div>@endif @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    <section class="stat-grid">
        @foreach($items as $item)<article class="stat {{ $item->company ? 'company-'.str($item->company)->slug() : '' }}"><span>{{ $item->company ? $item->company.' · '.$item->package_size : $item->name }}</span><strong class="{{ $item->stock_quantity <= $item->low_stock_threshold ? 'warning':'' }}">{{ $item->stock_quantity }}</strong><small>{{ $item->stock_quantity <= $item->low_stock_threshold ? 'Low stock' : 'Available' }}</small></article>@endforeach
    </section>
    <section class="card owner-form"><span class="eyebrow">New movement</span><h2>Adjust supply stock</h2>
        <form class="inline-form" method="POST" action="{{ route('shop.inventory.store') }}">@csrf
            <label>Inventory item<select class="select" name="inventory_item_id" required>@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->company ? $item->company.' — '.$item->package_size : $item->name }} ({{ $item->stock_quantity }})</option>@endforeach</select></label>
            <label>Movement<select class="select" name="type"><option value="stock_in">Stock in</option><option value="adjustment">Manual adjustment</option><option value="waste">Damaged / waste</option></select></label>
            <label>Direction<select class="select" name="direction"><option value="add">Add</option><option value="remove">Remove</option></select></label>
            <label>Quantity<input type="number" name="quantity" min="1" required></label><button class="button primary">Save movement</button>
        </form>
    </section>
    <section class="card owner-form"><span class="eyebrow">Supply audit trail</span><h2>Recent movements</h2><div class="data-table-wrap"><table class="data-table"><thead><tr><th>Time</th><th>Inventory item</th><th>Type</th><th>Change</th><th>Balance</th><th>Reason</th></tr></thead><tbody>
        @forelse($movements as $movement)<tr><td>{{ $movement->created_at->format('d M Y H:i') }}</td><td class="{{ $movement->item->company ? 'company-text-'.str($movement->item->company)->slug() : '' }}">{{ $movement->item->company ? $movement->item->company.' — '.$movement->item->package_size : $movement->item->name }}</td><td>{{ str_replace('_',' ',$movement->type) }}</td><td>{{ $movement->quantity_delta > 0 ? '+':'' }}{{ $movement->quantity_delta }}</td><td>{{ $movement->quantity_after }}</td><td>{{ $movement->reason }}</td></tr>@empty<tr><td colspan="6"><div class="empty">No inventory movements yet.</div></td></tr>@endforelse
    </tbody></table></div></section>
</x-layouts.app>
