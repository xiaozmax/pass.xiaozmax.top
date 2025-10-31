/**
 * 前端JavaScript交互功能
 * 包含AJAX异步操作、表单验证和用户反馈功能
 */

// 全局应用对象
window.PasswordManager = {
    // 配置
    config: {
        apiBase: '',
        csrfToken: '',
        loadingDelay: 300,
        messageTimeout: 5000
    },
    
    // 初始化
    init: function() {
        this.setupCSRF();
        this.setupGlobalHandlers();
        this.setupFormValidation();
        this.setupTooltips();
        this.setupLoadingStates();
    },
    
    // 设置CSRF令牌
    setupCSRF: function() {
        const token = $('meta[name="csrf-token"]').attr('content');
        if (token) {
            this.config.csrfToken = token;
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': token
                }
            });
        }
    },
    
    // 设置全局事件处理器
    setupGlobalHandlers: function() {
        const self = this;
        
        // 全局AJAX错误处理
        $(document).ajaxError(function(event, xhr, settings, error) {
            self.hideLoading();
            
            if (xhr.status === 401) {
                self.showMessage('会话已过期，请重新登录', 'error');
                setTimeout(() => {
                    window.location.href = '/auth/login';
                }, 2000);
            } else if (xhr.status === 403) {
                self.showMessage('权限不足，无法执行此操作', 'error');
            } else if (xhr.status === 500) {
                self.showMessage('服务器内部错误，请稍后重试', 'error');
            } else if (xhr.status === 0) {
                self.showMessage('网络连接失败，请检查网络设置', 'error');
            } else {
                self.showMessage('请求失败，请稍后重试', 'error');
            }
        });
        
        // 全局键盘快捷键
        $(document).keydown(function(e) {
            // Ctrl+S 保存表单
            if (e.ctrlKey && e.which === 83) {
                e.preventDefault();
                const form = $('form:visible').first();
                if (form.length) {
                    form.submit();
                }
            }
            
            // ESC 关闭模态框
            if (e.which === 27) {
                $('.modal:visible').modal('hide');
            }
        });
        
        // 自动保存草稿功能
        this.setupAutoSave();
    },
    
    // 设置表单验证
    setupFormValidation: function() {
        const self = this;
        
        // 实时验证
        $('body').on('blur', 'input[required], textarea[required], select[required]', function() {
            self.validateField($(this));
        });
        
        // 表单提交验证
        $('body').on('submit', 'form', function(e) {
            const form = $(this);
            if (!self.validateForm(form)) {
                e.preventDefault();
                return false;
            }
            
            // 防止重复提交
            const submitBtn = form.find('button[type="submit"]');
            if (submitBtn.data('submitting')) {
                e.preventDefault();
                return false;
            }
            
            submitBtn.data('submitting', true);
            submitBtn.prop('disabled', true);
            
            // 显示加载状态
            const originalText = submitBtn.html();
            submitBtn.html('<i class="fas fa-spinner fa-spin"></i> 提交中...');
            
            // 恢复按钮状态（防止卡住）
            setTimeout(() => {
                submitBtn.data('submitting', false);
                submitBtn.prop('disabled', false);
                submitBtn.html(originalText);
            }, 10000);
        });
    },
    
    // 字段验证
    validateField: function(field) {
        const value = field.val().trim();
        const fieldName = field.attr('name');
        const fieldType = field.attr('type');
        let isValid = true;
        let message = '';
        
        // 必填验证
        if (field.prop('required') && !value) {
            isValid = false;
            message = '此字段为必填项';
        }
        
        // 邮箱验证
        else if (fieldType === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                message = '请输入有效的邮箱地址';
            }
        }
        
        // 密码验证
        else if (fieldName === 'password' && value) {
            if (value.length < 6) {
                isValid = false;
                message = '密码长度至少6位';
            }
        }
        
        // 确认密码验证
        else if (fieldName === 'password_confirm' && value) {
            const password = $('input[name="password"]').val();
            if (value !== password) {
                isValid = false;
                message = '两次输入的密码不一致';
            }
        }
        
        // URL验证
        else if (fieldName === 'site_url' && value) {
            try {
                new URL(value);
            } catch {
                isValid = false;
                message = '请输入有效的URL地址';
            }
        }
        
        // 显示验证结果
        this.showFieldValidation(field, isValid, message);
        return isValid;
    },
    
    // 表单验证
    validateForm: function(form) {
        let isValid = true;
        const requiredFields = form.find('input[required], textarea[required], select[required]');
        
        requiredFields.each((index, element) => {
            const field = $(element);
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        return isValid;
    },
    
    // 显示字段验证结果
    showFieldValidation: function(field, isValid, message) {
        const formGroup = field.closest('.form-group');
        const feedback = formGroup.find('.invalid-feedback');
        
        if (isValid) {
            field.removeClass('is-invalid').addClass('is-valid');
            feedback.hide();
        } else {
            field.removeClass('is-valid').addClass('is-invalid');
            if (feedback.length === 0) {
                formGroup.append('<div class="invalid-feedback"></div>');
            }
            formGroup.find('.invalid-feedback').text(message).show();
        }
    },
    
    // AJAX请求封装
    ajax: function(options) {
        const self = this;
        const defaults = {
            type: 'POST',
            dataType: 'json',
            timeout: 30000,
            beforeSend: function() {
                if (options.showLoading !== false) {
                    self.showLoading();
                }
            },
            complete: function() {
                if (options.showLoading !== false) {
                    self.hideLoading();
                }
            },
            success: function(response) {
                if (response.success || response.code === 1) {
                    if (response.message) {
                        self.showMessage(response.message, 'success');
                    }
                } else {
                    self.showMessage(response.message || '操作失败', 'error');
                }
            }
        };
        
        return $.ajax($.extend(defaults, options));
    },
    
    // 显示消息提示
    showMessage: function(message, type = 'info', duration = null) {
        const alertClass = {
            'success': 'alert-success',
            'error': 'alert-danger',
            'warning': 'alert-warning',
            'info': 'alert-info'
        }[type] || 'alert-info';
        
        const icon = {
            'success': 'fas fa-check-circle',
            'error': 'fas fa-exclamation-circle',
            'warning': 'fas fa-exclamation-triangle',
            'info': 'fas fa-info-circle'
        }[type] || 'fas fa-info-circle';
        
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show message-alert" role="alert">
                <i class="${icon}"></i> ${message}
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        `;
        
        // 移除现有消息
        $('.message-alert').remove();
        
        // 添加新消息
        $('body').prepend(alertHtml);
        
        // 自动隐藏
        const timeout = duration || this.config.messageTimeout;
        setTimeout(() => {
            $('.message-alert').fadeOut(() => {
                $('.message-alert').remove();
            });
        }, timeout);
    },
    
    // 显示确认对话框
    confirm: function(message, callback) {
        const modalHtml = `
            <div class="modal fade" id="confirmModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-question-circle text-warning"></i> 确认操作
                            </h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="fas fa-times"></i> 取消
                            </button>
                            <button type="button" class="btn btn-danger" id="confirmBtn">
                                <i class="fas fa-check"></i> 确认
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // 移除现有模态框
        $('#confirmModal').remove();
        
        // 添加新模态框
        $('body').append(modalHtml);
        
        // 绑定确认事件
        $('#confirmBtn').on('click', function() {
            $('#confirmModal').modal('hide');
            if (typeof callback === 'function') {
                callback();
            }
        });
        
        // 显示模态框
        $('#confirmModal').modal('show');
    },
    
    // 显示加载状态
    showLoading: function(message = '加载中...') {
        if ($('.loading-overlay').length === 0) {
            const loadingHtml = `
                <div class="loading-overlay">
                    <div class="text-center">
                        <div class="loading-spinner"></div>
                        <div class="mt-2">${message}</div>
                    </div>
                </div>
            `;
            $('body').append(loadingHtml);
        }
    },
    
    // 隐藏加载状态
    hideLoading: function() {
        $('.loading-overlay').remove();
    },
    
    // 设置工具提示
    setupTooltips: function() {
        $('[data-toggle="tooltip"]').tooltip();
    },
    
    // 设置加载状态
    setupLoadingStates: function() {
        // 按钮加载状态
        $('body').on('click', '.btn-loading', function() {
            const btn = $(this);
            const originalText = btn.html();
            
            btn.prop('disabled', true);
            btn.html('<i class="fas fa-spinner fa-spin"></i> 处理中...');
            
            // 模拟加载完成（实际应用中应该在AJAX完成后调用）
            setTimeout(() => {
                btn.prop('disabled', false);
                btn.html(originalText);
            }, 2000);
        });
    },
    
    // 自动保存功能
    setupAutoSave: function() {
        let autoSaveTimer;
        const self = this;
        
        $('body').on('input', 'textarea[data-autosave], input[data-autosave]', function() {
            const field = $(this);
            const key = field.data('autosave');
            
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(() => {
                localStorage.setItem(`autosave_${key}`, field.val());
                self.showMessage('草稿已自动保存', 'info', 2000);
            }, 2000);
        });
        
        // 恢复自动保存的内容
        $('textarea[data-autosave], input[data-autosave]').each(function() {
            const field = $(this);
            const key = field.data('autosave');
            const saved = localStorage.getItem(`autosave_${key}`);
            
            if (saved && !field.val()) {
                field.val(saved);
                field.after('<small class="text-muted">已恢复自动保存的内容</small>');
            }
        });
    },
    
    // 复制到剪贴板
    copyToClipboard: function(text, successMessage = '已复制到剪贴板') {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(() => {
                this.showMessage(successMessage, 'success', 2000);
            }).catch(() => {
                this.fallbackCopyToClipboard(text, successMessage);
            });
        } else {
            this.fallbackCopyToClipboard(text, successMessage);
        }
    },
    
    // 备用复制方法
    fallbackCopyToClipboard: function(text, successMessage) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            document.execCommand('copy');
            this.showMessage(successMessage, 'success', 2000);
        } catch (err) {
            this.showMessage('复制失败，请手动复制', 'error');
        }
        
        document.body.removeChild(textArea);
    },
    
    // 格式化文件大小
    formatFileSize: function(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    
    // 格式化时间
    formatTime: function(timestamp) {
        const date = new Date(timestamp * 1000);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) { // 1分钟内
            return '刚刚';
        } else if (diff < 3600000) { // 1小时内
            return Math.floor(diff / 60000) + '分钟前';
        } else if (diff < 86400000) { // 1天内
            return Math.floor(diff / 3600000) + '小时前';
        } else {
            return date.toLocaleDateString();
        }
    }
};

