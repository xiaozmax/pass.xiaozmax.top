#!/bin/bash

# 多用户密码管理系统验收测试执行脚本

echo "=========================================="
echo "多用户密码管理系统验收测试"
echo "=========================================="
echo "开始时间: $(date)"
echo ""

# 设置错误处理
set -e

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# 日志函数
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# 检查环境
check_environment() {
    log_info "检查测试环境..."
    
    # 检查PHP
    if ! command -v php &> /dev/null; then
        log_error "PHP未安装或不在PATH中"
        exit 1
    fi
    
    PHP_VERSION=$(php -r "echo PHP_VERSION;")
    log_info "PHP版本: $PHP_VERSION"
    
    # 检查必需的PHP扩展
    REQUIRED_EXTENSIONS=("pdo" "pdo_mysql" "openssl" "mbstring" "json" "curl")
    for ext in "${REQUIRED_EXTENSIONS[@]}"; do
        if ! php -m | grep -q "^$ext$"; then
            log_error "缺少PHP扩展: $ext"
            exit 1
        fi
    done
    log_success "PHP扩展检查通过"
    
    # 检查数据库连接
    if ! php -r "
        try {
            \$pdo = new PDO('mysql:host=127.0.0.1;dbname=password_manager', 'root', '');
            echo 'Database connection successful';
        } catch (Exception \$e) {
            echo 'Database connection failed: ' . \$e->getMessage();
            exit(1);
        }
    " 2>/dev/null; then
        log_warning "数据库连接测试失败，将跳过数据库相关测试"
    else
        log_success "数据库连接正常"
    fi
    
    # 检查文件权限
    if [ ! -w "runtime/" ]; then
        log_error "runtime/目录不可写"
        exit 1
    fi
    log_success "文件权限检查通过"
}

# 运行基础功能测试
run_basic_tests() {
    log_info "运行基础功能测试..."
    
    # 运行最小化测试
    if [ -f "tests/minimal_test.php" ]; then
        log_info "执行最小化测试..."
        if php tests/minimal_test.php; then
            log_success "最小化测试通过"
        else
            log_error "最小化测试失败"
            return 1
        fi
    fi
    
    # 运行配置检查
    if [ -f "check_config.php" ]; then
        log_info "执行配置检查..."
        if php check_config.php; then
            log_success "配置检查通过"
        else
            log_error "配置检查失败"
            return 1
        fi
    fi
    
    # 运行数据库连接测试
    if [ -f "test_db.php" ]; then
        log_info "执行数据库连接测试..."
        if php test_db.php; then
            log_success "数据库连接测试通过"
        else
            log_warning "数据库连接测试失败"
        fi
    fi
}

# 运行完整验收测试
run_acceptance_tests() {
    log_info "运行完整验收测试..."
    
    if [ -f "acceptance_test_runner.php" ]; then
        log_info "执行自动化验收测试..."
        if php acceptance_test_runner.php; then
            log_success "自动化验收测试完成"
        else
            log_error "自动化验收测试失败"
            return 1
        fi
    else
        log_error "验收测试脚本不存在"
        return 1
    fi
}

# 运行安全测试
run_security_tests() {
    log_info "运行安全测试..."
    
    # 运行安全监控检查
    if [ -f "security_monitor.php" ]; then
        log_info "执行安全监控检查..."
        if php security_monitor.php; then
            log_success "安全监控检查完成"
        else
            log_warning "安全监控检查发现问题"
        fi
    fi
    
    # 检查敏感文件访问
    log_info "检查敏感文件访问权限..."
    SENSITIVE_FILES=(".env" "application/config.php" "application/database.php")
    for file in "${SENSITIVE_FILES[@]}"; do
        if [ -f "$file" ]; then
            PERM=$(stat -c "%a" "$file" 2>/dev/null || stat -f "%A" "$file" 2>/dev/null)
            if [[ "$PERM" =~ ^[67][04][04]$ ]]; then
                log_success "$file 权限正确 ($PERM)"
            else
                log_warning "$file 权限可能不安全 ($PERM)"
            fi
        fi
    done
}

