// Fix for bill generation - add this to sale_clean.php
window.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Applying bill generation fix...');
    
    // Override the button click
    const generateBillBtn = document.querySelector('button[onclick*="finalizeAndGenerateBill"]');
    if (generateBillBtn) {
        console.log('✅ Found bill button, fixing onclick...');
        generateBillBtn.removeAttribute('onclick');
        generateBillBtn.addEventListener('click', function() {
            console.log('🧾 Fixed bill button clicked!');
            
            const tbody = document.getElementById('cartTable');
            const rows = tbody.getElementsByTagName('tr');
            
            if (rows.length === 0) {
                alert('❌ Cart is empty!');
                return;
            }
            
            // Collect cart items
            const cartItems = [];
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const name = row.cells[0].textContent.trim();
                const code = row.cells[1].textContent.trim();
                const price = parseFloat(row.dataset.price);
                const quantity = parseInt(row.querySelector('input[type="number"]').value);
                const total = price * quantity;
                
                cartItems.push({
                    name: name,
                    code: code,
                    price: price,
                    quantity: quantity,
                    total: total
                });
            }
            
            // Generate bill immediately
            const testSaleId = 'SALE' + Date.now();
            const testInvoiceNo = 'INV' + Date.now();
            
            // Check if generatePrintableBillWithData exists
            if (typeof generatePrintableBillWithData === 'function') {
                generatePrintableBillWithData(testSaleId, testInvoiceNo, cartItems, {
                    customerName: document.getElementById('customerSearch').value || 'Walk-in Customer',
                    customerId: document.getElementById('selectedCustomerId').value,
                    totalAmount: document.getElementById('totalAmount').textContent,
                    discount: document.getElementById('discount').value || '0.00',
                    netPayable: document.getElementById('netPayable').textContent,
                    paidAmount: document.getElementById('paidAmount').value,
                    balance: document.getElementById('balance').textContent,
                    paymentMethod: document.getElementById('paymentMethod').value
                });
                console.log('✅ Bill generated successfully!');
            } else {
                alert('❌ Bill generation function not found!');
            }
        });
        console.log('✅ Bill button fixed!');
    } else {
        console.error('❌ Bill button not found!');
    }
});
