# DTPro wordpress主题技术文档

> **版本**: 1.0.0  
> **更新日期**: 2026年4月30日  
> **最低要求**: WordPress 5.0+, PHP 7.4+

---

## 📋 目录

1. [主题简介](#1-主题简介)
2. [功能特性](#2-功能特性)
3. [文件结构](#3-文件结构)
4. [安装指南](#4-安装指南)
5. [配置说明](#5-配置说明)
6. [支付接口配置](#6-支付接口配置)
7. [会员系统](#7-会员系统)
8. [推广分销系统](#8-推广分销系统)
9. [短代码](#9-短代码)
10. [小工具](#10-小工具)
11. [API参考](#11-api参考)
12. [开发指南](#12-开发指南)
13. [常见问题](#13-常见问题)

---

## 1. 主题简介

DTPro 是一个功能强大、速度极快的WordPress虚拟资源商城主题，专为虚拟商品交易场景设计。主题内置了完整的商城功能，包括商品管理、订单系统、支付接口、会员体系、推广分销等，无需依赖任何额外插件即可运行。

### 核心特性

- ⚡ **轻量高效**：纯原生开发，无臃肿依赖
- 🎨 **模块化设计**：首页可视化拖拽布局
- 💳 **多支付接口**：支付宝、微信、PayPal、USDT、余额
- 👥 **会员系统**：三级会员体系，灵活折扣
- 🎁 **推广分销**：完善的分销返佣机制
- 📱 **响应式设计**：完美适配各种设备

---

## 2. 功能特性

### 2.1 商城系统

| 功能 | 说明 |
|------|------|
| 商品管理 | 支持自定义商品类型、价格、库存 |
| 分类标签 | 商品分类和标签管理 |
| 多种交付方式 | 自动发货、卡密兑换、人工处理 |
| 订单管理 | 完整的订单生命周期管理 |
| 购物车 | Cookie存储，支持AJAX操作 |
| 优惠券 | 支持折扣券和满减券 |

### 2.2 支付系统

| 支付方式 | 状态 | 说明 |
|----------|------|------|
| 站内余额 | ✅ 支持 | 用户充值余额支付 |
| 支付宝 | ✅ 支持 | 需配置商户信息 |
| 微信支付 | ✅ 支持 | 需配置商户信息 |
| PayPal | ✅ 支持 | 需配置商户邮箱 |
| USDT | ✅ 支持 | TRC20网络 |

### 2.3 会员体系

| 会员等级 | 折扣 | 权限 |
|----------|------|------|
| 普通会员 | 0% | 基础权限 |
| VIP会员 | 15%（可自定义） | 专属折扣、优先服务 |
| 永久会员 | 30%（可自定义） | 永久特权、最高折扣 |

### 2.4 推广分销

- 推广链接生成与分享
- 三级返佣机制
- 佣金提现（支付宝/微信/银行卡）
- 详细的收益统计报表
- 邀请奖励机制

---

## 3. 文件结构

```
dtpro/
├── style.css                    # 主题样式文件（包含主题信息头部）
├── functions.php                # 主题核心文件
├── index.php                   # 主索引模板
├── front-page.php              # 首页模板
├── header.php                  # 头部模板
├── footer.php                  # 底部模板
├── sidebar.php                 # 侧边栏模板
├── single-product.php          # 商品详情页
├── page-cart.php              # 购物车页面
├── page-checkout.php          # 结算页面
├── page-user-center.php       # 用户中心页面
├── page-affiliate.php         # 推广中心页面
│
├── inc/                        # 核心类文件目录
│   ├── class-init.php          # AJAX处理类
│   ├── class-ajax.php          # AJAX处理类
│   ├── class-hooks.php         # 钩子函数类
│   ├── class-shortcodes.php    # 短代码类
│   ├── class-widgets.php       # 小工具类
│   ├── class-payment.php       # 支付系统类
│   ├── class-membership.php    # 会员系统类
│   ├── class-affiliate.php     # 推广分销类
│   ├── class-currency.php      # 站内币系统类
│   ├── class-order.php         # 订单系统类
│   └── class-modules.php       # 首页模块系统类
│
├── template-parts/             # 内容模板部件
│   └── content-product.php     # 商品内容模板
│
└── assets/                     # 静态资源
    └── js/
        └── main.js             # 前端JavaScript文件
```

---

## 4. 安装指南

### 4.1 系统要求

- WordPress 5.0 或更高版本
- PHP 7.4 或更高版本
- MySQL 5.6 或更高版本

### 4.2 安装步骤

1. **下载主题**
   - 将 `dtpro` 文件夹上传到 WordPress 的 `wp-content/themes/` 目录

2. **激活主题**
   - 登录 WordPress 后台
   - 进入「外观」→「主题」
   - 找到 DTPro 主题，点击「启用」

3. **创建必要页面**
   - 创建「购物车」页面，使用模板：默认模板
   - 创建「结算」页面，使用模板：默认模板
   - 创建「用户中心」页面，使用模板：默认模板
   - 创建「推广中心」页面，使用模板：默认模板

4. **配置菜单**
   - 进入「外观」→「菜谱」
   - 创建主菜单，包含所有导航项
   - 设置菜谱位置：主菜单

5. **配置小工具**
   - 进入「外观」→「小工具」
   - 配置侧边栏和首页模块区域

---

## 5. 配置说明

### 5.1 主题设置选项

主题使用 WordPress 选项 API 存储配置，主要选项包括：

| 选项名称 | 类型 | 说明 |
|----------|------|------|
| `dtpro_currency` | string | 当前货币（CNY/USD/EUR/GBP） |
| `dtpro_vip_price` | float | VIP会员价格 |
| `dtpro_vip_discount` | float | VIP会员折扣百分比 |
| `dtpro_permanent_price` | float | 永久会员价格 |
| `dtpro_permanent_discount` | float | 永久会员折扣百分比 |
| `dtpro_affiliate_enabled` | bool | 是否启用推广功能 |
| `dtpro_affiliate_rate` | float | 推广佣金比例 |
| `dtpro_sign_enabled` | bool | 是否启用每日签到 |
| `dtpro_sign_reward` | float | 签到奖励金额 |

### 5.2 首页模块设置

1. 进入「外观」→「首页模块」
2. 从左侧拖拽模块到右侧区域
3. 配置每个模块的参数
4. 点击「保存设置」

---

## 6. 支付接口配置

### 6.1 支付宝配置

```php
// 在 wp-config.php 或主题functions.php中添加
update_option('dtpro_alipay_enabled', true);
update_option('dtpro_alipay_partner', 'your_partner_id');
update_option('dtpro_alipay_key', 'your_api_key');
update_option('dtpro_alipay_email', 'your_email@example.com');
```

### 6.2 微信支付配置

```php
update_option('dtpro_wechat_enabled', true);
update_option('dtpro_wechat_appid', 'your_appid');
update_option('dtpro_wechat_mch_id', 'your_mch_id');
update_option('dtpro_wechat_api_key', 'your_api_key');
```

### 6.3 PayPal配置

```php
update_option('dtpro_paypal_enabled', true);
update_option('dtpro_paypal_email', 'your_paypal_email');
```

### 6.4 USDT配置

```php
update_option('dtpro_usdt_enabled', true);
update_option('dtpro_usdt_address', 'your_trc20_address');
```

---

## 7. 会员系统

### 7.1 会员等级说明

| 等级 | 标识颜色 | 默认折扣 | 可享受权益 |
|------|----------|----------|------------|
| 普通 | 灰色 | 0% | 基础购买权限 |
| VIP | 金色 | 15% | 专属折扣、优先客服 |
| 永久 | 红色 | 30% | 永久折扣、最高权益 |

### 7.2 会员升级流程

1. 用户在用户中心选择会员套餐
2. 选择支付方式（余额/支付宝/微信等）
3. 完成支付后自动升级
4. 发送邮件通知用户

### 7.3 会员权限检查

```php
// 获取用户会员等级
$level = dtpro_get_user_membership_level($user_id);

// 获取用户折扣
$discount = dtpro_get_membership_discount($user_id, $product_id);

// 检查是否有权限
if (dtpro_get_user_membership_level($user_id) !== 'normal') {
    // 享受会员特权
}
```

### 7.4 自动续费与提醒

系统会在VIP会员到期前3天自动发送邮件提醒，用户可选择续费。

---

## 8. 推广分销系统

### 8.1 分销机制

- 用户生成专属推广链接
- 好友通过链接注册并消费
- 用户获得订单金额的佣金奖励
- 佣金可申请提现

### 8.2 佣金比例

| 用户等级 | 佣金比例 |
|----------|----------|
| 普通会员 | 10% |
| VIP会员 | 15% |
| 永久会员 | 20% |

### 8.3 提现规则

- 最低提现金额：10元（可配置）
- 最高提现金额：10000元（可配置）
- 提现方式：支付宝、微信、银行卡
- 审核周期：1-3个工作日

### 8.4 API函数

```php
// 获取推广链接
$url = DTPro_Affiliate()->get_affiliate_url($user_id);

// 获取用户佣金
$commission = DTPro_Affiliate()->get_user_commission($user_id);

// 获取推广统计
$stats = DTPro_Affiliate()->get_affiliate_stats($user_id);

// 申请提现
$result = DTPro_Affiliate()->request_withdraw($user_id, $amount, $method, $account);
```

---

## 9. 短代码

### 9.1 可用短代码

| 短代码 | 说明 | 参数 |
|--------|------|------|
| `[dtpro_products]` | 显示商品列表 | `count`, `category`, `orderby`, `columns` |
| `[dtpro_product]` | 显示单个商品 | `id` |
| `[dtpro_cart]` | 显示购物车 | - |
| `[dtpro_balance]` | 显示余额信息 | - |
| `[dtpro_recharge]` | 充值表单 | - |
| `[dtpro_affiliate_link]` | 推广链接 | - |
| `[dtpro_user_stats]` | 用户统计 | - |
| `[dtpro_sign_button]` | 签到按钮 | - |

### 9.2 使用示例

```php
// 显示8个商品，4列布局
[dtpro_products count="8" columns="4"]

// 按分类显示商品
[dtpro_products category="digital" count="12"]

// 显示单个商品
[dtpro_product id="123"]

// 显示用户统计
[dtpro_user_stats]
```

### 9.3 商品列表短代码详解

```php
[dtpro_products 
    count="8"                    // 显示数量，默认8
    category=""                  // 分类别名，默认为空显示全部
    orderby="date"              // 排序方式：date, title, rand
    order="DESC"                // 排序方向：DESC, ASC
    columns="4"]                 // 列数：2, 3, 4, 5, 6
```

---

## 10. 小工具

### 10.1 可用小工具

| 小工具名称 | 说明 | 位置 |
|-----------|------|------|
| DTPro 商品展示 | 显示商品列表 | 侧边栏 |
| DTPro 购物车 | 显示购物车内容 | 侧边栏 |
| DTPro 用户信息 | 显示当前用户信息 | 侧边栏 |
| DTPro 推广中心 | 显示推广链接和佣金 | 侧边栏 |

### 10.2 商品展示小工具配置

```
标题：精选商品
显示数量：8
商品分类：全部
显示价格：✓
显示加入购物车按钮：✓
```

---

## 11. API参考

### 11.1 辅助函数

#### 价格与货币

```php
// 获取货币符号
dtpro_get_currency_symbol();
// 返回: ¥

// 获取货币代码
dtpro_get_currency_code();
// 返回: CNY

// 格式化价格
dtpro_format_price(99.00);
// 返回: ¥99.00
```

#### 用户与会员

```php
// 获取用户会员等级
dtpro_get_user_membership_level($user_id);
// 返回: 'normal' | 'vip' | 'permanent'

// 获取用户余额
dtpro_get_user_balance($user_id);
// 返回: float

// 获取会员折扣
dtpro_get_membership_discount($user_id, $product_id);
// 返回: float (百分比)
```

#### 订单与商品

```php
// 获取订单
$order = DTPro_Order()->get_order($order_id);

// 创建订单
$order_id = DTPro_Order()->create_order($user_id, $items, $payment_method);

// 更新订单状态
DTPro_Order()->update_order_status($order_id, 'completed');

// 应用优惠券
DTPro_Order()->apply_coupon($order_id, 'COUPON_CODE');
```

### 11.2 核心类

#### DTPro_AJAX

处理所有AJAX请求，包括购物车操作、订单创建、支付处理等。

```php
DTPro_AJAX()->add_to_cart($product_id);
DTPro_AJAX()->create_order();
DTPro_AJAX()->process_payment($order_id, $payment_method);
DTPro_AJAX()->recharge_balance($amount, $payment_method);
```

#### DTPro_Payment

支付处理和支付网关集成。

```php
DTPro_Payment()->get_payment_methods();
DTPro_Payment()->create_payment($order_id, $amount, $method);
DTPro_Payment()->refund_order($order_id, $amount);
```

#### DTPro_Membership

会员管理和权限控制。

```php
DTPro_Membership()->get_membership_levels();
DTPro_Membership()->upgrade_membership($user_id, $level, $duration);
DTPro_Membership()->renew_membership($user_id, $duration);
DTPro_Membership()->get_user_membership($user_id);
```

#### DTPro_Affiliate

推广分销和佣金管理。

```php
DTPro_Affiliate()->get_affiliate_url($user_id);
DTPro_Affiliate()->process_commission($user_id, $order_amount);
DTPro_Affiliate()->get_affiliate_stats($user_id);
```

#### DTPro_Currency

站内币系统和充值管理。

```php
DTPro_Currency()->add_balance($user_id, $amount, $type, $note);
DTPro_Currency()->deduct_balance($user_id, $amount, $type, $note);
DTPro_Currency()->daily_sign($user_id);
```

---

## 12. 开发指南

### 12.1 添加新支付接口

1. 在 `class-payment.php` 中添加新的处理方法
2. 在 `get_payment_methods()` 中添加接口信息
3. 实现支付跳转和回调处理

```php
// 示例：添加新的支付接口
public function get_new_payment_url($order_id, $amount) {
    // 实现支付逻辑
    return $payment_url;
}

public function handle_new_payment_callback($order_id) {
    // 处理支付回调
    if ($payment_success) {
        $this->complete_payment($order_id);
    }
}
```

### 12.2 自定义会员等级

```php
// 添加自定义会员等级
add_filter('dtpro_membership_levels', function($levels) {
    $levels['silver'] = array(
        'id' => 'silver',
        'name' => '白银会员',
        'discount' => 5,
        'price' => 49,
        'icon' => 'fas fa-medal',
        'color' => '#c0c0c0',
    );
    return $levels;
});
```

### 12.3 添加自定义首页模块

```php
// 注册新模块
add_filter('dtpro_available_modules', function($modules) {
    $modules['custom_module'] = array(
        'name' => '自定义模块',
        'description' => '自定义模块描述',
        'icon' => 'dashicons-admin-customizer',
        'fields' => array(
            'title' => array(
                'type' => 'text',
                'label' => '模块标题',
            ),
        ),
    );
    return $modules;
});

// 渲染模块内容
add_filter('dtpro_render_module_custom_module', function($settings) {
    // 输出HTML
    return '<div class="custom-module">' . $settings['title'] . '</div>';
});
```

### 12.4 钩子参考

#### 动作钩子（Actions）

| 钩子名称 | 参数 | 说明 |
|----------|------|------|
| `dtpro_payment_completed` | `$order_id, $user_id` | 支付完成时 |
| `dtpro_order_created` | `$order_id, $user_id, $items` | 订单创建时 |
| `dtpro_membership_upgraded` | `$user_id, $level` | 会员升级时 |
| `dtpro_membership_renewed` | `$user_id, $duration, $expire` | 会员续费时 |
| `dtpro_balance_added` | `$user_id, $amount, $balance` | 余额增加时 |
| `dtpro_balance_deducted` | `$user_id, $amount, $balance` | 余额扣减时 |
| `dtpro_commission_added` | `$user_id, $referred_user, $commission` | 佣金添加时 |
| `dtpro_daily_sign_completed` | `$user_id, $days, $reward` | 签到完成时 |

#### 过滤器钩子（Filters）

| 钩子名称 | 参数 | 说明 |
|----------|------|------|
| `dtpro_membership_levels` | `$levels` | 过滤会员等级 |
| `dtpro_payment_methods` | `$methods` | 过滤支付方式 |
| `dtpro_available_modules` | `$modules` | 过滤可用模块 |
| `dtpro_cart_cookie_name` | `$name` | 购物车Cookie名称 |
| `dtpro_order_number_prefix` | `$prefix` | 订单号前缀 |

### 12.5 数据库表

主题使用 WordPress 自带的数据表，通过自定义文章类型存储数据：

| 文章类型 | 存储内容 |
|----------|----------|
| `product` | 商品信息 |
| `order` | 订单信息 |
| `dtpro_coupon` | 优惠券信息 |
| `dtpro_card` | 卡密信息 |

用户元数据存储：

| 元数据键 | 说明 |
|----------|------|
| `dtpro_membership_level` | 会员等级 |
| `dtpro_membership_expire` | VIP到期时间 |
| `dtpro_user_balance` | 用户余额 |
| `dtpro_affiliate_code` | 推广码 |
| `dtpro_affiliate_commission` | 可用佣金 |

---

## 13. 常见问题

### Q1: 主题启用后页面显示空白？

**A:** 请检查 PHP 版本是否 >= 7.4，并确保 WordPress 版本 >= 5.0。清除浏览器缓存和 WordPress 缓存。

### Q2: 支付接口无法使用？

**A:** 确保已在后台配置了正确的支付接口参数。检查支付接口的权限和密钥是否正确。

### Q3: 如何自定义主题颜色？

**A:** 编辑 `style.css` 中的 CSS 变量，或在「外观」→「自定义」中添加自定义CSS。

### Q4: 会员折扣不生效？

**A:** 检查商品是否设置了对应的会员折扣值。确认用户会员等级是否正确。

### Q5: 推广佣金没有到账？

**A:** 确认推广功能已启用，检查佣金比例设置。确保被邀请用户的订单状态为已完成。

### Q6: 如何迁移到正式环境？

**A:** 
1. 导出数据库
2. 替换测试域名为正式域名
3. 更新 WordPress 地址和站点地址
4. 重新配置支付接口参数

---

## 📞 技术支持

如有问题，请通过以下方式联系：

- 主题官网：https://example.com/dtpro
- 技术支持邮箱：support@example.com
- 文档更新：定期更新，请关注最新版本

---

## 📄 许可证

DTPro 主题采用 [GNU General Public License v2](http://www.gnu.org/licenses/gpl-2.0.html) 或更高版本许可。

---

**© 2026 DTPro Team. All rights reserved.**

