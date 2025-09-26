<?php
session_start();

$redirectLogFile = 'data/redirects/redirects.json';
$redirectDataFile = 'data/redirects/urls.json';
$redirectDbFile = 'data/redirects/redirects.db';

// 读取数据
$logs = [];
$urls = [];

if (file_exists($redirectLogFile)) {
    $logs = json_decode(file_get_contents($redirectLogFile), true) ?: [];
}

// 优先从数据库读取，如果失败则从文件读取
try {
    if (file_exists($redirectDbFile)) {
        $db = new PDO("sqlite:$redirectDbFile");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $result = $db->query("SELECT * FROM redirects");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $urls[$row['id']] = [
                'url' => $row['url'],
                'product' => $row['product'],
                'created_at' => $row['created_at']
            ];
        }
    }
} catch (Exception $e) {
    // 数据库读取失败，使用文件数据
    if (file_exists($redirectDataFile)) {
        $urls = json_decode(file_get_contents($redirectDataFile), true) ?: [];
    }
}

// 计算统计信息
$totalRedirects = count($logs);
$totalUrls = count($urls);

// 按产品统计
$productStats = [];
foreach ($logs as $log) {
    $product = $log['product_name'] ?? '未知产品';
    if (!isset($productStats[$product])) {
        $productStats[$product] = 0;
    }
    $productStats[$product]++;
}

// 按日期统计
$dateStats = [];
foreach ($logs as $log) {
    $date = date('Y-m-d', strtotime($log['timestamp']));
    if (!isset($dateStats[$date])) {
        $dateStats[$date] = 0;
    }
    $dateStats[$date]++;
}

arsort($productStats);
arsort($dateStats);
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>跳转统计</title>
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
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e9ecef;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        th {
            background: #667eea;
            color: white;
            font-weight: bold;
        }
        
        tr:hover {
            background: #f8f9fa;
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
            padding: 40px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>跳转统计</h1>
            <p>产品链接跳转数据分析</p>
        </div>
        
        <div class="content">
            <!-- 统计概览 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalRedirects; ?></div>
                    <div class="stat-label">总跳转次数</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalUrls; ?></div>
                    <div class="stat-label">活跃链接数</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($productStats); ?></div>
                    <div class="stat-label">涉及产品数</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($dateStats); ?></div>
                    <div class="stat-label">活跃天数</div>
                </div>
            </div>
            
            <!-- 产品统计 -->
            <div class="section">
                <h2>产品跳转统计</h2>
                <div class="table-container">
                    <?php if (empty($productStats)): ?>
                        <div class="empty-message">暂无跳转数据</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>产品名称</th>
                                    <th>跳转次数</th>
                                    <th>占比</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productStats as $product => $count): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product); ?></td>
                                    <td><?php echo $count; ?></td>
                                    <td><?php echo round($count / $totalRedirects * 100, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 日期统计 -->
            <div class="section">
                <h2>日期跳转统计</h2>
                <div class="table-container">
                    <?php if (empty($dateStats)): ?>
                        <div class="empty-message">暂无跳转数据</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>日期</th>
                                    <th>跳转次数</th>
                                    <th>占比</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($dateStats, 0, 10) as $date => $count): ?>
                                <tr>
                                    <td><?php echo $date; ?></td>
                                    <td><?php echo $count; ?></td>
                                    <td><?php echo round($count / $totalRedirects * 100, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 最近跳转记录 -->
            <div class="section">
                <h2>最近跳转记录</h2>
                <div class="table-container">
                    <?php if (empty($logs)): ?>
                        <div class="empty-message">暂无跳转记录</div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>时间</th>
                                    <th>产品</th>
                                    <th>IP地址</th>
                                    <th>来源页面</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice(array_reverse($logs), 0, 20) as $log): ?>
                                <tr>
                                    <td><?php echo $log['timestamp']; ?></td>
                                    <td><?php echo htmlspecialchars($log['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($log['referer'], 0, 50)); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="nav-links">
                <a href="switch/">返回域名切换工具</a>
                <a href="upload/">前往数据上传工具</a>
            </div>
        </div>
    </div>
</body>
</html> 