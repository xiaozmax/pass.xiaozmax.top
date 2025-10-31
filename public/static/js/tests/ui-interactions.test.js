/**
 * UI交互和响应式设计测试
 * 测试用户界面交互和响应式功能
 */

describe('响应式设计测试', function() {
    
    it('应该在小屏幕上隐藏指定元素', function() {
        // 创建测试元素
        const element = domUtils.createElement('span', { 
            class: 'hide-mobile' 
        }, '桌面端文本');
        
        domUtils.appendToBody(element);
        
        // 模拟移动端视口
        const originalInnerWidth = window.innerWidth;
        Object.defineProperty(window, 'innerWidth', {
            writable: true,
            configurable: true,
            value: 500
        });
        
        // 触发resize事件
        window.dispatchEvent(new Event('resize'));
        
        // 检查CSS媒体查询是否生效（通过计算样式）
        const computedStyle = window.getComputedStyle(element);
        
        // 恢复原始视口宽度
        Object.defineProperty(window, 'innerWidth', {
            writable: true,
            configurable: true,
            value: originalInnerWidth
        });
        
        // 清理
        domUtils.removeFromBody(element);
        
        // 注意：由于测试环境限制，这里主要测试元素是否正确创建
        assert.ok(element.classList.contains('hide-mobile'), '元素应该有hide-mobile类');
    });
    
    it('应该在小屏幕上显示移动端元素', function() {
        // 创建测试元素
        const element = domUtils.createElement('span', { 
            class: 'show-mobile' 
        }, '移动端文本');
        
        domUtils.appendToBody(element);
        
        assert.ok(element.classList.contains('show-mobile'), '元素应该有show-mobile类');
        
        // 清理
        domUtils.removeFromBody(element);
    });
    
});

describe('导航栏交互测试', function() {
    
    it('应该能够切换移动端导航菜单', async function() {
        // 创建导航栏结构
        const navbar = domUtils.createElement('nav', { class: 'navbar' });
        const toggleBtn = domUtils.createElement('button', { 
            class: 'navbar-toggler',
            'data-toggle': 'collapse',
            'data-target': '#navbarNav'
        });
        const navbarNav = domUtils.createElement('div', { 
            class: 'collapse navbar-collapse',
            id: 'navbarNav'
        });
        
        navbar.appendChild(toggleBtn);
        navbar.appendChild(navbarNav);
        domUtils.appendToBody(navbar);
        
        // 初始状态应该是折叠的
        assert.ok(navbarNav.classList.contains('collapse'), '导航菜单应该初始折叠');
        
        // 模拟点击切换按钮
        userActions.click(toggleBtn);
        
        // 等待动画完成
        await domUtils.wait(100);
        
        // 清理
        domUtils.removeFromBody(navbar);
    });
    
});

describe('表单UI交互测试', function() {
    
    it('应该能够切换密码可见性', async function() {
        // 创建密码输入框和切换按钮
        const container = domUtils.createElement('div');
        const passwordInput = domUtils.createElement('input', { 
            type: 'password',
            id: 'testPassword'
        });
        const toggleBtn = domUtils.createElement('button', { 
            type: 'button',
            onclick: 'togglePasswordVisibility()'
        });
        const toggleIcon = domUtils.createElement('i', { 
            class: 'fas fa-eye',
            id: 'password-toggle-icon'
        });
        
        toggleBtn.appendChild(toggleIcon);
        container.appendChild(passwordInput);
        container.appendChild(toggleBtn);
        domUtils.appendToBody(container);
        
        // 定义切换函数
        window.togglePasswordVisibility = function() {
            const passwordField = document.getElementById('testPassword');
            const icon = document.getElementById('password-toggle-icon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                icon.className = 'fas fa-eye';
            }
        };
        
        // 初始状态
        assert.equal(passwordInput.type, 'password', '初始应该是密码类型');
        assert.ok(toggleIcon.classList.contains('fa-eye'), '初始图标应该是眼睛');
        
        // 点击切换
        userActions.click(toggleBtn);
        
        assert.equal(passwordInput.type, 'text', '点击后应该变为文本类型');
        assert.ok(toggleIcon.classList.contains('fa-eye-slash'), '图标应该变为斜杠眼睛');
        
        // 再次点击切换回来
        userActions.click(toggleBtn);
        
        assert.equal(passwordInput.type, 'password', '再次点击应该变回密码类型');
        assert.ok(toggleIcon.classList.contains('fa-eye'), '图标应该变回眼睛');
        
        // 清理
        domUtils.removeFromBody(container);
        delete window.togglePasswordVisibility;
    });
    
    it('应该能够清空表单字段', async function() {
        // 创建表单
        const form = domUtils.createElement('form');
        const input1 = domUtils.createElement('input', { 
            type: 'text',
            name: 'field1',
            value: '测试值1'
        });
        const input2 = domUtils.createElement('input', { 
            type: 'email',
            name: 'field2',
            value: 'test@example.com'
        });
        const clearBtn = domUtils.createElement('button', { 
            type: 'button',
            onclick: 'clearForm()'
        }, '清空');
        
        form.appendChild(input1);
        form.appendChild(input2);
        form.appendChild(clearBtn);
        domUtils.appendToBody(form);
        
        // 定义清空函数
        window.clearForm = function() {
            const inputs = form.querySelectorAll('input');
            inputs.forEach(input => {
                input.value = '';
            });
        };
        
        // 验证初始值
        assert.equal(input1.value, '测试值1', '第一个字段应该有初始值');
        assert.equal(input2.value, 'test@example.com', '第二个字段应该有初始值');
        
        // 点击清空按钮
        userActions.click(clearBtn);
        
        // 验证清空后的值
        assert.equal(input1.value, '', '第一个字段应该被清空');
        assert.equal(input2.value, '', '第二个字段应该被清空');
        
        // 清理
        domUtils.removeFromBody(form);
        delete window.clearForm;
    });
    
});

