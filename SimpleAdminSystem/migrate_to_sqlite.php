<?php
// 数据迁移脚本：将JSON文件数据迁移到SQLite数据库
// 使用方法：访问 http://localhost/SimpleAdminSystem/migrate_to_sqlite.php

echo "<h1>数据迁移工具</h1>";
echo "<p>将现有的JSON跳转数据迁移到SQLite数据库</p>";

// 文件路径
$jsonFile = 'data/redirects/urls.json';
$dbFile = 'data/redirects/redirects.db';

// 确保目录存在
if (!is_dir('data/redirects')) {
    mkdir('data/redirects', 0755, true);
}

// 创建数据库连接
try {
    $db = new PDO("sqlite:$dbFile");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ 数据库连接成功</p>";
    
    // 创建表结构
    $createTable = "
    CREATE TABLE IF NOT EXISTS redirects (
        id TEXT PRIMARY KEY,
        url TEXT NOT NULL,
        product TEXT NOT NULL,
        created_at TEXT NOT NULL
    )";
    
    $db->exec($createTable);
    echo "<p>✅ 数据库表创建成功</p>";
    
    // 检查现有数据
    $stmt = $db->query("SELECT COUNT(*) FROM redirects");
    $existingCount = $stmt->fetchColumn();
    echo "<p>📊 数据库中现有记录数: $existingCount</p>";
    
    // 读取JSON文件
    if (file_exists($jsonFile)) {
        $jsonData = json_decode(file_get_contents($jsonFile), true);
        $jsonCount = count($jsonData);
        echo "<p>📊 JSON文件中记录数: $jsonCount</p>";
        
        if ($jsonCount > 0) {
            // 开始迁移
            $migratedCount = 0;
            $skippedCount = 0;
            
            foreach ($jsonData as $id => $data) {
                // 检查是否已存在
                $stmt = $db->prepare("SELECT COUNT(*) FROM redirects WHERE id = ?");
                $stmt->execute([$id]);
                $exists = $stmt->fetchColumn();
                
                if ($exists == 0) {
                    // 插入新记录
                    $stmt = $db->prepare("INSERT INTO redirects (id, url, product, created_at) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$id, $data['url'], $data['product'], $data['created_at']]);
                    $migratedCount++;
                } else {
                    $skippedCount++;
                }
            }
            
            echo "<p>✅ 迁移完成！</p>";
            echo "<p>📈 新增记录: $migratedCount</p>";
            echo "<p>⏭️ 跳过记录: $skippedCount</p>";
        } else {
            echo "<p>⚠️ JSON文件为空，无需迁移</p>";
        }
    } else {
        echo "<p>⚠️ JSON文件不存在，无需迁移</p>";
    }
    
    // 显示最终统计
    $stmt = $db->query("SELECT COUNT(*) FROM redirects");
    $finalCount = $stmt->fetchColumn();
    echo "<p>📊 数据库最终记录数: $finalCount</p>";
    
    // 显示所有记录
    echo "<h2>数据库中的记录</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>URL</th><th>产品</th><th>创建时间</th></tr>";
    
    $result = $db->query("SELECT * FROM redirects ORDER BY created_at DESC");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['url']) . "</td>";
        echo "<td>" . htmlspecialchars($row['product']) . "</td>";
        echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p>❌ 错误: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>迁移完成！现在可以安全地使用SQLite数据库了。</strong></p>";
echo "<p><a href='switch/'>返回域名切换工具</a></p>";
?> 