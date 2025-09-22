// 清理版本 - 只处理VTurb SmartPlayer
const sectionForm = document.querySelector(".section-form");

console.log("🚀 GlycoSync Joints - VTurb SmartPlayer Integration Started");

function handleVideoEnd() {
    console.log("🎉 视频播放结束！显示产品购买部分");
    if (sectionForm) {
        sectionForm.classList.remove("none");
        sectionForm.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });
        console.log("✅ 产品购买部分已显示并滚动到位");
    } else {
        console.error("❌ 找不到.section-form元素");
    }
}

// 等待VTurb SmartPlayer加载
function waitForVTurbPlayer() {
    const vTurbPlayer = document.querySelector("vturb-smartplayer");
    
    if (vTurbPlayer) {
        console.log("✅ 找到VTurb SmartPlayer:", vTurbPlayer.id);
        setupVTurbPlayerEvents(vTurbPlayer);
    } else {
        console.log("⏳ 等待VTurb SmartPlayer加载...");
        setTimeout(waitForVTurbPlayer, 1000);
    }
}

function setupVTurbPlayerEvents(player) {
    console.log("🔧 设置VTurb SmartPlayer事件监听器");
    
    // 方法1: 监听播放器自定义事件
    player.addEventListener('ended', () => {
        console.log("📺 VTurb播放器 - ended事件触发");
        handleVideoEnd();
    });
    
    player.addEventListener('smartplayer-ended', () => {
        console.log("📺 VTurb播放器 - smartplayer-ended事件触发");
        handleVideoEnd();
    });
    
    // 方法2: 查找内部video元素
    let attempts = 0;
    const findInternalVideo = () => {
        attempts++;
        console.log(`🔍 查找内部video元素 (尝试${attempts}次)`);
        
        const internalVideo = player.querySelector('video') || 
                             (player.shadowRoot && player.shadowRoot.querySelector('video'));
        
        if (internalVideo) {
            console.log("✅ 找到VTurb内部video元素");
            
            internalVideo.addEventListener('ended', () => {
                console.log("📺 内部video - ended事件触发");
                handleVideoEnd();
            });
            
            internalVideo.addEventListener('loadedmetadata', () => {
                const duration = Math.floor(internalVideo.duration);
                console.log(`📊 视频元数据加载完成，时长: ${duration}秒`);
            });
            
            internalVideo.addEventListener('play', () => {
                console.log("▶️ 视频开始播放");
            });
            
            internalVideo.addEventListener('pause', () => {
                console.log("⏸️ 视频暂停");
            });
            
        } else if (attempts < 15) {
            setTimeout(findInternalVideo, 2000);
        } else {
            console.warn("⚠️ 无法找到内部video元素，将依赖其他方法");
        }
    };
    
    // 延迟查找，给播放器时间初始化
    setTimeout(findInternalVideo, 2000);
    
    // 方法3: 监听全局消息事件
    window.addEventListener('message', function(event) {
        if (event.data && event.data.type) {
            console.log("📨 收到消息事件:", event.data.type);
            
            if (event.data.type === 'smartplayer-ended' || 
                event.data.type === 'video-ended' ||
                event.data.type === 'player-ended' ||
                event.data.type === 'vturb-ended') {
                console.log("📺 通过消息事件检测到视频结束");
                handleVideoEnd();
            }
        }
    });
    
    // 方法4: 检查全局API
    setTimeout(() => {
        if (window.vturb && typeof window.vturb.on === 'function') {
            console.log("✅ 找到VTurb全局API");
            window.vturb.on('ended', () => {
                console.log("📺 VTurb全局API - ended事件触发");
                handleVideoEnd();
            });
        }
        
        if (window.smartplayer && typeof window.smartplayer.on === 'function') {
            console.log("✅ 找到SmartPlayer全局API");
            window.smartplayer.on('ended', () => {
                console.log("📺 SmartPlayer全局API - ended事件触发");
                handleVideoEnd();
            });
        }
    }, 3000);
}

// 页面加载完成后开始初始化
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        console.log("📄 DOM加载完成，开始查找VTurb播放器");
        waitForVTurbPlayer();
    });
} else {
    console.log("📄 页面已加载，立即查找VTurb播放器");
    waitForVTurbPlayer();
}

// 额外的DOM观察器，监控动态添加的元素
const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
        mutation.addedNodes.forEach(function(node) {
            if (node.tagName === 'VTURB-SMARTPLAYER') {
                console.log("🎬 检测到新的VTurb SmartPlayer元素");
                setupVTurbPlayerEvents(node);
            } else if (node.tagName === 'VIDEO') {
                console.log("🎬 检测到新的video元素");
                node.addEventListener('ended', () => {
                    console.log("📺 新video元素 - ended事件触发");
                    handleVideoEnd();
                });
            }
        });
    });
});

observer.observe(document.body, {
    childList: true,
    subtree: true
});

console.log("🎯 VTurb SmartPlayer监听器已设置完成");