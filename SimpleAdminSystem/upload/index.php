<?php
session_start();

// 数据文件路径
$categoriesFile = '../data/config/categories.json';
$productsFile = '../data/config/products.json';
$landingPagesFile = '../data/config/landing_pages.json';
$domainsFile = '../data/domains/domains.txt';

// 确保目录存在
if (!file_exists('../data/config/')) {
    mkdir('../data/config/', 0777, true);
}
if (!file_exists('../data/products/')) {
    mkdir('../data/products/', 0777, true);
}
if (!file_exists('../data/landing_pages/')) {
    mkdir('../data/landing_pages/', 0777, true);
}
if (!file_exists('../data/domains/')) {
    mkdir('../data/domains/', 0777, true);
}

// 初始化文件
if (!file_exists($categoriesFile)) {
    file_put_contents($categoriesFile, json_encode([]));
}
if (!file_exists($productsFile)) {
    file_put_contents($productsFile, json_encode([]));
}
if (!file_exists($landingPagesFile)) {
    file_put_contents($landingPagesFile, json_encode([]));
}
if (!file_exists($domainsFile)) {
    file_put_contents($domainsFile, '');
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_category':
                addCategory();
                break;
            case 'add_product':
                addProduct();
                break;
            case 'add_landing_page':
                addLandingPage();
                break;
            case 'add_domains':
                addDomains();
                break;
            case 'delete_category':
                deleteCategory();
                break;
            case 'delete_product':
                deleteProduct();
                break;
            case 'delete_landing_page':
                deleteLandingPage();
                break;
            case 'delete_domain':
                deleteDomain();
                break;
        }
    }
}

function addCategory() {
    global $categoriesFile;
    $name = trim($_POST['category_name']);
    if (!empty($name)) {
        $categories = json_decode(file_get_contents($categoriesFile), true) ?: [];
        if (!in_array($name, $categories)) {
            $categories[] = $name;
            file_put_contents($categoriesFile, json_encode($categories));
            $_SESSION['message'] = "分类 '$name' 添加成功！";
        } else {
            $_SESSION['error'] = "分类 '$name' 已存在！";
        }
    }
}

function addProduct() {
    global $productsFile;
    $name = trim($_POST['product_name']);
    $selectedCategories = $_POST['categories'] ?? [];
    $uploadedFile = $_FILES['product_file'];
    
    if (!empty($name) && !empty($selectedCategories) && $uploadedFile['error'] === 0) {
        $fileName = time() . '_' . $uploadedFile['name'];
        $filePath = '../data/products/' . $fileName;
        
        if (move_uploaded_file($uploadedFile['tmp_name'], $filePath)) {
            $products = json_decode(file_get_contents($productsFile), true) ?: [];
            $products[] = [
                'name' => $name,
                'file' => $fileName,
                'categories' => $selectedCategories,
                'upload_time' => date('Y-m-d H:i:s')
            ];
            file_put_contents($productsFile, json_encode($products));
            $_SESSION['message'] = "产品 '$name' 上传成功！";
        }
    }
}

function addLandingPage() {
    global $landingPagesFile;
    $name = trim($_POST['lp_name']);
    $selectedCategories = $_POST['lp_categories'] ?? [];
    $uploadedFile = $_FILES['lp_file'];
    
    if (!empty($name) && !empty($selectedCategories) && $uploadedFile['error'] === 0) {
        $fileName = time() . '_' . $uploadedFile['name'];
        $filePath = '../data/landing_pages/' . $fileName;
        
        if (move_uploaded_file($uploadedFile['tmp_name'], $filePath)) {
            $landingPages = json_decode(file_get_contents($landingPagesFile), true) ?: [];
            $landingPages[] = [
                'name' => $name,
                'file' => $fileName,
                'categories' => $selectedCategories,
                'upload_time' => date('Y-m-d H:i:s')
            ];
            file_put_contents($landingPagesFile, json_encode($landingPages));
            $_SESSION['message'] = "落地页 '$name' 上传成功！";
        }
    }
}