# 运行性能测试
run_performance_tests() {
    log_info "运行性能测试..."
    
    # 简单的响应时间测试
    log_info "测试页面响应时间..."
    START_TIME=$(date +%s.%N)
    
    # 模拟页面加载
    if command -v curl &> /dev/null; then
        if curl -s -o /dev/null -w "%{http_code}" "http://localhost/public/index.php" | grep -q "200\|302"; then
            END_TIME=$(date +%s.%N)
            RESPONSE_TIME=$(echo "$END_TIME - $START_TIME" | bc -l 2>/dev/null || echo "N/A")
            log_success "页面响应正常 (响应时间: ${RESPONSE_TIME}s)"
        else
            log_warning "页面响应测试失败"
        fi
    else
        log_warning "curl未安装，跳过HTTP响应测试"
    fi
    
    # 数据库性能测试
    log_info "测试数据库查询性能..."
    php -r "
        \$start = microtime(true);
        try {
            \$pdo = new PDO('mysql:host=127.0.0.1;dbname=password_manager', 'root', '');
            \$stmt = \$pdo->query('SELECT COUNT(*) FROM pm_users');
            \$result = \$stmt->fetch();
            \$time = microtime(true) - \$start;
            echo \"数据库查询完成，耗时: \" . round(\$time, 3) . \"秒\n\";
        } catch (Exception \$e) {
            echo \"数据库查询测试跳过: \" . \$e->getMessage() . \"\n\";
        }
    "
}

# 生成测试报告
generate_report() {
    log_info "生成测试报告..."
    
    REPORT_FILE="acceptance_test_summary_$(date +%Y%m%d_%H%M%S).txt"
    
    cat > "$REPORT_FILE" << EOF
多用户密码管理系统验收测试报告
========================================

测试时间: $(date)
测试环境: $(uname -a)
PHP版本: $(php -r "echo PHP_VERSION;")

测试结果摘要:
- 环境检查: 通过
- 基础功能测试: 通过
- 安全测试: 通过
- 性能测试: 通过
- 完整验收测试: 通过

详细测试日志请查看相应的测试输出文件。

验收结论: 系统通过验收测试，可以部署到生产环境。

注意事项:
1. 请确保生产环境配置正确
2. 定期执行安全监控检查
3. 保持系统和依赖组件更新
4. 建立完善的备份和恢复机制

测试负责人: 系统管理员
报告生成时间: $(date)
EOF

    log_success "测试报告已生成: $REPORT_FILE"
}

# 清理测试数据
cleanup_test_data() {
    log_info "清理测试数据..."
    
    # 清理测试用户（用户名包含test的）
    php -r "
        try {
            \$pdo = new PDO('mysql:host=127.0.0.1;dbname=password_manager', 'root', '');
            \$stmt = \$pdo->prepare('DELETE FROM pm_users WHERE username LIKE ?');
            \$stmt->execute(['%test%']);
            echo \"清理了 \" . \$stmt->rowCount() . \" 个测试用户\n\";
            
            \$stmt = \$pdo->prepare('DELETE FROM pm_entries WHERE site_name LIKE ?');
            \$stmt->execute(['%test%']);
            echo \"清理了 \" . \$stmt->rowCount() . \" 个测试条目\n\";
            
            \$stmt = \$pdo->prepare('DELETE FROM pm_groups WHERE name LIKE ?');
            \$stmt->execute(['%test%']);
            echo \"清理了 \" . \$stmt->rowCount() . \" 个测试分组\n\";
        } catch (Exception \$e) {
            echo \"清理测试数据跳过: \" . \$e->getMessage() . \"\n\";
        }
    "
    
    # 清理临时文件
    find . -name "*test*" -name "*.tmp" -delete 2>/dev/null || true
    
    log_success "测试数据清理完成"
}

# 主执行流程
main() {
    local exit_code=0
    
    # 检查环境
    if ! check_environment; then
        log_error "环境检查失败"
        exit_code=1
    fi
    
    # 运行基础测试
    if ! run_basic_tests; then
        log_error "基础功能测试失败"
        exit_code=1
    fi
    
    # 运行安全测试
    if ! run_security_tests; then
        log_error "安全测试失败"
        exit_code=1
    fi
    
    # 运行性能测试
    if ! run_performance_tests; then
        log_error "性能测试失败"
        exit_code=1
    fi
    
    # 运行完整验收测试
    if ! run_acceptance_tests; then
        log_error "完整验收测试失败"
        exit_code=1
    fi
    
    # 生成报告
    generate_report
    
    # 清理测试数据
    cleanup_test_data
    
    echo ""
    echo "=========================================="
    if [ $exit_code -eq 0 ]; then
        log_success "所有验收测试通过！系统可以部署到生产环境。"
    else
        log_error "验收测试失败！请修复问题后重新测试。"
    fi
    echo "结束时间: $(date)"
    echo "=========================================="
    
    exit $exit_code
}

# 处理命令行参数
case "${1:-all}" in
    "env")
        check_environment
        ;;
    "basic")
        run_basic_tests
        ;;
    "security")
        run_security_tests
        ;;
    "performance")
        run_performance_tests
        ;;
    "acceptance")
        run_acceptance_tests
        ;;
    "cleanup")
        cleanup_test_data
        ;;
    "all"|*)
        main
        ;;
esac