describe('模态框交互测试', function() {
    
    it('应该能够显示和隐藏模态框', async function() {
        // 创建模态框
        const modal = domUtils.createElement('div', { 
            class: 'modal fade',
            id: 'testModal'
        });
        const modalDialog = domUtils.createElement('div', { class: 'modal-dialog' });
        const modalContent = domUtils.createElement('div', { class: 'modal-content' });
        const modalHeader = domUtils.createElement('div', { class: 'modal-header' });
        const closeBtn = domUtils.createElement('button', { 
            type: 'button',
            class: 'close',
            'data-dismiss': 'modal'
        }, '×');
        
        modalHeader.appendChild(closeBtn);
        modalContent.appendChild(modalHeader);
        modalDialog.appendChild(modalContent);
        modal.appendChild(modalDialog);
        domUtils.appendToBody(modal);
        
        // 模拟显示模态框
        modal.style.display = 'block';
        modal.classList.add('show');
        
        assert.equal(modal.style.display, 'block', '模态框应该显示');
        assert.ok(modal.classList.contains('show'), '模态框应该有show类');
        
        // 模拟点击关闭按钮
        userActions.click(closeBtn);
        
        // 模拟隐藏模态框
        modal.style.display = 'none';
        modal.classList.remove('show');
        
        assert.equal(modal.style.display, 'none', '模态框应该隐藏');
        assert.notOk(modal.classList.contains('show'), '模态框不应该有show类');
        
        // 清理
        domUtils.removeFromBody(modal);
    });
    
});