function addDomains() {
    global $domainsFile;
    $domains = trim($_POST['domains']);
    if (!empty($domains)) {
        $domainList = explode("\n", $domains);
        $existingDomains = file_exists($domainsFile) ? explode("\n", file_get_contents($domainsFile)) : [];
        
        foreach ($domainList as $domain) {
            $domain = trim($domain);
            if (!empty($domain) && !in_array($domain, $existingDomains)) {
                $existingDomains[] = $domain;
            }
        }
        
        file_put_contents($domainsFile, implode("\n", $existingDomains));
        $_SESSION['message'] = "域名添加成功！";
    }
}

function deleteCategory() {
    global $categoriesFile;
    $categoryName = $_POST['category_name'];
    $categories = json_decode(file_get_contents($categoriesFile), true) ?: [];
    $categories = array_filter($categories, function($cat) use ($categoryName) {
        return $cat !== $categoryName;
    });
    file_put_contents($categoriesFile, json_encode(array_values($categories)));
    $_SESSION['message'] = "分类 '$categoryName' 删除成功！";
}

function deleteProduct() {
    global $productsFile;
    $productName = $_POST['product_name'];
    $products = json_decode(file_get_contents($productsFile), true) ?: [];
    $products = array_filter($products, function($product) use ($productName) {
        return $product['name'] !== $productName;
    });
    file_put_contents($productsFile, json_encode(array_values($products)));
    $_SESSION['message'] = "产品 '$productName' 删除成功！";
}

function deleteLandingPage() {
    global $landingPagesFile;
    $lpName = $_POST['lp_name'];
    $landingPages = json_decode(file_get_contents($landingPagesFile), true) ?: [];
    $landingPages = array_filter($landingPages, function($lp) use ($lpName) {
        return $lp['name'] !== $lpName;
    });
    file_put_contents($landingPagesFile, json_encode(array_values($landingPages)));
    $_SESSION['message'] = "落地页 '$lpName' 删除成功！";
}

function deleteDomain() {
    global $domainsFile;
    $domainName = $_POST['domain_name'];
    $domains = file_exists($domainsFile) ? explode("\n", file_get_contents($domainsFile)) : [];
    $domains = array_filter($domains, function($domain) use ($domainName) {
        return trim($domain) !== $domainName;
    });
    file_put_contents($domainsFile, implode("\n", $domains));
    $_SESSION['message'] = "域名 '$domainName' 删除成功！";
}

