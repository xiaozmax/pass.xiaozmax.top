/**
 * 表单验证测试
 * 测试表单验证功能和用户交互
 */

describe('表单验证规则', function() {
    
    it('应该正确验证必填字段', function() {
        // 创建测试输入元素
        const input = domUtils.createElement('input', { 
            type: 'text', 
            required: true,
            'data-validate': 'required'
        });
        
        // 测试空值
        input.value = '';
        const validator = new FormValidator(input.parentNode || document.body);
        const result1 = validator.validateField($(input));
        assert.notOk(result1, '空值应该验证失败');
        
        // 测试有值
        input.value = 'test';
        const result2 = validator.validateField($(input));
        assert.ok(result2, '有值应该验证通过');
    });
    
    it('应该正确验证邮箱格式', function() {
        const input = domUtils.createElement('input', { 
            type: 'email',
            'data-validate': 'email'
        });
        
        const validator = new FormValidator(input.parentNode || document.body);
        
        // 测试有效邮箱
        const validEmails = ['test@example.com', 'user.name@domain.co.uk', 'test+tag@gmail.com'];
        validEmails.forEach(email => {
            input.value = email;
            const result = validator.validateField($(input));
            assert.ok(result, `${email} 应该是有效邮箱`);
        });
        
        // 测试无效邮箱
        const invalidEmails = ['invalid', 'test@', '@domain.com', 'test..test@domain.com'];
        invalidEmails.forEach(email => {
            input.value = email;
            const result = validator.validateField($(input));
            assert.notOk(result, `${email} 应该是无效邮箱`);
        });
    });
    
    it('应该正确验证密码强度', function() {
        const input = domUtils.createElement('input', { 
            type: 'password',
            'data-validate': 'strongPassword'
        });
        
        const validator = new FormValidator(input.parentNode || document.body);
        
        // 测试弱密码
        const weakPasswords = ['123', 'password', 'abc123'];
        weakPasswords.forEach(password => {
            input.value = password;
            const result = validator.validateField($(input));
            assert.notOk(result, `${password} 应该被认为是弱密码`);
        });
        
        // 测试强密码
        const strongPasswords = ['MyStr0ng!P@ss', 'C0mpl3x#P@ssw0rd'];
        strongPasswords.forEach(password => {
            input.value = password;
            const result = validator.validateField($(input));
            assert.ok(result, `${password} 应该被认为是强密码`);
        });
    });
    
    it('应该正确验证URL格式', function() {
        const input = domUtils.createElement('input', { 
            type: 'url',
            'data-validate': 'url'
        });
        
        const validator = new FormValidator(input.parentNode || document.body);
        
        // 测试有效URL
        const validUrls = ['https://example.com', 'http://test.org', 'https://sub.domain.com/path'];
        validUrls.forEach(url => {
            input.value = url;
            const result = validator.validateField($(input));
            assert.ok(result, `${url} 应该是有效URL`);
        });
        
        // 测试无效URL
        const invalidUrls = ['not-a-url', 'ftp://example.com', 'javascript:alert(1)'];
        invalidUrls.forEach(url => {
            input.value = url;
            const result = validator.validateField($(input));
            assert.notOk(result, `${url} 应该是无效URL`);
        });
    });
    
    it('应该正确验证长度限制', function() {
        const input = domUtils.createElement('input', { 
            type: 'text',
            'data-validate': 'minLength:5|maxLength:10'
        });
        
        const validator = new FormValidator(input.parentNode || document.body);
        
        // 测试长度不足
        input.value = '123';
        let result = validator.validateField($(input));
        assert.notOk(result, '长度不足应该验证失败');
        
        // 测试长度合适
        input.value = '12345';
        result = validator.validateField($(input));
        assert.ok(result, '长度合适应该验证通过');
        
        // 测试长度超出
        input.value = '12345678901';
        result = validator.validateField($(input));
        assert.notOk(result, '长度超出应该验证失败');
    });
    
});

