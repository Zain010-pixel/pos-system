// Bill Generation Fix for sale_clean.php
// Add this script to the end of sale_clean.php before </body>

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Applying bill generation fix...');
    
    // Find the generate bill button
    var generateBillBtn = document.querySelector('button[onclick*="finalizeAndGenerateBill"]');
    
    if (generateBillBtn) {
        console.log('✅ Found bill button, applying fix...');
        
        // Remove the problematic onclick attribute
        generateBillBtn.removeAttribute('onclick');
        
        // Add new click event listener
        generateBillBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🧾 Bill button clicked - generating bill...');
            
            // Get cart items
            var tbody = document.getElementById('cartTable');
            var rows = tbody.getElementsByTagName('tr');
            
            if (rows.length === 0) {
                alert('❌ Cart is empty! Please add products first.');
                return;
            }
            
            // Collect cart data
            var cartItems = [];
            var totalAmount = 0;
            
            for (var i = 0; i < rows.length; i++) {
                var row = rows[i];
                var name = row.cells[0].textContent.trim();
                var code = row.cells[1].textContent.trim();
                var price = parseFloat(row.dataset.price);
                var quantity = parseInt(row.querySelector('input[type="number"]').value);
                var itemTotal = price * quantity;
                
                cartItems.push({
                    name: name,
                    code: code,
                    price: price,
                    quantity: quantity,
                    total: itemTotal
                });
                
                totalAmount += itemTotal;
            }
            
            console.log('🛒 Cart items collected:', cartItems);
            
            // Get payment info
            var customerName = document.getElementById('customerSearch').value || 'Walk-in Customer';
            var customerId = document.getElementById('selectedCustomerId').value;
            var discount = document.getElementById('discount').value || '0';
            var netPayable = document.getElementById('netPayable').textContent;
            var paidAmount = document.getElementById('paidAmount').value;
            var balance = document.getElementById('balance').textContent;
            var paymentMethod = document.getElementById('paymentMethod').value;
            
            // Generate invoice number
            var invoiceNo = 'INV' + new Date().getFullYear() + 
                           String(new Date().getMonth() + 1).padStart(2, '0') + 
                           String(new Date().getDate()).padStart(2, '0') + 
                           String(new Date().getHours()).padStart(2, '0') + 
                           String(new Date().getMinutes()).padStart(2, '0') + 
                           String(new Date().getSeconds()).padStart(2, '0');
            
            var saleId = 'SALE' + Date.now();
            
            console.log('💰 Payment info:', {
                customerName: customerName,
                totalAmount: totalAmount,
                netPayable: netPayable,
                paidAmount: paidAmount
            });
            
            // Generate bill
            generateBill(saleId, invoiceNo, cartItems, {
                customerName: customerName,
                customerId: customerId,
                totalAmount: 'Rs.' + totalAmount.toFixed(2),
                discount: discount,
                netPayable: netPayable,
                paidAmount: paidAmount,
                balance: balance,
                paymentMethod: paymentMethod
            });
            
            // Show success message
            showNotification('✅ Bill generated successfully!', 'success');
            
            // Optional: Reset cart after successful bill generation
            setTimeout(function() {
                if (confirm('Reset cart for next sale?')) {
                    resetCart();
                }
            }, 2000);
        });
        
        console.log('✅ Bill button fixed successfully!');
    } else {
        console.error('❌ Bill button not found!');
    }
});

