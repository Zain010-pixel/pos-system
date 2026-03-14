<!DOCTYPE html>
<html>
<head>
    <title>Test Bill Generation</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-2xl font-bold mb-4">Test Bill Generation</h1>
        
        <button id="testBtn" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
            Test Bill Generation
        </button>
        
        <div id="result" class="mt-4"></div>
    </div>

    <script>
        document.getElementById('testBtn').addEventListener('click', function() {
            console.log('Testing bill generation...');
            
            // Test cart items
            const cartItems = [
                {
                    name: 'Test Product',
                    code: 'TEST001',
                    price: 1000,
                    quantity: 2,
                    total: 2000
                },
                {
                    name: 'Another Product',
                    code: 'TEST002',
                    price: 500,
                    quantity: 1,
                    total: 500
                }
            ];
            
            // Test payment info
            const paymentInfo = {
                customerName: 'Test Customer',
                customerId: '1',
                totalAmount: 'Rs.2500.00',
                discount: '0.00',
                netPayable: 'Rs.2500.00',
                paidAmount: '2500',
                balance: 'Rs.0.00',
                paymentMethod: 'cash'
            };
            
            // Generate bill
            generatePrintableBillWithData('TEST123', 'INV123', cartItems, paymentInfo);
        });
        
        // Bill generation function
        function generatePrintableBillWithData(saleId, invoiceNo, cartItems, paymentInfo) {
            console.log('Generating bill with:', {saleId, invoiceNo, cartItems, paymentInfo});
            
            var billHTML = '<!DOCTYPE html><html><head><title>Invoice ' + invoiceNo + '</title><style>';
            billHTML += '@media print { body { margin: 0; padding: 10px; } .no-print { display: none !important; } }';
            billHTML += 'body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; }';
            billHTML += '.bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; background: white; }';
            billHTML += '.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }';
            billHTML += '.shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }';
            billHTML += 'table { width: 100%; border-collapse: collapse; margin: 20px 0; }';
            billHTML += 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }';
            billHTML += 'th { background: #f5f5f5; font-weight: bold; }';
            billHTML += '.text-right { text-align: right; }';
            billHTML += '.text-center { text-align: center; }';
            billHTML += '.summary { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; }';
            billHTML += '.summary-row { display: flex; justify-content: space-between; margin: 5px 0; }';
            billHTML += '.print-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px; }';
            billHTML += '.whatsapp-btn { background: #25D366; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 10px; }';
            billHTML += '</style></head><body>';
            
            billHTML += '<div class="bill-container">';
            billHTML += '<div class="header">';
            billHTML += '<div class="shop-name">Manzar Computer</div>';
            billHTML += '<h3>Invoice #' + invoiceNo + '</h3>';
            billHTML += '<p><strong>Sale ID:</strong> #' + saleId + '</p>';
            billHTML += '<p><strong>Date:</strong> ' + new Date().toLocaleDateString() + '</p>';
            billHTML += '<p><strong>Time:</strong> ' + new Date().toLocaleTimeString() + '</p>';
            billHTML += '<p><strong>Customer:</strong> ' + paymentInfo.customerName + '</p>';
            billHTML += '<p><strong>Payment:</strong> ' + paymentInfo.paymentMethod.toUpperCase() + '</p>';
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
            billHTML += '</div>';
            
            billHTML += '<div class="no-print" style="text-align: center; margin: 20px;">';
            billHTML += '<button onclick="window.print()" class="print-btn">🖨️ Print Invoice</button>';
            billHTML += '<button onclick="shareViaWhatsApp()" class="whatsapp-btn">📱 Share via WhatsApp</button>';
            billHTML += '<button onclick="window.close()" class="print-btn">❌ Close</button>';
            billHTML += '</div>';
            
            billHTML += '<div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; text-align: center; font-size: 10px; color: #666;">';
            billHTML += '<div><strong>Thank you for your business!</strong></div>';
            billHTML += '<div>Please visit again</div>';
            billHTML += '<div style="margin-top: 10px; color: #999;">';
            billHTML += '<div><strong>Developed by:</strong> Devlyx Solution</div>';
            billHTML += '<div>Contact: +92 339 5129192 | +92 334 5182049</div>';
            billHTML += '</div>';
            billHTML += '</div>';
            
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
                var billWindow = window.open('', '_blank');
                if (!billWindow) {
                    alert('Popup blocked! Please allow popups for this site.');
                    return;
                }
                
                billWindow.document.write(billHTML);
                billWindow.document.close();
                
                document.getElementById('result').innerHTML = '<div class="bg-green-100 p-4 rounded">✅ Bill generated successfully!</div>';
                console.log('✅ Bill generated successfully!');
            } catch (error) {
                console.error('❌ Error generating bill:', error);
                document.getElementById('result').innerHTML = '<div class="bg-red-100 p-4 rounded">❌ Error generating bill: ' + error.message + '</div>';
            }
        }
    </script>
</body>
</html>