describe('表单验证交互', function() {
    
    it('应该在失焦时触发验证', async function() {
        // 创建测试表单
        const form = domUtils.createElement('form', { 'data-validate': 'true' });
        const input = domUtils.createElement('input', { 
            type: 'text', 
            required: true,
            'data-validate': 'required'
        });
        
        form.appendChild(input);
        domUtils.appendToBody(form);
        
        // 初始化验证器
        $(form).formValidator();
        
        // 模拟用户输入和失焦
        userActions.type(input, '');
        domUtils.triggerEvent(input, 'blur');
        
        // 等待验证结果
        await domUtils.wait(100);
        
        // 检查是否显示错误状态
        assert.ok($(input).hasClass('is-invalid'), '应该显示错误状态');
        
        // 清理
        domUtils.removeFromBody(form);
    });
    
    it('应该在表单提交时验证所有字段', async function() {
        // 创建测试表单
        const form = domUtils.createElement('form', { 'data-validate': 'true' });
        const input1 = domUtils.createElement('input', { 
            type: 'text', 
            name: 'field1',
            required: true,
            'data-validate': 'required'
        });
        const input2 = domUtils.createElement('input', { 
            type: 'email', 
            name: 'field2',
            'data-validate': 'email'
        });
        
        form.appendChild(input1);
        form.appendChild(input2);
        domUtils.appendToBody(form);
        
        // 初始化验证器
        $(form).formValidator();
        
        // 设置无效值
        userActions.type(input1, '');
        userActions.type(input2, 'invalid-email');
        
        // 模拟表单提交
        let submitPrevented = false;
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitPrevented = true;
        });
        
        userActions.submit(form);
        
        // 等待验证完成
        await domUtils.wait(100);
        
        // 检查是否阻止了提交
        assert.ok(submitPrevented, '应该阻止无效表单提交');
        assert.ok($(input1).hasClass('is-invalid'), '第一个字段应该显示错误');
        assert.ok($(input2).hasClass('is-invalid'), '第二个字段应该显示错误');
        
        // 清理
        domUtils.removeFromBody(form);
    });
    
    it('应该在输入有效值后移除错误状态', async function() {
        // 创建测试表单
        const form = domUtils.createElement('form', { 'data-validate': 'true' });
        const input = domUtils.createElement('input', { 
            type: 'email',
            'data-validate': 'email'
        });
        
        form.appendChild(input);
        domUtils.appendToBody(form);
        
        // 初始化验证器
        $(form).formValidator();
        
        // 输入无效值并触发验证
        userActions.type(input, 'invalid-email');
        domUtils.triggerEvent(input, 'blur');
        await domUtils.wait(100);
        
        assert.ok($(input).hasClass('is-invalid'), '应该显示错误状态');
        
        // 输入有效值
        userActions.type(input, 'valid@example.com');
        domUtils.triggerEvent(input, 'blur');
        await domUtils.wait(100);
        
        assert.notOk($(input).hasClass('is-invalid'), '应该移除错误状态');
        assert.ok($(input).hasClass('is-valid'), '应该显示成功状态');
        
        // 清理
        domUtils.removeFromBody(form);
    });
    
});

describe('密码强度指示器', function() {
    
    it('应该正确初始化密码强度指示器', function() {
        // 创建密码输入框
        const container = domUtils.createElement('div');
        const input = domUtils.createElement('input', { 
            type: 'password',
            id: 'testPassword'
        });
        
        container.appendChild(input);
        domUtils.appendToBody(container);
        
        // 初始化强度指示器
        $(input).passwordStrengthMeter();
        
        // 检查是否创建了强度指示器元素
        const meter = container.querySelector('.password-strength-meter');
        assert.ok(meter, '应该创建强度指示器元素');
        
        const progressBar = meter.querySelector('.progress-bar');
        assert.ok(progressBar, '应该创建进度条');
        
        // 清理
        domUtils.removeFromBody(container);
    });
    
    it('应该在密码输入时更新强度显示', async function() {
        // 创建密码输入框
        const container = domUtils.createElement('div');
        const input = domUtils.createElement('input', { 
            type: 'password',
            id: 'testPassword'
        });
        
        container.appendChild(input);
        domUtils.appendToBody(container);
        
        // 初始化强度指示器
        $(input).passwordStrengthMeter();
        
        // 输入弱密码
        userActions.type(input, '123');
        await domUtils.wait(100);
        
        const progressBar = container.querySelector('.progress-bar');
        const strengthText = container.querySelector('.strength-text');
        
        assert.ok(progressBar, '应该有进度条');
        assert.ok(strengthText, '应该有强度文本');
        
        // 输入强密码
        userActions.type(input, 'MyStr0ng!P@ssw0rd');
        await domUtils.wait(100);
        
        // 检查进度条是否更新
        const width = progressBar.style.width;
        assert.ok(width && width !== '0%', '强密码应该有更高的进度条宽度');
        
        // 清理
        domUtils.removeFromBody(container);
    });
    
});

