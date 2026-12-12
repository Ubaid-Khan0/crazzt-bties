<x-layouts.app title="New Order">
    <section class="content-header"><div><span class="eyebrow">Manual POS</span><h1>New order</h1><p>Enter the order details. Prices and stock are verified again when saved.</p></div><a class="button ghost" href="{{ route('shop.orders.index') }}">Order history</a></section>
    @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    @if($products->isEmpty())<div class="alert error">Add at least one active product before entering an order. <a href="{{ route('shop.products.index') }}">Add products</a></div>@endif
    <form method="POST" action="{{ route('shop.orders.store') }}" class="stack">@csrf<input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
        <section class="card owner-form"><span class="eyebrow">Order details</span><h2>Service and customer</h2><div class="form-grid">
            <label>Order type<select class="select" name="type" data-order-type required><option value="dine_in" @selected(old('type') === 'dine_in')>Dine-in</option><option value="takeaway" @selected(old('type') === 'takeaway')>Takeaway</option><option value="delivery" @selected(old('type') === 'delivery')>Home delivery</option></select></label>
            <div class="full form-grid" data-delivery-fields hidden>
                <label>Customer name<input name="customer_name" maxlength="255" value="{{ old('customer_name') }}" disabled></label><label>Phone number<input name="customer_phone" maxlength="32" value="{{ old('customer_phone') }}" disabled></label>
                <label class="full">Delivery address<textarea class="select" name="delivery_address" rows="2" maxlength="1000" disabled>{{ old('delivery_address') }}</textarea></label>
            </div>
        </div></section>
        <section class="card owner-form"><span class="eyebrow">Items</span><h2>Select quantities</h2>
            <div class="category-buttons" data-category-buttons>@foreach($categories as $category)<button class="category-button @if($loop->first) active @endif" type="button" data-category="{{ $category }}">{{ $category }}</button>@endforeach</div>
            <div class="subcategory-buttons" data-subcategory-buttons></div>
            @php($pizzaGroups = $products->where('category', 'Pizza')->groupBy(fn ($product) => $product->subcategory()))
            @php($drinkGroups = $products->where('category', 'Cold Drinks')->groupBy(fn ($product) => $product->subcategory()))
            <div class="data-table-wrap" data-products-table hidden><table class="data-table"><tbody>
            @foreach($pizzaGroups as $pizzaName => $variants)
                @php($dialogId = 'pizza-sizes-'.$variants->first()->id)
                <tr data-product-category="Pizza" data-product-subcategory="{{ $pizzaName }}" data-size-dialog="{{ $dialogId }}" hidden><td>{{ $pizzaName }}</td><td>Pizza</td><td></td><td></td><td></td></tr>
            @endforeach
            @foreach($drinkGroups as $company => $variants)
                @php($dialogId = 'drink-sizes-'.$variants->first()->id)
                <tr data-product-category="Cold Drinks" data-product-subcategory="{{ $company }}" data-size-dialog="{{ $dialogId }}" hidden><td>{{ $company }}</td></tr>
            @endforeach
            @foreach($products->whereNotIn('category', ['Pizza', 'Cold Drinks']) as $product)<tr data-product-category="{{ $product->category }}" data-product-subcategory="{{ $product->subcategory() }}" data-size-dialog="product-option-{{ $product->id }}" hidden><td>{{ $product->name }}</td></tr>@endforeach
            </tbody></table></div>
            @foreach($pizzaGroups as $pizzaName => $variants)
                @php($dialogId = 'pizza-sizes-'.$variants->first()->id)
                <dialog class="size-dialog" id="{{ $dialogId }}"><div class="size-dialog-header"><div><span class="eyebrow">Choose size</span><h2>{{ $pizzaName }}</h2></div><button class="button ghost" type="button" data-close-size-dialog aria-label="Close">×</button></div><div class="size-options">
                    @foreach($variants as $variant)<label class="size-option"><span><strong>{{ $variant->variantLabel() }}</strong><small>PKR {{ number_format($variant->price_cents/100,2) }}</small></span><input aria-label="Quantity for {{ $variant->name }}" type="number" name="quantities[{{ $variant->id }}]" min="0" max="10000" step="0.001" value="{{ old('quantities.'.$variant->id,0) }}" data-order-quantity data-product-name="{{ $variant->name }}" data-unit-price="{{ $variant->price_cents }}"></label>@endforeach
                </div><button class="button primary wide" type="button" data-close-size-dialog>Done</button></dialog>
            @endforeach
            @foreach($drinkGroups as $company => $variants)
                @php($dialogId = 'drink-sizes-'.$variants->first()->id)
                <dialog class="size-dialog" id="{{ $dialogId }}"><div class="size-dialog-header"><div><span class="eyebrow">Choose size</span><h2>{{ $company }}</h2></div><button class="button ghost" type="button" data-close-size-dialog aria-label="Close">×</button></div><div class="size-options">
                    @foreach($variants as $variant)<label class="size-option"><span><strong>{{ $variant->variantLabel() }}</strong><small>PKR {{ number_format($variant->price_cents/100,2) }}</small></span><input aria-label="Quantity for {{ $variant->name }}" type="number" name="quantities[{{ $variant->id }}]" min="0" max="10000" step="1" value="{{ old('quantities.'.$variant->id,0) }}" data-order-quantity data-product-name="{{ $variant->name }}" data-unit-price="{{ $variant->price_cents }}"></label>@endforeach
                </div><button class="button primary wide" type="button" data-close-size-dialog>Done</button></dialog>
            @endforeach
            @foreach($products->whereNotIn('category', ['Pizza', 'Cold Drinks']) as $product)
                <dialog class="size-dialog" id="product-option-{{ $product->id }}"><div class="size-dialog-header"><div><span class="eyebrow">Choose quantity</span><h2>{{ $product->name }}</h2></div><button class="button ghost" type="button" data-close-size-dialog aria-label="Close">×</button></div><div class="size-options">
                    <label class="size-option"><span><strong>{{ $product->category }}</strong><small>PKR {{ number_format($product->price_cents/100,2) }}</small></span><input aria-label="Quantity for {{ $product->name }}" type="number" name="quantities[{{ $product->id }}]" min="0" max="10000" step="0.001" value="{{ old('quantities.'.$product->id,0) }}" data-order-quantity data-product-name="{{ $product->name }}" data-unit-price="{{ $product->price_cents }}"></label>
                </div><button class="button primary wide" type="button" data-close-size-dialog>Done</button></dialog>
            @endforeach
        </section>
        <section class="card owner-form order-summary"><span class="eyebrow">Review order</span><h2>Selected items</h2><p data-order-summary-empty>No items selected yet. Choose products above to build the order.</p><div class="selected-items" data-order-summary-list></div><div class="summary-total"><span>Subtotal</span><strong data-order-subtotal>PKR 0.00</strong></div></section>
        <section class="card owner-form"><span class="eyebrow">Payment</span><h2>Charges and payment</h2><div class="form-grid">
            <label>Delivery fee (PKR)<input type="number" name="delivery_fee" inputmode="numeric" min="0" max="99999999" step="1" value="{{ old('delivery_fee','0') }}" required></label>
            <label>Method<select class="select" name="payment_method"><option value="cash">Cash</option><option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option></select></label><label>Status<select class="select" name="payment_status"><option value="paid">Paid</option><option value="pending">Pending</option></select></label>
            <label>Payment reference<input name="payment_reference" maxlength="255" value="{{ old('payment_reference') }}"></label><label>Notes<input name="notes" maxlength="1000" value="{{ old('notes') }}"></label>
        </div><button class="button primary wide" @disabled($products->isEmpty())>Confirm order and generate slip</button></section>
    </form>
</x-layouts.app>
