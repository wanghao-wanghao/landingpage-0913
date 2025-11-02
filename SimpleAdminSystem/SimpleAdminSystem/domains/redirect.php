<?php
session_start();

// 跳转记录文件（使用相对路径）
$redirectLogFile = '../../data/redirects/redirects.json';
$redirectDataFile = '../../data/redirects/urls.json';
$redirectDbFile = '../../data/redirects/redirects.db';

// 确保目录存在
if (!is_dir('../../data/redirects')) {
    mkdir('../../data/redirects', 0755, true);
}

// 获取跳转ID
$redirectId = $_GET['id'] ?? '';

if (empty($redirectId)) {
    http_response_code(404);
    echo "无效的跳转链接";
    exit;
}

// 优先从数据库读取，如果失败则从文件读取（向后兼容）
$targetUrl = null;
$productName = '未知产品';
$createdAt = '';

try {
    // 尝试从数据库读取
    if (file_exists($redirectDbFile)) {
        $db = new PDO("sqlite:$redirectDbFile");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->prepare("SELECT url, product, created_at FROM redirects WHERE id = ?");
        $stmt->execute([$redirectId]);
        
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $targetUrl = $row['url'];
            $productName = $row['product'];
            $createdAt = $row['created_at'];
        }
    }
} catch (Exception $e) {
    // 数据库读取失败，记录错误但不中断
    error_log("数据库读取失败: " . $e->getMessage());
}

// 如果数据库中没有找到，尝试从文件读取（向后兼容）
if ($targetUrl === null) {
    $urls = [];
    if (file_exists($redirectDataFile)) {
        $urls = json_decode(file_get_contents($redirectDataFile), true) ?: [];
    }
    
    if (isset($urls[$redirectId])) {
        $targetUrl = $urls[$redirectId]['url'];
        $productName = $urls[$redirectId]['product'] ?? '未知产品';
        $createdAt = $urls[$redirectId]['created_at'] ?? '';
    }
}

// 检查跳转ID是否存在
if ($targetUrl === null) {
    http_response_code(404);
    echo "跳转链接已失效";
    exit;
}

// 记录跳转日志
$logEntry = [
    'redirect_id' => $redirectId,
    'target_url' => $targetUrl,
    'product_name' => $productName,
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'referer' => $_SERVER['HTTP_REFERER'] ?? 'unknown',
    'timestamp' => date('Y-m-d H:i:s'),
    'created_at' => $createdAt
];

// 读取现有日志
$logs = [];
if (file_exists($redirectLogFile)) {
    $logs = json_decode(file_get_contents($redirectLogFile), true) ?: [];
}

// 添加新日志（限制日志数量，避免文件过大）
if (count($logs) > 1000) {
    $logs = array_slice($logs, -500); // 保留最近500条
}
$logs[] = $logEntry;

// 保存日志
file_put_contents($redirectLogFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// 执行跳转
header("Location: " . $targetUrl);
exit;
?> 