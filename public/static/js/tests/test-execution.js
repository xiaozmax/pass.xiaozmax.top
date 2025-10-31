/**
 * 测试执行脚本
 * 提供完整的测试执行和报告功能
 */

(function() {
    'use strict';
    
    // 测试执行器
    class TestExecutor {
        constructor() {
            this.testSuites = new Map();
            this.results = {
                total: 0,
                passed: 0,
                failed: 0,
                skipped: 0,
                suites: []
            };
            this.startTime = null;
            this.endTime = null;
        }
        
        // 注册测试套件
        registerSuite(name, tests) {
            this.testSuites.set(name, tests);
        }
        
        // 运行所有测试
        async runAllTests() {
            this.startTime = Date.now();
            this.results = {
                total: 0,
                passed: 0,
                failed: 0,
                skipped: 0,
                suites: []
            };
            
            console.log('🚀 开始执行前端功能测试...\n');
            
            for (const [suiteName, tests] of this.testSuites) {
                await this.runTestSuite(suiteName, tests);
            }
            
            this.endTime = Date.now();
            this.generateReport();
        }
        
        // 运行特定测试套件
        async runTestSuite(suiteName, tests) {
            console.group(`📋 测试套件: ${suiteName}`);
            
            const suiteResult = {
                name: suiteName,
                total: 0,
                passed: 0,
                failed: 0,
                tests: []
            };
            
            for (const test of tests) {
                const testResult = await this.runSingleTest(test);
                suiteResult.tests.push(testResult);
                suiteResult.total++;
                
                if (testResult.status === 'passed') {
                    suiteResult.passed++;
                    this.results.passed++;
                } else if (testResult.status === 'failed') {
                    suiteResult.failed++;
                    this.results.failed++;
                } else {
                    this.results.skipped++;
                }
                
                this.results.total++;
            }
            
            this.results.suites.push(suiteResult);
            console.groupEnd();
        }
        
        // 运行单个测试
        async runSingleTest(test) {
            const testResult = {
                name: test.name,
                status: 'unknown',
                error: null,
                duration: 0
            };
            
            const startTime = Date.now();
            
            try {
                await test.callback();
                testResult.status = 'passed';
                console.log(`✅ ${test.name}`);
            } catch (error) {
                testResult.status = 'failed';
                testResult.error = error.message;
                console.error(`❌ ${test.name}`);
                console.error(`   错误: ${error.message}`);
            }
            
            testResult.duration = Date.now() - startTime;
            return testResult;
        }
        
        // 生成测试报告
        generateReport() {
            const duration = this.endTime - this.startTime;
            
            console.log('\n📊 测试执行完成！');
            console.log('='.repeat(50));
            console.log(`执行时间: ${duration}ms`);
            console.log(`总测试数: ${this.results.total}`);
            console.log(`通过: ${this.results.passed} (${((this.results.passed / this.results.total) * 100).toFixed(1)}%)`);
            console.log(`失败: ${this.results.failed} (${((this.results.failed / this.results.total) * 100).toFixed(1)}%)`);
            
            if (this.results.skipped > 0) {
                console.log(`跳过: ${this.results.skipped}`);
            }
            
            // 详细套件报告
            console.log('\n📋 套件详情:');
            this.results.suites.forEach(suite => {
                const passRate = ((suite.passed / suite.total) * 100).toFixed(1);
                console.log(`  ${suite.name}: ${suite.passed}/${suite.total} (${passRate}%)`);
            });
            
            // 失败测试详情
            const failedTests = this.results.suites
                .flatMap(suite => suite.tests)
                .filter(test => test.status === 'failed');
            
            if (failedTests.length > 0) {
                console.log('\n❌ 失败的测试:');
                failedTests.forEach(test => {
                    console.log(`  • ${test.name}: ${test.error}`);
                });
            }
            
            // 性能统计
            const avgDuration = this.results.suites
                .flatMap(suite => suite.tests)
                .reduce((sum, test) => sum + test.duration, 0) / this.results.total;
            
            console.log(`\n⏱️ 平均测试时间: ${avgDuration.toFixed(2)}ms`);
            
            if (this.results.failed === 0) {
                console.log('\n🎉 所有测试通过！');
            } else {
                console.log('\n⚠️ 有测试失败，请检查代码');
            }
        }
        
        // 运行特定类型的测试
        async runTestsByType(type) {
            const typeTests = Array.from(this.testSuites.entries())
                .filter(([name]) => name.toLowerCase().includes(type.toLowerCase()));
            
            if (typeTests.length === 0) {
                console.log(`未找到类型为 "${type}" 的测试`);
                return;
            }
            
            this.startTime = Date.now();
            this.results = {
                total: 0,
                passed: 0,
                failed: 0,
                skipped: 0,
                suites: []
            };
            
            console.log(`🎯 开始执行 "${type}" 类型的测试...\n`);
            
            for (const [suiteName, tests] of typeTests) {
                await this.runTestSuite(suiteName, tests);
            }
            
            this.endTime = Date.now();
            this.generateReport();
        }
    }
    
    // 创建全局测试执行器实例
    window.testExecutor = new TestExecutor();
    
    // 自动注册现有的测试
    if (window.testRunner && window.testRunner.tests) {
        // 按测试套件分组
        const suiteGroups = new Map();
        
        window.testRunner.tests.forEach(test => {
            const suiteName = test.name.split(' - ')[0] || 'Default';
            if (!suiteGroups.has(suiteName)) {
                suiteGroups.set(suiteName, []);
            }
            suiteGroups.get(suiteName).push(test);
        });
        
        // 注册到测试执行器
        for (const [suiteName, tests] of suiteGroups) {
            window.testExecutor.registerSuite(suiteName, tests);
        }
    }
    
    // 浏览器环境检测
    class BrowserDetector {
        static detect() {
            const ua = navigator.userAgent.toLowerCase();
            const browsers = {
                chrome: /chrome/.test(ua) && !/edge/.test(ua),
                firefox: /firefox/.test(ua),
                safari: /safari/.test(ua) && !/chrome/.test(ua),
                edge: /edge/.test(ua) || /edg\//.test(ua),
                ie: /msie|trident/.test(ua)
            };
            
            const browser = Object.keys(browsers).find(b => browsers[b]) || 'unknown';
            const version = this.getVersion(ua, browser);
            
            return {
                name: browser,
                version: version,
                isMobile: /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i.test(ua),
                isTouch: 'ontouchstart' in window || navigator.maxTouchPoints > 0,
                platform: navigator.platform,
                language: navigator.language
            };
        }
        
        static getVersion(ua, browser) {
            const patterns = {
                chrome: /chrome\/(\d+)/,
                firefox: /firefox\/(\d+)/,
                safari: /version\/(\d+)/,
                edge: /edge?\/(\d+)/,
                ie: /(?:msie |rv:)(\d+)/
            };
            
            const pattern = patterns[browser];
            if (pattern) {
                const match = ua.match(pattern);
                return match ? parseInt(match[1]) : 'unknown';
            }
            
            return 'unknown';
        }
    }
    
    // 功能支持检测
    class FeatureDetector {
        static checkAll() {
            return {
                // 存储
                localStorage: this.checkLocalStorage(),
                sessionStorage: this.checkSessionStorage(),
                indexedDB: this.checkIndexedDB(),
                
                // 网络
                fetch: this.checkFetch(),
                xhr: this.checkXHR(),
                websocket: this.checkWebSocket(),
                
                // 媒体
                canvas: this.checkCanvas(),
                webgl: this.checkWebGL(),
                audio: this.checkAudio(),
                video: this.checkVideo(),
                
                // 输入
                touch: this.checkTouch(),
                geolocation: this.checkGeolocation(),
                deviceMotion: this.checkDeviceMotion(),
                
                // API
                fileAPI: this.checkFileAPI(),
                dragDrop: this.checkDragDrop(),
                historyAPI: this.checkHistoryAPI(),
                
                // CSS
                css3Transforms: this.checkCSS3Transforms(),
                css3Transitions: this.checkCSS3Transitions(),
                css3Animations: this.checkCSS3Animations(),
                flexbox: this.checkFlexbox(),
                grid: this.checkGrid()
            };
        }
        
        static checkLocalStorage() {
            try {
                const test = 'test';
                localStorage.setItem(test, test);
                localStorage.removeItem(test);
                return true;
            } catch (e) {
                return false;
            }
        }
        
        static checkSessionStorage() {
            try {
                const test = 'test';
                sessionStorage.setItem(test, test);
                sessionStorage.removeItem(test);
                return true;
            } catch (e) {
                return false;
            }
        }
        
        static checkIndexedDB() {
            return !!(window.indexedDB || window.mozIndexedDB || window.webkitIndexedDB || window.msIndexedDB);
        }
        
        static checkFetch() {
            return typeof fetch === 'function';
        }
        
        static checkXHR() {
            return typeof XMLHttpRequest === 'function';
        }
        
        static checkWebSocket() {
            return typeof WebSocket === 'function';
        }
        
        static checkCanvas() {
            const canvas = document.createElement('canvas');
            return !!(canvas.getContext && canvas.getContext('2d'));
        }
        
        static checkWebGL() {
            const canvas = document.createElement('canvas');
            try {
                return !!(canvas.getContext('webgl') || canvas.getContext('experimental-webgl'));
            } catch (e) {
                return false;
            }
        }
        
        static checkAudio() {
            return typeof Audio === 'function';
        }
        
        static checkVideo() {
            return !!document.createElement('video').canPlayType;
        }
        
        static checkTouch() {
            return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        }
        
        static checkGeolocation() {
            return !!navigator.geolocation;
        }
        
        static checkDeviceMotion() {
            return 'DeviceMotionEvent' in window;
        }
        
        static checkFileAPI() {
            return !!(window.File && window.FileReader && window.FileList && window.Blob);
        }
        
        static checkDragDrop() {
            return 'draggable' in document.createElement('div');
        }
        
        static checkHistoryAPI() {
            return !!(window.history && history.pushState);
        }
        
        static checkCSS3Transforms() {
            const div = document.createElement('div');
            return 'transform' in div.style || 'webkitTransform' in div.style || 'mozTransform' in div.style;
        }
        
        static checkCSS3Transitions() {
            const div = document.createElement('div');
            return 'transition' in div.style || 'webkitTransition' in div.style || 'mozTransition' in div.style;
        }
        
        static checkCSS3Animations() {
            const div = document.createElement('div');
            return 'animation' in div.style || 'webkitAnimation' in div.style || 'mozAnimation' in div.style;
        }
        
        static checkFlexbox() {
            const div = document.createElement('div');
            return 'flex' in div.style || 'webkitFlex' in div.style || 'msFlex' in div.style;
        }
        
        static checkGrid() {
            const div = document.createElement('div');
            return 'grid' in div.style || 'msGrid' in div.style;
        }
    }
    
    // 性能监控
    class PerformanceMonitor {
        static collect() {
            const metrics = {};
            
            // 基本性能指标
            if (window.performance && window.performance.timing) {
                const timing = window.performance.timing;
                metrics.pageLoad = {
                    domContentLoaded: timing.domContentLoadedEventEnd - timing.navigationStart,
                    loadComplete: timing.loadEventEnd - timing.navigationStart,
                    dnsLookup: timing.domainLookupEnd - timing.domainLookupStart,
                    tcpConnect: timing.connectEnd - timing.connectStart,
                    serverResponse: timing.responseEnd - timing.requestStart
                };
            }
            
            // 内存使用情况
            if (window.performance && window.performance.memory) {
                metrics.memory = {
                    used: window.performance.memory.usedJSHeapSize,
                    total: window.performance.memory.totalJSHeapSize,
                    limit: window.performance.memory.jsHeapSizeLimit
                };
            }
            
            // 导航类型
            if (window.performance && window.performance.navigation) {
                metrics.navigation = {
                    type: window.performance.navigation.type,
                    redirectCount: window.performance.navigation.redirectCount
                };
            }
            
            return metrics;
        }
        
        static benchmark(fn, iterations = 1000) {
            const start = performance.now();
            
            for (let i = 0; i < iterations; i++) {
                fn();
            }
            
            const end = performance.now();
            return {
                totalTime: end - start,
                averageTime: (end - start) / iterations,
                iterations: iterations
            };
        }
    }
    
    // 导出工具类
    window.BrowserDetector = BrowserDetector;
    window.FeatureDetector = FeatureDetector;
    window.PerformanceMonitor = PerformanceMonitor;
    
})();