<?php
session_start();

// 数据文件路径
$categoriesFile = '../data/config/categories.json';
$productsFile = '../data/config/products.json';
$landingPagesFile = '../data/config/landing_pages.json';
$domainsFile = '../data/domains/domains.txt';

// 获取数据
$categories = json_decode(file_get_contents($categoriesFile), true) ?: [];
$products = json_decode(file_get_contents($productsFile), true) ?: [];
$landingPages = json_decode(file_get_contents($landingPagesFile), true) ?: [];
$domains = file_exists($domainsFile) ? explode("\n", file_get_contents($domainsFile)) : [];
$domains = array_filter($domains);

$validatedDomain = $_SESSION['validated_domain'] ?? '';
$domainDirectories = [];

// 获取域名下的所有目录
if (!empty($validatedDomain)) {
    $domainPath = "../domains/$validatedDomain";
    if (is_dir($domainPath)) {
        $directories = scandir($domainPath);
        $domainDirectories = [];
        foreach ($directories as $dir) {
            if ($dir !== '.' && $dir !== '..' && is_dir("$domainPath/$dir")) {
                $domainDirectories[] = $dir;
            }
        }
    }
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'validate_domain':
            validateDomain();
            break;
        case 'create_directory':
            createDirectory();
            break;
        case 'create_security_page':
            createSecurityPage();
            break;
        case 'create_landing_page':
            createLandingPage();
            break;
        case 'delete_directory':
            deleteDirectory();
            break;
        case 'preview_page':
            previewPage();
            break;
        case 'reset_domain':
            resetDomain();
            break;
        case 'toggle_page':
            togglePage();
            break;
        case 'get_landing_page_info':
            getLandingPageInfo();
            break;
    }
}

function validateDomain() {
    global $domains;
    $inputDomain = trim($_POST['domain']);
    if (!empty($inputDomain) && in_array($inputDomain, $domains)) {
        $_SESSION['validated_domain'] = $inputDomain;
        $_SESSION['message'] = "域名 '$inputDomain' 验证成功！";
        // 重定向到同一页面以刷新显示
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['error'] = "域名 '$inputDomain' 不在允许列表中。";
    }
}

function createDirectory() {
    $domain = $_SESSION['validated_domain'];
    $directoryName = trim($_POST['directory_name']);
    
    if (empty($directoryName)) {
        // 生成随机目录名
        $directoryName = 'dir_' . substr(md5(uniqid()), 0, 8);
    }
    
    // 创建目录路径
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directoryName";
    
    if (!is_dir($domainPath)) {
        mkdir($domainPath, 0755, true);
    }
    
    // 检查目录是否已存在
    if (is_dir($directoryPath)) {
        $_SESSION['error'] = "目录 '$directoryName' 已存在。";
        return;
    }
    
    if (mkdir($directoryPath, 0755, true)) {
        $_SESSION['message'] = "目录 '$directoryName' 创建成功！";
        // 重定向刷新页面
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $_SESSION['error'] = "创建目录失败。";
    }
}

function createSecurityPage() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_POST['directory'];
    $securityType = $_POST['security_type'];
    $targetUrl = $_POST['target_url'] ?? '';
    
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    $safepagePath = "$directoryPath/safepage";
    
    // 创建safepage文件夹
    if (!is_dir($safepagePath)) {
        mkdir($safepagePath, 0755, true);
    }
    
    $content = '';
    
    switch ($securityType) {
        case '404':
            $content = generate404Page();
            break;
        case '301':
            if (!empty($targetUrl)) {
                $content = generate301Redirect($targetUrl);
            } else {
                $_SESSION['error'] = "301重定向需要目标URL。";
                return;
            }
            break;
        case 'scrape':
            if (!empty($targetUrl)) {
                $content = scrapePage($targetUrl);
                if (empty($content)) {
                    $_SESSION['error'] = "抓取目标页面失败。";
                    return;
                }
            } else {
                $_SESSION['error'] = "抓取页面需要目标URL。";
                return;
            }
            break;
    }
    
    if (!empty($content)) {
        // 保存到safepage文件夹
        $safepageFile = "$safepagePath/index.php";
        if (file_put_contents($safepageFile, $content)) {
            // 清除根目录的所有文件（除了safepage和landingpage文件夹）
            $files = glob("$directoryPath/*");
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            
            // 复制到根目录作为当前页面
            $rootFile = "$directoryPath/index.php";
            copy($safepageFile, $rootFile);
            
            $_SESSION['message'] = "安全页面创建成功！";
            // 重定向刷新页面
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $_SESSION['error'] = "创建安全页面失败。";
        }
    }
}

