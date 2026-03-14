<?php
/**
 * Barcode Generator Library - Code128 Format
 * Generates standard Code128 barcodes for product identification
 */
class BarcodeGenerator {
    private $code128 = array(
        ' ' => '11011001100', '!' => '11001101100', '"' => '11001100110', '#' => '10010011000',
        '$' => '10010001100', '%' => '10001001100', '&' => '10011001000', '\'' => '10011000100',
        '(' => '10001100100', ')' => '11001001000', '*' => '11001000100', '+' => '11000100100',
        ',' => '10110011100', '-' => '10011011100', '.' => '10011001110', '/' => '10111001100',
        '0' => '10011101100', '1' => '10011100110', '2' => '11001110010', '3' => '11001011100',
        '4' => '11001001110', '5' => '11011100100', '6' => '11001110100', '7' => '11101101110',
        '8' => '11101001100', '9' => '11100101100', ':' => '11100100110', ';' => '11101100100',
        '<' => '11100110100', '=' => '11100110010', '>' => '11011011000', '?' => '11011000110',
        '@' => '11000110110', 'A' => '10100011000', 'B' => '10001011000', 'C' => '10001000110',
        'D' => '10110001000', 'E' => '10001101000', 'F' => '10001100010', 'G' => '11010001000',
        'H' => '11000101000', 'I' => '11000100010', 'J' => '10110111000', 'K' => '10110001110',
        'L' => '10001101110', 'M' => '10111011000', 'N' => '10111000110', 'O' => '10001110110',
        'P' => '11101110110', 'Q' => '11010001110', 'R' => '11000101110', 'S' => '11011101000',
        'T' => '11011100010', 'U' => '11011101110', 'V' => '11101011000', 'W' => '11101000110',
        'X' => '11100010110', 'Y' => '11101101000', 'Z' => '11101100010', '[' => '11100011010',
        '\\' => '11101111010', ']' => '11001000010', '^' => '11110001010', '_' => '10100110000',
        '`' => '10100001100', 'a' => '10010110000', 'b' => '10010000110', 'c' => '10000101100',
        'd' => '10000100110', 'e' => '10110010000', 'f' => '10110000100', 'g' => '10011010000',
        'h' => '10011000010', 'i' => '10000110100', 'j' => '10000110010', 'k' => '11000010010',
        'l' => '11001010010', 'm' => '11110111010', 'n' => '11000010100', 'o' => '10001111010',
        'p' => '10100111100', 'q' => '10010111100', 'r' => '10010011110', 's' => '10111100100',
        't' => '10011110100', 'u' => '10011110010', 'v' => '11110100100', 'w' => '11110010100',
        'x' => '11110010010', 'y' => '11011011110', 'z' => '11011110110', '{' => '11110110110',
        '|' => '10101111000', '}' => '10100011110', '~' => '10001011110', 'DEL' => '10111101000',
        'FNC3' => '10111100010', 'FNC2' => '11110101000', 'SHIFT' => '11110100010', 'CODE_C' => '10111001110',
        'CODE_B' => '10111101110', 'FNC1' => '11101011110', 'START_A' => '11010000100', 'START_B' => '11010010000',
        'START_C' => '11010011100', 'STOP' => '1100011101011'
    );

    /**
     * Generate a unique barcode if none provided
     */
    public function generateUniqueBarcode($prefix = 'BR') {
        $timestamp = time();
        $random = mt_rand(1000, 9999);
        return $prefix . $timestamp . $random;
    }

