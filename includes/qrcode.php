<?php
/**
 * Simple QR Code Generator Library
 * Generates QR codes for product information
 */
class QRCode {
    public $matrix;
    
    public function __construct() {
        $this->matrix = [];
    }
    
    /**
     * Generate QR Code and save as PNG image
     */
    public function png($text, $filename = 'qrcode.png', $pixelPerPoint = 8, $outerFrame = 2) {
        // Create QR code matrix
        $this->createMatrix($text);
        
        // Create image
        $image = $this->createImage($this->matrix, $pixelPerPoint, $outerFrame);
        
        // Save image
        $this->saveImage($image, $filename);
        
        return true;
    }
    
    /**
     * Create QR code matrix from text
     */
    public function createMatrix($text) {
        $text = trim($text);
        if (empty($text)) {
            return false;
        }
        
        // Simple QR code generation (for demonstration)
        // In production, use a proper QR code library
        $size = 25; // 25x25 modules
        $this->matrix = array_fill(0, $size, array_fill(0, $size, 0));
        
        // Add some pattern based on text (simplified)
        $textHash = md5($text);
        $hashLength = strlen($textHash);
        
        for ($i = 0; $i < $size; $i++) {
            for ($j = 0; $j < $size; $j++) {
                // Create pattern based on text hash
                $index = ($i * $size + $j) % $hashLength;
                $char = ord($textHash[$index]);
                $this->matrix[$i][$j] = ($char % 2) === 0 ? 1 : 0;
            }
        }
        
        // Add position markers
        $this->addPositionMarkers();
        
        return true;
    }
    
    /**
     * Add position markers to QR code matrix
     */
    public function addPositionMarkers() {
        $size = count($this->matrix);
        
        // Top-left corner
        $this->matrix[7][7] = 1;
        $this->matrix[7][8] = 1;
        $this->matrix[8][7] = 1;
        $this->matrix[8][8] = 1;
        
        // Top-right corner
        $this->matrix[7][$size - 8] = 1;
        $this->matrix[7][$size - 7] = 1;
        $this->matrix[8][$size - 8] = 1;
        $this->matrix[8][$size - 7] = 1;
        
        // Bottom-left corner
        $this->matrix[$size - 8][7] = 1;
        $this->matrix[$size - 8][8] = 1;
        $this->matrix[$size - 7][7] = 1;
        $this->matrix[$size - 7][8] = 1;
        
        // Bottom-right corner
        $this->matrix[$size - 8][$size - 8] = 1;
        $this->matrix[$size - 8][$size - 7] = 1;
        $this->matrix[$size - 7][$size - 8] = 1;
        $this->matrix[$size - 7][$size - 7] = 1;
    }
    
    /**
     * Create PNG image from matrix
     */
    public function createImage($matrix, $pixelPerPoint, $outerFrame) {
        $matrixSize = count($matrix);
        $imageSize = ($matrixSize + 2 * $outerFrame) * $pixelPerPoint;
        
        $image = imagecreatetruecolor($imageSize, $imageSize);
        if (!$image) {
            return false;
        }
        
        // Colors
        $black = imagecolorallocate($image, 0, 0, 0);
        $white = imagecolorallocate($image, 255, 255, 255);
        
        // Fill white background
        imagefill($image, 0, 0, $white);
        
        // Draw QR code
        for ($row = 0; $row < $matrixSize; $row++) {
            for ($col = 0; $col < $matrixSize; $col++) {
                $color = $matrix[$row][$col] ? $black : $white;
                imagefilledrectangle(
                    $image,
                    $col * $pixelPerPoint + $outerFrame,
                    $row * $pixelPerPoint + $outerFrame,
                    ($col + 1) * $pixelPerPoint + $outerFrame,
                    ($row + 1) * $pixelPerPoint + $outerFrame,
                    $color
                );
            }
        }
        
        return $image;
    }
    
    /**
     * Save image to file
     */
    public function saveImage($image, $filename) {
        $tempDir = '../assets/images/qrcodes/';
        
        // Create directory if it doesn't exist
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $filepath = $tempDir . $filename;
        
        // Save PNG image
        imagepng($image, $filepath);
        imagedestroy($image);
        
        return file_exists($filepath);
    }
    
    /**
     * Get QR code data URL
     */
    public function getDataURL($text) {
        $this->createMatrix($text);
        $image = $this->createImage($this->matrix, 4, 2);
        
        ob_start();
        imagepng($image);
        $imageData = ob_get_contents();
        imagedestroy($image);
        ob_end_clean();
        
        return 'data:image/png;base64,' . base64_encode($imageData);
    }
}
?>
