<?php
// 复制redirect.php到所有域名目录的脚本
// 使用方法：访问 http://localhost/SimpleAdminSystem/copy_redirect.php

echo "<h1>复制跳转文件</h1>";
echo "<p>将redirect.php复制到所有域名目录下</p>";

$domainsDir = 'domains/';
$redirectFile = 'redirect.php';

if (!is_dir($domainsDir)) {
    echo "<p>❌ domains目录不存在</p>";
    exit;
}

$domains = scandir($domainsDir);
$copiedCount = 0;
$skippedCount = 0;

foreach ($domains as $domain) {
    if ($domain !== '.' && $domain !== '..' && is_dir($domainsDir . $domain)) {
        $targetPath = $domainsDir . $domain . '/' . $redirectFile;
        
        if (copy($redirectFile, $targetPath)) {
            echo "<p>✅ 已复制到: $domain/redirect.php</p>";
            $copiedCount++;
        } else {
            echo "<p>❌ 复制失败: $domain/redirect.php</p>";
            $skippedCount++;
        }
    }
}

echo "<hr>";
echo "<p><strong>复制完成！</strong></p>";
echo "<p>📊 成功复制: $copiedCount 个文件</p>";
echo "<p>⚠️ 失败: $skippedCount 个文件</p>";
echo "<p>现在跳转链接将不会暴露工具域名</p>";
echo "<p><a href='switch/'>返回域名切换工具</a></p>";
?> 