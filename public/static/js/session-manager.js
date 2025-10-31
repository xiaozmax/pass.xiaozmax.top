/**
 * 会话管理器
 * 需求: 1.2, 1.3, 1.4 - 会话管理和自动登出功能
 */
class SessionManager {
    constructor(options = {}) {
        this.options = {
            checkInterval: 60000, // 检查间隔 1分钟
            warningTime: 300, // 警告时间 5分钟
            autoExtend: true, // 自动延长会话
            ...options
        };
        
        this.timer = null;
        this.warningShown = false;
        this.init();
    }
    
    /**
     * 初始化
     */
    init() {
        this.startMonitoring();
        this.bindEvents();
    }
    
    /**
     * 开始监控会话
     */
    startMonitoring() {
        this.timer = setInterval(() => {
            this.checkSession();
        }, this.options.checkInterval);
    }
    
    /**
     * 停止监控会话
     */
    stopMonitoring() {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    }
    
    /**
     * 检查会话状态
     */
    async checkSession() {
        try {
            const response = await fetch('/session/check', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.handleSessionStatus(result.data);
            } else {
                this.handleSessionError();
            }
        } catch (error) {
            console.error('会话检查失败:', error);
        }
    }
    
    /**
     * 处理会话状态
     */
    handleSessionStatus(status) {
        switch (status.status) {
            case 'active':
                this.warningShown = false;
                this.hideWarning();
                break;
                
            case 'warning':
                if (!this.warningShown) {
                    this.showWarning(status.remaining_time);
                    this.warningShown = true;
                }
                break;
                
            case 'expired':
                this.handleSessionExpired();
                break;
                
            case 'not_logged_in':
                this.handleNotLoggedIn();
                break;
        }
    }
    
    /**
     * 处理会话错误
     */
    handleSessionError() {
        this.stopMonitoring();
        this.redirectToLogin('会话验证失败，请重新登录');
    }
    
    /**
     * 处理会话过期
     */
    handleSessionExpired() {
        this.stopMonitoring();
        this.redirectToLogin('会话已过期，请重新登录');
    }
    
    /**
     * 处理未登录状态
     */
    handleNotLoggedIn() {
        this.stopMonitoring();
        this.redirectToLogin('请先登录');
    }
    
    /**
     * 显示会话警告
     */
    showWarning(remainingTime) {
        const minutes = Math.floor(remainingTime / 60);
        const seconds = remainingTime % 60;
        
        const message = `您的会话将在 ${minutes}分${seconds}秒 后过期，是否延长会话？`;
        
        // 创建警告对话框
        if (confirm(message)) {
            this.extendSession();
        }
    }
    
    /**
     * 隐藏警告
     */
    hideWarning() {
        // 如果有自定义的警告UI，在这里隐藏
    }
    
    /**
     * 延长会话
     */
    async extendSession() {
        try {
            const response = await fetch('/session/extend', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.warningShown = false;
                this.showMessage('会话已延长', 'success');
            } else {
                this.handleSessionError();
            }
        } catch (error) {
            console.error('延长会话失败:', error);
            this.handleSessionError();
        }
    }
    
    /**
     * 重定向到登录页面
     */
    redirectToLogin(message) {
        if (message) {
            alert(message);
        }
        window.location.href = '/auth/login';
    }
    
    /**
     * 显示消息
     */
    showMessage(message, type = 'info') {
        // 这里可以使用更好的消息提示组件
        if (type === 'success') {
            console.log('✓ ' + message);
        } else {
            console.log('ℹ ' + message);
        }
    }
    
    /**
     * 绑定事件
     */
    bindEvents() {
        // 用户活动时自动延长会话
        if (this.options.autoExtend) {
            let lastActivity = Date.now();
            
            const activityEvents = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'];
            
            const updateActivity = () => {
                const now = Date.now();
                if (now - lastActivity > 30000) { // 30秒内只延长一次
                    lastActivity = now;
                    this.extendSession();
                }
            };
            
            activityEvents.forEach(event => {
                document.addEventListener(event, updateActivity, true);
            });
        }
        
        // 页面卸载时停止监控
        window.addEventListener('beforeunload', () => {
            this.stopMonitoring();
        });
    }
    
    /**
     * 获取会话信息
     */
    async getSessionInfo() {
        try {
            const response = await fetch('/session/info', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                return result.data;
            } else {
                return null;
            }
        } catch (error) {
            console.error('获取会话信息失败:', error);
            return null;
        }
    }
}

// 自动初始化会话管理器（仅在已登录时）
document.addEventListener('DOMContentLoaded', function() {
    // 检查是否在登录页面或注册页面
    const isAuthPage = window.location.pathname.includes('/auth/') || 
                      window.location.pathname.includes('/login') || 
                      window.location.pathname.includes('/register');
    
    if (!isAuthPage) {
        // 初始化会话管理器
        window.sessionManager = new SessionManager({
            checkInterval: 60000, // 1分钟检查一次
            warningTime: 300,     // 5分钟警告
            autoExtend: true      // 自动延长会话
        });
    }
});