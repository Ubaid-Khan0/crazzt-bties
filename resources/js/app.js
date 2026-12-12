document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print-receipt]')) {
        window.print();
    }
});

const categoryButtons = document.querySelector('[data-category-buttons]');
const subcategoryButtons = document.querySelector('[data-subcategory-buttons]');
const productsTable = document.querySelector('[data-products-table]');
const productRows = [...document.querySelectorAll('[data-product-category]')];
let selectedCategory = categoryButtons?.querySelector('[data-category]')?.dataset.category ?? 'all';
let selectedSubcategory = null;

const filterProducts = () => {
    if (productsTable) productsTable.hidden = true;
    productRows.forEach((row) => {
        const matchesCategory = selectedCategory === 'all' || row.dataset.productCategory === selectedCategory;
        const matchesSubcategory = selectedSubcategory === null || row.dataset.productSubcategory === selectedSubcategory;
        row.hidden = row.dataset.productCategory === 'Pizza' || !matchesCategory || !matchesSubcategory;
    });
};

const updateSubcategories = () => {
    if (!subcategoryButtons) return;

    const subcategories = [...new Set(productRows
        .filter((row) => selectedCategory === 'all' || row.dataset.productCategory === selectedCategory)
        .map((row) => row.dataset.productSubcategory))]
        .sort((first, second) => first.localeCompare(second));

    selectedSubcategory = subcategories[0] ?? null;
    subcategoryButtons.replaceChildren(...subcategories.map((subcategory, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `subcategory-button${index === 0 ? ' active' : ''}`;
        button.dataset.subcategory = subcategory;
        button.textContent = subcategory;
        return button;
    }));
    filterProducts();
};

categoryButtons?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-category]');
    if (!button) return;

    selectedCategory = button.dataset.category;
    categoryButtons.querySelectorAll('[data-category]').forEach((item) => item.classList.toggle('active', item === button));
    updateSubcategories();
});

subcategoryButtons?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-subcategory]');
    if (!button) return;

    selectedSubcategory = button.dataset.subcategory;
    subcategoryButtons.querySelectorAll('[data-subcategory]').forEach((item) => item.classList.toggle('active', item === button));
    filterProducts();

    const product = productRows.find((row) => row.dataset.productCategory === selectedCategory && row.dataset.productSubcategory === selectedSubcategory);
    document.getElementById(product?.dataset.sizeDialog)?.showModal();
});
updateSubcategories();

document.addEventListener('click', (event) => {
    const openButton = event.target.closest('[data-open-size-dialog]');
    if (openButton) document.getElementById(openButton.dataset.openSizeDialog)?.showModal();

    const closeButton = event.target.closest('[data-close-size-dialog]');
    if (closeButton) closeButton.closest('dialog')?.close();
});

const orderType = document.querySelector('[data-order-type]');
const deliveryFields = document.querySelector('[data-delivery-fields]');

const updateDeliveryFields = () => {
    if (!orderType || !deliveryFields) return;

    const isDelivery = orderType.value === 'delivery';
    deliveryFields.hidden = !isDelivery;
    deliveryFields.querySelectorAll('input, textarea').forEach((field) => {
        field.disabled = !isDelivery;
        field.required = isDelivery;
    });
};

orderType?.addEventListener('change', updateDeliveryFields);
updateDeliveryFields();

const quantityInputs = [...document.querySelectorAll('[data-order-quantity]')];
const summaryList = document.querySelector('[data-order-summary-list]');
const summaryEmpty = document.querySelector('[data-order-summary-empty]');
const subtotalOutput = document.querySelector('[data-order-subtotal]');

const formatMoney = (cents) => `PKR ${(cents / 100).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

const updateOrderSummary = () => {
    if (!summaryList || !summaryEmpty || !subtotalOutput) return;

    const selected = quantityInputs.filter((input) => Number(input.value) > 0);
    summaryEmpty.hidden = selected.length > 0;
    summaryList.replaceChildren(...selected.map((sourceInput) => {
        const quantity = Number(sourceInput.value);
        const unitPrice = Number(sourceInput.dataset.unitPrice);
        const row = document.createElement('div');
        row.className = 'selected-item';

        const details = document.createElement('span');
        const name = document.createElement('strong');
        name.textContent = sourceInput.dataset.productName;
        const price = document.createElement('small');
        price.textContent = `${formatMoney(unitPrice)} each`;
        details.append(name, price);

        const editor = document.createElement('input');
        editor.type = 'number';
        editor.min = '0';
        editor.max = '10000';
        editor.step = '0.001';
        editor.value = quantity;
        editor.setAttribute('aria-label', `Edit quantity for ${sourceInput.dataset.productName}`);
        editor.addEventListener('input', () => {
            sourceInput.value = editor.value;
            updateOrderSummary();
        });

        const total = document.createElement('strong');
        total.className = 'money';
        total.textContent = formatMoney(unitPrice * quantity);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'button delete-item';
        remove.textContent = 'Delete';
        remove.setAttribute('aria-label', `Delete ${sourceInput.dataset.productName} from order`);
        remove.addEventListener('click', () => {
            sourceInput.value = '0';
            updateOrderSummary();
        });

        row.append(details, editor, total, remove);
        return row;
    }));

    const subtotal = selected.reduce((sum, input) => sum + (Number(input.dataset.unitPrice) * Number(input.value)), 0);
    subtotalOutput.textContent = formatMoney(subtotal);
};

quantityInputs.forEach((input) => input.addEventListener('input', updateOrderSummary));
updateOrderSummary();

document.querySelector('form.stack')?.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.target.matches('textarea, button[type="submit"]')) return;

    event.preventDefault();
    updateOrderSummary();
    event.target.closest('dialog')?.close();
});
