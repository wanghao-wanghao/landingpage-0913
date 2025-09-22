// VTurb SmartPlayer 事件修复脚本
// 确保视频播放完毕后显示产品购买部分

(function() {
    console.log("🚀 VTurb事件修复脚本已加载");
    
    const sectionForm = document.querySelector(".section-form");
    let videoEndDetected = false;
    
    function showProductSection() {
        if (videoEndDetected) return; // 防止重复触发
        videoEndDetected = true;
        
        console.log("🎉 视频播放结束！显示产品购买部分");
        
        if (sectionForm) {
            // 移除none类，显示产品部分
            sectionForm.classList.remove("none");
            
            // 添加显示样式确保可见
            sectionForm.style.display = "block";
            sectionForm.style.visibility = "visible";
            sectionForm.style.opacity = "1";
            
            // 平滑滚动到产品部分
            setTimeout(() => {
                sectionForm.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }, 500);
            
            console.log("✅ 产品购买部分已显示");
            
            // 添加视觉反馈
            sectionForm.style.border = "3px solid #ff6b35";
            sectionForm.style.borderRadius = "10px";
            setTimeout(() => {
                sectionForm.style.border = "";
            }, 3000);
            
        } else {
            console.error("❌ 找不到.section-form元素");
        }
    }
    
    // 方法1: 等待VTurb播放器加载并监听
    function waitForVTurbPlayer() {
        const vTurbPlayer = document.querySelector("vturb-smartplayer");
        
        if (vTurbPlayer) {
            console.log("✅ 找到VTurb播放器:", vTurbPlayer.id);
            setupVTurbEvents(vTurbPlayer);
        } else {
            console.log("⏳ 等待VTurb播放器加载...");
            setTimeout(waitForVTurbPlayer, 1000);
        }
    }
    
    function setupVTurbEvents(player) {
        console.log("🔧 设置VTurb播放器事件");
        
        // 直接监听播放器事件
        const events = ['ended', 'smartplayer-ended', 'vturb-ended', 'player-ended'];
        events.forEach(eventType => {
            player.addEventListener(eventType, () => {
                console.log(`📺 ${eventType} 事件触发`);
                showProductSection();
            });
        });
        
        // 查找内部video元素
        let attempts = 0;
        const findInternalVideo = () => {
            attempts++;
            console.log(`🔍 查找内部video元素 (第${attempts}次)`);
            
            const internalVideo = player.querySelector('video') || 
                                 (player.shadowRoot && player.shadowRoot.querySelector('video'));
            
            if (internalVideo) {
                console.log("✅ 找到内部video元素");
                
                // 监听video事件
                internalVideo.addEventListener('ended', () => {
                    console.log("📺 内部video ended事件触发");
                    showProductSection();
                });
                
                // 监听播放状态
                internalVideo.addEventListener('play', () => {
                    console.log("▶️ 视频开始播放");
                });
                
                internalVideo.addEventListener('loadedmetadata', () => {
                    const duration = Math.floor(internalVideo.duration || 0);
                    console.log(`📊 视频时长: ${duration}秒`);
                });
                
                // 监听时间更新，在接近结束时准备触发
                internalVideo.addEventListener('timeupdate', () => {
                    const currentTime = internalVideo.currentTime;
                    const duration = internalVideo.duration;
                    
                    if (duration && currentTime && (currentTime / duration) > 0.98) {
                        console.log("📺 视频接近结束 (98%)");
                        // 预准备显示
                    }
                });
                
            } else if (attempts < 15) {
                setTimeout(findInternalVideo, 2000);
            } else {
                console.warn("⚠️ 无法找到内部video元素，使用其他方法");
            }
        };
        
        setTimeout(findInternalVideo, 1000);
    }
    
    // 方法2: 监听全局消息事件
    window.addEventListener('message', function(event) {
        if (event.data && event.data.type) {
            console.log("📨 收到消息:", event.data.type);
            
            const endEvents = [
                'smartplayer-ended', 
                'video-ended', 
                'player-ended',
                'vturb-ended',
                'convertai-ended'
            ];
            
            if (endEvents.includes(event.data.type)) {
                console.log("📺 通过消息事件检测到视频结束");
                showProductSection();
            }
        }
    });
    
    // 方法3: DOM观察器监听video标签
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.tagName === 'VIDEO') {
                    console.log("🎬 检测到新的video元素");
                    node.addEventListener('ended', () => {
                        console.log("📺 新video元素 ended事件触发");
                        showProductSection();
                    });
                }
            });
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    // 方法4: 定时检查播放器状态
    let statusCheckInterval = setInterval(() => {
        const vTurbPlayer = document.querySelector("vturb-smartplayer");
        if (vTurbPlayer) {
            // 检查播放器是否有ended属性或状态
            if (vTurbPlayer.ended || vTurbPlayer.getAttribute('data-ended') === 'true') {
                console.log("📺 通过状态检查检测到视频结束");
                showProductSection();
                clearInterval(statusCheckInterval);
            }
        }
    }, 3000);
    
    // 方法5: 手动测试按钮 (调试用)
    setTimeout(() => {
        const testButton = document.createElement('button');
        testButton.textContent = '🧪 测试显示产品部分';
        testButton.style.position = 'fixed';
        testButton.style.bottom = '10px';
        testButton.style.right = '10px';
        testButton.style.zIndex = '9999';
        testButton.style.padding = '10px';
        testButton.style.background = '#ff6b35';
        testButton.style.color = 'white';
        testButton.style.border = 'none';
        testButton.style.borderRadius = '5px';
        testButton.style.cursor = 'pointer';
        testButton.onclick = () => {
            console.log("🧪 手动测试触发");
            showProductSection();
        };
        document.body.appendChild(testButton);
        
        console.log("🧪 测试按钮已添加到页面右下角");
    }, 3000);
    
    // 开始监控
    console.log("🎯 开始监控VTurb播放器...");
    waitForVTurbPlayer();
    
    // 状态检查
    setTimeout(() => {
        const form = document.querySelector(".section-form");
        if (form) {
            console.log("✅ 产品购买部分元素存在");
            console.log("当前class:", form.className);
            console.log("当前display:", window.getComputedStyle(form).display);
        } else {
            console.error("❌ 产品购买部分元素不存在！");
        }
    }, 2000);
    
})();