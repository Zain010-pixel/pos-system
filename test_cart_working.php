<!DOCTYPE html>
<html>
<head>
    <title>Test Cart Working</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .product { padding: 15px; margin: 10px 0; border: 2px solid #e2e8f0; border-radius: 8px; background: #f0fdf4; cursor: pointer; transition: all 0.3s; }
        .product:hover { background: #dcfce7; transform: translateY(-2px); }
        .cart-item { padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; background: white; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0; }
        .error { background: #fee2e2; color: #dc3545; padding: 10px; border-radius: 4px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>🛒 Test Cart Functionality</h1>
    
    <div class="success">
        <strong>Test Products (Click to add to cart):</strong>
    </div>
    
    <div id="products">
        <div class="product" onclick="addToCartTest(1, 'Keyboard', 'KB001', 1500, 10)">
            <h3>Keyboard</h3>
            <p>Code: KB001 | Price: Rs.1500 | Stock: 10</p>
            <p><strong>Click to add to cart</strong></p>
        </div>
        
        <div class="product" onclick="addToCartTest(2, 'Mouse', 'MS001', 800, 15)">
            <h3>Mouse</h3>
            <p>Code: MS001 | Price: Rs.800 | Stock: 15</p>
            <p><strong>Click to add to cart</strong></p>
        </div>
        
        <div class="product" onclick="addToCartTest(3, 'Laptop', 'LP001', 45000, 5)">
            <h3>Laptop</h3>
            <p>Code: LP001 | Price: Rs.45000 | Stock: 5</p>
            <p><strong>Click to add to cart</strong></p>
        </div>
    </div>
    
    <hr>
    
    <h2>🛒 Cart Contents</h2>
    <div id="cartStatus" class="success">Cart is empty</div>
    <div id="cartItems"></div>
    
    <script>
    // Test cart array
    let testCart = [];
    
    function addToCartTest(productId, name, code, price, stock) {
        console.log('🛒 Adding to cart:', {productId, name, code, price, stock});
        
        // Add to cart array
        const newItem = {
            product_id: productId,
            name: name,
            code: code,
            unit_price: parseFloat(price),
            quantity: 1,
            available_stock: parseInt(stock)
        };
        
        testCart.push(newItem);
        console.log('Cart after adding:', testCart);
        
        // Show success message
        alert('✅ Added to cart: ' + name);
        
        // Update cart display
        updateCartDisplay();
    }
    
    function updateCartDisplay() {
        const cartStatus = document.getElementById('cartStatus');
        const cartItems = document.getElementById('cartItems');
        
        if (testCart.length === 0) {
            cartStatus.innerHTML = 'Cart is empty';
            cartItems.innerHTML = '';
            return;
        }
        
        cartStatus.innerHTML = `Cart has ${testCart.length} item(s)`;
        cartItems.innerHTML = '';
        
        testCart.forEach((item, index) => {
            const subtotal = item.unit_price * item.quantity;
            const itemDiv = document.createElement('div');
            itemDiv.className = 'cart-item';
            itemDiv.innerHTML = `
                <h4>${item.name} (${item.code})</h4>
                <p>Price: Rs.${item.unit_price.toFixed(2)} | Quantity: ${item.quantity} | Subtotal: Rs.${subtotal.toFixed(2)}</p>
                <button onclick="removeFromCartTest(${index})" style="background: red; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer;">Remove</button>
            `;
            cartItems.appendChild(itemDiv);
        });
    }
    
    function removeFromCartTest(index) {
        const item = testCart[index];
        testCart.splice(index, 1);
        console.log('Removed from cart:', item.name);
        alert('❌ Removed from cart: ' + item.name);
        updateCartDisplay();
    }
    
    // Test on page load
    console.log('🚀 Test cart page loaded');
    </script>
    
    <hr>
    <p><a href="sale_clean.php">← Back to Sale Page</a></p>
</body>
</html>
