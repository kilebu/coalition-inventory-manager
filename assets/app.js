'use strict';

// DOM elements
const form = document.querySelector('#product-form'),
      rows = document.querySelector('#rows'),
      message = document.querySelector('#message'),
      save = document.querySelector('#save'),
      cancel = document.querySelector('#cancel');

const fields = {
    name: document.querySelector('#name'),
    quantity: document.querySelector('#quantity'),
    price: document.querySelector('#price')
};

// Application state
let editing = null;
let busy = false;

// Currency formatting
const money = cents => new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
}).format(cents / 100);

// Display notification messages
function notify(text, type = 'info') {
    message.textContent = text;

    message.className = text
        ? 'notice' + (type === 'error' ? ' error' : '')
        : '';

    message.hidden = !text;
}

// Handle AJAX requests
async function request(method = 'GET', data) {
    const response = await fetch('api.php', {
        method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector(
                'meta[name="csrf-token"]'
            ).content
        },
        ...(data !== undefined ? {
            body: JSON.stringify(data)
        } : {})
    });

    const result = await response.json();

    if (!response.ok) {
        throw new Error(
            result.message || result.error || 'Request failed'
        );
    }

    return result;
}

// Create a table cell
function cell(row, value, numeric = false) {
    const td = document.createElement('td');

    td.textContent = value;

    if (numeric) {
        td.className = 'numeric';
    }

    row.append(td);

    return td;
}

// Render submitted products
function render(data) {
    rows.replaceChildren();

    document.querySelector('#count').textContent =
        `${data.products.length} product${data.products.length === 1 ? '' : 's'}`;

    document.querySelector('#total').textContent =
        money(data.total_cents);

    // Display empty inventory message
    if (!data.products.length) {
        const tr = rows.insertRow();

        cell(
            tr,
            'No products yet. Add your first product above.'
        ).colSpan = 6;
    }

    // Populate inventory table
    for (const product of data.products) {
        const tr = rows.insertRow();

        cell(tr, product.name);
        cell(tr, product.quantity, true);
        cell(tr, money(product.price_cents), true);
        cell(tr, new Date(product.submitted_at).toLocaleString());
        cell(tr, money(product.total_cents), true);

        const td = cell(tr, '');

        // Create edit button
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'btn btn-outline-secondary edit';
        button.textContent = 'Edit';

        button.setAttribute(
            'aria-label',
            `Edit ${product.name}`
        );

        // Handle product editing
        button.addEventListener('click', () => {
            if (busy) {
                return;
            }

            editing = product.id;

            fields.name.value = product.name;
            fields.quantity.value = product.quantity;
            fields.price.value = (product.price_cents / 100).toFixed(2);

            document.querySelector('#form-title').textContent =
                'Edit product';

            save.textContent = 'Save changes';
            cancel.hidden = false;

            notify('');
            fields.name.focus();
        });

        td.append(button);
    }
}

// Reset the product form
function reset() {
    editing = null;

    form.reset();

    document.querySelector('#form-title').textContent =
        'Add product';

    save.textContent = 'Add product';
    cancel.hidden = true;
}

// Handle cancellation of product editing
cancel.addEventListener('click', () => {
    if (!busy) {
        reset();
        notify('');
    }
});

// Handle form submission
form.addEventListener('submit', async event => {
    event.preventDefault();

    if (busy) {
        return;
    }

    busy = true;
    save.disabled = true;
    cancel.disabled = true;

    const id = editing;

    try {
        const data = await request(id ? 'PUT' : 'POST', {
            id,
            name: fields.name.value,
            quantity: fields.quantity.value,
            price: fields.price.value
        });

        render(data);
        reset();

        notify(
            id
                ? 'Product updated successfully.'
                : 'Product added successfully.'
        );

    } catch (error) {
        notify(error.message, 'error');

    } finally {
        busy = false;
        save.disabled = false;
        cancel.disabled = false;
    }
});

// Load inventory when the page is opened
request()
    .then(render)
    .catch(error => {
        rows.replaceChildren();

        cell(
            rows.insertRow(),
            'Unable to load inventory. Reload to retry.'
        ).colSpan = 6;

        notify(error.message, 'error');
    });