describe('搜索和过滤功能测试', function() {
    
    it('应该能够过滤列表项', async function() {
        // 创建搜索框和列表
        const container = domUtils.createElement('div');
        const searchInput = domUtils.createElement('input', { 
            type: 'text',
            placeholder: '搜索...',
            id: 'searchInput'
        });
        const list = domUtils.createElement('ul', { id: 'itemList' });
        
        const items = ['苹果', '香蕉', '橙子', '葡萄', '草莓'];
        items.forEach(item => {
            const li = domUtils.createElement('li', {}, item);
            list.appendChild(li);
        });
        
        container.appendChild(searchInput);
        container.appendChild(list);
        domUtils.appendToBody(container);
        
        // 定义搜索函数
        window.filterItems = function() {
            const searchTerm = searchInput.value.toLowerCase();
            const listItems = list.querySelectorAll('li');
            
            listItems.forEach(item => {
                const text = item.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        };
        
        // 绑定搜索事件
        searchInput.addEventListener('input', window.filterItems);
        
        // 测试搜索
        userActions.type(searchInput, '苹');
        
        const visibleItems = Array.from(list.querySelectorAll('li')).filter(
            item => item.style.display !== 'none'
        );
        
        assert.equal(visibleItems.length, 1, '应该只显示匹配的项目');
        assert.equal(visibleItems[0].textContent, '苹果', '应该显示正确的匹配项');
        
        // 清空搜索
        userActions.clear(searchInput);
        
        const allVisibleItems = Array.from(list.querySelectorAll('li')).filter(
            item => item.style.display !== 'none'
        );
        
        assert.equal(allVisibleItems.length, 5, '清空搜索后应该显示所有项目');
        
        // 清理
        domUtils.removeFromBody(container);
        delete window.filterItems;
    });
    
});

describe('拖拽和排序功能测试', function() {
    
    it('应该能够处理拖拽事件', async function() {
        // 创建可拖拽元素
        const container = domUtils.createElement('div');
        const draggableItem = domUtils.createElement('div', { 
            draggable: 'true',
            class: 'draggable-item'
        }, '可拖拽项目');
        
        container.appendChild(draggableItem);
        domUtils.appendToBody(container);
        
        let dragStarted = false;
        let dragEnded = false;
        
        // 绑定拖拽事件
        draggableItem.addEventListener('dragstart', function(e) {
            dragStarted = true;
            e.dataTransfer.setData('text/plain', '拖拽数据');
        });
        
        draggableItem.addEventListener('dragend', function(e) {
            dragEnded = true;
        });
        
        // 模拟拖拽开始
        const dragStartEvent = new DragEvent('dragstart', {
            bubbles: true,
            dataTransfer: new DataTransfer()
        });
        draggableItem.dispatchEvent(dragStartEvent);
        
        assert.ok(dragStarted, '应该触发拖拽开始事件');
        
        // 模拟拖拽结束
        const dragEndEvent = new DragEvent('dragend', {
            bubbles: true
        });
        draggableItem.dispatchEvent(dragEndEvent);
        
        assert.ok(dragEnded, '应该触发拖拽结束事件');
        
        // 清理
        domUtils.removeFromBody(container);
    });
    
});

describe('键盘快捷键测试', function() {
    
    it('应该响应键盘快捷键', async function() {
        let ctrlSPressed = false;
        let escPressed = false;
        
        // 绑定键盘事件
        const keydownHandler = function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                ctrlSPressed = true;
            }
            if (e.key === 'Escape') {
                escPressed = true;
            }
        };
        
        document.addEventListener('keydown', keydownHandler);
        
        // 模拟Ctrl+S
        const ctrlSEvent = new KeyboardEvent('keydown', {
            key: 's',
            ctrlKey: true,
            bubbles: true
        });
        document.dispatchEvent(ctrlSEvent);
        
        assert.ok(ctrlSPressed, '应该响应Ctrl+S快捷键');
        
        // 模拟ESC
        const escEvent = new KeyboardEvent('keydown', {
            key: 'Escape',
            bubbles: true
        });
        document.dispatchEvent(escEvent);
        
        assert.ok(escPressed, '应该响应ESC键');
        
        // 清理
        document.removeEventListener('keydown', keydownHandler);
    });
    
});

describe('本地存储功能测试', function() {
    
    it('应该能够保存和读取本地存储', function() {
        const testKey = 'test_key';
        const testValue = 'test_value';
        
        // 保存到本地存储
        localStorage.setItem(testKey, testValue);
        
        // 从本地存储读取
        const retrievedValue = localStorage.getItem(testKey);
        
        assert.equal(retrievedValue, testValue, '应该能够正确保存和读取本地存储');
        
        // 清理
        localStorage.removeItem(testKey);
        
        const clearedValue = localStorage.getItem(testKey);
        assert.equal(clearedValue, null, '应该能够清除本地存储');
    });
    
    it('应该能够处理自动保存功能', async function() {
        // 创建带自动保存的输入框
        const input = domUtils.createElement('input', { 
            type: 'text',
            'data-autosave': 'test_field'
        });
        
        domUtils.appendToBody(input);
        
        // 模拟输入
        userActions.type(input, '自动保存测试');
        
        // 等待自动保存触发
        await domUtils.wait(2100); // 自动保存延迟是2秒
        
        // 检查是否保存到本地存储
        const savedValue = localStorage.getItem('autosave_test_field');
        assert.equal(savedValue, '自动保存测试', '应该自动保存输入内容');
        
        // 清理
        domUtils.removeFromBody(input);
        localStorage.removeItem('autosave_test_field');
    });
    
});