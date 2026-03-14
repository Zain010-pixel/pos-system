# MANZAR COMPUTER - Professional Point of Sale (POS) System

## 🎯 **Overview**

A complete, professional Point of Sale system designed for MANZAR COMPUTER with advanced features including automated scanning, stock management, customer relations, and multi-payment support.

## 🚀 **Features Implemented**

### **1. Global Scanner Event Listener**
- **Automatic Barcode/QR Code Detection**: Captures keyboard input globally to simulate barcode scanner behavior
- **Smart Buffer Management**: Uses timeout to distinguish between rapid scanner input and manual typing
- **Multi-format Support**: Handles both traditional barcodes and JSON QR codes
- **Stock Validation**: Real-time stock checking with visual warnings for low/out-of-stock items

### **2. Advanced Product Search**
- **Live Search**: Real-time product search with debounced API calls
- **Stock Indicators**: Visual indicators for low stock (≤10) and out of stock (≤5)
- **Quick Actions**: Manual entry modal and stock info access
- **Category Filtering**: Search products by category with dropdown filter

### **3. Professional Cart Management**
- **Dynamic Cart Table**: Interactive table with quantity controls (+/- buttons)
- **Real-time Calculations**: Automatic subtotal, discount, tax, and grand total updates
- **Stock Protection**: Prevents adding items beyond available stock
- **Visual Feedback**: Color-coded stock status and responsive design

### **4. Customer & Payment System**
- **Customer Management**: Add new customers, view existing customers with balance info
- **Multi-Payment Support**: Cash, Card, Mobile, Credit, Partial payments
- **Credit Sales**: Automatic balance tracking and debt management
- **Payment Validation**: Ensures sufficient payment for selected payment method

### **5. Transaction Backend**
- **Database Transactions**: Full ACID compliance with rollback on errors
- **Stock Management**: Automatic stock deduction and inventory updates
- **Invoice Generation**: Professional invoices with unique numbering
- **Profit Tracking**: Automatic profit calculation on each sale

## 📁 **File Structure**

```
manzar-pos/
├── billing_system.php     # Main POS interface
├── pos_logic.js          # Frontend JavaScript logic
├── process_sale.php       # Backend transaction processing
├── api/
│   └── billing.php      # API endpoints (cleaned)
└── existing files...
```

## 🔧 **Installation & Setup**

1. **Database Requirements**: Ensure MySQL/MariaDB with required tables:
   - `products` (id, name, category, sale_price, cost_price, stock, barcode, product_code)
   - `customers` (id, name, phone, email, address, balance, total_purchases)
   - `invoices` (id, invoice_number, customer_id, subtotal, discount, tax, total, paid_amount, balance_amount, payment_method, payment_status, created_at, profit)
   - `invoice_items` (id, invoice_id, product_id, quantity, price, cost_price, total)

2. **Access URL**: `http://localhost/manzar-pos/billing_system.php`

## 🎮 **User Interface**

### **Main Features:**
- **Scanner Status Panel**: Real-time feedback for scanning operations
- **Product Search**: Live search with category filtering
- **Shopping Cart**: Interactive table with quantity management
- **Customer Selection**: Dropdown with add new customer option
- **Payment Processing**: Multiple payment methods with validation
- **Action Buttons**: Complete Sale, Print Receipt, Send WhatsApp

### **Advanced Capabilities:**
- **QR Code Support**: Scan QR codes containing product JSON data
- **Stock Warnings**: Visual indicators for low/out-of-stock items
- **Discount System**: Percentage-based discount application
- **Change Calculation**: Automatic change calculation for cash payments
- **Balance Tracking**: Credit sale support with customer debt management

## 💳 **Payment Methods Supported**

1. **Cash**: Full payment with change calculation
2. **Card**: Credit/debit card processing
3. **Mobile**: UPI, mobile wallet payments
4. **Credit**: Store credit with customer balance tracking
5. **Partial**: Partial payments with remaining balance calculation

## 📊 **Stock Management**

### **Real-time Features:**
- **Automatic Deduction**: Stock reduces when items are sold
- **Low Stock Alerts**: Warning when stock ≤ 10 units
- **Out of Stock**: Blocks sales when stock = 0
- **Inventory Tracking**: Maintains accurate stock levels
- **Profit Calculation**: Tracks profit on each transaction

## 🧾 **QR Code Integration**