// Bill generation function
function generateBill(saleId, invoiceNo, cartItems, paymentInfo) {
    console.log('🧾 Generating bill:', {saleId, invoiceNo});
    
    var billHTML = '<!DOCTYPE html><html><head><title>Invoice ' + invoiceNo + '</title><style>';
    billHTML += '@media print { body { margin: 0; padding: 10px; } .no-print { display: none !important; } }';
    billHTML += 'body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; }';
    billHTML += '.bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; background: white; }';
    billHTML += '.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }';
    billHTML += '.shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }';
    billHTML += '.shop-info { font-size: 12px; color: #666; margin: 2px 0; }';
    billHTML += '.invoice-info { display: flex; justify-content: space-between; margin: 20px 0; padding: 10px; background: #f9f9f9; border: 1px solid #eee; }';
    billHTML += '.invoice-details h3, .customer-details h3 { margin: 0 0 10px 0; font-size: 18px; }';
    billHTML += '.invoice-details p, .customer-details p { margin: 3px 0; font-size: 12px; }';
    billHTML += 'table { width: 100%; border-collapse: collapse; margin: 20px 0; }';
    billHTML += 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }';
    billHTML += 'th { background: #f5f5f5; font-weight: bold; }';
    billHTML += '.text-right { text-align: right; }';
    billHTML += '.text-center { text-align: center; }';
    billHTML += '.summary { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; }';
    billHTML += '.summary-row { display: flex; justify-content: space-between; margin: 5px 0; }';
    billHTML += '.summary-row.total { font-weight: bold; font-size: 14px; border-top: 1px solid #ddd; padding-top: 10px; margin-top: 10px; }';
    billHTML += '.footer { margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; text-align: center; font-size: 10px; color: #666; }';
    billHTML += '.developer-info { font-size: 10px; color: #999; margin-top: 10px; }';
    billHTML += '.print-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px; }';
    billHTML += '.whatsapp-btn { background: #25D366; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px; }';
    billHTML += '</style></head><body>';
    
    billHTML += '<div class="bill-container">';
    billHTML += '<div class="header">';
    billHTML += '<div class="shop-name">Manzar Computer</div>';
    billHTML += '<div class="shop-info">Your Trusted Computer & Accessories Store</div>';
    billHTML += '<div class="shop-info">📍 Your Shop Address Here</div>';
    billHTML += '<div class="shop-info">📞 +92 XXXXXXXXXX</div>';
    billHTML += '</div>';
    
    billHTML += '<div class="invoice-info">';
    billHTML += '<div class="invoice-details">';
    billHTML += '<h3>Invoice Details</h3>';
    billHTML += '<p><strong>Invoice #:</strong> ' + invoiceNo + '</p>';
    billHTML += '<p><strong>Sale ID:</strong> #' + saleId + '</p>';
    billHTML += '<p><strong>Date:</strong> ' + new Date().toLocaleDateString() + '</p>';
    billHTML += '<p><strong>Time:</strong> ' + new Date().toLocaleTimeString() + '</p>';
    billHTML += '<p><strong>Payment:</strong> ' + paymentInfo.paymentMethod.toUpperCase() + '</p>';
    billHTML += '</div>';
    billHTML += '<div class="customer-details">';
    billHTML += '<h3>Customer Info</h3>';
    billHTML += '<p><strong>Name:</strong> ' + paymentInfo.customerName + '</p>';
    if (paymentInfo.customerId) {
        billHTML += '<p><strong>ID:</strong> ' + paymentInfo.customerId + '</p>';
    }
    billHTML += '<p><strong>Type:</strong> ' + (paymentInfo.customerId ? 'Registered' : 'Walk-in') + '</p>';
    billHTML += '</div>';
    billHTML += '</div>';
    
    billHTML += '<table>';
    billHTML += '<thead><tr>';
    billHTML += '<th>#</th><th>Item Name</th><th>Code</th><th class="text-right">Price</th><th class="text-center">Qty</th><th class="text-right">Total</th>';
    billHTML += '</tr></thead><tbody>';
    
    for (var i = 0; i < cartItems.length; i++) {
        var item = cartItems[i];
        billHTML += '<tr>';
        billHTML += '<td>' + (i + 1) + '</td>';
        billHTML += '<td>' + item.name + '</td>';
        billHTML += '<td>' + item.code + '</td>';
        billHTML += '<td class="text-right">Rs.' + item.price.toFixed(2) + '</td>';
        billHTML += '<td class="text-center">' + item.quantity + '</td>';
        billHTML += '<td class="text-right">Rs.' + item.total.toFixed(2) + '</td>';
        billHTML += '</tr>';
    }
    
    billHTML += '</tbody></table>';
    
    billHTML += '<div class="summary">';
    billHTML += '<div class="summary-row"><span><strong>Total Amount:</strong></span><span>' + paymentInfo.totalAmount + '</span></div>';
    billHTML += '<div class="summary-row"><span><strong>Discount:</strong></span><span>Rs.' + parseFloat(paymentInfo.discount).toFixed(2) + '</span></div>';
    billHTML += '<div class="summary-row"><span><strong>Net Payable:</strong></span><span>' + paymentInfo.netPayable + '</span></div>';
    billHTML += '<div class="summary-row"><span><strong>Paid Amount:</strong></span><span>Rs.' + parseFloat(paymentInfo.paidAmount).toFixed(2) + '</span></div>';
    billHTML += '<div class="summary-row"><span><strong>Balance:</strong></span><span>' + paymentInfo.balance + '</span></div>';
    billHTML += '<div class="summary-row total"><span><strong>Payment Status:</strong></span><span>' + (parseFloat(paymentInfo.paidAmount) >= parseFloat(paymentInfo.netPayable.replace('Rs.', '')) ? '✅ PAID' : '⚠️ PENDING') + '</span></div>';
    billHTML += '</div>';
    
    billHTML += '<div class="footer">';
    billHTML += '<div><strong>Thank you for your business!</strong></div>';
    billHTML += '<div>Please visit again</div>';
    billHTML += '<div class="developer-info">';
    billHTML += '<hr>';
    billHTML += '<div><strong>Developed by:</strong> Devlyx Solution</div>';
    billHTML += '<div>Contact: +92 339 5129192 | +92 334 5182049</div>';
    billHTML += '</div>';
    billHTML += '</div>';
    
    billHTML += '</div>';
    
    billHTML += '<div class="no-print" style="text-align: center; margin: 20px;">';
    billHTML += '<button onclick="window.print()" class="print-btn">🖨️ Print Invoice</button>';
    billHTML += '<button onclick="shareViaWhatsApp()" class="whatsapp-btn">📱 Share via WhatsApp</button>';
    billHTML += '<button onclick="window.close()" class="print-btn">❌ Close</button>';
    billHTML += '</div>';
    
    billHTML += '<script>';
    billHTML += 'function shareViaWhatsApp() {';
    billHTML += 'var message = "*Invoice ' + invoiceNo + '*\\n\\n*Customer:* ' + paymentInfo.customerName + '\\n*Date:* ' + new Date().toLocaleDateString() + '\\n*Total:* ' + paymentInfo.totalAmount + '\\n\\n*Items:*\\n';
    
    for (var i = 0; i < cartItems.length; i++) {
        var item = cartItems[i];
        billHTML += (i + 1) + '. ' + item.name + ' - Rs.' + item.total.toFixed(2) + '\\n';
    }
    
    billHTML += '";';
    billHTML += 'var whatsappUrl = "https://wa.me/?text=" + encodeURIComponent(message);';
    billHTML += 'window.open(whatsappUrl, "_blank");';
    billHTML += '}';
    billHTML += '</script>';
    
    billHTML += '</body></html>';
    
    try {
        var billWindow = window.open('', '_blank', 'width=800,height=600');
        if (!billWindow) {
            alert('Popup blocked! Please allow popups for this site.');
            return;
        }
        
        billWindow.document.write(billHTML);
        billWindow.document.close();
        
        console.log('✅ Bill generated successfully!');
    } catch (error) {
        console.error('❌ Error generating bill:', error);
        alert('Error generating bill: ' + error.message);
    }
}

