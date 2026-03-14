<!DOCTYPE html>
<html>
<head>
    <title>Test Bill Generation</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-2xl font-bold mb-4">Test Bill Generation</h1>
        
        <button onclick="testBill()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
            Test Bill Generation
        </button>
        
        <div id="result" class="mt-4"></div>
    </div>

    <script>
        function testBill() {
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
        }
        
        // Bill generation function
        function generatePrintableBillWithData(saleId, invoiceNo, cartItems, paymentInfo) {
            console.log('Generating bill with:', {saleId, invoiceNo, cartItems, paymentInfo});
            
            const billHTML = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Invoice ${invoiceNo}</title>
                    <style>
                        @media print {
                            body { margin: 0; padding: 10px; }
                            .no-print { display: none !important; }
                        }
                        
                        body { 
                            font-family: Arial, sans-serif; 
                            padding: 20px; 
                            line-height: 1.4;
                        }
                        .bill-container { 
                            max-width: 800px; 
                            margin: 0 auto; 
                            border: 1px solid #ddd; 
                            padding: 20px; 
                            background: white;
                        }
                        .header { 
                            text-align: center; 
                            margin-bottom: 20px; 
                            border-bottom: 2px solid #333;
                            padding-bottom: 15px;
                        }
                        .shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }
                        table { 
                            width: 100%; 
                            border-collapse: collapse; 
                            margin: 20px 0; 
                        }
                        th, td { 
                            border: 1px solid #ddd; 
                            padding: 8px; 
                            text-align: left; 
                            font-size: 12px;
                        }
                        th { 
                            background: #f5f5f5; 
                            font-weight: bold; 
                        }
                        .text-right { text-align: right; }
                        .text-center { text-align: center; }
                        .summary { 
                            margin-top: 20px; 
                            padding: 15px; 
                            background: #f9f9f9; 
                            border: 1px solid #eee; 
                        }
                        .summary-row { 
                            display: flex; 
                            justify-content: space-between; 
                            margin: 5px 0; 
                        }
                        .print-btn { 
                            background: #007bff; 
                            color: white; 
                            padding: 10px 20px; 
                            border: none; 
                            border-radius: 4px; 
                            cursor: pointer; 
                            margin: 10px; 
                        }
                        .whatsapp-btn { 
                            background: #25D366; 
                            color: white; 
                            padding: 10px 20px; 
                            border: none; 
                            border-radius: 4px; 
                            cursor: pointer; 
                            margin: 10px; 
                        }
                    </style>
                </head>
                <body>
                    <div class="bill-container">
                        <div class="header">
                            <div class="shop-name">Manzar Computer</div>
                            <h3>Invoice #${invoiceNo}</h3>
                            <p><strong>Sale ID:</strong> #${saleId}</p>
                            <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                            <p><strong>Time:</strong> ${new Date().toLocaleTimeString()}</p>
                            <p><strong>Customer:</strong> ${paymentInfo.customerName}</p>
                            <p><strong>Payment:</strong> ${paymentInfo.paymentMethod.toUpperCase()}</p>
                        </div>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item Name</th>
                                    <th>Code</th>
                                    <th class="text-right">Price</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${cartItems.map((item, index) => `
                                    <tr>
                                        <td>${index + 1}</td>
                                        <td>${item.name}</td>
                                        <td>${item.code}</td>
                                        <td class="text-right">Rs.${item.price.toFixed(2)}</td>
                                        <td class="text-center">${item.quantity}</td>
                                        <td class="text-right">Rs.${item.total.toFixed(2)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                        
                        <div class="summary">
                            <div class="summary-row">
                                <span><strong>Total Amount:</strong></span>
                                <span>${paymentInfo.totalAmount}</span>
                            </div>
                            <div class="summary-row">
                                <span><strong>Discount:</strong></span>
                                <span>Rs.${parseFloat(paymentInfo.discount).toFixed(2)}</span>
                            </div>
                            <div class="summary-row">
                                <span><strong>Net Payable:</strong></span>
                                <span>${paymentInfo.netPayable}</span>
                            </div>
                            <div class="summary-row">
                                <span><strong>Paid Amount:</strong></span>
                                <span>Rs.${parseFloat(paymentInfo.paidAmount).toFixed(2)}</span>
                            </div>
                            <div class="summary-row">
                                <span><strong>Balance:</strong></span>
                                <span>${paymentInfo.balance}</span>
                            </div>
                        </div>
                        
                        <div class="no-print" style="text-align: center; margin: 20px;">
                            <button onclick="window.print()" class="print-btn">🖨️ Print Invoice</button>
                            <button onclick="shareViaWhatsApp()" class="whatsapp-btn">📱 Share via WhatsApp</button>
                            <button onclick="window.close()" class="print-btn">❌ Close</button>
                        </div>
                        
                        <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; text-align: center; font-size: 10px; color: #666;">
                            <div><strong>Thank you for your business!</strong></div>
                            <div>Please visit again</div>
                            <div style="margin-top: 10px; color: #999;">
                                <div><strong>Developed by:</strong> Devlyx Solution</div>
                                <div>Contact: +92 339 5129192 | +92 334 5182049</div>
                            </div>
                        </div>
                    </div>
                    
                    <script>
                        function shareViaWhatsApp() {
                            const message = \`*Invoice ${invoiceNo}*\\n\\n*Customer:* ${paymentInfo.customerName}\\n*Date:* ${new Date().toLocaleDateString()}\\n*Total:* ${paymentInfo.totalAmount}\\n\\n*Items:*\\n${cartItems.map((item, index) => \`\${index + 1}. ${item.name} - Rs.${item.total.toFixed(2)}\`).join('\\n')}\`;
                            const whatsappUrl = \`https://wa.me/?text=\${encodeURIComponent(message)}\`;
                            window.open(whatsappUrl, '_blank');
                        }
                    </script>
                </body>
                </html>
            `;
            
            try {
                const billWindow = window.open('', '_blank');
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