function createLandingPage() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_POST['directory'];
    $selectedCategory = $_POST['category'];
    $selectedProduct = $_POST['product'];
    $selectedLandingPage = $_POST['landing_page'];
    $offerUrl = $_POST['offer_url'] ?? '';
    
    if (empty($selectedCategory) || empty($selectedProduct) || empty($selectedLandingPage) || empty($offerUrl)) {
        $_SESSION['error'] = "请选择分类、产品、落地页，并输入产品链接。";
        return;
    }
    
    // 验证选择是否有效
    $productExists = false;
    $landingPageExists = false;
    
    global $products, $landingPages;
    
    foreach ($products as $p) {
        if ($p['name'] === $selectedProduct && in_array($selectedCategory, $p['categories'])) {
            $productExists = true;
            $productFile = $p['file'];
            break;
        }
    }
    
    // 检查落地页是否存在（不按分类过滤，允许跨分类选择）
    foreach ($landingPages as $lp) {
        if ($lp['name'] === $selectedLandingPage) {
            $landingPageExists = true;
            $landingPageFile = $lp['file'];
            break;
        }
    }
    
    if (!$productExists || !$landingPageExists) {
        $_SESSION['error'] = "选择无效。";
        return;
    }
    
    // 创建落地页
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    $landingpagePath = "$directoryPath/landingpage";
    
    // 检查是否已存在落地页配置
    $isUpdate = file_exists("$landingpagePath/config.json");
    
    // 创建landingpage文件夹
    if (!is_dir($landingpagePath)) {
        mkdir($landingpagePath, 0755, true);
    } else {
        // 如果已存在，清空文件夹内容
        $files = glob("$landingpagePath/*");
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            } elseif (is_dir($file)) {
                deleteDirectoryRecursive($file);
            }
        }
    }
    
    // 获取落地页文件路径
    $landingPageFilePath = "../data/landing_pages/$landingPageFile";
    
    if (!file_exists($landingPageFilePath)) {
        $_SESSION['error'] = "落地页文件不存在。";
        return;
    }
    
    // 解压落地页文件
    $zip = new ZipArchive;
    if ($zip->open($landingPageFilePath) === TRUE) {
        // 解压到landingpage文件夹
        $zip->extractTo($landingpagePath);
        $zip->close();
        
        // 保存落地页配置信息
        $configData = [
            'category' => $selectedCategory,
            'product' => $selectedProduct,
            'landing_page' => $selectedLandingPage,
            'product_file' => $productFile,
            'landing_page_file' => $landingPageFile,
            'landing_page_categories' => $lp['categories'], // 保存落地页的原始分类
            'offer_url' => $offerUrl,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        file_put_contents("$landingpagePath/config.json", json_encode($configData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // 查找index.html或index.php文件
        $indexFile = null;
        $indexFileName = null;
        if (file_exists("$landingpagePath/index.html")) {
            $indexFile = "$landingpagePath/index.html";
            $indexFileName = "index.html";
        } elseif (file_exists("$landingpagePath/index.php")) {
            $indexFile = "$landingpagePath/index.php";
            $indexFileName = "index.php";
        } else {
            // 查找其他可能的入口文件
            $files = glob("$landingpagePath/*.{html,php,htm}", GLOB_BRACE);
            if (!empty($files)) {
                $indexFile = $files[0];
                $indexFileName = basename($files[0]);
            }
        }
        
        if ($indexFile) {
            // 执行参数替换
            $indexContent = file_get_contents($indexFile);
            $replacedContent = replaceDynamicParameters($indexContent, $selectedProduct, $productFile, $offerUrl);
            file_put_contents($indexFile, $replacedContent);
            
            // 复制产品图片到landingpage目录
            $productImagePath = "../data/products/$productFile";
            if (file_exists($productImagePath)) {
                copy($productImagePath, "$landingpagePath/$productFile");
            }
            
            // 检查当前根目录的状态
            $currentStatus = 'none';
            $rootIndexFile = null;
            if (file_exists("$directoryPath/index.html")) {
                $rootIndexFile = "$directoryPath/index.html";
            } elseif (file_exists("$directoryPath/index.php")) {
                $rootIndexFile = "$directoryPath/index.php";
            }
            
            if ($rootIndexFile) {
                $currentContent = file_get_contents($rootIndexFile);
                $safepageIndexFile = "$directoryPath/safepage/index.php";
                
                if (file_exists($safepageIndexFile)) {
                    $safepageContent = file_get_contents($safepageIndexFile);
                    if ($currentContent === $safepageContent) {
                        $currentStatus = 'security';
                    }
                }
            }
            
            // 无论是否更新，如果当前是安全页状态，都不复制到根目录
            if ($currentStatus === 'security') {
                // 只更新landingpage文件夹，不改变根目录显示
                $message = "落地页创建成功！当前仍显示安全页，可点击'切换页面'查看落地页。";
            } else {
                // 当前不是安全页状态，复制到根目录
                copyDirectory($landingpagePath, $directoryPath);
                $message = $isUpdate ? "落地页更新成功！" : "落地页创建成功！";
            }
            
            $_SESSION['message'] = $message;
            // 重定向刷新页面
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $_SESSION['error'] = "落地页文件中未找到入口文件。";
        }
    } else {
        $_SESSION['error'] = "无法打开落地页文件。";
    }
}

// 复制目录的辅助函数
function copyDirectory($source, $destination) {
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    
    $dir = opendir($source);
    while (($file = readdir($dir)) !== false) {
        if ($file != '.' && $file != '..') {
            $sourcePath = $source . '/' . $file;
            $destPath = $destination . '/' . $file;
            
            if (is_dir($sourcePath)) {
                copyDirectory($sourcePath, $destPath);
            } else {
                copy($sourcePath, $destPath);
            }
        }
    }
    closedir($dir);
}

function deleteDirectory() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_POST['directory'];
    
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    
    if (is_dir($directoryPath)) {
        // 递归删除目录及其所有内容
        if (deleteDirectoryRecursive($directoryPath)) {
            $_SESSION['message'] = "目录 '$directory' 删除成功！";
            // 重定向刷新页面
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $_SESSION['error'] = "删除目录失败。";
        }
    } else {
        $_SESSION['error'] = "目录不存在。";
    }
}

// 递归删除目录的辅助函数
function deleteDirectoryRecursive($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        if (is_dir($path)) {
            deleteDirectoryRecursive($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}

function resetDomain() {
    // 清除验证的域名，回到第一个页面
    unset($_SESSION['validated_domain']);
    $_SESSION['message'] = "已重置，请重新验证域名。";
    // 重定向到同一页面以刷新显示
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

function togglePage() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_POST['directory'];
    
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    $safepagePath = "$directoryPath/safepage";
    $landingpagePath = "$directoryPath/landingpage";
    
    // 检查当前状态 - 通过检查根目录是否有safepage或landingpage的文件来判断
    $currentStatus = 'none';
    
    // 检查是否匹配安全页内容
    $safepageIndexFile = "$safepagePath/index.php";
    $hasSecurityPage = file_exists($safepageIndexFile);
    
    // 检查是否匹配落地页内容
    $landingpageIndexFile = null;
    $hasLandingPage = false;
    if (is_dir($landingpagePath)) {
        if (file_exists("$landingpagePath/index.html")) {
            $landingpageIndexFile = "$landingpagePath/index.html";
            $hasLandingPage = true;
        } elseif (file_exists("$landingpagePath/index.php")) {
            $landingpageIndexFile = "$landingpagePath/index.php";
            $hasLandingPage = true;
        }
    }
    
    // 检查根目录的index文件
    $rootIndexFile = null;
    if (file_exists("$directoryPath/index.html")) {
        $rootIndexFile = "$directoryPath/index.html";
    } elseif (file_exists("$directoryPath/index.php")) {
        $rootIndexFile = "$directoryPath/index.php";
    }
    
    if ($rootIndexFile) {
        $currentContent = file_get_contents($rootIndexFile);
        
        // 检查是否匹配安全页内容
        if ($hasSecurityPage) {
            $safepageContent = file_get_contents($safepageIndexFile);
            if ($currentContent === $safepageContent) {
                $currentStatus = 'security';
            }
        }
        
        // 检查是否匹配落地页内容
        if ($landingpageIndexFile && $currentStatus !== 'security') {
            $landingpageContent = file_get_contents($landingpageIndexFile);
            if ($currentContent === $landingpageContent) {
                $currentStatus = 'landing';
            }
        }
    }
    
    // 如果根目录没有文件，但有安全页，优先显示安全页状态
    if ($currentStatus === 'none' && $hasSecurityPage) {
        $currentStatus = 'security';
    }
    
    // 执行切换
    if ($currentStatus === 'security') {
        // 当前是安全页，切换到落地页
        if ($hasLandingPage) {
            // 清空根目录的所有文件（除了safepage和landingpage文件夹）
            $files = glob("$directoryPath/*");
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            
            // 复制landingpage文件夹的内容到根目录
            copyDirectory($landingpagePath, $directoryPath);
            echo json_encode(['success' => true, 'message' => '已切换到落地页']);
        } else {
            echo json_encode(['success' => false, 'message' => '暂无落地页']);
        }
    } elseif ($currentStatus === 'landing') {
        // 当前是落地页，切换到安全页
        if ($hasSecurityPage) {
            // 清空根目录的所有文件（除了safepage和landingpage文件夹）
            $files = glob("$directoryPath/*");
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            
            // 复制safepage文件夹的内容到根目录
            copyDirectory($safepagePath, $directoryPath);
            echo json_encode(['success' => true, 'message' => '已切换到安全页']);
        } else {
            echo json_encode(['success' => false, 'message' => '暂无安全页']);
        }
    } else {
        // 无法判断当前状态，尝试智能切换
        if ($hasSecurityPage && $hasLandingPage) {
            // 如果都有，默认切换到落地页
            // 清空根目录的所有文件（除了safepage和landingpage文件夹）
            $files = glob("$directoryPath/*");
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            
            // 复制landingpage文件夹的内容到根目录
            copyDirectory($landingpagePath, $directoryPath);
            echo json_encode(['success' => true, 'message' => '已切换到落地页']);
        } else {
            echo json_encode(['success' => false, 'message' => '无法确定当前页面状态']);
        }
    }
    exit;
}

function getLandingPageInfo() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_POST['directory'];
    
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    $configPath = "$directoryPath/landingpage/config.json";
    
    if (file_exists($configPath)) {
        $config = json_decode(file_get_contents($configPath), true);
        echo json_encode(['success' => true, 'data' => $config]);
    } else {
        echo json_encode(['success' => false, 'message' => '未找到落地页配置']);
    }
    exit;
}

function previewPage() {
    $domain = $_SESSION['validated_domain'];
    $directory = $_GET['directory'] ?? $_POST['directory'];
    $pageType = $_GET['page_type'] ?? $_POST['page_type'];
    
    $domainPath = "../domains/$domain";
    $directoryPath = "$domainPath/$directory";
    
    if ($pageType === 'security') {
        $filePath = "$directoryPath/safepage/index.php";
    } else {
        // 查找落地页的入口文件
        $landingpagePath = "$directoryPath/landingpage";
        $indexFile = null;
        if (file_exists("$landingpagePath/index.html")) {
            $indexFile = "$landingpagePath/index.html";
        } elseif (file_exists("$landingpagePath/index.php")) {
            $indexFile = "$landingpagePath/index.php";
        } else {
            $files = glob("$landingpagePath/*.{html,php,htm}", GLOB_BRACE);
            if (!empty($files)) {
                $indexFile = $files[0];
            }
        }
        $filePath = $indexFile;
        
        // 如果是预览落地页且有参数，进行动态替换
        if ($filePath && isset($_GET['category']) && isset($_GET['product']) && isset($_GET['landing_page']) && isset($_GET['offer_url'])) {
            $category = $_GET['category'];
            $product = $_GET['product'];
            $landingPage = $_GET['landing_page'];
            $offerUrl = $_GET['offer_url'];
            
            // 获取产品文件
            global $products;
            $productFile = '';
            foreach ($products as $p) {
                if ($p['name'] === $product) {
                    $productFile = $p['file'];
                    break;
                }
            }
            
            // 读取并替换内容
            $content = file_get_contents($filePath);
            $replacedContent = replaceDynamicParameters($content, $product, $productFile, $offerUrl);
            
            // 输出替换后的内容
            echo $replacedContent;
            exit;
        }
    }
    
    if (file_exists($filePath)) {
        // 如果是HTML文件，直接输出
        if (pathinfo($filePath, PATHINFO_EXTENSION) === 'html') {
            $content = file_get_contents($filePath);
            echo $content;
        } else {
            // 如果是PHP文件，需要包含
            include $filePath;
        }
        exit;
    } else {
        echo "页面文件不存在。";
        exit;
    }
}

function generate404Page() {
    return '<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - 页面未找到</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        h1 { color: #333; }
        p { color: #666; }
    </style>
</head>
<body>
    <h1>404 - 页面未找到</h1>
    <p>您访问的页面不存在。</p>
</body>
</html>';
}

function generate301Redirect($targetUrl) {
    return '<?php
header("HTTP/1.1 301 Moved Permanently");
header("Location: ' . htmlspecialchars($targetUrl) . '");
exit();
?>';
}

function scrapePage($url) {
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]
    ]);
    
    $content = @file_get_contents($url, false, $context);
    return $content ?: '';
}



