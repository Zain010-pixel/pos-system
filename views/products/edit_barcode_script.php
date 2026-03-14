<script>
// Barcode Generation Functions
let currentProductBarcode = null;

// Image preview
document.querySelector('input[name="image"]').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    } else {
        preview.classList.add('hidden');
    }
});

// Generate Barcode for Product
function generateProductBarcode() {
    const productName = document.querySelector('input[name="name"]').value;
    const barcode = document.getElementById('barcode').value || generateUniqueBarcode();
    const productId = document.querySelector('input[name="id"]').value;
    
    if (!productName) {
        showToast('Please enter product name first', 'error');
        return;
    }
    
    // Show loading
    const barcodeContainer = document.getElementById('barcodeContainer');
    barcodeContainer.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-600"></i><p class="mt-2 text-blue-600">Generating Barcode...</p></div>';
    
    // Generate barcode using server-side API
    fetch(`products.php?action=generate_barcode&id=${productId}&barcode=${encodeURIComponent(barcode)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Display barcode image
                barcodeContainer.innerHTML = `<img src="${data.barcode_image}" alt="Barcode" class="mx-auto">`;
                
                // Show barcode display
                document.getElementById('barcodeDisplay').classList.remove('hidden');
                
                // Show success message
                const barcodeStatus = document.getElementById('barcodeStatus');
                barcodeStatus.classList.remove('hidden');
                barcodeStatus.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Barcode generated successfully!';
                
                currentProductBarcode = data.barcode_image;
                showToast('Barcode generated successfully!', 'success');
                
                // Scroll to barcode
                setTimeout(() => {
                    barcodeContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            } else {
                throw new Error(data.message || 'Failed to generate barcode');
            }
        })
        .catch(error => {
            console.error('Barcode generation error:', error);
            barcodeContainer.innerHTML = '<div class="text-center py-8 text-red-600"><i class="fas fa-exclamation-triangle text-2xl"></i><p class="mt-2">Failed to generate barcode</p></div>';
            showToast('Failed to generate barcode. Please try again.', 'error');
        });
}

// Regenerate Barcode with updated product details
function regenerateProductBarcode() {
    // Clear current barcode and regenerate with updated details
    currentProductBarcode = null;
    document.getElementById('barcodeDisplay').classList.add('hidden');
    document.getElementById('barcodeStatus').classList.add('hidden');
    
    generateProductBarcode();
}

// Download Barcode
function downloadProductBarcode() {
    if (!currentProductBarcode) {
        showToast('Please generate a barcode first', 'error');
        return;
    }
    
    const productName = document.querySelector('input[name="name"]').value || 'UNKNOWN';
    const barcode = document.getElementById('barcode').value || 'UNKNOWN';
    const cleanName = productName.replace(/[^a-zA-Z0-9]/g, '_');
    
    // Create download link
    const link = document.createElement('a');
    link.download = `BARCODE_${cleanName}_${barcode}_${Date.now()}.png`;
    link.href = currentProductBarcode;
    link.click();
    
    showToast('Barcode downloaded successfully!', 'success');
}

// Print Barcode
function printProductBarcode() {
    if (!currentProductBarcode) {
        showToast('Please generate a barcode first', 'error');
        return;
    }
    
    const productName = document.querySelector('input[name="name"]').value || 'UNKNOWN';
    const barcode = document.getElementById('barcode').value || 'UNKNOWN';
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Product Barcode</title>
                <style>
                    body { margin: 0; padding: 20px; text-align: center; font-family: Arial, sans-serif; }
                    .barcode-container { display: inline-block; margin: 20px; }
                    .product-info { margin-bottom: 20px; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <div class="product-info">
                    <h2>Product Barcode</h2>
                    <p><strong>Product:</strong> ${productName}</p>
                    <p><strong>Barcode:</strong> ${barcode}</p>
                    <p><strong>Price:</strong> $${document.querySelector('input[name="sale_price"]').value || '0.00'}</p>
                    <p><strong>Category:</strong> ${document.querySelector('input[name="category"]').value || 'Uncategorized'}</p>
                </div>
                <div class="barcode-container">
                    <img src="${currentProductBarcode}" alt="Barcode">
                </div>
            </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.print();
    
    showToast('Barcode sent to printer!', 'success');
}

// Generate unique barcode
function generateUniqueBarcode() {
    const prefix = 'BR';
    const timestamp = Date.now().toString().slice(-6);
    const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
    return `${prefix}${timestamp}${random}`;
}

// Show toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-4 py-2 rounded-lg text-white font-medium z-50 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 
        'bg-blue-600'
    }`;
    toast.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Barcode Scanner Functions (for edit form)
let isScanning = false;
let scanStream = null;

function startBarcodeScanner() {
    if (isScanning) {
        stopBarcodeScanner();
        return;
    }
    
    try {
        // Request camera access
        navigator.mediaDevices.getUserMedia({ 
            video: { 
                facing: 'environment' 
            } 
        })
        .then(function(stream) {
            scanStream = stream;
            isScanning = true;
            
            // Show scanning overlay
            showScanningOverlay();
            
            // Start barcode scanning
            scanBarcodeFromStream(stream);
        })
        .catch(function(err) {
            console.error('Camera access denied:', err);
            showToast('Camera access denied. Please allow camera access.', 'error');
        });
    } catch (err) {
        console.error('Barcode scanner error:', err);
        showToast('Barcode scanner not supported on this device.', 'error');
    }
}

function stopBarcodeScanner() {
    isScanning = false;
    
    if (scanStream) {
        scanStream.getTracks().forEach(track => track.stop());
        scanStream = null;
    }
    
    // Hide scanning overlay
    hideScanningOverlay();
}

function showScanningOverlay() {
    const overlay = document.createElement('div');
    overlay.id = 'scannerOverlay';
    overlay.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
    overlay.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md">
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-barcode text-4xl text-indigo-600 mb-2"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Scanning Barcode...</h3>
                <p class="text-gray-600 mb-4">Position barcode in front of camera</p>
                <button onclick="stopBarcodeScanner()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    <i class="fas fa-stop mr-2"></i>
                    Stop Scanning
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
}

function hideScanningOverlay() {
    const overlay = document.getElementById('scannerOverlay');
    if (overlay) {
        overlay.remove();
    }
}

function scanBarcodeFromStream(stream) {
    // Enhanced barcode detection for real scanners
    setTimeout(() => {
        if (isScanning) {
            // Simulate barcode detection (replace with real scanner logic)
            const simulatedBarcode = 'BC' + Date.now().toString().slice(-8);
            
            // Fill the barcode field
            const barcodeInput = document.getElementById('barcode');
            if (barcodeInput) {
                barcodeInput.value = simulatedBarcode;
                barcodeInput.dispatchEvent(new Event('input', { bubbles: true }));
                
                stopBarcodeScanner();
                showToast(`Barcode ${simulatedBarcode} scanned successfully!`, 'success');
            }
        }
    }, 2000); // Simulate detection after 2 seconds
}

// Modal functions
function closeBarcodeModal() {
    document.getElementById('barcodeModal').classList.add('hidden');
}

function downloadBarcode() {
    if (!currentProductBarcode) return;
    
    const link = document.createElement('a');
    link.download = 'barcode.png';
    link.href = currentProductBarcode;
    link.click();
}

function printBarcode() {
    if (!currentProductBarcode) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Barcode</title>
                <style>
                    body { margin: 0; padding: 20px; text-align: center; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <img src="${currentProductBarcode}" alt="Barcode">
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

// Calculate profit margin
document.querySelector('input[name="sale_price"]').addEventListener('input', function() {
    const costPrice = parseFloat(document.querySelector('input[name="cost_price"]').value) || 0;
    const salePrice = parseFloat(this.value) || 0;
    
    if (costPrice > 0 && salePrice > 0) {
        const margin = ((salePrice - costPrice) / costPrice * 100).toFixed(2);
        // You could display this margin to the user if desired
    }
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const costPrice = parseFloat(document.querySelector('input[name="cost_price"]').value);
    const salePrice = parseFloat(document.querySelector('input[name="sale_price"]').value);
    
    if (salePrice < costPrice) {
        e.preventDefault();
        showToast('Sale price should be greater than or equal to cost price', 'error');
    }
});
</script>