// 获取现有数据
$categories = json_decode(file_get_contents($categoriesFile), true) ?: [];
$products = json_decode(file_get_contents($productsFile), true) ?: [];
$landingPages = json_decode(file_get_contents($landingPagesFile), true) ?: [];
$domains = file_exists($domainsFile) ? explode("\n", file_get_contents($domainsFile)) : [];
$domains = array_filter($domains); // 移除空行
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据上传工具</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 40px;
            padding: 25px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background: #fafafa;
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.5em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        
        input[type="text"], textarea, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus, textarea:focus, select:focus {
            border-color: #667eea;
            outline: none;
        }
        
        input[type="file"] {
            padding: 10px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            width: 100%;
        }
        
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        
        .list-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            cursor: pointer;
            padding: 15px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            transition: background-color 0.3s;
        }
        
        .list-header:hover {
            background: #f8f9fa;
        }
        
        .list-title {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .list-title::before {
            content: '▶';
            font-size: 0.8em;
            transition: transform 0.3s;
        }
        
        .list-header.active .list-title::before {
            transform: rotate(90deg);
        }
        
        .list-content {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: #f8f9fa;
            display: none;
        }
        
        .list-content.show {
            display: block;
        }
        
        .list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .list-item:last-child {
            border-bottom: none;
        }
        
        .list-item-info {
            flex: 1;
        }
        
        .list-item-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 3px;
        }
        
        .list-item-details {
            color: #666;
            font-size: 0.85em;
        }
        
        .list-item-actions {
            display: flex;
            gap: 8px;
        }
        
        .nav-links {
            text-align: center;
            margin-top: 20px;
        }
        
        .nav-links a {
            display: inline-block;
            margin: 0 10px;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .nav-links a:hover {
            background: #5a6fd8;
        }
        
        .empty-message {
            text-align: center;
            color: #666;
            padding: 20px;
            font-style: italic;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>数据上传工具</h1>
            <p>管理分类、产品、落地页和域名</p>
        </div>
        
        <div class="content">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message success"><?php echo $_SESSION['message']; ?></div>
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error"><?php echo $_SESSION['error']; ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($categories); ?></div>
                    <div class="stat-label">分类</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($products); ?></div>
                    <div class="stat-label">产品</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($landingPages); ?></div>
                    <div class="stat-label">落地页</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($domains); ?></div>
                    <div class="stat-label">域名</div>
                </div>
            </div>
            
            <!-- 分类管理 -->
            <div class="list-section">
                <div class="list-header" onclick="toggleList('categoryList')">
                    <div class="list-title">分类管理 (<?php echo count($categories); ?>)</div>
                    <button class="btn btn-success" onclick="event.stopPropagation(); showAddCategoryModal()">添加分类</button>
                </div>
                <div id="categoryList" class="list-content">
                    <?php if (empty($categories)): ?>
                        <div class="empty-message">暂无分类</div>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                        <div class="list-item">
                            <div class="list-item-info">
                                <div class="list-item-name"><?php echo htmlspecialchars($category); ?></div>
                            </div>
                            <div class="list-item-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('确定要删除分类 \'<?php echo htmlspecialchars($category); ?>\' 吗？')">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="category_name" value="<?php echo htmlspecialchars($category); ?>">
                                    <button type="submit" class="btn btn-danger">删除</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 产品管理 -->
            <div class="list-section">
                <div class="list-header" onclick="toggleList('productList')">
                    <div class="list-title">产品管理 (<?php echo count($products); ?>)</div>
                    <button class="btn btn-success" onclick="event.stopPropagation(); showAddProductModal()">添加产品</button>
                </div>
                <div id="productList" class="list-content">
                    <?php if (empty($products)): ?>
                        <div class="empty-message">暂无产品</div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <div class="list-item">
                            <div class="list-item-info">
                                <div class="list-item-name"><?php echo htmlspecialchars($product['name']); ?></div>
                                <div class="list-item-details">
                                    文件: <?php echo htmlspecialchars($product['file']); ?> | 
                                    分类: <?php echo implode(', ', $product['categories']); ?> | 
                                    上传时间: <?php echo $product['upload_time'] ?? '未知'; ?>
                                </div>
                            </div>
                            <div class="list-item-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('确定要删除产品 \'<?php echo htmlspecialchars($product['name']); ?>\' 吗？')">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">
                                    <button type="submit" class="btn btn-danger">删除</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 落地页管理 -->
            <div class="list-section">
                <div class="list-header" onclick="toggleList('landingPageList')">
                    <div class="list-title">落地页管理 (<?php echo count($landingPages); ?>)</div>
                    <button class="btn btn-success" onclick="event.stopPropagation(); showAddLandingPageModal()">添加落地页</button>
                </div>
                <div id="landingPageList" class="list-content">
                    <?php if (empty($landingPages)): ?>
                        <div class="empty-message">暂无落地页</div>
                    <?php else: ?>
                        <?php foreach ($landingPages as $lp): ?>
                        <div class="list-item">
                            <div class="list-item-info">
                                <div class="list-item-name"><?php echo htmlspecialchars($lp['name']); ?></div>
                                <div class="list-item-details">
                                    文件: <?php echo htmlspecialchars($lp['file']); ?> | 
                                    分类: <?php echo implode(', ', $lp['categories']); ?> | 
                                    上传时间: <?php echo $lp['upload_time'] ?? '未知'; ?>
                                </div>
                            </div>
                            <div class="list-item-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('确定要删除落地页 \'<?php echo htmlspecialchars($lp['name']); ?>\' 吗？')">
                                    <input type="hidden" name="action" value="delete_landing_page">
                                    <input type="hidden" name="lp_name" value="<?php echo htmlspecialchars($lp['name']); ?>">
                                    <button type="submit" class="btn btn-danger">删除</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 域名管理 -->
            <div class="list-section">
                <div class="list-header" onclick="toggleList('domainList')">
                    <div class="list-title">域名管理 (<?php echo count($domains); ?>)</div>
                    <button class="btn btn-success" onclick="event.stopPropagation(); showAddDomainModal()">添加域名</button>
                </div>
                <div id="domainList" class="list-content">
                    <?php if (empty($domains)): ?>
                        <div class="empty-message">暂无域名</div>
                    <?php else: ?>
                        <?php foreach ($domains as $domain): ?>
                        <div class="list-item">
                            <div class="list-item-info">
                                <div class="list-item-name"><?php echo htmlspecialchars($domain); ?></div>
                            </div>
                            <div class="list-item-actions">
                                <form method="POST" style="display: inline;" onsubmit="return confirm('确定要删除域名 \'<?php echo htmlspecialchars($domain); ?>\' 吗？')">
                                    <input type="hidden" name="action" value="delete_domain">
                                    <input type="hidden" name="domain_name" value="<?php echo htmlspecialchars($domain); ?>">
                                    <button type="submit" class="btn btn-danger">删除</button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="nav-links">
                <a href="../switch/">前往域名切换工具</a>
            </div>
        </div>
    </div>
    
    <!-- 添加分类弹窗 -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addCategoryModal')">&times;</span>
            <h2>添加分类</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="form-group">
                    <label for="category_name">分类名称:</label>
                    <input type="text" id="category_name" name="category_name" required>
                </div>
                <button type="submit" class="btn">添加分类</button>
            </form>
        </div>
    </div>
    
    <!-- 添加产品弹窗 -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addProductModal')">&times;</span>
            <h2>添加产品</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_product">
                <div class="form-group">
                    <label for="product_name">产品名称:</label>
                    <input type="text" id="product_name" name="product_name" required>
                </div>
                <div class="form-group">
                    <label>选择分类:</label>
                    <div class="checkbox-group">
                        <?php foreach ($categories as $category): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" name="categories[]" value="<?php echo htmlspecialchars($category); ?>" id="cat_<?php echo htmlspecialchars($category); ?>">
                                <label for="cat_<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="product_file">产品文件:</label>
                    <input type="file" id="product_file" name="product_file" required>
                </div>
                <button type="submit" class="btn">添加产品</button>
            </form>
        </div>
    </div>
    
    <!-- 添加落地页弹窗 -->
    <div id="addLandingPageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addLandingPageModal')">&times;</span>
            <h2>添加落地页</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_landing_page">
                <div class="form-group">
                    <label for="lp_name">落地页名称:</label>
                    <input type="text" id="lp_name" name="lp_name" required>
                </div>
                <div class="form-group">
                    <label>选择分类:</label>
                    <div class="checkbox-group">
                        <?php foreach ($categories as $category): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" name="lp_categories[]" value="<?php echo htmlspecialchars($category); ?>" id="lp_cat_<?php echo htmlspecialchars($category); ?>">
                                <label for="lp_cat_<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="lp_file">落地页文件:</label>
                    <input type="file" id="lp_file" name="lp_file" required>
                </div>
                <button type="submit" class="btn">添加落地页</button>
            </form>
        </div>
    </div>
    
    <!-- 添加域名弹窗 -->
    <div id="addDomainModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addDomainModal')">&times;</span>
            <h2>添加域名</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_domains">
                <div class="form-group">
                    <label for="domains">域名 (每行一个):</label>
                    <textarea id="domains" name="domains" rows="10" placeholder="example.com&#10;example.org&#10;example.net"></textarea>
                </div>
                <button type="submit" class="btn">添加域名</button>
            </form>
        </div>
    </div>
    
    <script>
        function showAddCategoryModal() {
            document.getElementById('addCategoryModal').style.display = 'block';
        }
        
        function showAddProductModal() {
            document.getElementById('addProductModal').style.display = 'block';
        }
        
        function showAddLandingPageModal() {
            document.getElementById('addLandingPageModal').style.display = 'block';
        }
        
        function showAddDomainModal() {
            document.getElementById('addDomainModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function toggleList(listId) {
            const listContent = document.getElementById(listId);
            const listHeader = listContent.previousElementSibling;
            
            if (listContent.classList.contains('show')) {
                listContent.classList.remove('show');
                listHeader.classList.remove('active');
            } else {
                listContent.classList.add('show');
                listHeader.classList.add('active');
            }
        }
        
        // 点击弹窗外部关闭弹窗
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html> 