describe('AJAX功能测试', function() {
    
    it('应该正确处理AJAX请求', async function() {
        // 模拟成功响应
        const originalAjax = $.ajax;
        let ajaxCalled = false;
        let ajaxOptions = null;
        
        $.ajax = function(options) {
            ajaxCalled = true;
            ajaxOptions = options;
            
            // 模拟成功响应
            setTimeout(() => {
                options.success({ success: true, message: '操作成功' });
            }, 100);
            
            return { done: () => {}, fail: () => {} };
        };
        
        // 调用AJAX功能
        PasswordManager.ajax({
            url: '/test',
            data: { test: 'data' },
            success: function(response) {
                assert.ok(response.success, '应该收到成功响应');
            }
        });
        
        await domUtils.wait(200);
        
        assert.ok(ajaxCalled, '应该调用AJAX');
        assert.equal(ajaxOptions.url, '/test', '应该使用正确的URL');
        
        // 恢复原始AJAX
        $.ajax = originalAjax;
    });
    
    it('应该显示和隐藏加载状态', async function() {
        // 显示加载状态
        PasswordManager.showLoading('测试加载中...');
        
        await domUtils.wait(100);
        
        const loadingOverlay = document.querySelector('.loading-overlay');
        assert.ok(loadingOverlay, '应该显示加载覆盖层');
        assert.ok(loadingOverlay.textContent.includes('测试加载中'), '应该显示加载消息');
        
        // 隐藏加载状态
        PasswordManager.hideLoading();
        
        await domUtils.wait(100);
        
        const hiddenOverlay = document.querySelector('.loading-overlay');
        assert.notOk(hiddenOverlay, '应该隐藏加载覆盖层');
    });
    
});

describe('用户反馈功能', function() {
    
    it('应该显示消息提示', async function() {
        // 显示成功消息
        PasswordManager.showMessage('测试成功消息', 'success');
        
        await domUtils.wait(100);
        
        const alert = document.querySelector('.message-alert');
        assert.ok(alert, '应该显示消息提示');
        assert.ok(alert.classList.contains('alert-success'), '应该使用成功样式');
        assert.ok(alert.textContent.includes('测试成功消息'), '应该显示正确的消息内容');
        
        // 清理
        if (alert) {
            alert.remove();
        }
    });
    
    it('应该显示确认对话框', async function() {
        let confirmResult = null;
        
        // 显示确认对话框
        PasswordManager.confirm('确认执行操作吗？', function() {
            confirmResult = true;
        });
        
        await domUtils.wait(100);
        
        const modal = document.querySelector('#confirmModal');
        assert.ok(modal, '应该显示确认模态框');
        assert.ok(modal.textContent.includes('确认执行操作吗'), '应该显示确认消息');
        
        // 模拟点击确认按钮
        const confirmBtn = modal.querySelector('#confirmBtn');
        if (confirmBtn) {
            userActions.click(confirmBtn);
        }
        
        await domUtils.wait(100);
        
        assert.ok(confirmResult, '应该执行确认回调');
        
        // 清理
        if (modal) {
            modal.remove();
        }
    });
    
});

describe('复制到剪贴板功能', function() {
    
    it('应该尝试复制文本到剪贴板', function() {
        // 模拟navigator.clipboard
        const originalClipboard = navigator.clipboard;
        let copiedText = null;
        
        navigator.clipboard = {
            writeText: function(text) {
                copiedText = text;
                return Promise.resolve();
            }
        };
        
        // 测试复制功能
        PasswordManager.copyToClipboard('测试文本');
        
        assert.equal(copiedText, '测试文本', '应该复制正确的文本');
        
        // 恢复原始clipboard
        navigator.clipboard = originalClipboard;
    });
    
});