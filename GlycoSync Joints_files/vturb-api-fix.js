// VTurb SmartPlayer 官方API事件监听修复
// 基于VTurb官方文档的事件处理

(function() {
    console.log("🚀 VTurb官方API事件监听器已加载");
    
    const sectionForm = document.querySelector(".section-form");
    let videoEndHandled = false;
    
    function handleVideoEnd() {
        if (videoEndHandled) return;
        videoEndHandled = true;
        
        console.log("🎉 视频播放完毕！显示产品购买部分");
        
        if (sectionForm) {
            sectionForm.classList.remove("none");
            sectionForm.style.display = "block";
            
            setTimeout(() => {
                sectionForm.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }, 300);
            
            console.log("✅ 产品购买部分已显示");
        }
    }
    
    // 等待VTurb全局对象加载
    function waitForVTurbAPI() {
        // 检查常见的VTurb全局对象
        if (window.VTurb || window.vturb || window.smartplayer) {
            console.log("✅ 找到VTurb全局对象");
            setupVTurbAPI();
        } else {
            console.log("⏳ 等待VTurb API加载...");
            setTimeout(waitForVTurbAPI, 1000);
        }
    }
    
    function setupVTurbAPI() {
        const playerId = "vid-68d165c445c8cacc5415c027";
        
        // 方法1: 使用VTurb全局API
        if (window.VTurb && window.VTurb.on) {
            console.log("🔧 使用VTurb.on API");
            window.VTurb.on('ended', handleVideoEnd);
            window.VTurb.on('complete', handleVideoEnd);
            window.VTurb.on('finish', handleVideoEnd);
        }
        
        // 方法2: 使用小写vturb API
        if (window.vturb && window.vturb.on) {
            console.log("🔧 使用vturb.on API");
            window.vturb.on('ended', handleVideoEnd);
            window.vturb.on('complete', handleVideoEnd);
        }
        
        // 方法3: 使用smartplayer API
        if (window.smartplayer && window.smartplayer.on) {
            console.log("🔧 使用smartplayer.on API");
            window.smartplayer.on('ended', handleVideoEnd);
            window.smartplayer.on('complete', handleVideoEnd);
        }
        
        // 方法4: 直接访问播放器实例
        const playerElement = document.querySelector(`#${playerId}`);
        if (playerElement) {
            console.log("🔧 设置播放器元素事件");
            
            // 监听标准事件
            playerElement.addEventListener('ended', handleVideoEnd);
            playerElement.addEventListener('complete', handleVideoEnd);
            playerElement.addEventListener('finish', handleVideoEnd);
            
            // VTurb特定事件
            playerElement.addEventListener('vturb:ended', handleVideoEnd);
            playerElement.addEventListener('vturb:complete', handleVideoEnd);
            playerElement.addEventListener('smartplayer:ended', handleVideoEnd);
        }
        
        // 方法5: 使用播放器特定API
        setTimeout(() => {
            // 检查播放器是否有API方法
            if (window[playerId] && typeof window[playerId].on === 'function') {
                console.log("🔧 使用播放器实例API");
                window[playerId].on('ended', handleVideoEnd);
                window[playerId].on('complete', handleVideoEnd);
            }
        }, 2000);
    }
    
    // 监听postMessage事件（VTurb可能通过iframe通信）
    window.addEventListener('message', function(event) {
        if (event.data) {
            console.log("📨 收到消息:", event.data);
            
            // VTurb可能发送的事件类型
            const endEvents = [
                'ended',
                'complete', 
                'finish',
                'video_ended',
                'player_ended',
                'vturb_ended',
                'smartplayer_ended'
            ];
            
            if (typeof event.data === 'string') {
                if (endEvents.some(e => event.data.includes(e))) {
                    console.log("📺 通过消息字符串检测到视频结束");
                    handleVideoEnd();
                }
            } else if (event.data.type) {
                if (endEvents.includes(event.data.type)) {
                    console.log("📺 通过消息对象检测到视频结束");
                    handleVideoEnd();
                }
            }
        }
    });
    
    // 监听DOM中的video标签（如果VTurb创建了video元素）
    const videoObserver = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.tagName === 'VIDEO' || node.tagName === 'IFRAME') {
                    console.log("🎬 检测到新的媒体元素:", node.tagName);
                    
                    if (node.tagName === 'VIDEO') {
                        node.addEventListener('ended', () => {
                            console.log("📺 Video元素ended事件");
                            handleVideoEnd();
                        });
                    }
                }
            });
        });
    });
    
    videoObserver.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    // 定期检查播放器状态
    let checkCount = 0;
    const statusInterval = setInterval(() => {
        checkCount++;
        
        const player = document.querySelector("vturb-smartplayer");
        if (player) {
            // 检查播放器属性
            const ended = player.ended || 
                         player.getAttribute('data-ended') === 'true' ||
                         player.getAttribute('data-complete') === 'true';
                         
            if (ended) {
                console.log("📺 通过状态检查检测到视频结束");
                handleVideoEnd();
                clearInterval(statusInterval);
                return;
            }
        }
        
        // 30秒后停止检查
        if (checkCount > 30) {
            clearInterval(statusInterval);
        }
    }, 1000);
    
    // 添加调试按钮
    setTimeout(() => {
        const debugButton = document.createElement('button');
        debugButton.textContent = '🧪 手动触发视频结束';
        debugButton.style.cssText = `
            position: fixed;
            bottom: 10px;
            right: 10px;
            z-index: 9999;
            padding: 10px 15px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        `;
        
        debugButton.onclick = () => {
            console.log("🧪 手动触发测试");
            handleVideoEnd();
        };
        
        document.body.appendChild(debugButton);
        console.log("🧪 调试按钮已添加");
    }, 3000);
    
    // 开始监控
    console.log("🎯 开始VTurb API监控...");
    waitForVTurbAPI();
    
    // 也立即尝试设置事件
    setTimeout(setupVTurbAPI, 1000);
    
    // 输出调试信息
    setTimeout(() => {
        console.log("🔍 调试信息:");
        console.log("- window.VTurb:", typeof window.VTurb);
        console.log("- window.vturb:", typeof window.vturb);
        console.log("- window.smartplayer:", typeof window.smartplayer);
        
        const player = document.querySelector("vturb-smartplayer");
        if (player) {
            console.log("- 播放器元素:", player);
            console.log("- 播放器ID:", player.id);
        }
        
        if (sectionForm) {
            console.log("- 产品部分存在:", true);
            console.log("- 当前class:", sectionForm.className);
        } else {
            console.log("- 产品部分存在:", false);
        }
    }, 5000);
    
})();