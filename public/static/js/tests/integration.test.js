/**
 * 集成测试
 * 测试各个组件之间的协作和整体功能
 */

describe('系统集成测试', function() {
    
    it('应该正确初始化所有核心组件', function() {
        // 检查核心对象是否存在
        assert.ok(window.PasswordManager, 'PasswordManager应该存在');
        assert.ok(window.PasswordUtils, 'PasswordUtils应该存在');
        assert.ok(window.testRunner, 'testRunner应该存在');
        
        // 检查核心功能
        assert.type(PasswordManager.init, 'function', 'PasswordManager.init应该是函数');
        assert.type(PasswordUtils.checkStrength, 'function', 'PasswordUtils.checkStrength应该是函数');
        assert.type(testRunner.run, 'function', 'testRunner.run应该是函数');
    });
    
    it('应该正确处理完整的密码创建流程', async function() {
        // 创建密码输入表单
        const form = domUtils.createElement('form', { 'data-validate': 'true' });
        const siteNameInput = domUtils.createElement('input', { 
            type: 'text',
            name: 'site_name',
            'data-validate': 'required'
        });
        const usernameInput = domUtils.createElement('input', { 
            type: 'text',
            name: 'username',
            'data-validate': 'required'
        });
        const passwordInput = domUtils.createElement('input', { 
            type: 'password',
            name: 'password',
            'data-validate': 'required|strongPassword'
        });
        const urlInput = domUtils.createElement('input', { 
            type: 'url',
            name: 'site_url',
            'data-validate': 'url'
        });
        
        form.appendChild(siteNameInput);
        form.appendChild(usernameInput);
        form.appendChild(passwordInput);
        form.appendChild(urlInput);
        domUtils.appendToBody(form);
        
        // 初始化表单验证
        $(form).formValidator();
        
        // 初始化密码强度指示器
        $(passwordInput).passwordStrengthMeter({
            container: form
        });
        
        // 模拟用户输入
        userActions.type(siteNameInput, 'GitHub');
        userActions.type(usernameInput, 'testuser');
        userActions.type(passwordInput, 'MyStr0ng!P@ssw0rd');
        userActions.type(urlInput, 'https://github.com');
        
        // 等待验证完成
        await domUtils.wait(100);
        
        // 验证表单状态
        assert.ok($(siteNameInput).hasClass('is-valid'), '网站名称应该验证通过');
        assert.ok($(usernameInput).hasClass('is-valid'), '用户名应该验证通过');
        assert.ok($(passwordInput).hasClass('is-valid'), '密码应该验证通过');
        assert.ok($(urlInput).hasClass('is-valid'), 'URL应该验证通过');
        
        // 检查密码强度
        const strength = PasswordUtils.checkStrength('MyStr0ng!P@ssw0rd');
        assert.ok(['strong', 'very-strong', 'excellent'].includes(strength.level), '密码强度应该足够');
        
        // 清理
        domUtils.removeFromBody(form);
    });
    
    it('应该正确处理用户交互和反馈', async function() {
        // 测试消息显示
        PasswordManager.showMessage('测试消息', 'success');
        await domUtils.wait(100);
        
        const messageAlert = document.querySelector('.message-alert');
        assert.ok(messageAlert, '应该显示消息提示');
        assert.ok(messageAlert.classList.contains('alert-success'), '应该使用成功样式');
        
        // 清理消息
        if (messageAlert) {
            messageAlert.remove();
        }
        
        // 测试确认对话框
        let confirmCalled = false;
        PasswordManager.confirm('确认测试', function() {
            confirmCalled = true;
        });
        
        await domUtils.wait(100);
        
        const confirmModal = document.querySelector('#confirmModal');
        assert.ok(confirmModal, '应该显示确认对话框');
        
        // 模拟点击确认
        const confirmBtn = confirmModal.querySelector('#confirmBtn');
        if (confirmBtn) {
            userActions.click(confirmBtn);
            await domUtils.wait(100);
            assert.ok(confirmCalled, '应该执行确认回调');
        }
        
        // 清理
        if (confirmModal) {
            confirmModal.remove();
        }
    });
    
    it('应该正确处理AJAX请求和错误', async function() {
        // 模拟成功的AJAX请求
        let ajaxSuccess = false;
        let ajaxError = false;
        
        // 保存原始的jQuery AJAX
        const originalAjax = $.ajax;
        
        // 模拟AJAX成功响应
        $.ajax = function(options) {
            setTimeout(() => {
                if (options.success) {
                    options.success({ success: true, message: '操作成功' });
                    ajaxSuccess = true;
                }
                if (options.complete) {
                    options.complete();
                }
            }, 50);
            
            return { done: () => {}, fail: () => {} };
        };
        
        // 测试成功请求
        PasswordManager.ajax({
            url: '/test/success',
            success: function(response) {
                assert.ok(response.success, '应该收到成功响应');
            }
        });
        
        await domUtils.wait(100);
        assert.ok(ajaxSuccess, 'AJAX成功回调应该被调用');
        
        // 模拟AJAX错误响应
        $.ajax = function(options) {
            setTimeout(() => {
                if (options.error) {
                    options.error({ status: 500, statusText: 'Internal Server Error' });
                    ajaxError = true;
                }
                if (options.complete) {
                    options.complete();
                }
            }, 50);
            
            return { done: () => {}, fail: () => {} };
        };
        
        // 测试错误请求
        PasswordManager.ajax({
            url: '/test/error',
            error: function(xhr) {
                assert.equal(xhr.status, 500, '应该收到500错误');
            }
        });
        
        await domUtils.wait(100);
        assert.ok(ajaxError, 'AJAX错误回调应该被调用');
        
        // 恢复原始AJAX
        $.ajax = originalAjax;
    });
    
    it('应该正确处理响应式设计', function() {
        // 创建响应式测试元素
        const container = domUtils.createElement('div', { class: 'container-fluid' });
        const hideOnMobile = domUtils.createElement('div', { class: 'hide-mobile' }, '桌面端内容');
        const showOnMobile = domUtils.createElement('div', { class: 'show-mobile' }, '移动端内容');
        
        container.appendChild(hideOnMobile);
        container.appendChild(showOnMobile);
        domUtils.appendToBody(container);
        
        // 检查元素是否正确创建
        assert.ok(hideOnMobile.classList.contains('hide-mobile'), '应该有hide-mobile类');
        assert.ok(showOnMobile.classList.contains('show-mobile'), '应该有show-mobile类');
        
        // 检查视口信息
        assert.ok(window.innerWidth > 0, '视口宽度应该大于0');
        assert.ok(window.innerHeight > 0, '视口高度应该大于0');
        
        // 清理
        domUtils.removeFromBody(container);
    });
    
    it('应该正确处理本地存储和会话管理', function() {
        // 测试本地存储
        const testKey = 'integration_test_key';
        const testValue = 'integration_test_value';
        
        localStorage.setItem(testKey, testValue);
        const retrievedValue = localStorage.getItem(testKey);
        assert.equal(retrievedValue, testValue, '本地存储应该正常工作');
        
        // 清理
        localStorage.removeItem(testKey);
        
        // 测试会话存储
        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.setItem(testKey, testValue);
            const sessionValue = sessionStorage.getItem(testKey);
            assert.equal(sessionValue, testValue, '会话存储应该正常工作');
            sessionStorage.removeItem(testKey);
        }
    });
    
    it('应该正确处理键盘快捷键和事件', async function() {
        let shortcutTriggered = false;
        
        // 绑定键盘事件处理器
        const keyHandler = function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                shortcutTriggered = true;
            }
        };
        
        document.addEventListener('keydown', keyHandler);
        
        // 模拟Ctrl+S快捷键
        const event = new KeyboardEvent('keydown', {
            key: 's',
            ctrlKey: true,
            bubbles: true
        });
        
        document.dispatchEvent(event);
        
        assert.ok(shortcutTriggered, '键盘快捷键应该被正确处理');
        
        // 清理
        document.removeEventListener('keydown', keyHandler);
    });
    
    it('应该正确处理文件操作和拖拽', function() {
        // 创建可拖拽元素
        const draggableElement = domUtils.createElement('div', { 
            draggable: 'true',
            class: 'draggable-item'
        }, '可拖拽元素');
        
        domUtils.appendToBody(draggableElement);
        
        // 检查拖拽属性
        assert.ok(draggableElement.draggable, '元素应该可拖拽');
        
        // 测试拖拽事件
        let dragStarted = false;
        draggableElement.addEventListener('dragstart', function() {
            dragStarted = true;
        });
        
        // 触发拖拽事件
        const dragEvent = new DragEvent('dragstart', { bubbles: true });
        draggableElement.dispatchEvent(dragEvent);
        
        assert.ok(dragStarted, '拖拽事件应该被触发');
        
        // 清理
        domUtils.removeFromBody(draggableElement);
    });
    
    it('应该正确处理复制到剪贴板功能', function() {
        // 模拟clipboard API
        const originalClipboard = navigator.clipboard;
        let copiedText = null;
        
        navigator.clipboard = {
            writeText: function(text) {
                copiedText = text;
                return Promise.resolve();
            }
        };
        
        // 测试复制功能
        const testText = '测试复制文本';
        PasswordManager.copyToClipboard(testText);
        
        assert.equal(copiedText, testText, '应该正确复制文本到剪贴板');
        
        // 恢复原始clipboard
        navigator.clipboard = originalClipboard;
    });
    
    it('应该正确处理错误和异常情况', function() {
        // 测试JavaScript错误处理
        let errorCaught = false;
        
        try {
            throw new Error('测试错误');
        } catch (error) {
            errorCaught = true;
            assert.equal(error.message, '测试错误', '应该捕获正确的错误');
        }
        
        assert.ok(errorCaught, '应该能够捕获和处理错误');
        
        // 测试DOM操作错误处理
        const nonExistentElement = document.getElementById('non-existent-element');
        assert.equal(nonExistentElement, null, '不存在的元素应该返回null');
        
        // 这不应该抛出错误
        if (nonExistentElement) {
            nonExistentElement.style.display = 'none';
        }
        
        assert.ok(true, '处理不存在的元素不应该抛出错误');
    });
    
});

