/**
 * 密码强度检测和生成器工具
 * 提供密码强度分析、安全密码生成和相关工具函数
 */

(function($) {
    'use strict';
    
    // 密码工具类
    class PasswordUtils {
        constructor() {
            this.commonPasswords = [
                '123456', 'password', '123456789', '12345678', '12345', '1234567', 
                '1234567890', 'qwerty', 'abc123', 'password123', '111111', '123123',
                'admin', 'root', 'user', 'test', 'guest', 'welcome', 'login',
                'qwertyuiop', 'asdfghjkl', 'zxcvbnm', '000000', '888888', '666666'
            ];
            
            this.weakPatterns = [
                /^(.)\1+$/, // 重复字符
                /^(012|123|234|345|456|567|678|789|890|987|876|765|654|543|432|321|210)+/,
                /^(abc|bcd|cde|def|efg|fgh|ghi|hij|ijk|jkl|klm|lmn|mno|nop|opq|pqr|qrs|rst|stu|tuv|uvw|vwx|wxy|xyz)+/i,
                /^(qwe|wer|ert|rty|tyu|yui|uio|iop|asd|sdf|dfg|fgh|ghj|hjk|jkl|zxc|xcv|cvb|vbn|bnm)+/i
            ];
        }
        
        /**
         * 检查密码强度
         * @param {string} password - 要检查的密码
         * @returns {Object} 包含强度信息的对象
         */
        checkStrength(password) {
            if (!password) {
                return {
                    score: 0,
                    level: 'empty',
                    text: '请输入密码',
                    color: '#6c757d',
                    percentage: 0,
                    feedback: ['请输入密码'],
                    entropy: 0
                };
            }
            
            let score = 0;
            let feedback = [];
            let bonusPoints = 0;
            
            // 基础长度检查
            if (password.length >= 8) {
                score += 1;
            } else {
                feedback.push(`至少需要8个字符（当前${password.length}个）`);
            }
            
            if (password.length >= 12) {
                score += 1;
                bonusPoints += 0.5;
            }
            
            if (password.length >= 16) {
                bonusPoints += 0.5;
            }
            
            // 字符类型检查
            const hasLowercase = /[a-z]/.test(password);
            const hasUppercase = /[A-Z]/.test(password);
            const hasNumbers = /[0-9]/.test(password);
            const hasSpecialChars = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(password);
            const hasUnicode = /[^\x00-\x7F]/.test(password);
            
            if (hasLowercase) {
                score += 1;
            } else {
                feedback.push('包含小写字母');
            }
            
            if (hasUppercase) {
                score += 1;
            } else {
                feedback.push('包含大写字母');
            }
            
            if (hasNumbers) {
                score += 1;
            } else {
                feedback.push('包含数字');
            }
            
            if (hasSpecialChars) {
                score += 1;
                bonusPoints += 0.5;
            } else {
                feedback.push('包含特殊字符');
            }
            
            if (hasUnicode) {
                bonusPoints += 0.5;
            }
            
            // 常见密码检查
            if (this.isCommonPassword(password)) {
                score = Math.max(0, score - 3);
                feedback.unshift('避免使用常见密码');
            }
            
            // 弱模式检查
            if (this.hasWeakPatterns(password)) {
                score = Math.max(0, score - 2);
                feedback.unshift('避免使用简单的重复或连续字符');
            }
            
            // 重复字符检查
            const repeatPenalty = this.getRepeatPenalty(password);
            score = Math.max(0, score - repeatPenalty);
            if (repeatPenalty > 0) {
                feedback.push('减少重复字符的使用');
            }
            
            // 字典词汇检查
            if (this.containsDictionaryWords(password)) {
                score = Math.max(0, score - 1);
                feedback.push('避免使用常见词汇');
            }
            
            // 应用奖励分数
            score += bonusPoints;
            
            // 计算熵值
            const entropy = this.calculateEntropy(password);
            
            // 确定强度等级
            const strengthInfo = this.getStrengthLevel(score, entropy);
            
            return {
                score: Math.round(score * 10) / 10,
                level: strengthInfo.level,
                text: strengthInfo.text,
                color: strengthInfo.color,
                percentage: Math.min(100, Math.round((score / 8) * 100)),
                feedback: feedback,
                entropy: Math.round(entropy * 10) / 10,
                details: {
                    length: password.length,
                    hasLowercase,
                    hasUppercase,
                    hasNumbers,
                    hasSpecialChars,
                    hasUnicode,
                    isCommon: this.isCommonPassword(password),
                    hasWeakPatterns: this.hasWeakPatterns(password)
                }
            };
        }
        
        /**
         * 检查是否为常见密码
         */
        isCommonPassword(password) {
            const lower = password.toLowerCase();
            return this.commonPasswords.includes(lower) || 
                   this.commonPasswords.some(common => lower.includes(common));
        }
        
        /**
         * 检查是否包含弱模式
         */
        hasWeakPatterns(password) {
            return this.weakPatterns.some(pattern => pattern.test(password));
        }
        
        /**
         * 计算重复字符惩罚
         */
        getRepeatPenalty(password) {
            const chars = password.split('');
            const charCount = {};
            
            chars.forEach(char => {
                charCount[char] = (charCount[char] || 0) + 1;
            });
            
            let penalty = 0;
            Object.values(charCount).forEach(count => {
                if (count > 2) {
                    penalty += (count - 2) * 0.5;
                }
            });
            
            return Math.min(penalty, 2); // 最大惩罚2分
        }
        
        /**
         * 检查是否包含字典词汇
         */
        containsDictionaryWords(password) {
            const commonWords = [
                'love', 'hate', 'good', 'bad', 'nice', 'cool', 'hot', 'cold',
                'big', 'small', 'fast', 'slow', 'happy', 'sad', 'angry', 'calm',
                'red', 'blue', 'green', 'black', 'white', 'yellow', 'orange',
                'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday',
                'january', 'february', 'march', 'april', 'may', 'june',
                'july', 'august', 'september', 'october', 'november', 'december'
            ];
            
            const lower = password.toLowerCase();
            return commonWords.some(word => lower.includes(word));
        }
        
        /**
         * 计算密码熵值
         */
        calculateEntropy(password) {
            let charsetSize = 0;
            
            if (/[a-z]/.test(password)) charsetSize += 26;
            if (/[A-Z]/.test(password)) charsetSize += 26;
            if (/[0-9]/.test(password)) charsetSize += 10;
            if (/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(password)) charsetSize += 32;
            if (/[^\x00-\x7F]/.test(password)) charsetSize += 100; // 估算Unicode字符
            
            return password.length * Math.log2(charsetSize);
        }
        
        /**
         * 获取强度等级信息
         */
        getStrengthLevel(score, entropy) {
            if (score >= 7 && entropy >= 60) {
                return { level: 'excellent', text: '极强', color: '#155724' };
            } else if (score >= 6 && entropy >= 50) {
                return { level: 'very-strong', text: '非常强', color: '#28a745' };
            } else if (score >= 5 && entropy >= 40) {
                return { level: 'strong', text: '强', color: '#20c997' };
            } else if (score >= 4 && entropy >= 30) {
                return { level: 'good', text: '良好', color: '#17a2b8' };
            } else if (score >= 3 && entropy >= 25) {
                return { level: 'fair', text: '一般', color: '#ffc107' };
            } else if (score >= 2) {
                return { level: 'weak', text: '弱', color: '#fd7e14' };
            } else {
                return { level: 'very-weak', text: '非常弱', color: '#dc3545' };
            }
        }
        
        /**
         * 生成安全密码
         * @param {Object} options - 生成选项
         * @returns {string} 生成的密码
         */
        generatePassword(options = {}) {
            const defaults = {
                length: 16,
                includeLowercase: true,
                includeUppercase: true,
                includeNumbers: true,
                includeSymbols: true,
                excludeSimilar: true,
                excludeAmbiguous: true,
                minOfEachType: true,
                customChars: ''
            };
            
            const settings = Object.assign(defaults, options);
            
            let charset = '';
            let requiredChars = [];
            
            // 构建字符集
            if (settings.includeLowercase) {
                const lowercase = settings.excludeSimilar ? 
                    'abcdefghjkmnpqrstuvwxyz' : 'abcdefghijklmnopqrstuvwxyz';
                charset += lowercase;
                if (settings.minOfEachType) {
                    requiredChars.push(this.getRandomChar(lowercase));
                }
            }
            
            if (settings.includeUppercase) {
                const uppercase = settings.excludeSimilar ? 
                    'ABCDEFGHJKMNPQRSTUVWXYZ' : 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                charset += uppercase;
                if (settings.minOfEachType) {
                    requiredChars.push(this.getRandomChar(uppercase));
                }
            }
            
            if (settings.includeNumbers) {
                const numbers = settings.excludeSimilar ? '23456789' : '0123456789';
                charset += numbers;
                if (settings.minOfEachType) {
                    requiredChars.push(this.getRandomChar(numbers));
                }
            }
            
            if (settings.includeSymbols) {
                const symbols = settings.excludeAmbiguous ? 
                    '!@#$%^&*()_+-=[]{}|;:,.<>?' : 
                    '!@#$%^&*()_+-=[]{}|;:,.<>?~`"\'\\/ ';
                charset += symbols;
                if (settings.minOfEachType) {
                    requiredChars.push(this.getRandomChar(symbols));
                }
            }
            
            if (settings.customChars) {
                charset += settings.customChars;
            }
            
            if (!charset) {
                throw new Error('至少需要选择一种字符类型');
            }
            
            // 生成密码
            let password = '';
            
            // 首先添加必需的字符类型
            requiredChars.forEach(char => {
                password += char;
            });
            
            // 填充剩余长度
            for (let i = password.length; i < settings.length; i++) {
                password += this.getRandomChar(charset);
            }
            
            // 打乱字符顺序
            password = this.shuffleString(password);
            
            // 验证生成的密码是否符合要求
            if (settings.minOfEachType && !this.validatePassword(password, settings)) {
                return this.generatePassword(options); // 递归重新生成
            }
            
            return password;
        }
        
        /**
         * 获取随机字符
         */
        getRandomChar(charset) {
            return charset.charAt(Math.floor(Math.random() * charset.length));
        }
        
        /**
         * 打乱字符串
         */
        shuffleString(str) {
            const array = str.split('');
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
            return array.join('');
        }
        
        /**
         * 验证密码是否符合生成要求
         */
        validatePassword(password, settings) {
            if (settings.includeLowercase && !/[a-z]/.test(password)) return false;
            if (settings.includeUppercase && !/[A-Z]/.test(password)) return false;
            if (settings.includeNumbers && !/[0-9]/.test(password)) return false;
            if (settings.includeSymbols && !/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(password)) return false;
            return true;
        }
        
        /**
         * 生成多个密码选项
         */
        generateMultiplePasswords(count = 5, options = {}) {
            const passwords = [];
            for (let i = 0; i < count; i++) {
                passwords.push(this.generatePassword(options));
            }
            return passwords;
        }
        
        /**
         * 检查密码是否被泄露（模拟功能）
         */
        async checkIfBreached(password) {
            // 这里应该调用真实的密码泄露检查API，如HaveIBeenPwned
            // 为了演示，我们只检查常见密码
            return new Promise((resolve) => {
                setTimeout(() => {
                    const isBreached = this.isCommonPassword(password);
                    resolve({
                        isBreached,
                        count: isBreached ? Math.floor(Math.random() * 1000000) + 1000 : 0
                    });
                }, 500);
            });
        }
        
        /**
         * 生成密码短语
         */
        generatePassphrase(wordCount = 4, separator = '-') {
            const words = [
                'apple', 'banana', 'cherry', 'dragon', 'elephant', 'forest', 'guitar', 'house',
                'island', 'jungle', 'kitchen', 'laptop', 'mountain', 'notebook', 'ocean', 'piano',
                'queen', 'rainbow', 'sunset', 'tiger', 'umbrella', 'village', 'window', 'yellow',
                'zebra', 'bridge', 'castle', 'diamond', 'engine', 'flower', 'garden', 'hammer',
                'iceberg', 'jacket', 'keyboard', 'lighthouse', 'mirror', 'network', 'orange', 'pencil',
                'question', 'rocket', 'silver', 'thunder', 'universe', 'victory', 'wizard', 'crystal'
            ];
            
            const selectedWords = [];
            for (let i = 0; i < wordCount; i++) {
                const randomIndex = Math.floor(Math.random() * words.length);
                selectedWords.push(words[randomIndex]);
            }
            
            // 随机大写一些单词
            const passphrase = selectedWords.map(word => {
                if (Math.random() > 0.5) {
                    return word.charAt(0).toUpperCase() + word.slice(1);
                }
                return word;
            }).join(separator);
            
            // 添加随机数字
            const randomNum = Math.floor(Math.random() * 999) + 1;
            return passphrase + separator + randomNum;
        }
    }
    
    // 创建全局实例
    window.PasswordUtils = new PasswordUtils();
    
    // jQuery插件：密码强度指示器
    $.fn.passwordStrengthMeter = function(options) {
        const defaults = {
            showText: true,
            showProgress: true,
            showFeedback: true,
            showEntropy: false,
            container: null,
            onUpdate: null
        };
        
        const settings = $.extend(defaults, options);
        
        return this.each(function() {
            const $input = $(this);
            const $container = settings.container ? $(settings.container) : $input.parent();
            
            // 创建强度指示器HTML
            const meterHtml = `
                <div class="password-strength-meter mt-2">
                    ${settings.showProgress ? `
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar" role="progressbar" style="transition: all 0.3s ease;"></div>
                        </div>
                    ` : ''}
                    ${settings.showText ? '<div class="strength-text small"></div>' : ''}
                    ${settings.showEntropy ? '<div class="entropy-text small text-muted"></div>' : ''}
                    ${settings.showFeedback ? '<div class="feedback-list mt-1"></div>' : ''}
                </div>
            `;
            
            $container.append(meterHtml);
            
            const $meter = $container.find('.password-strength-meter');
            const $progressBar = $meter.find('.progress-bar');
            const $strengthText = $meter.find('.strength-text');
            const $entropyText = $meter.find('.entropy-text');
            const $feedbackList = $meter.find('.feedback-list');
            
            // 更新强度显示
            function updateStrength() {
                const password = $input.val();
                const strength = PasswordUtils.checkStrength(password);
                
                // 更新进度条
                if (settings.showProgress) {
                    $progressBar
                        .css('width', strength.percentage + '%')
                        .css('background-color', strength.color)
                        .attr('aria-valuenow', strength.percentage);
                }
                
                // 更新文本
                if (settings.showText) {
                    $strengthText
                        .text(`密码强度: ${strength.text} (${strength.score}/8)`)
                        .css('color', strength.color);
                }
                
                // 更新熵值
                if (settings.showEntropy) {
                    $entropyText.text(`熵值: ${strength.entropy} bits`);
                }
                
                // 更新反馈
                if (settings.showFeedback && strength.feedback.length > 0) {
                    const feedbackHtml = strength.feedback
                        .map(feedback => `<small class="text-muted d-block">• ${feedback}</small>`)
                        .join('');
                    $feedbackList.html(feedbackHtml);
                } else {
                    $feedbackList.empty();
                }
                
                // 回调函数
                if (typeof settings.onUpdate === 'function') {
                    settings.onUpdate(strength);
                }
            }
            
            // 绑定事件
            $input.on('input keyup', updateStrength);
            
            // 初始检查
            if ($input.val()) {
                updateStrength();
            }
        });
    };
    
    // jQuery插件：密码生成器
    $.fn.passwordGenerator = function(options) {
        const defaults = {
            targetInput: null,
            showOptions: true,
            showPreview: true,
            generateCount: 5
        };
        
        const settings = $.extend(defaults, options);
        
        return this.each(function() {
            const $trigger = $(this);
            const $targetInput = settings.targetInput ? $(settings.targetInput) : $trigger.siblings('input[type="password"]').first();
            
            $trigger.on('click', function() {
                showPasswordGeneratorModal($targetInput, settings);
            });
        });
    };
    
    // 显示密码生成器模态框
    function showPasswordGeneratorModal($targetInput, settings) {
        const modalHtml = `
            <div class="modal fade" id="passwordGeneratorModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-magic"></i> 密码生成器
                            </h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>生成选项</h6>
                                    <div class="form-group">
                                        <label>密码长度: <span id="lengthValue">16</span></label>
                                        <input type="range" class="form-control-range" id="passwordLength" 
                                               min="8" max="64" value="16">
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="includeLowercase" checked>
                                        <label class="form-check-label">小写字母 (a-z)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="includeUppercase" checked>
                                        <label class="form-check-label">大写字母 (A-Z)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="includeNumbers" checked>
                                        <label class="form-check-label">数字 (0-9)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="includeSymbols" checked>
                                        <label class="form-check-label">特殊字符 (!@#$%)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="excludeSimilar" checked>
                                        <label class="form-check-label">排除相似字符 (0oO1lI)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="excludeAmbiguous">
                                        <label class="form-check-label">排除歧义字符</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6>生成的密码</h6>
                                    <div id="generatedPasswords"></div>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-primary btn-sm" id="generatePasswords">
                                            <i class="fas fa-refresh"></i> 重新生成
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" id="generatePassphrase">
                                            <i class="fas fa-quote-left"></i> 生成密码短语
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">取消</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // 移除现有模态框
        $('#passwordGeneratorModal').remove();
        
        // 添加新模态框
        $('body').append(modalHtml);
        
        const $modal = $('#passwordGeneratorModal');
        
        // 绑定事件
        $modal.find('#passwordLength').on('input', function() {
            $modal.find('#lengthValue').text($(this).val());
        });
        
        $modal.find('#generatePasswords').on('click', generatePasswords);
        $modal.find('#generatePassphrase').on('click', generatePassphrase);
        
        // 生成密码函数
        function generatePasswords() {
            const options = {
                length: parseInt($modal.find('#passwordLength').val()),
                includeLowercase: $modal.find('#includeLowercase').is(':checked'),
                includeUppercase: $modal.find('#includeUppercase').is(':checked'),
                includeNumbers: $modal.find('#includeNumbers').is(':checked'),
                includeSymbols: $modal.find('#includeSymbols').is(':checked'),
                excludeSimilar: $modal.find('#excludeSimilar').is(':checked'),
                excludeAmbiguous: $modal.find('#excludeAmbiguous').is(':checked')
            };
            
            try {
                const passwords = PasswordUtils.generateMultiplePasswords(5, options);
                displayPasswords(passwords);
            } catch (error) {
                alert(error.message);
            }
        }
        
        // 生成密码短语函数
        function generatePassphrase() {
            const passphrases = [];
            for (let i = 0; i < 5; i++) {
                passphrases.push(PasswordUtils.generatePassphrase());
            }
            displayPasswords(passphrases);
        }
        
        // 显示密码列表
        function displayPasswords(passwords) {
            const $container = $modal.find('#generatedPasswords');
            $container.empty();
            
            passwords.forEach((password, index) => {
                const strength = PasswordUtils.checkStrength(password);
                const passwordHtml = `
                    <div class="password-option mb-2 p-2 border rounded">
                        <div class="d-flex justify-content-between align-items-center">
                            <code class="password-text" style="font-size: 14px; word-break: break-all;">${password}</code>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary copy-password" 
                                        data-password="${password}" title="复制">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <button type="button" class="btn btn-outline-success use-password" 
                                        data-password="${password}" title="使用">
                                    <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mt-1">
                            <small class="text-muted">
                                强度: <span style="color: ${strength.color}">${strength.text}</span>
                                | 长度: ${password.length}
                                | 熵值: ${strength.entropy} bits
                            </small>
                        </div>
                    </div>
                `;
                $container.append(passwordHtml);
            });
            
            // 绑定复制和使用事件
            $container.find('.copy-password').on('click', function() {
                const password = $(this).data('password');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(password);
                    $(this).html('<i class="fas fa-check"></i>').addClass('btn-success').removeClass('btn-outline-primary');
                    setTimeout(() => {
                        $(this).html('<i class="fas fa-copy"></i>').removeClass('btn-success').addClass('btn-outline-primary');
                    }, 1000);
                }
            });
            
            $container.find('.use-password').on('click', function() {
                const password = $(this).data('password');
                $targetInput.val(password).trigger('input');
                $modal.modal('hide');
            });
        }
        
        // 显示模态框并初始生成密码
        $modal.modal('show');
        generatePasswords();
    }
    
})(jQuery);