/**
 * 表单验证增强功能
 * 提供实时验证、自定义验证规则和用户友好的错误提示
 */

(function($) {
    'use strict';
    
    // 验证规则
    const ValidationRules = {
        // 必填验证
        required: function(value, element) {
            return value.trim() !== '';
        },
        
        // 邮箱验证
        email: function(value, element) {
            if (!value) return true; // 空值由required规则处理
            const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            return emailRegex.test(value);
        },
        
        // 密码强度验证
        password: function(value, element) {
            if (!value) return true;
            return value.length >= 6;
        },
        
        // 强密码验证
        strongPassword: function(value, element) {
            if (!value) return true;
            const hasLower = /[a-z]/.test(value);
            const hasUpper = /[A-Z]/.test(value);
            const hasNumber = /\d/.test(value);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(value);
            const minLength = value.length >= 8;
            
            return hasLower && hasUpper && hasNumber && hasSpecial && minLength;
        },
        
        // 确认密码验证
        confirmPassword: function(value, element) {
            if (!value) return true;
            const passwordField = $(element).closest('form').find('input[name="password"]');
            return value === passwordField.val();
        },
        
        // URL验证
        url: function(value, element) {
            if (!value) return true;
            try {
                const url = new URL(value);
                return ['http:', 'https:'].includes(url.protocol);
            } catch {
                return false;
            }
        },
        
        // 用户名验证
        username: function(value, element) {
            if (!value) return true;
            const usernameRegex = /^[a-zA-Z0-9_]{3,20}$/;
            return usernameRegex.test(value);
        },
        
        // 手机号验证
        phone: function(value, element) {
            if (!value) return true;
            const phoneRegex = /^1[3-9]\d{9}$/;
            return phoneRegex.test(value);
        },
        
        // 身份证号验证
        idCard: function(value, element) {
            if (!value) return true;
            const idCardRegex = /^[1-9]\d{5}(18|19|20)\d{2}((0[1-9])|(1[0-2]))(([0-2][1-9])|10|20|30|31)\d{3}[0-9Xx]$/;
            return idCardRegex.test(value);
        },
        
        // 最小长度验证
        minLength: function(value, element, param) {
            if (!value) return true;
            return value.length >= parseInt(param);
        },
        
        // 最大长度验证
        maxLength: function(value, element, param) {
            if (!value) return true;
            return value.length <= parseInt(param);
        },
        
        // 数字验证
        number: function(value, element) {
            if (!value) return true;
            return !isNaN(value) && isFinite(value);
        },
        
        // 整数验证
        integer: function(value, element) {
            if (!value) return true;
            return /^-?\d+$/.test(value);
        },
        
        // 最小值验证
        min: function(value, element, param) {
            if (!value) return true;
            return parseFloat(value) >= parseFloat(param);
        },
        
        // 最大值验证
        max: function(value, element, param) {
            if (!value) return true;
            return parseFloat(value) <= parseFloat(param);
        }
    };
    
    // 错误消息
    const ErrorMessages = {
        required: '此字段为必填项',
        email: '请输入有效的邮箱地址',
        password: '密码长度至少6位',
        strongPassword: '密码必须包含大小写字母、数字和特殊字符，且长度至少8位',
        confirmPassword: '两次输入的密码不一致',
        url: '请输入有效的URL地址',
        username: '用户名只能包含字母、数字和下划线，长度3-20位',
        phone: '请输入有效的手机号码',
        idCard: '请输入有效的身份证号码',
        minLength: '长度至少{0}位',
        maxLength: '长度不能超过{0}位',
        number: '请输入有效的数字',
        integer: '请输入有效的整数',
        min: '值不能小于{0}',
        max: '值不能大于{0}'
    };
    
    // 表单验证器类
    class FormValidator {
        constructor(form, options = {}) {
            this.form = $(form);
            this.options = $.extend({
                validateOnBlur: true,
                validateOnInput: false,
                showSuccessState: true,
                errorClass: 'is-invalid',
                successClass: 'is-valid',
                errorElement: 'div',
                errorPlacement: 'after'
            }, options);
            
            this.init();
        }
        
        init() {
            this.bindEvents();
            this.setupCustomRules();
        }
        
        bindEvents() {
            const self = this;
            
            // 失焦验证
            if (this.options.validateOnBlur) {
                this.form.on('blur', 'input, textarea, select', function() {
                    self.validateField($(this));
                });
            }
            
            // 输入验证
            if (this.options.validateOnInput) {
                this.form.on('input', 'input, textarea', function() {
                    const field = $(this);
                    if (field.hasClass(self.options.errorClass)) {
                        self.validateField(field);
                    }
                });
            }
            
            // 表单提交验证
            this.form.on('submit', function(e) {
                if (!self.validateForm()) {
                    e.preventDefault();
                    return false;
                }
            });
        }
        
        setupCustomRules() {
            // 从HTML5属性设置验证规则
            this.form.find('input, textarea, select').each(function() {
                const field = $(this);
                const rules = [];
                
                // required属性
                if (field.prop('required')) {
                    rules.push('required');
                }
                
                // type属性
                const type = field.attr('type');
                if (type === 'email') {
                    rules.push('email');
                } else if (type === 'url') {
                    rules.push('url');
                } else if (type === 'number') {
                    rules.push('number');
                }
                
                // data-validate属性
                const validateAttr = field.data('validate');
                if (validateAttr) {
                    rules.push(...validateAttr.split('|'));
                }
                
                // 存储验证规则
                field.data('validation-rules', rules);
            });
        }
        
        validateField(field) {
            const rules = field.data('validation-rules') || [];
            const value = field.val();
            let isValid = true;
            let errorMessage = '';
            
            for (let rule of rules) {
                let ruleName = rule;
                let ruleParam = null;
                
                // 解析带参数的规则
                if (rule.includes(':')) {
                    const parts = rule.split(':');
                    ruleName = parts[0];
                    ruleParam = parts[1];
                }
                
                // 执行验证
                if (ValidationRules[ruleName]) {
                    if (!ValidationRules[ruleName](value, field[0], ruleParam)) {
                        isValid = false;
                        errorMessage = this.getErrorMessage(ruleName, ruleParam);
                        break;
                    }
                }
            }
            
            this.showFieldResult(field, isValid, errorMessage);
            return isValid;
        }
        
        validateForm() {
            let isValid = true;
            const self = this;
            
            this.form.find('input, textarea, select').each(function() {
                const field = $(this);
                if (!self.validateField(field)) {
                    isValid = false;
                }
            });
            
            // 滚动到第一个错误字段
            if (!isValid) {
                const firstError = this.form.find('.' + this.options.errorClass).first();
                if (firstError.length) {
                    $('html, body').animate({
                        scrollTop: firstError.offset().top - 100
                    }, 300);
                    firstError.focus();
                }
            }
            
            return isValid;
        }
        
        showFieldResult(field, isValid, errorMessage) {
            const formGroup = field.closest('.form-group');
            
            // 移除现有状态
            field.removeClass(this.options.errorClass + ' ' + this.options.successClass);
            formGroup.find('.invalid-feedback, .valid-feedback').remove();
            
            if (isValid) {
                if (this.options.showSuccessState && field.val()) {
                    field.addClass(this.options.successClass);
                    if (this.options.errorPlacement === 'after') {
                        field.after('<div class="valid-feedback">输入正确</div>');
                    }
                }
            } else {
                field.addClass(this.options.errorClass);
                const feedbackElement = $(`<div class="invalid-feedback">${errorMessage}</div>`);
                
                if (this.options.errorPlacement === 'after') {
                    field.after(feedbackElement);
                } else if (this.options.errorPlacement === 'parent') {
                    formGroup.append(feedbackElement);
                }
            }
        }
        
        getErrorMessage(ruleName, param) {
            let message = ErrorMessages[ruleName] || '输入格式不正确';
            if (param) {
                message = message.replace('{0}', param);
            }
            return message;
        }
        
        // 添加自定义验证规则
        addRule(name, validator, message) {
            ValidationRules[name] = validator;
            ErrorMessages[name] = message;
        }
        
        // 重置表单验证状态
        reset() {
            this.form.find('input, textarea, select')
                .removeClass(this.options.errorClass + ' ' + this.options.successClass);
            this.form.find('.invalid-feedback, .valid-feedback').remove();
        }
    }
    
    // jQuery插件
    $.fn.formValidator = function(options) {
        return this.each(function() {
            if (!$(this).data('form-validator')) {
                $(this).data('form-validator', new FormValidator(this, options));
            }
        });
    };
    
    // 自动初始化
    $(document).ready(function() {
        $('form[data-validate="true"]').formValidator();
    });
    
    // 密码强度指示器
    $.fn.passwordStrength = function(options) {
        const defaults = {
            showText: true,
            showProgress: true,
            container: null
        };
        
        const settings = $.extend(defaults, options);
        
        return this.each(function() {
            const input = $(this);
            const container = settings.container ? $(settings.container) : input.parent();
            
            // 创建强度指示器
            const strengthHtml = `
                <div class="password-strength mt-2">
                    ${settings.showProgress ? '<div class="progress" style="height: 4px;"><div class="progress-bar" role="progressbar"></div></div>' : ''}
                    ${settings.showText ? '<small class="strength-text text-muted"></small>' : ''}
                    <div class="strength-tips mt-1"></div>
                </div>
            `;
            
            container.append(strengthHtml);
            
            const strengthContainer = container.find('.password-strength');
            const progressBar = strengthContainer.find('.progress-bar');
            const strengthText = strengthContainer.find('.strength-text');
            const strengthTips = strengthContainer.find('.strength-tips');
            
            input.on('input', function() {
                const password = $(this).val();
                const strength = PasswordManager.Password.checkStrength(password);
                
                // 更新进度条
                if (settings.showProgress) {
                    const percentage = (strength.score / 6) * 100;
                    progressBar.css('width', percentage + '%')
                        .css('background-color', strength.color)
                        .attr('aria-valuenow', percentage);
                }
                
                // 更新文本
                if (settings.showText) {
                    strengthText.text('密码强度: ' + strength.text)
                        .css('color', strength.color);
                }
                
                // 更新提示
                if (strength.feedback.length > 0) {
                    const tipsHtml = strength.feedback.map(tip => 
                        `<small class="text-muted">• ${tip}</small>`
                    ).join('<br>');
                    strengthTips.html(tipsHtml);
                } else {
                    strengthTips.empty();
                }
            });
        });
    };
    
    // 自动初始化密码强度指示器
    $(document).ready(function() {
        $('input[type="password"][data-strength="true"]').passwordStrength();
    });
    
})(jQuery);