    /**
     * Generate barcode image in Code128 format
     */
    public function generateBarcode($text, $filename = 'barcode.png', $width = 200, $height = 80) {
        try {
            // Validate input
            if (empty($text)) {
                throw new Exception('Barcode text cannot be empty');
            }

            // Log the attempt
            error_log("Generating barcode for: $text, filename: $filename");

            // Create barcode pattern
            $pattern = $this->encodeCode128($text);
            
            if (!$pattern) {
                throw new Exception('Failed to encode barcode');
            }

            error_log("Barcode pattern created: " . substr($pattern, 0, 50));

            // Create image
            $image = $this->createBarcodeImage($pattern, $width, $height);
            
            if (!$image) {
                throw new Exception('Failed to create barcode image');
            }

            error_log("Barcode image created successfully");

            // Save image
            $this->saveBarcodeImage($image, $filename);
            
            error_log("Barcode image saved: $filename");
            
            return true;
        } catch (Exception $e) {
            error_log("Barcode generation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Encode text to Code128 pattern
     */
    private function encodeCode128($text) {
        // For simplicity, we'll use Code128-B which supports ASCII 32-127
        $pattern = $this->code128['START_B'];
        $checksum = 104; // START_B value
        
        for ($i = 0; $i < strlen($text); $i++) {
            $char = $text[$i];
            if (isset($this->code128[$char])) {
                $pattern .= $this->code128[$char];
                $charCode = ord($char) - 32; // Code128-B character values
                $checksum += $charCode * ($i + 1);
            }
        }
        
        // Calculate checksum
        $checksum = $checksum % 103;
        $checksumChar = $this->getChecksumChar($checksum);
        
        if ($checksumChar && isset($this->code128[$checksumChar])) {
            $pattern .= $this->code128[$checksumChar];
        }
        
        // Add stop pattern
        $pattern .= $this->code128['STOP'];
        
        return $pattern;
    }

    /**
     * Get checksum character
     */
    private function getChecksumChar($checksum) {
        if ($checksum < 0) $checksum = 0;
        if ($checksum > 94) $checksum = 94;
        
        if ($checksum >= 0 && $checksum <= 94) {
            return chr($checksum + 32);
        }
        
        return null;
    }

    /**
     * Create barcode image from pattern
     */
    private function createBarcodeImage($pattern, $width, $height) {
        $barWidth = 1;
        $barHeight = $height - 20; // Leave space for text
        
        // Calculate total width needed
        $patternLength = strlen($pattern);
        $totalWidth = $patternLength * $barWidth;
        
        // Adjust bar width if needed
        if ($totalWidth > $width) {
            $barWidth = floor($width / $patternLength);
            $totalWidth = $patternLength * $barWidth;
        }
        
        // Create image
        $image = imagecreatetruecolor($width, $height);
        if (!$image) {
            throw new Exception('Failed to create barcode image');
        }
        
        // Colors
        $black = imagecolorallocate($image, 0, 0, 0);
        $white = imagecolorallocate($image, 255, 255, 255);
        
        // Fill white background
        imagefill($image, 0, 0, $white);
        
        // Draw bars
        $x = ($width - $totalWidth) / 2; // Center the barcode
        
        for ($i = 0; $i < $patternLength; $i++) {
            if ($pattern[$i] === '1') {
                imagefilledrectangle($image, $x, 10, $x + $barWidth, 10 + $barHeight, $black);
            }
            $x += $barWidth;
        }
        
        // Add text below barcode
        $textColor = imagecolorallocate($image, 0, 0, 0);
        $fontSize = 10;
        $text = $this->extractTextFromPattern($pattern);
        
        // Center text
        $textWidth = imagefontwidth($fontSize) * strlen($text);
        $textX = ($width - $textWidth) / 2;
        $textY = $height - 5;
        
        imagestring($image, $fontSize, $textX, $textY, $text, $textColor);
        
        return $image;
    }

    /**
     * Extract original text from pattern (simplified)
     */
    private function extractTextFromPattern($pattern) {
        // This is a simplified version - in production you'd track the original text
        return substr($pattern, 0, 12); // Return first 12 chars as sample
    }

    /**
     * Save barcode image
     */
    private function saveBarcodeImage($image, $filename) {
        $tempDir = '../assets/images/barcodes/';
        
        error_log("Saving barcode to directory: $tempDir");
        
        // Create directory if it doesn't exist
        if (!file_exists($tempDir)) {
            if (!mkdir($tempDir, 0755, true)) {
                throw new Exception('Failed to create barcode directory');
            }
            error_log("Created barcode directory: $tempDir");
        }
        
        $filepath = $tempDir . $filename;
        error_log("Full file path: $filepath");
        
        // Save PNG image
        if (!imagepng($image, $filepath)) {
            throw new Exception('Failed to save barcode image to file');
        }
        
        imagedestroy($image);
        
        // Verify file was created
        if (!file_exists($filepath)) {
            throw new Exception('Barcode image file was not created');
        }
        
        error_log("Barcode image saved successfully: $filepath");
        
        return file_exists($filepath);
    }

    /**
     * Get barcode data URL
     */
    public function getBarcodeDataURL($text, $width = 200, $height = 80) {
        try {
            $pattern = $this->encodeCode128($text);
            if (!$pattern) {
                return false;
            }
            
            $image = $this->createBarcodeImage($pattern, $width, $height);
            
            ob_start();
            imagepng($image);
            $imageData = ob_get_contents();
            imagedestroy($image);
            ob_end_clean();
            
            return 'data:image/png;base64,' . base64_encode($imageData);
        } catch (Exception $e) {
            error_log("Barcode data URL error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate barcode format
     */
    public function validateBarcode($barcode) {
        if (empty($barcode)) {
            return false;
        }
        
        // Basic validation: alphanumeric, 3-50 characters
        return preg_match('/^[A-Z0-9]{3,50}$/i', $barcode);
    }
}
?>