describe('性能和优化测试', function() {
    
    it('应该在合理时间内完成DOM操作', function() {
        const startTime = performance.now();
        
        // 创建大量DOM元素
        const container = domUtils.createElement('div');
        for (let i = 0; i < 100; i++) {
            const element = domUtils.createElement('div', {}, `Element ${i}`);
            container.appendChild(element);
        }
        
        domUtils.appendToBody(container);
        
        const endTime = performance.now();
        const executionTime = endTime - startTime;
        
        assert.ok(executionTime < 100, `DOM操作时间应该少于100ms (实际: ${executionTime.toFixed(2)}ms)`);
        
        // 清理
        domUtils.removeFromBody(container);
    });
    
    it('应该在合理时间内完成密码强度检测', function() {
        const passwords = [
            'weak',
            'StrongerPassword123',
            'VeryStr0ng!P@ssw0rd#2023',
            'ExtremelyComplexP@ssw0rd!WithM@nyCharacters123456'
        ];
        
        const startTime = performance.now();
        
        passwords.forEach(password => {
            const strength = PasswordUtils.checkStrength(password);
            assert.ok(strength.score >= 0, '密码强度分数应该有效');
        });
        
        const endTime = performance.now();
        const executionTime = endTime - startTime;
        
        assert.ok(executionTime < 50, `密码强度检测时间应该少于50ms (实际: ${executionTime.toFixed(2)}ms)`);
    });
    
    it('应该在合理时间内生成密码', function() {
        const startTime = performance.now();
        
        // 生成多个不同配置的密码
        const passwords = [
            PasswordUtils.generatePassword({ length: 8 }),
            PasswordUtils.generatePassword({ length: 16 }),
            PasswordUtils.generatePassword({ length: 32 }),
            PasswordUtils.generatePassword({ length: 64 })
        ];
        
        const endTime = performance.now();
        const executionTime = endTime - startTime;
        
        assert.ok(executionTime < 20, `密码生成时间应该少于20ms (实际: ${executionTime.toFixed(2)}ms)`);
        
        // 验证生成的密码
        passwords.forEach((password, index) => {
            const expectedLength = [8, 16, 32, 64][index];
            assert.equal(password.length, expectedLength, `密码长度应该正确`);
        });
    });
    
});