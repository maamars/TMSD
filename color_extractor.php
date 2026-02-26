<?php
/**
 * Color Extractor - Web Accessible
 * Visit this page in your browser to extract colors from palette.png
 */

$imagePath = 'img/palette.png';

if (!file_exists($imagePath)) {
    die("Palette image not found: $imagePath");
}

$image = @imagecreatefrompng($imagePath);
if (!$image) {
    die("Could not load image: $imagePath. Make sure it's a valid PNG file.");
}

$width = imagesx($image);
$height = imagesy($image);

// Sample colors from different areas of the image
$colors = [];
$samplePoints = [
    [0, 0],                    // Top-left
    [$width/4, $height/4],     // Quarter point
    [$width/2, $height/2],      // Center
    [$width*3/4, $height/4],    // Top-right quarter
    [$width/4, $height*3/4],    // Bottom-left quarter
    [$width*3/4, $height*3/4], // Bottom-right quarter
    [$width/2, 0],             // Top center
    [$width/2, $height],        // Bottom center
];

foreach ($samplePoints as $point) {
    $x = (int)$point[0];
    $y = (int)$point[1];
    if ($x >= 0 && $x < $width && $y >= 0 && $y < $height) {
        $rgb = imagecolorat($image, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $hex = sprintf("#%02x%02x%02x", $r, $g, $b);
        $colors[] = [
            'hex' => $hex,
            'rgb' => "rgb($r, $g, $b)",
            'position' => "($x, $y)"
        ];
    }
}

// Get unique colors (group similar colors)
$uniqueColors = [];
$threshold = 30; // Color similarity threshold

foreach ($colors as $color) {
    $found = false;
    foreach ($uniqueColors as $existing) {
        // Calculate color distance
        list($r1, $g1, $b1) = sscanf($color['hex'], "#%02x%02x%02x");
        list($r2, $g2, $b2) = sscanf($existing['hex'], "#%02x%02x%02x");
        $distance = sqrt(pow($r1-$r2, 2) + pow($g1-$g2, 2) + pow($b1-$b2, 2));
        
        if ($distance < $threshold) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $uniqueColors[] = $color;
    }
}

// Sort by brightness (luminance)
usort($uniqueColors, function($a, $b) {
    list($r1, $g1, $b1) = sscanf($a['hex'], "#%02x%02x%02x");
    list($r2, $g2, $b2) = sscanf($b['hex'], "#%02x%02x%02x");
    $lum1 = (0.299 * $r1 + 0.587 * $g1 + 0.114 * $b1);
    $lum2 = (0.299 * $r2 + 0.587 * $g2 + 0.114 * $b2);
    return $lum2 <=> $lum1; // Descending
});

imagedestroy($image);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Color Extractor - Palette</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            background: #f8f9fa;
        }
        .color-swatch {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            margin: 10px;
            display: inline-block;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .color-info {
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Color Palette Extractor</h1>
        <p>Extracted colors from <code>img/palette.png</code></p>
        
        <div class="color-info">
            <h3>Color Swatches:</h3>
            <?php foreach ($uniqueColors as $index => $color): ?>
            <div style="display: inline-block; text-align: center; margin: 10px;">
                <div class="color-swatch" style="background-color: <?php echo $color['hex']; ?>;"></div>
                <div style="margin-top: 5px;">
                    <strong>Color <?php echo $index + 1; ?></strong><br>
                    <code><?php echo $color['hex']; ?></code><br>
                    <small><?php echo $color['rgb']; ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-4">
            <h3>CSS Variables:</h3>
            <pre style="background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd;"><code>:root {
<?php 
$colorNames = ['primary', 'secondary', 'accent', 'dark', 'light', 'success', 'warning', 'danger'];
foreach ($uniqueColors as $index => $color): 
    $name = isset($colorNames[$index]) ? $colorNames[$index] : 'color-' . ($index + 1);
?>
    --<?php echo $name; ?>-color: <?php echo $color['hex']; ?>;
<?php endforeach; ?>
}</code></pre>
        </div>
        
        <div class="mt-4">
            <h3>Recommended Color Mapping:</h3>
            <ul>
                <li><strong>Primary Color:</strong> <?php echo $uniqueColors[0]['hex'] ?? 'N/A'; ?> (First/main color)</li>
                <?php if (isset($uniqueColors[1])): ?>
                <li><strong>Secondary Color:</strong> <?php echo $uniqueColors[1]['hex']; ?> (Second color)</li>
                <?php endif; ?>
                <?php if (isset($uniqueColors[2])): ?>
                <li><strong>Accent Color:</strong> <?php echo $uniqueColors[2]['hex']; ?> (Third color)</li>
                <?php endif; ?>
            </ul>
        </div>
        
        <div class="mt-4">
            <a href="login.php" class="btn btn-primary">Apply Colors to System</a>
            <button onclick="copyCSS()" class="btn btn-secondary">Copy CSS Variables</button>
        </div>
    </div>
    
    <script>
        function copyCSS() {
            const css = `:root {
<?php foreach ($uniqueColors as $index => $color): 
    $name = isset($colorNames[$index]) ? $colorNames[$index] : 'color-' . ($index + 1);
?>
    --<?php echo $name; ?>-color: <?php echo $color['hex']; ?>;
<?php endforeach; ?>
}`;
            navigator.clipboard.writeText(css).then(() => {
                alert('CSS Variables copied to clipboard!');
            });
        }
    </script>
</body>
</html>

