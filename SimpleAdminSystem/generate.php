<?php
// 生成落地页的PHP文件
// 这个文件需要部署到各个域名上

// 获取URL参数
$domain = $_GET['domain'] ?? '';
$category = $_GET['category'] ?? '';
$product = $_GET['product'] ?? '';
$landingPage = $_GET['lp'] ?? '';

// 验证参数
if (empty($domain) || empty($category) || empty($product) || empty($landingPage)) {
    die('Missing required parameters');
}

// 数据文件路径（相对于当前域名）
$categoriesFile = '../SimpleAdminSystem/data/config/categories.json';
$productsFile = '../SimpleAdminSystem/data/config/products.json';
$landingPagesFile = '../SimpleAdminSystem/data/config/landing_pages.json';
$domainsFile = '../SimpleAdminSystem/data/domains/domains.txt';

// 验证域名是否在允许列表中
$domains = file_exists($domainsFile) ? explode("\n", file_get_contents($domainsFile)) : [];
$domains = array_filter($domains);
if (!in_array($domain, $domains)) {
    die('Domain not authorized');
}

// 获取数据
$categories = json_decode(file_get_contents($categoriesFile), true) ?: [];
$products = json_decode(file_get_contents($productsFile), true) ?: [];
$landingPages = json_decode(file_get_contents($landingPagesFile), true) ?: [];

// 验证分类、产品和落地页是否存在且匹配
$categoryExists = in_array($category, $categories);
$productExists = false;
$landingPageExists = false;

foreach ($products as $p) {
    if ($p['name'] === $product && in_array($category, $p['categories'])) {
        $productExists = true;
        $productFile = $p['file'];
        break;
    }
}

foreach ($landingPages as $lp) {
    if ($lp['name'] === $landingPage && in_array($category, $lp['categories'])) {
        $landingPageExists = true;
        $landingPageFile = $lp['file'];
        break;
    }
}

if (!$categoryExists || !$productExists || !$landingPageExists) {
    die('Invalid parameters or unauthorized access');
}

// 读取产品文件内容
$productContent = '';
$productFilePath = '../SimpleAdminSystem/data/products/' . $productFile;
if (file_exists($productFilePath)) {
    $productContent = file_get_contents($productFilePath);
}

// 读取落地页文件内容
$landingPageContent = '';
$landingPageFilePath = '../SimpleAdminSystem/data/landing_pages/' . $landingPageFile;
if (file_exists($landingPageFilePath)) {
    $landingPageContent = file_get_contents($landingPageFilePath);
}

// 生成最终的HTML页面
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product); ?> - <?php echo htmlspecialchars($category); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 15px 15px 0 0;
            margin-bottom: 0;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .product-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background: #fafafa;
        }
        
        .product-section h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.8em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .landing-page-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background: #fafafa;
        }
        
        .landing-page-section h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.8em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .info-bar {
            background: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9em;
            color: #666;
        }
        
        .info-bar strong {
            color: #333;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            color: #666;
            font-size: 0.9em;
        }
        
        /* 响应式设计 */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .content {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo htmlspecialchars($product); ?></h1>
            <p>Category: <?php echo htmlspecialchars($category); ?></p>
        </div>
        
        <div class="content">
            <div class="info-bar">
                <strong>Domain:</strong> <?php echo htmlspecialchars($domain); ?> | 
                <strong>Category:</strong> <?php echo htmlspecialchars($category); ?> | 
                <strong>Product:</strong> <?php echo htmlspecialchars($product); ?> | 
                <strong>Landing Page:</strong> <?php echo htmlspecialchars($landingPage); ?>
            </div>
            
            <!-- Product Content Section -->
            <div class="product-section">
                <h2>Product Information</h2>
                <?php if (!empty($productContent)): ?>
                    <div class="product-content">
                        <?php echo $productContent; ?>
                    </div>
                <?php else: ?>
                    <p>Product content not available.</p>
                <?php endif; ?>
            </div>
            
            <!-- Landing Page Content Section -->
            <div class="landing-page-section">
                <h2>Landing Page Content</h2>
                <?php if (!empty($landingPageContent)): ?>
                    <div class="landing-page-content">
                        <?php echo $landingPageContent; ?>
                    </div>
                <?php else: ?>
                    <p>Landing page content not available.</p>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons -->
            <div style="text-align: center; margin-top: 30px;">
                <a href="#" class="btn" onclick="alert('Product action triggered!')">Get Started</a>
                <a href="#" class="btn btn-secondary" onclick="alert('Learn more action triggered!')">Learn More</a>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($domain); ?>. All rights reserved.</p>
            <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
    </div>
    
    <script>
        // 可以在这里添加任何需要的JavaScript功能
        console.log('Landing page generated for:', {
            domain: '<?php echo htmlspecialchars($domain); ?>',
            category: '<?php echo htmlspecialchars($category); ?>',
            product: '<?php echo htmlspecialchars($product); ?>',
            landingPage: '<?php echo htmlspecialchars($landingPage); ?>'
        });
        
        // 页面加载完成后的处理
        document.addEventListener('DOMContentLoaded', function() {
            // 可以添加页面分析、跟踪代码等
            console.log('Page loaded successfully');
        });
    </script>
</body>
</html> 