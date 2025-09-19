#!/bin/bash

# VTurb视频替换脚本
# 使用方法: ./replace_vturb_video.sh YOUR_ORG_ID YOUR_VIDEO_ID YOUR_PLAYER_ID

if [ $# -ne 3 ]; then
    echo "使用方法: $0 <YOUR_ORG_ID> <YOUR_VIDEO_ID> <YOUR_PLAYER_ID>"
    echo "示例: $0 abc123-def456-ghi789 video123abc player456def"
    exit 1
fi

# 获取参数
NEW_ORG_ID=$1
NEW_VIDEO_ID=$2
NEW_PLAYER_ID=$3

# 原始ID
OLD_ORG_ID="5e7c127d-cf1f-4bb4-a310-bdc774d294f5"
OLD_VIDEO_ID="68b937df0959014f4ff0047b"
OLD_PLAYER_ID="68b937ec8a4dcec4719f3a06"

echo "开始替换VTurb视频ID..."
echo "组织ID: $OLD_ORG_ID -> $NEW_ORG_ID"
echo "视频ID: $OLD_VIDEO_ID -> $NEW_VIDEO_ID"
echo "播放器ID: $OLD_PLAYER_ID -> $NEW_PLAYER_ID"

# 备份原文件
cp HealthyFlow.html HealthyFlow.html.backup
echo "已创建备份文件: HealthyFlow.html.backup"

# 替换HTML文件中的所有ID引用
sed -i "s/$OLD_ORG_ID/$NEW_ORG_ID/g" HealthyFlow.html
sed -i "s/$OLD_VIDEO_ID/$NEW_VIDEO_ID/g" HealthyFlow.html
sed -i "s/$OLD_PLAYER_ID/$NEW_PLAYER_ID/g" HealthyFlow.html

# 更新脚本加载URL
sed -i "s|https://scripts.converteai.net/$OLD_ORG_ID/players/$OLD_PLAYER_ID/player.js|https://scripts.converteai.net/$NEW_ORG_ID/players/$NEW_PLAYER_ID/player.js|g" HealthyFlow.html

echo "✅ 替换完成！"
echo ""
echo "⚠️  请注意："
echo "1. 您需要手动下载新的player.js文件并替换 HealthyFlow_files/player.js.download"
echo "2. 确保新的视频资源URL可以访问"
echo "3. 测试视频播放和表单弹窗功能"
echo ""
echo "🔗 需要下载的资源："
echo "播放器脚本: https://scripts.converteai.net/$NEW_ORG_ID/players/$NEW_PLAYER_ID/player.js"
echo "视频封面: https://images.converteai.net/$NEW_ORG_ID/players/$NEW_PLAYER_ID/cover.jpg"