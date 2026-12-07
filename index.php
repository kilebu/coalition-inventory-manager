<?php session_start(); 
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head >
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Inventory Manager</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css"><link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="top">
        <div class="container">
            <span class="eyebrow">
                STOCK MNAGEMENT                
            </span>
            <h1>Inventory Manager</h1>
            <p>Track products, stock quantities and inventory value in one place.</p>
        </div>
    </header>
    <main class="container workspace">
        <section class="panel">
            <h2 id="form-title">Add Product</h2>
            <p class="muted">
                Enter the prodct details below. All fields are required.
            </p>

            <div id="message" role="alert" hidden></div>

            <form action="submit" id="product-form" class="product-form">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label for="name">Product Name</label>
                        <input type="text" class="form-control" id="name" placeholder="Enter product name" required>
                    </div>
                   <div class="col-md-3 form-group">
    <label for="quantity">Quantity in stock</label>
    <input type="number" class="form-control"
           id="quantity" name="quantity"
           placeholder="Enter quantity" min="0" step="1" required>
</div>

            <div class="col-md-4 form-group">
                <label for="price">Price per item</label>
                <input type="number" class="form-control"
                    id="price" name="price"
                    placeholder="Enter price" min="0" step="0.01" required>
            </div>
                    </div>
                    <button class="btn btn-primary" id="save" type="submit">Add Product</button>
                    <button class="btn btn-default" id="cancel" type="button" hidden>Cancel Edit</button>

                </div>
            </form>
        </section>

        <section class="panel">
            <div class="section-heading">
                <h2 class="">Submitted products</h2>
                <p class="muted">
                    Here are the products you have submitted.
                </p>
            </div>
            <span id="count" class="count">
                0 products
            </span>
        </section>
        <div class="table-responsive">
            <table class="table">
                <thead class="">
                    <tr>
                        <th scope="col">Product Name</th>
                        <th scope="col" class="numeric">Quantity in stock</th>
                        <th scope="col" class="numeric">Price per item</th>
                        <th scope="col">Datetime submitted</th>
                        <th scope="col" class="numeric">Total value number</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="rows">
                    <tr>
                        <td colspan="6" class="text-center">
                            Loading inventory…
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" scope="row">Grand total</th>
                        <td class="numeric" id="total">
                            0.00
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </main>
    <script src="assets/app.js" defer></script>
</body>
</html>