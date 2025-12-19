<?php
/**
 * Color Configuration
 * Theme colors are derived from your provided assets.
 * Current theme source: img/Background.png (green gradient).
 */

// Extract theme colors from Background.png (vertical gradient)
$palettePath = __DIR__ . '/../img/Background.png';
$palette = [
    'dark' => null,
    'primary' => null,
    'light' => null,
    'bg' => null,
];

if (file_exists($palettePath) && function_exists('imagecreatefrompng')) {
    $image = @imagecreatefrompng($palettePath);
    if ($image) {
        $width = imagesx($image);
        $height = imagesy($image);

        // Sample along the vertical gradient (top -> bottom)
        $x = (int) floor($width / 2);
        $ys = [
            'bg' => (int) floor($height * 0.10),       // near white/top
            'light' => (int) floor($height * 0.45),    // pale green
            'primary' => (int) floor($height * 0.70),  // main green
            'dark' => (int) floor($height * 0.90),     // deeper green
        ];

        foreach ($ys as $key => $y) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $palette[$key] = sprintf("#%02x%02x%02x", $r, $g, $b);
        }

        imagedestroy($image);
    }
}

// Use extracted colors or fallback defaults
$primary = $palette['primary'] ?? '#2f9f56';
$primaryDark = $palette['dark'] ?? '#176538';
$primaryLight = $palette['light'] ?? '#b0e3c0';
$background = $palette['bg'] ?? '#f8f9fa';

return [
    'primary' => $primary,      // Main brand color from palette
    'primary-dark' => $primaryDark, // Darker shade from palette
    'primary-light' => $primaryLight, // Lighter shade from palette
    'secondary' => '#6c757d',    // Secondary color
    'accent' => '#ffc107',       // Accent color
    'success' => $primary,       // Success color (use palette)
    'warning' => '#ffc107',      // Warning color
    'danger' => '#dc3545',       // Danger color
    'info' => '#17a2b8',         // Info color
    'dark' => '#343a40',         // Dark color
    'light' => $primaryLight,    // Light color (use palette)
    'white' => '#ffffff',        // White
    'text' => '#333333',         // Text color
    'text-light' => '#6c757d',   // Light text color
    'border' => '#dee2e6',       // Border color
    'background' => $background, // Background color (use palette)
];
?>