// 密码管理相关功能
PasswordManager.Password = {
    // 显示/隐藏密码
    toggle: function(entryId) {
        const passwordElement = $(`#password_${entryId}`);
        const iconElement = passwordElement.siblings('.password-toggle-icon');
        
        if (passwordElement.data('visible')) {
            // 隐藏密码
            passwordElement.text('点击查看密码').data('visible', false);
            iconElement.removeClass('fa-eye-slash').addClass('fa-eye');
        } else {
            // 显示密码
            PasswordManager.ajax({
                url: '/entry/getPassword',
                data: { id: entryId },
                success: function(response) {
                    if (response.success) {
                        passwordElement.text(response.password).data('visible', true);
                        iconElement.removeClass('fa-eye').addClass('fa-eye-slash');
                        
                        // 5秒后自动隐藏
                        setTimeout(() => {
                            PasswordManager.Password.toggle(entryId);
                        }, 5000);
                    }
                }
            });
        }
    },
    
    // 复制密码
    copy: function(entryId) {
        PasswordManager.ajax({
            url: '/entry/getPassword',
            data: { id: entryId },
            showLoading: false,
            success: function(response) {
                if (response.success) {
                    PasswordManager.copyToClipboard(response.password, '密码已复制到剪贴板');
                }
            }
        });
    },
    
    // 生成密码
    generate: function(length = 12, includeSymbols = true) {
        const lowercase = 'abcdefghijklmnopqrstuvwxyz';
        const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const numbers = '0123456789';
        const symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        let charset = lowercase + uppercase + numbers;
        if (includeSymbols) {
            charset += symbols;
        }
        
        let password = '';
        for (let i = 0; i < length; i++) {
            password += charset.charAt(Math.floor(Math.random() * charset.length));
        }
        
        return password;
    },
    
    // 检查密码强度
    checkStrength: function(password) {
        let score = 0;
        let feedback = [];
        
        // 长度检查
        if (password.length >= 8) score += 1;
        else feedback.push('至少8位字符');
        
        if (password.length >= 12) score += 1;
        
        // 字符类型检查
        if (/[a-z]/.test(password)) score += 1;
        else feedback.push('包含小写字母');
        
        if (/[A-Z]/.test(password)) score += 1;
        else feedback.push('包含大写字母');
        
        if (/[0-9]/.test(password)) score += 1;
        else feedback.push('包含数字');
        
        if (/[^A-Za-z0-9]/.test(password)) score += 1;
        else feedback.push('包含特殊字符');
        
        // 常见密码检查
        const commonPasswords = ['123456', 'password', '123456789', '12345678', '12345', '1234567', '1234567890', 'qwerty'];
        if (commonPasswords.includes(password.toLowerCase())) {
            score = 0;
            feedback = ['避免使用常见密码'];
        }
        
        const strength = {
            0: { level: 'very-weak', text: '非常弱', color: '#dc3545' },
            1: { level: 'weak', text: '弱', color: '#fd7e14' },
            2: { level: 'fair', text: '一般', color: '#ffc107' },
            3: { level: 'good', text: '良好', color: '#20c997' },
            4: { level: 'strong', text: '强', color: '#28a745' },
            5: { level: 'very-strong', text: '非常强', color: '#28a745' },
            6: { level: 'excellent', text: '极强', color: '#28a745' }
        };
        
        return {
            score: score,
            level: strength[score].level,
            text: strength[score].text,
            color: strength[score].color,
            feedback: feedback
        };
    }
};

// 文件上传功能
PasswordManager.Upload = {
    // 初始化文件上传
    init: function(selector, options = {}) {
        const defaults = {
            maxSize: 5 * 1024 * 1024, // 5MB
            allowedTypes: ['image/jpeg', 'image/png', 'image/gif'],
            multiple: false
        };
        
        const settings = $.extend(defaults, options);
        
        $(selector).on('change', function() {
            const files = this.files;
            PasswordManager.Upload.validate(files, settings);
        });
    },
    
    // 验证文件
    validate: function(files, settings) {
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            // 大小检查
            if (file.size > settings.maxSize) {
                PasswordManager.showMessage(`文件 ${file.name} 超过大小限制 ${PasswordManager.formatFileSize(settings.maxSize)}`, 'error');
                return false;
            }
            
            // 类型检查
            if (settings.allowedTypes.length > 0 && !settings.allowedTypes.includes(file.type)) {
                PasswordManager.showMessage(`文件 ${file.name} 类型不支持`, 'error');
                return false;
            }
        }
        
        return true;
    }
};

// 初始化应用
$(document).ready(function() {
    PasswordManager.init();
});

// 导出到全局
window.PM = PasswordManager;