/**
 * 密码工具测试
 * 测试密码强度检测和生成功能
 */

describe('密码强度检测', function() {
    
    it('应该正确检测空密码', function() {
        const result = PasswordUtils.checkStrength('');
        assert.equal(result.level, 'empty', '空密码应该返回empty级别');
        assert.equal(result.score, 0, '空密码分数应该为0');
    });
    
    it('应该正确检测弱密码', function() {
        const result = PasswordUtils.checkStrength('123456');
        assert.equal(result.level, 'very-weak', '简单数字密码应该是非常弱');
        assert.ok(result.feedback.length > 0, '应该提供改进建议');
    });
    
    it('应该正确检测中等强度密码', function() {
        const result = PasswordUtils.checkStrength('Password123');
        assert.ok(['fair', 'good'].includes(result.level), '包含大小写字母和数字的密码应该是中等强度');
        assert.ok(result.score >= 3, '中等密码分数应该大于等于3');
    });
    
    it('应该正确检测强密码', function() {
        const result = PasswordUtils.checkStrength('MyStr0ng!P@ssw0rd');
        assert.ok(['strong', 'very-strong', 'excellent'].includes(result.level), '复杂密码应该是强密码');
        assert.ok(result.score >= 5, '强密码分数应该大于等于5');
    });
    
    it('应该正确识别常见密码', function() {
        const commonPasswords = ['password', '123456', 'qwerty'];
        commonPasswords.forEach(password => {
            const result = PasswordUtils.checkStrength(password);
            assert.ok(result.details.isCommon, `${password} 应该被识别为常见密码`);
        });
    });
    
    it('应该正确计算密码熵值', function() {
        const result1 = PasswordUtils.checkStrength('abc');
        const result2 = PasswordUtils.checkStrength('AbC123!@#');
        
        assert.ok(result2.entropy > result1.entropy, '复杂密码的熵值应该更高');
        assert.type(result1.entropy, 'number', '熵值应该是数字');
    });
    
    it('应该检测密码中的字符类型', function() {
        const result = PasswordUtils.checkStrength('AbC123!@#');
        
        assert.ok(result.details.hasLowercase, '应该检测到小写字母');
        assert.ok(result.details.hasUppercase, '应该检测到大写字母');
        assert.ok(result.details.hasNumbers, '应该检测到数字');
        assert.ok(result.details.hasSpecialChars, '应该检测到特殊字符');
    });
    
});

describe('密码生成器', function() {
    
    it('应该生成指定长度的密码', function() {
        const password = PasswordUtils.generatePassword({ length: 12 });
        assert.equal(password.length, 12, '生成的密码长度应该正确');
    });
    
    it('应该根据选项包含指定字符类型', function() {
        const password = PasswordUtils.generatePassword({
            length: 20,
            includeLowercase: true,
            includeUppercase: true,
            includeNumbers: true,
            includeSymbols: true
        });
        
        assert.match(password, /[a-z]/, '应该包含小写字母');
        assert.match(password, /[A-Z]/, '应该包含大写字母');
        assert.match(password, /[0-9]/, '应该包含数字');
        assert.match(password, /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/, '应该包含特殊字符');
    });
    
    it('应该生成不同的密码', function() {
        const password1 = PasswordUtils.generatePassword({ length: 16 });
        const password2 = PasswordUtils.generatePassword({ length: 16 });
        
        assert.notEqual(password1, password2, '每次生成的密码应该不同');
    });
    
    it('应该生成多个密码', function() {
        const passwords = PasswordUtils.generateMultiplePasswords(5, { length: 10 });
        
        assert.equal(passwords.length, 5, '应该生成指定数量的密码');
        passwords.forEach(password => {
            assert.equal(password.length, 10, '每个密码长度应该正确');
        });
        
        // 检查密码是否都不相同
        const uniquePasswords = new Set(passwords);
        assert.equal(uniquePasswords.size, passwords.length, '生成的密码应该都不相同');
    });
    
    it('应该在没有选择字符类型时抛出错误', function() {
        assert.throws(() => {
            PasswordUtils.generatePassword({
                length: 10,
                includeLowercase: false,
                includeUppercase: false,
                includeNumbers: false,
                includeSymbols: false
            });
        }, '没有选择字符类型时应该抛出错误');
    });
    
});