// Reset cart function
function resetCart() {
    // Clear cart array
    if (typeof cart !== 'undefined') {
        cart.length = 0;
    }
    
    // Clear customer selection
    if (typeof selectedCustomer !== 'undefined') {
        selectedCustomer = null;
    }
    
    // Reset form fields
    var customerSearch = document.getElementById('customerSearch');
    var selectedCustomerId = document.getElementById('selectedCustomerId');
    var paidAmount = document.getElementById('paidAmount');
    var discount = document.getElementById('discount');
    var productSearch = document.getElementById('productSearch');
    
    if (customerSearch) customerSearch.value = '';
    if (selectedCustomerId) selectedCustomerId.value = '';
    if (paidAmount) paidAmount.value = '';
    if (discount) discount.value = '0';
    if (productSearch) productSearch.value = '';
    
    // Update displays
    if (typeof updateCartDisplay === 'function') {
        updateCartDisplay();
    }
    if (typeof triggerPaymentUpdate === 'function') {
        triggerPaymentUpdate();
    }
    
    console.log('🔄 Cart reset successfully');
}

// Show notification function (if not already defined)
if (typeof showNotification === 'undefined') {
    function showNotification(message, type) {
        console.log('📢 ' + message);
        // You can customize this to show a toast notification
    }
}

console.log('🔧 Bill generation fix loaded successfully!');
