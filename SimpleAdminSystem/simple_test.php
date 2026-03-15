<?php
echo "<h1>Domain Landing Page Switch Tool - Simple Test</h1>";

// Check directories
echo "<h2>Directory Check</h2>";
$dirs = ['data/', 'data/config/', 'data/products/', 'data/landing_pages/', 'data/domains/', 'upload/', 'switch/', 'domains/'];
foreach ($dirs as $dir) {
    if (is_dir($dir)) {
        echo "✓ $dir exists<br>";
    } else {
        echo "✗ $dir missing<br>";
    }
}

// Check files
echo "<h2>File Check</h2>";
$files = ['data/config/categories.json', 'data/config/products.json', 'data/config/landing_pages.json', 'data/domains/domains.txt', 'upload/index.php', 'switch/index.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists<br>";
    } else {
        echo "✗ $file missing<br>";
    }
}

// Test data reading
echo "<h2>Data Test</h2>";
if (file_exists('data/config/categories.json')) {
    $cats = json_decode(file_get_contents('data/config/categories.json'), true) ?: [];
    echo "Categories: " . implode(', ', $cats) . "<br>";
}

if (file_exists('data/config/products.json')) {
    $prods = json_decode(file_get_contents('data/config/products.json'), true) ?: [];
    echo "Products: " . count($prods) . "<br>";
}

if (file_exists('data/domains/domains.txt')) {
    $doms = file_get_contents('data/domains/domains.txt');
    echo "Domains: " . $doms . "<br>";
}

echo "<h2>Navigation</h2>";
echo "<a href='upload/'>Upload Tool</a><br>";
echo "<a href='switch/'>Switch Tool</a><br>";

echo "<h2>Test Complete</h2>";
?> 