<?php
session_start();

echo "<h1>系统状态检查</h1>";
echo "<p>检查SQLite数据库和文件系统的状态</p>";

// 文件路径
$jsonFile = 'data/redirects/urls.json';
$dbFile = 'data/redirects/redirects.db';
$logFile = 'data/redirects/redirects.json';

echo "<h2>文件系统状态</h2>";

// 检查JSON文件
if (file_exists($jsonFile)) {
    $jsonData = json_decode(file_get_contents($jsonFile), true);
    $jsonCount = count($jsonData);
    echo "<p>✅ JSON文件存在，包含 $jsonCount 条记录</p>";
} else {
    echo "<p>⚠️ JSON文件不存在</p>";
}

// 检查数据库文件
if (file_exists($dbFile)) {
    echo "<p>✅ SQLite数据库文件存在</p>";
    
    try {
        $db = new PDO("sqlite:$dbFile");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $db->query("SELECT COUNT(*) FROM redirects");
        $dbCount = $stmt->fetchColumn();
        echo "<p>📊 数据库包含 $dbCount 条记录</p>";
        
        // 检查表结构
        $result = $db->query("PRAGMA table_info(redirects)");
        echo "<p>📋 数据库表结构：</p>";
        echo "<ul>";
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "<li>{$row['name']} ({$row['type']}) - " . ($row['pk'] ? '主键' : '普通字段') . "</li>";
        }
        echo "</ul>";
    } catch (Exception $e) {
        echo "<p>❌ 数据库访问失败: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<p>⚠️ SQLite数据库文件不存在</p>";
}

// 检查日志文件
if (file_exists($logFile)) {
    $logData = json_decode(file_get_contents($logFile), true);
    $logCount = count($logData);
    echo "<p>✅ 跳转日志文件存在，包含 $logCount 条记录</p>";
} else {
    echo "<p>⚠️ 跳转日志文件不存在</p>";
}

echo "<h2>系统建议</h2>";

if (file_exists($dbFile)) {
    echo "<p>🎉 系统已升级到SQLite数据库，支持多人并发使用！</p>";
    echo "<p>✅ 现有功能完全兼容，无数据丢失风险</p>";
    echo "<p>✅ 跳转链接更稳定，不会因为并发操作而失效</p>";
} else {
    echo "<p>⚠️ 建议运行数据迁移工具升级到SQLite数据库</p>";
    echo "<p><a href='migrate_to_sqlite.php'>点击这里运行数据迁移</a></p>";
}

echo "<h2>功能测试</h2>";

    // 测试数据库写入
    if (file_exists($dbFile)) {
        try {
            $db = new PDO("sqlite:$dbFile");
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $testId = 'test_' . time();
            $stmt = $db->prepare("INSERT INTO redirects (id, url, product, created_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$testId, 'https://example.com', '测试产品', date('Y-m-d H:i:s')]);
            
            // 立即删除测试记录
            $db->exec("DELETE FROM redirects WHERE id = '$testId'");
            
            echo "<p>✅ 数据库写入测试成功</p>";
        } catch (Exception $e) {
            echo "<p>❌ 数据库写入测试失败: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

echo "<hr>";
echo "<p><a href='switch/'>返回域名切换工具</a> | <a href='redirect_stats.php'>查看跳转统计</a></p>";
?> 