// 重新获取域名下的所有目录（刷新后）
if (!empty($validatedDomain)) {
    $domainPath = "../domains/$validatedDomain";
    if (is_dir($domainPath)) {
        $directories = scandir($domainPath);
        $domainDirectories = [];
        foreach ($directories as $dir) {
            if ($dir !== '.' && $dir !== '..' && is_dir("$domainPath/$dir")) {
                $domainDirectories[] = $dir;
            }
        }
    }
}

// 检查每个目录的状态
$directoryStatus = [];
foreach ($domainDirectories as $dir) {
    $domainPath = "../domains/$validatedDomain";
    $directoryPath = "$domainPath/$dir";
    $safepageFile = "$directoryPath/safepage/index.php";
    $landingpagePath = "$directoryPath/landingpage";
    
    $hasSecurityPage = file_exists($safepageFile);
    
    // 查找落地页文件
    $hasLandingPage = false;
    $landingpageIndexFile = null;
    if (is_dir($landingpagePath)) {
        if (file_exists("$landingpagePath/index.html")) {
            $hasLandingPage = true;
            $landingpageIndexFile = "$landingpagePath/index.html";
        } elseif (file_exists("$landingpagePath/index.php")) {
            $hasLandingPage = true;
            $landingpageIndexFile = "$landingpagePath/index.php";
        } else {
            $files = glob("$landingpagePath/*.{html,php,htm}", GLOB_BRACE);
            if (!empty($files)) {
                $hasLandingPage = true;
                $landingpageIndexFile = $files[0];
            }
        }
    }
    
    // 检查根目录的index文件
    $rootIndexFile = null;
    if (file_exists("$directoryPath/index.html")) {
        $rootIndexFile = "$directoryPath/index.html";
    } elseif (file_exists("$directoryPath/index.php")) {
        $rootIndexFile = "$directoryPath/index.php";
    }
    
    // 判断当前状态
    $currentStatus = 'none';
    if ($rootIndexFile) {
        $currentContent = file_get_contents($rootIndexFile);
        
        // 检查是否匹配安全页内容
        if ($hasSecurityPage) {
            $safepageContent = file_get_contents($safepageFile);
            if ($currentContent === $safepageContent) {
                $currentStatus = 'security';
            }
        }
        
        // 检查是否匹配落地页内容
        if ($landingpageIndexFile && $currentStatus !== 'security') {
            $landingpageContent = file_get_contents($landingpageIndexFile);
            if ($currentContent === $landingpageContent) {
                $currentStatus = 'landing';
            }
        }
    }
    
    // 如果根目录没有文件，但有安全页，优先显示安全页状态
    if ($currentStatus === 'none' && $hasSecurityPage) {
        $currentStatus = 'security';
    }
    
    $directoryStatus[$dir] = [
        'has_security' => $hasSecurityPage,
        'has_landing' => $hasLandingPage,
        'current_status' => $currentStatus
    ];
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>域名切换工具</title>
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
            margin-bottom: 30px;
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
        
        input[type="text"], input[type="url"], select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus, input[type="url"]:focus, select:focus, textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        
        input[type="url"]::placeholder {
            color: #999;
            font-style: italic;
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
            margin: 5px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-info {
            background: #17a2b8;
        }
        
        .btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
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
        
        .domain-info {
            background: #e9ecef;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .domain-name {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
        }
        
        .directory-list {
            margin-top: 20px;
        }
        
        .directory-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .directory-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .directory-name {
            font-size: 1.1em;
            font-weight: bold;
            color: #333;
        }
        
        .directory-status {
            display: flex;
            align-items: center;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            color: white;
        }
        
        .status-badge.security {
            background: #ffc107;
            color: #333;
        }
        
        .status-badge.landing {
            background: #28a745;
        }
        
        .status-badge.none {
            background: #6c757d;
        }
        
        .directory-actions {
            display: flex;
            gap: 10px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 1.5em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
            font-size: 0.9em;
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
        
        /* 弹窗样式 */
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
        
        .preview-frame {
            width: 100%;
            height: 400px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .info-display {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
        
        .info-item {
            margin: 5px 0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>域名切换工具</h1>
            <p>域名验证和目录管理</p>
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
            
            <!-- 统计信息 -->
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
            
            <!-- 域名验证 -->
            <?php if (empty($validatedDomain)): ?>
            <div class="section">
                <h2>域名验证</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="validate_domain">
                    <div class="form-group">
                        <label for="domain">输入域名:</label>
                        <input type="text" id="domain" name="domain" placeholder="example.com" required>
                    </div>
                    <button type="submit" class="btn">验证域名</button>
                </form>
            </div>
            <?php else: ?>
            <!-- 域名信息 -->
            <div class="domain-info">
                <div class="domain-name">域名: <?php echo htmlspecialchars($validatedDomain); ?></div>
                <div>
                    <button type="button" class="btn btn-success" onclick="showCreateDirectoryModal()">创建目录</button>
                    <button type="button" class="btn btn-danger" onclick="resetDomain()">切换域名</button>
                </div>
            </div>
            
            <!-- 目录列表 -->
            <div class="directory-list">
                <?php if (empty($domainDirectories)): ?>
                    <div class="section">
                        <p>该域名下还没有目录，请点击"创建目录"按钮创建第一个目录。</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($domainDirectories as $directory): ?>
                    <?php $status = $directoryStatus[$directory] ?? ['has_security' => false, 'has_landing' => false, 'current_status' => 'none']; ?>
                    <div class="directory-item">
                        <div class="directory-info">
                            <div class="directory-name"><?php echo htmlspecialchars($directory); ?></div>
                            <div class="directory-status">
                                <?php if ($status['current_status'] === 'security'): ?>
                                    <span class="status-badge security">安全页</span>
                                <?php elseif ($status['current_status'] === 'landing'): ?>
                                    <span class="status-badge landing">落地页</span>
                                <?php else: ?>
                                    <span class="status-badge none">无页面</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="directory-actions">
                            <button type="button" class="btn btn-warning" onclick="showSecurityPageModal('<?php echo htmlspecialchars($directory); ?>')">生成安全页</button>
                            <button type="button" class="btn <?php echo $status['has_landing'] ? 'btn-info' : 'btn-success'; ?>" onclick="<?php echo $status['has_landing'] ? 'showLandingPageInfoModal' : 'showLandingPageModal'; ?>('<?php echo htmlspecialchars($directory); ?>')"><?php echo $status['has_landing'] ? '编辑落地页' : '生成落地页'; ?></button>
                            <button type="button" class="btn btn-info" onclick="togglePage('<?php echo htmlspecialchars($directory); ?>')" <?php echo (!$status['has_security'] || !$status['has_landing']) ? 'disabled' : ''; ?>>切换页面</button>
                            <button type="button" class="btn btn-danger" onclick="deleteDirectory('<?php echo htmlspecialchars($directory); ?>')">删除</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="nav-links">
                <a href="../upload/">前往数据上传工具</a>
                <a href="../redirect_stats.php">查看跳转统计</a>
                <a href="../system_status.php">系统状态检查</a>
                <a href="../copy_redirect.php">复制跳转文件</a>
            </div>
        </div>
    </div>
    
    <!-- 创建目录弹窗 -->
    <div id="createDirectoryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createDirectoryModal')">&times;</span>
            <h2>创建目录</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_directory">
                <div class="form-group">
                    <label for="directory_name">目录名称 (留空则随机生成):</label>
                    <input type="text" id="directory_name" name="directory_name" placeholder="my_directory">
                </div>
                <button type="submit" class="btn">创建目录</button>
            </form>
        </div>
    </div>
    
    <!-- 生成安全页弹窗 -->
    <div id="securityPageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('securityPageModal')">&times;</span>
            <h2>生成安全页面</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_security_page">
                <input type="hidden" name="directory" id="security_directory">
                <div class="form-group">
                    <label for="security_type">安全页面类型:</label>
                    <select id="security_type" name="security_type" required onchange="toggleTargetUrl()">
                        <option value="">选择类型...</option>
                        <option value="404">404错误页面</option>
                        <option value="301">301重定向</option>
                        <option value="scrape">抓取其他页面</option>
                    </select>
                </div>
                <div class="form-group" id="targetUrlGroup" style="display: none;">
                    <label for="target_url">目标URL:</label>
                    <input type="text" id="target_url" name="target_url" placeholder="https://example.com">
                </div>
                <button type="submit" class="btn">生成安全页面</button>
                <button type="button" class="btn btn-secondary" onclick="previewSecurityPage()">预览</button>
            </form>
        </div>
    </div>
    
    <!-- 生成落地页弹窗 -->
    <div id="landingPageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('landingPageModal')">&times;</span>
            <h2>生成落地页</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_landing_page">
                <input type="hidden" name="directory" id="landing_directory">
                <div class="form-group">
                    <label for="category">选择分类:</label>
                    <select id="category" name="category" required onchange="updateProductsAndLandingPages()">
                        <option value="">选择分类...</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category); ?>">
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="productGroup" style="display: none;">
                    <label for="product">选择产品:</label>
                    <select id="product" name="product" required>
                        <option value="">选择产品...</option>
                    </select>
                </div>
                <div class="form-group" id="landingPageGroup" style="display: none;">
                    <label for="landing_page">选择落地页:</label>
                    <select id="landing_page" name="landing_page" required onchange="updateOfferUrlField()">
                        <option value="">选择落地页...</option>
                    </select>
                </div>
                <div class="form-group" id="offerUrlGroup" style="display: none;">
                    <label for="offer_url">产品链接:</label>
                    <input type="url" id="offer_url" name="offer_url" placeholder="请输入产品链接" required>
                </div>
                <button type="submit" class="btn">生成落地页</button>
                <button type="button" class="btn btn-secondary" onclick="previewLandingPage()">预览</button>
            </form>
        </div>
    </div>
    
    <!-- 落地页信息弹窗 -->
    <div id="landingPageInfoModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('landingPageInfoModal')">&times;</span>
            <h2>落地页详情</h2>
            <div id="landingPageInfoContent">
                <input type="hidden" id="info-directory" value="">
                <div class="info-display">
                    <div class="info-item">分类: <span id="info-category"></span></div>
                    <div class="info-item">产品: <span id="info-product"></span></div>
                    <div class="info-item">落地页: <span id="info-landing-page"></span></div>
                    <div class="info-item">创建时间: <span id="info-created-at"></span></div>
                </div>
                <button type="button" class="btn btn-warning" onclick="editLandingPage()">编辑落地页</button>
                <button type="button" class="btn btn-secondary" onclick="previewCurrentLandingPage()">预览</button>
            </div>
        </div>
    </div>
    
    <!-- 预览弹窗 -->
    <div id="previewModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('previewModal')">&times;</span>
            <h2>页面预览</h2>
            <iframe id="previewFrame" class="preview-frame"></iframe>
        </div>
    </div>
    
    <script>
        // 存储产品数据的JavaScript变量
        const productsData = <?php echo json_encode($products); ?>;
        const landingPagesData = <?php echo json_encode($landingPages); ?>;
        const validatedDomain = '<?php echo htmlspecialchars($validatedDomain); ?>';
        const directoryStatus = <?php echo json_encode($directoryStatus); ?>;
        
        function showCreateDirectoryModal() {
            document.getElementById('createDirectoryModal').style.display = 'block';
        }
        
        function showSecurityPageModal(directory) {
            document.getElementById('security_directory').value = directory;
            document.getElementById('securityPageModal').style.display = 'block';
        }
        
        function showLandingPageModal(directory) {
            document.getElementById('landing_directory').value = directory;
            document.getElementById('landingPageModal').style.display = 'block';
        }
        
        function showLandingPageInfoModal(directory) {
            // 获取落地页信息
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_landing_page_info&directory=${encodeURIComponent(directory)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('info-directory').value = directory;
                    document.getElementById('info-category').textContent = data.data.category;
                    document.getElementById('info-product').textContent = data.data.product;
                    document.getElementById('info-landing-page').textContent = data.data.landing_page;
                    document.getElementById('info-created-at').textContent = data.data.created_at;
                    document.getElementById('landingPageInfoModal').style.display = 'block';
                } else {
                    alert('获取落地页信息失败');
                }
            });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function resetDomain() {
            if (confirm('确定要切换域名吗？这将清除当前域名的验证状态。')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="reset_domain">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function toggleTargetUrl() {
            const securityType = document.getElementById('security_type').value;
            const targetUrlGroup = document.getElementById('targetUrlGroup');
            
            if (securityType === '301' || securityType === 'scrape') {
                targetUrlGroup.style.display = 'block';
            } else {
                targetUrlGroup.style.display = 'none';
            }
        }
        
        function updateProductsAndLandingPages() {
            const categorySelect = document.getElementById('category');
            const productSelect = document.getElementById('product');
            const landingPageSelect = document.getElementById('landing_page');
            const productGroup = document.getElementById('productGroup');
            const landingPageGroup = document.getElementById('landingPageGroup');
            const offerUrlGroup = document.getElementById('offerUrlGroup');
            
            const selectedCategory = categorySelect.value;
            
            // 清空并隐藏选择框
            productSelect.innerHTML = '<option value="">选择产品...</option>';
            landingPageSelect.innerHTML = '<option value="">选择落地页...</option>';
            productGroup.style.display = 'none';
            landingPageGroup.style.display = 'none';
            offerUrlGroup.style.display = 'none';
            
            if (selectedCategory) {
                // 过滤产品
                const filteredProducts = productsData.filter(product => 
                    product.categories.includes(selectedCategory)
                );
                
                if (filteredProducts.length > 0) {
                    productGroup.style.display = 'block';
                    filteredProducts.forEach(product => {
                        const option = document.createElement('option');
                        option.value = product.name;
                        option.textContent = product.name;
                        productSelect.appendChild(option);
                    });
                }
                
                // 过滤落地页
                const filteredLandingPages = landingPagesData.filter(lp => 
                    lp.categories.includes(selectedCategory)
                );
                
                if (filteredLandingPages.length > 0) {
                    landingPageGroup.style.display = 'block';
                    filteredLandingPages.forEach(lp => {
                        const option = document.createElement('option');
                        option.value = lp.name;
                        option.textContent = lp.name;
                        landingPageSelect.appendChild(option);
                    });
                }
            }
        }
        
        function updateOfferUrlField() {
            const landingPageSelect = document.getElementById('landing_page');
            const offerUrlGroup = document.getElementById('offerUrlGroup');
            
            if (landingPageSelect.value) {
                offerUrlGroup.style.display = 'block';
            } else {
                offerUrlGroup.style.display = 'none';
            }
        }
        
        function deleteDirectory(directory) {
            if (confirm('确定要删除目录 "' + directory + '" 吗？此操作不可恢复！')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_directory">
                    <input type="hidden" name="directory" value="${directory}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function togglePage(directory) {
            const status = directoryStatus[directory];
            if (!status || (!status.has_security && !status.has_landing)) {
                alert('需要至少有一个安全页或落地页才能切换');
                return;
            }
            
            if (confirm('确定要切换页面吗？')) {
                fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=toggle_page&directory=${encodeURIComponent(directory)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        // 刷新页面以更新状态
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('切换失败，请重试');
                });
            }
        }
        
        function editLandingPage() {
            // 获取当前目录
            const directory = document.getElementById('info-directory').value;
            if (!directory) {
                alert('无法获取目录信息');
                return;
            }
            
            // 关闭信息弹窗
            closeModal('landingPageInfoModal');
            
            // 显示编辑弹窗
            showLandingPageModal(directory);
            
            // 预填充当前配置
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_landing_page_info&directory=${encodeURIComponent(directory)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 预填充表单
                    document.getElementById('category').value = data.data.category;
                    updateProductsAndLandingPagesForEdit();
                    
                    // 等待选项加载完成后设置产品
                    setTimeout(() => {
                        document.getElementById('product').value = data.data.product;
                        document.getElementById('landing_page').value = data.data.landing_page;
                        document.getElementById('offer_url').value = data.data.offer_url || '';
                        updateOfferUrlField();
                    }, 100);
                }
            });
        }
        
        function updateProductsAndLandingPagesForEdit() {
            const categorySelect = document.getElementById('category');
            const productSelect = document.getElementById('product');
            const landingPageSelect = document.getElementById('landing_page');
            const productGroup = document.getElementById('productGroup');
            const landingPageGroup = document.getElementById('landingPageGroup');
            const offerUrlGroup = document.getElementById('offerUrlGroup');
            
            const selectedCategory = categorySelect.value;
            
            // 清空并隐藏选择框
            productSelect.innerHTML = '<option value="">选择产品...</option>';
            landingPageSelect.innerHTML = '<option value="">选择落地页...</option>';
            productGroup.style.display = 'none';
            landingPageGroup.style.display = 'none';
            offerUrlGroup.style.display = 'none';
            
            if (selectedCategory) {
                // 过滤产品
                const filteredProducts = productsData.filter(product => 
                    product.categories.includes(selectedCategory)
                );
                
                if (filteredProducts.length > 0) {
                    productGroup.style.display = 'block';
                    filteredProducts.forEach(product => {
                        const option = document.createElement('option');
                        option.value = product.name;
                        option.textContent = product.name;
                        productSelect.appendChild(option);
                    });
                }
                
                // 编辑模式下显示所有落地页，不按分类过滤
                if (landingPagesData.length > 0) {
                    landingPageGroup.style.display = 'block';
                    landingPagesData.forEach(lp => {
                        const option = document.createElement('option');
                        option.value = lp.name;
                        option.textContent = lp.name;
                        landingPageSelect.appendChild(option);
                    });
                }
            }
        }
        
        function previewCurrentLandingPage() {
            const directory = document.getElementById('info-directory').value;
            const previewUrl = `?action=preview_page&directory=${encodeURIComponent(directory)}&page_type=landing`;
            document.getElementById('previewFrame').src = previewUrl;
            document.getElementById('previewModal').style.display = 'block';
        }
        
        function previewSecurityPage() {
            const directory = document.getElementById('security_directory').value;
            const securityType = document.getElementById('security_type').value;
            const targetUrl = document.getElementById('target_url').value;
            
            if (!securityType) {
                alert('请选择安全页面类型');
                return;
            }
            
            if ((securityType === '301' || securityType === 'scrape') && !targetUrl) {
                alert('请输入目标URL');
                return;
            }
            
            // 创建预览URL
            const previewUrl = `?action=preview_page&directory=${encodeURIComponent(directory)}&page_type=security&security_type=${encodeURIComponent(securityType)}&target_url=${encodeURIComponent(targetUrl)}`;
            document.getElementById('previewFrame').src = previewUrl;
            document.getElementById('previewModal').style.display = 'block';
        }
        
        function previewLandingPage() {
            const directory = document.getElementById('landing_directory').value;
            const category = document.getElementById('category').value;
            const product = document.getElementById('product').value;
            const landingPage = document.getElementById('landing_page').value;
            const offerUrl = document.getElementById('offer_url').value;
            
            if (!category || !product || !landingPage || !offerUrl) {
                alert('请选择分类、产品、落地页，并输入产品链接');
                return;
            }
            
            // 创建预览URL
            const previewUrl = `?action=preview_page&directory=${encodeURIComponent(directory)}&page_type=landing&category=${encodeURIComponent(category)}&product=${encodeURIComponent(product)}&landing_page=${encodeURIComponent(landingPage)}&offer_url=${encodeURIComponent(offerUrl)}`;
            document.getElementById('previewFrame').src = previewUrl;
            document.getElementById('previewModal').style.display = 'block';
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
    
    <?php
    // 动态参数替换函数
    function replaceDynamicParameters($content, $productName, $productFile, $offerUrl) {
        // 替换产品名称
        if (strpos($content, '<--offer_name-->') !== false) {
            $content = str_replace('<--offer_name-->', htmlspecialchars($productName), $content);
        }
        
        // 替换产品图片
        if (strpos($content, '<--offer_img-->') !== false) {
            $content = str_replace('<--offer_img-->', htmlspecialchars($productFile), $content);
        }
        
        // 替换产品链接 - 使用跳转ID
        if (strpos($content, '<--offer_url-->') !== false) {
            $redirectId = generateRedirectId($offerUrl, $productName);
            $redirectUrl = "redirect.php?id=" . $redirectId;
            $content = str_replace('<--offer_url-->', htmlspecialchars($redirectUrl), $content);
        }
        
        return $content;
    }
    
    // 生成跳转ID的函数
    function generateRedirectId($targetUrl, $productName) {
        $redirectDataFile = '../data/redirects/urls.json';
        $redirectDbFile = '../data/redirects/redirects.db';
        
        // 确保目录存在
        if (!is_dir('../data/redirects')) {
            mkdir('../data/redirects', 0755, true);
        }
        
        // 生成唯一ID
        $redirectId = 'r_' . substr(md5(uniqid() . $targetUrl), 0, 12);
        $createdAt = date('Y-m-d H:i:s');
        
        // 优先保存到数据库
        try {
            if (!file_exists($redirectDbFile)) {
                // 创建数据库和表
                $db = new PDO("sqlite:$redirectDbFile");
                $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                $createTable = "
                CREATE TABLE IF NOT EXISTS redirects (
                    id TEXT PRIMARY KEY,
                    url TEXT NOT NULL,
                    product TEXT NOT NULL,
                    created_at TEXT NOT NULL
                )";
                $db->exec($createTable);
            } else {
                $db = new PDO("sqlite:$redirectDbFile");
                $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            }
            
            // 插入或更新记录
            $stmt = $db->prepare("INSERT OR REPLACE INTO redirects (id, url, product, created_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$redirectId, $targetUrl, $productName, $createdAt]);
        } catch (Exception $e) {
            // 数据库操作失败，记录错误但继续使用文件系统
            error_log("数据库写入失败: " . $e->getMessage());
        }
        
        // 同时保存到文件（向后兼容）
        $urls = [];
        if (file_exists($redirectDataFile)) {
            $urls = json_decode(file_get_contents($redirectDataFile), true) ?: [];
        }
        
        $urls[$redirectId] = [
            'url' => $targetUrl,
            'product' => $productName,
            'created_at' => $createdAt
        ];
        
        file_put_contents($redirectDataFile, json_encode($urls, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return $redirectId;
    }
    ?>
</body>
</html> 