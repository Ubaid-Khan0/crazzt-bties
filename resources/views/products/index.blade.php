<x-layouts.app title="Products">
    <section class="content-header"><div><span class="eyebrow">Menu setup</span><h1>Products</h1><p>Add sellable items and supplies without inventing prices or menu data.</p></div><a class="button primary" href="{{ route('shop.orders.create') }}">New order</a></section>
    @if(session('status'))<div class="alert success">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    <section class="two-column">
        <form class="card owner-form" method="POST" action="{{ route('shop.products.store') }}">@csrf
            <span class="eyebrow">New menu item</span><h2>Add product</h2>
            <div class="form-grid">
                <label class="full">Name<input name="name" required maxlength="255" value="{{ old('name') }}"></label>
                <label>Category<select class="select" name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>@endforeach</select></label>
                <label>SKU<input name="sku" required maxlength="64" value="{{ old('sku') }}"></label>
                <label>Price (PKR)<input name="price" required inputmode="decimal" value="{{ old('price','0.00') }}"></label>
                <input type="hidden" name="is_active" value="1">
            </div><button class="button primary wide">Add product</button>
        </form>
        <div class="card owner-form"><span class="eyebrow">Configured menu</span><h2>{{ $products->count() }} products</h2>
            <div class="stack">
            @forelse($products as $product)
                <form class="inline-form" method="POST" action="{{ route('shop.products.update',$product) }}">@csrf @method('PUT')
                    <label>Name<input name="name" value="{{ $product->name }}" required></label><label>Category<select class="select" name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected($product->category === $category)>{{ $category }}</option>@endforeach</select></label><label>SKU<input name="sku" value="{{ $product->sku }}" required></label>
                    <label>Price<input name="price" value="{{ number_format($product->price_cents/100,2,'.','') }}" required></label>
                    <label>Status<select class="select" name="is_active"><option value="1" @selected($product->is_active)>Active</option><option value="0" @selected(!$product->is_active)>Inactive</option></select></label>
                    <button class="button ghost">Save</button>
                </form>
            @empty <div class="empty">No products configured yet.</div> @endforelse
            </div>
        </div>
    </section>
</x-layouts.app>