describe('密码短语生成器', function() {
    
    it('应该生成指定单词数量的密码短语', function() {
        const passphrase = PasswordUtils.generatePassphrase(4, '-');
        const words = passphrase.split('-');
        
        assert.ok(words.length >= 4, '密码短语应该包含至少4个部分（包括数字）');
    });
    
    it('应该使用指定的分隔符', function() {
        const passphrase1 = PasswordUtils.generatePassphrase(3, '-');
        const passphrase2 = PasswordUtils.generatePassphrase(3, '_');
        
        assert.ok(passphrase1.includes('-'), '应该使用指定的分隔符');
        assert.ok(passphrase2.includes('_'), '应该使用指定的分隔符');
    });
    
    it('应该在末尾包含数字', function() {
        const passphrase = PasswordUtils.generatePassphrase(3, '-');
        assert.match(passphrase, /\d+$/, '密码短语应该以数字结尾');
    });
    
});

describe('密码泄露检查', function() {
    
    it('应该返回检查结果', async function() {
        const result = await PasswordUtils.checkIfBreached('password123');
        
        assert.type(result.isBreached, 'boolean', '应该返回布尔值表示是否泄露');
        assert.type(result.count, 'number', '应该返回数字表示泄露次数');
        
        if (result.isBreached) {
            assert.ok(result.count > 0, '如果密码已泄露，次数应该大于0');
        } else {
            assert.equal(result.count, 0, '如果密码未泄露，次数应该为0');
        }
    });
    
    it('应该正确识别常见密码为已泄露', async function() {
        const result = await PasswordUtils.checkIfBreached('123456');
        assert.ok(result.isBreached, '常见密码应该被标记为已泄露');
    });
    
});

describe('密码工具辅助函数', function() {
    
    it('应该正确识别常见密码', function() {
        assert.ok(PasswordUtils.isCommonPassword('password'), 'password应该被识别为常见密码');
        assert.ok(PasswordUtils.isCommonPassword('123456'), '123456应该被识别为常见密码');
        assert.notOk(PasswordUtils.isCommonPassword('MyUniqueP@ssw0rd!'), '复杂密码不应该被识别为常见密码');
    });
    
    it('应该正确识别弱模式', function() {
        assert.ok(PasswordUtils.hasWeakPatterns('aaaaaaa'), '重复字符应该被识别为弱模式');
        assert.ok(PasswordUtils.hasWeakPatterns('123456789'), '连续数字应该被识别为弱模式');
        assert.ok(PasswordUtils.hasWeakPatterns('qwertyuiop'), '键盘模式应该被识别为弱模式');
    });
    
    it('应该正确计算重复字符惩罚', function() {
        const penalty1 = PasswordUtils.getRepeatPenalty('abc123');
        const penalty2 = PasswordUtils.getRepeatPenalty('aaabbb111');
        
        assert.ok(penalty2 > penalty1, '更多重复字符应该有更高的惩罚');
        assert.ok(penalty2 <= 2, '惩罚不应该超过最大值');
    });
    
    it('应该正确计算密码熵值', function() {
        const entropy1 = PasswordUtils.calculateEntropy('abc');
        const entropy2 = PasswordUtils.calculateEntropy('AbC123!');
        
        assert.ok(entropy2 > entropy1, '更复杂的密码应该有更高的熵值');
        assert.type(entropy1, 'number', '熵值应该是数字');
        assert.ok(entropy1 > 0, '熵值应该大于0');
    });
    
});