### **QR Code Data Structure:**
```json
{
    "product_id": 123,
    "product_code": "KB001",
    "name": "Gaming Keyboard",
    "category": "Electronics",
    "sale_price": "1299.00",
    "cost_price": "999.00",
    "stock": 45,
    "shop_name": "MANZAR COMPUTER",
    "phone": "+919123456789",
    "address": "Your Shop Address Here"
}
```

### **Scanning Process:**
1. QR code is scanned or entered manually
2. System parses JSON data automatically
3. Product is fetched from database using product_id
4. Item is added to cart with stock validation
5. Stock is updated in real-time

## 📱 **WhatsApp Integration**

### **WhatsApp Message Format:**
```
🧾 *MANZAR COMPUTER RECEIPT* 🧾

📋 Invoice #: INV-2024-001
📅 Date: 25 Feb 2026, 14:30

👤 Customer: John Doe
📱 Phone: +919123456789

📋 Items:
• Gaming Keyboard x2 = ₹2598.00
• USB Mouse x1 = ₹299.00

💰 Total Amount: ₹2897.00
💵 Paid Amount: ₹3000.00
💸 Change: ₹103.00

🙏 Thank you for your business!
```

## 🔧 **Technical Implementation**

### **Frontend (JavaScript):**
- **Event-driven Architecture**: Global keyboard listeners for scanner integration
- **AJAX Communication**: Fetch API with proper error handling
- **State Management**: Cart state management with localStorage persistence
- **Real-time Updates**: Dynamic UI updates without page refresh
- **Input Validation**: Client-side validation before API calls

### **Backend (PHP):**
- **RESTful API**: Clean API endpoints with JSON responses
- **Database Transactions**: ACID-compliant transaction handling
- **Error Handling**: Comprehensive error catching and rollback
- **Security**: Input sanitization and SQL injection prevention

## 🎨 **Design Features**

### **Responsive Design:**
- **Mobile-friendly**: Works on tablets and mobile devices
- **Professional UI**: Clean, modern interface with Tailwind CSS
- **Visual Feedback**: Color-coded status indicators and animations
- **Print Optimization**: Thermal receipt layout for 80mm printers

### **User Experience:**
- **Fast Checkout**: Minimal clicks for common operations
- **Intuitive Navigation**: Logical flow from scan to payment
- **Error Prevention**: Stock validation and payment checks
- **Accessibility**: Keyboard navigation and screen reader support

## 🚀 **Getting Started**

1. **Access the System**: Open `http://localhost/manzar-pos/billing_system.php`
2. **Scanner Setup**: Connect barcode scanner (acts as keyboard)
3. **Test Scanning**: Try scanning a product barcode or QR code
4. **Manual Entry**: Use "Manual Entry" for keyboard input
5. **Complete Sale**: Add items, select customer, choose payment method

## 📞 **Troubleshooting**

### **Common Issues:**
- **Scanner Not Working**: Check barcode scanner connection and keyboard buffer
- **Products Not Found**: Verify database connection and product data
- **Cart Issues**: Check browser console for JavaScript errors
- **Payment Errors**: Ensure all required fields are filled

### **Debug Mode:**
- **Browser Console**: Press F12 to view JavaScript errors
- **Network Tab**: Check API calls in browser developer tools
- **Error Logs**: Check XAMPP error logs for PHP issues

## 🎯 **Benefits**

### **For Business Owners:**
- **Increased Efficiency**: Faster checkout process with automated scanning
- **Better Inventory**: Real-time stock tracking and low stock alerts
- **Customer Management**: Complete customer history and balance tracking
- **Professional Appearance**: Modern, clean interface for customer trust
- **Multi-payment Support**: Flexible payment options for customers

### **For Staff:**
- **Easy to Use**: Intuitive interface with minimal training
- **Error Reduction**: Built-in validation prevents common mistakes
- **Fast Operations**: Quick barcode scanning and one-click actions
- **Accurate Records**: Automatic invoice generation and stock updates

## 📞 **Support & Maintenance**

### **Regular Updates:**
- **Feature Enhancements**: Continuous improvement based on usage
- **Security Updates**: Regular security patches and improvements
- **Performance**: Optimized database queries and API responses
- **Backup**: Automated database backup recommendations

---

## 🎉 **Conclusion**

The MANZAR COMPUTER POS system is a **complete, professional solution** that transforms your existing billing page into a full-featured Point of Sale system. With automated scanning, comprehensive stock management, customer relations, and multi-payment support, it provides everything needed for efficient retail operations.

**Ready for immediate deployment and use!** 🚀
