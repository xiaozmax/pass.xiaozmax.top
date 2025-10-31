/**
 * 简单的前端测试运行器
 * 用于测试JavaScript功能和用户交互
 */

(function() {
    'use strict';
    
    // 测试框架
    class TestRunner {
        constructor() {
            this.tests = [];
            this.results = {
                passed: 0,
                failed: 0,
                total: 0
            };
            this.currentSuite = null;
        }
        
        // 创建测试套件
        describe(suiteName, callback) {
            this.currentSuite = suiteName;
            console.group(`📋 测试套件: ${suiteName}`);
            callback();
            console.groupEnd();
            this.currentSuite = null;
        }
        
        // 创建测试用例
        it(testName, callback) {
            const fullName = this.currentSuite ? `${this.currentSuite} - ${testName}` : testName;
            this.tests.push({
                name: fullName,
                callback: callback
            });
        }
        
        // 运行所有测试
        async run() {
            console.log('🚀 开始运行前端测试...\n');
            
            for (const test of this.tests) {
                try {
                    await test.callback();
                    this.results.passed++;
                    console.log(`✅ ${test.name}`);
                } catch (error) {
                    this.results.failed++;
                    console.error(`❌ ${test.name}`);
                    console.error(`   错误: ${error.message}`);
                }
                this.results.total++;
            }
            
            this.printResults();
        }
        
        // 打印测试结果
        printResults() {
            console.log('\n📊 测试结果:');
            console.log(`总计: ${this.results.total}`);
            console.log(`通过: ${this.results.passed}`);
            console.log(`失败: ${this.results.failed}`);
            
            if (this.results.failed === 0) {
                console.log('🎉 所有测试通过！');
            } else {
                console.log('⚠️ 有测试失败，请检查代码');
            }
        }
    }
    
    // 断言函数
    const assert = {
        // 相等断言
        equal(actual, expected, message = '') {
            if (actual !== expected) {
                throw new Error(`${message} - 期望: ${expected}, 实际: ${actual}`);
            }
        },
        
        // 不相等断言
        notEqual(actual, expected, message = '') {
            if (actual === expected) {
                throw new Error(`${message} - 期望不等于: ${expected}, 实际: ${actual}`);
            }
        },
        
        // 真值断言
        ok(value, message = '') {
            if (!value) {
                throw new Error(`${message} - 期望真值, 实际: ${value}`);
            }
        },
        
        // 假值断言
        notOk(value, message = '') {
            if (value) {
                throw new Error(`${message} - 期望假值, 实际: ${value}`);
            }
        },
        
        // 包含断言
        includes(array, item, message = '') {
            if (!array.includes(item)) {
                throw new Error(`${message} - 数组不包含: ${item}`);
            }
        },
        
        // 类型断言
        type(value, expectedType, message = '') {
            const actualType = typeof value;
            if (actualType !== expectedType) {
                throw new Error(`${message} - 期望类型: ${expectedType}, 实际类型: ${actualType}`);
            }
        },
        
        // 长度断言
        length(value, expectedLength, message = '') {
            if (value.length !== expectedLength) {
                throw new Error(`${message} - 期望长度: ${expectedLength}, 实际长度: ${value.length}`);
            }
        },
        
        // 正则表达式断言
        match(value, regex, message = '') {
            if (!regex.test(value)) {
                throw new Error(`${message} - 值不匹配正则表达式: ${regex}`);
            }
        },
        
        // 抛出异常断言
        throws(callback, message = '') {
            try {
                callback();
                throw new Error(`${message} - 期望抛出异常，但没有抛出`);
            } catch (error) {
                // 期望的行为
            }
        }
    };
    
    // DOM 测试工具
    const domUtils = {
        // 创建测试元素
        createElement(tag, attributes = {}, content = '') {
            const element = document.createElement(tag);
            Object.keys(attributes).forEach(key => {
                element.setAttribute(key, attributes[key]);
            });
            if (content) {
                element.innerHTML = content;
            }
            return element;
        },
        
        // 添加到DOM
        appendToBody(element) {
            document.body.appendChild(element);
            return element;
        },
        
        // 从DOM移除
        removeFromBody(element) {
            if (element.parentNode) {
                element.parentNode.removeChild(element);
            }
        },
        
        // 触发事件
        triggerEvent(element, eventType, eventData = {}) {
            const event = new Event(eventType, { bubbles: true });
            Object.keys(eventData).forEach(key => {
                event[key] = eventData[key];
            });
            element.dispatchEvent(event);
        },
        
        // 等待元素出现
        waitForElement(selector, timeout = 5000) {
            return new Promise((resolve, reject) => {
                const startTime = Date.now();
                
                function check() {
                    const element = document.querySelector(selector);
                    if (element) {
                        resolve(element);
                    } else if (Date.now() - startTime > timeout) {
                        reject(new Error(`元素 ${selector} 在 ${timeout}ms 内未出现`));
                    } else {
                        setTimeout(check, 100);
                    }
                }
                
                check();
            });
        },
        
        // 等待一段时间
        wait(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        }
    };
    
    // 模拟用户交互
    const userActions = {
        // 点击元素
        click(element) {
            domUtils.triggerEvent(element, 'click');
        },
        
        // 输入文本
        type(element, text) {
            element.value = text;
            domUtils.triggerEvent(element, 'input');
            domUtils.triggerEvent(element, 'change');
        },
        
        // 清空输入
        clear(element) {
            element.value = '';
            domUtils.triggerEvent(element, 'input');
            domUtils.triggerEvent(element, 'change');
        },
        
        // 选择下拉选项
        select(selectElement, value) {
            selectElement.value = value;
            domUtils.triggerEvent(selectElement, 'change');
        },
        
        // 提交表单
        submit(formElement) {
            domUtils.triggerEvent(formElement, 'submit');
        }
    };
    
    // 导出到全局
    window.TestRunner = TestRunner;
    window.assert = assert;
    window.domUtils = domUtils;
    window.userActions = userActions;
    
    // 创建全局测试实例
    window.testRunner = new TestRunner();
    window.describe = window.testRunner.describe.bind(window.testRunner);
    window.it = window.testRunner.it.bind(window.testRunner);
    
})();