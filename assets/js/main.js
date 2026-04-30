/**
 * DTPro 前端JavaScript
 * 
 * @package DTPro
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        initAddToCart();
        initRemoveFromCart();
        initCheckout();
        initRecharge();
        initSignIn();
        initCoupon();
        initTabs();
        initCopyLink();
        initPaymentMethod();
    });
    
    function initAddToCart() {
        $(document).on('click', '.add-to-cart, .add-to-cart-btn, .add-to-cart-full', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var productId = $btn.data('product-id');
            
            if (!productId) return;
            
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_add_to_cart',
                    nonce: dtpro_ajax.nonce,
                    product_id: productId
                },
                success: function(response) {
                    if (response.success) {
                        updateCartCount(response.data.cart_count);
                        showNotification(response.data.message, 'success');
                        
                        $btn.html('<i class="fas fa-check"></i> ' + dtpro_object.added_text);
                        
                        setTimeout(function() {
                            $btn.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> ' + dtpro_object.add_to_cart_text);
                        }, 2000);
                    } else {
                        showNotification(response.data.message, 'error');
                        $btn.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> ' + dtpro_object.add_to_cart_text);
                    }
                },
                error: function() {
                    showNotification(dtpro_object.error_text, 'error');
                    $btn.prop('disabled', false).html('<i class="fas fa-cart-plus"></i> ' + dtpro_object.add_to_cart_text);
                }
            });
        });
    }
    
    function initRemoveFromCart() {
        $(document).on('click', '.remove-from-cart', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var productId = $btn.data('product-id');
            var $row = $btn.closest('tr');
            
            if (!productId) return;
            
            $btn.prop('disabled', true);
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_remove_from_cart',
                    nonce: dtpro_ajax.nonce,
                    product_id: productId
                },
                success: function(response) {
                    if (response.success) {
                        $row.fadeOut(300, function() {
                            $(this).remove();
                            updateCartCount(response.data.cart_count);
                            
                            if (response.data.cart_count === 0) {
                                location.reload();
                            }
                        });
                        
                        showNotification(response.data.message, 'success');
                    } else {
                        showNotification(response.data.message, 'error');
                        $btn.prop('disabled', false);
                    }
                },
                error: function() {
                    showNotification(dtpro_object.error_text, 'error');
                    $btn.prop('disabled', false);
                }
            });
        });
    }
    
    function initCheckout() {
        $(document).on('click', '#submit-order', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var paymentMethod = $('input[name="payment_method"]:checked').val();
            
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + dtpro_object.processing_text);
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_create_order',
                    nonce: dtpro_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        processPayment(response.data.order_id, paymentMethod, $btn);
                    } else {
                        showNotification(response.data.message, 'error');
                        $btn.prop('disabled', false).html(dtpro_object.submit_order_text);
                    }
                },
                error: function() {
                    showNotification(dtpro_object.error_text, 'error');
                    $btn.prop('disabled', false).html(dtpro_object.submit_order_text);
                }
            });
        });
        
        $(document).on('click', '.checkout-btn', function() {
            window.location.href = dtpro_object.checkout_url;
        });
        
        $(document).on('click', '.buy-now', function() {
            var productId = $(this).data('product-id');
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_add_to_cart',
                    nonce: dtpro_ajax.nonce,
                    product_id: productId
                },
                success: function(response) {
                    if (response.success) {
                        window.location.href = dtpro_object.checkout_url;
                    } else {
                        showNotification(response.data.message, 'error');
                    }
                }
            });
        });
    }
    
    function processPayment(orderId, paymentMethod, $btn) {
        $.ajax({
            url: dtpro_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dtpro_process_payment',
                nonce: dtpro_ajax.nonce,
                order_id: orderId,
                payment_method: paymentMethod
            },
            success: function(response) {
                if (response.success) {
                    if (paymentMethod === 'balance') {
                        showNotification(response.data.message, 'success');
                        setTimeout(function() {
                            window.location.href = dtpro_object.user_center_url + '?tab=orders';
                        }, 1500);
                    } else {
                        if (response.data.payment_url && response.data.payment_url !== '#') {
                            window.location.href = response.data.payment_url;
                        } else {
                            showNotification('请完成支付后刷新页面', 'info');
                        }
                    }
                } else {
                    showNotification(response.data.message, 'error');
                    $btn.prop('disabled', false).html(dtpro_object.submit_order_text);
                }
            },
            error: function() {
                showNotification(dtpro_object.error_text, 'error');
                $btn.prop('disabled', false).html(dtpro_object.submit_order_text);
            }
        });
    }
    
    function initRecharge() {
        $(document).on('click', '.recharge-package', function() {
            $('.recharge-package').removeClass('selected');
            $(this).addClass('selected');
            
            var amount = $(this).data('amount');
            $('#custom-recharge-amount').val(amount);
        });
        
        $(document).on('click', '#recharge-submit', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var amount = $('#custom-recharge-amount').val();
            var packageId = $('.recharge-package.selected').data('package-id');
            var paymentMethod = $('input[name="recharge_payment_method"]:checked').val();
            
            if (!amount || amount <= 0) {
                showNotification('请输入充值金额', 'error');
                return;
            }
            
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_recharge_balance',
                    nonce: dtpro_ajax.nonce,
                    amount: amount,
                    package_id: packageId || 0,
                    payment_method: paymentMethod
                },
                success: function(response) {
                    if (response.success) {
                        if (response.data.payment_url && response.data.payment_url !== '#') {
                            window.location.href = response.data.payment_url;
                        } else {
                            showNotification('充值处理中，请稍后刷新页面', 'info');
                            $btn.prop('disabled', false).html(dtpro_object.recharge_text);
                        }
                    } else {
                        showNotification(response.data.message, 'error');
                        $btn.prop('disabled', false).html(dtpro_object.recharge_text);
                    }
                },
                error: function() {
                    showNotification(dtpro_object.error_text, 'error');
                    $btn.prop('disabled', false).html(dtpro_object.recharge_text);
                }
            });
        });
    }
    
    function initSignIn() {
        $(document).on('click', '#daily-sign-btn', function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            $btn.prop('disabled', true);
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_daily_sign',
                    nonce: dtpro_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showNotification(response.data.message, 'success');
                        $btn.prop('disabled', true).text(dtpro_object.signed_text);
                        $('#sign-days').text(response.data.sign_days);
                    } else {
                        showNotification(response.data.message, 'error');
                        $btn.prop('disabled', false);
                    }
                },
                error: function() {
                    showNotification(dtpro_object.error_text, 'error');
                    $btn.prop('disabled', false);
                }
            });
        });
    }
    
    function initCoupon() {
        $(document).on('click', '#apply-coupon', function(e) {
            e.preventDefault();
            
            var code = $('#coupon-code').val();
            var $msg = $('#coupon-message');
            
            if (!code) {
                $msg.html('<span style="color: red;">请输入优惠券代码</span>');
                return;
            }
            
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_check_coupon',
                    nonce: dtpro_ajax.nonce,
                    code: code
                },
                success: function(response) {
                    if (response.success) {
                        $msg.html('<span style="color: green;">优惠券有效！</span>');
                        
                        var discount = 0;
                        if (response.data.discount_type === 'percent') {
                            discount = parseFloat($('#final-total').text().replace(/[^0-9.]/g, '')) * (response.data.discount_value / 100);
                            $('#coupon-discount').text('-' + dtpro_ajax.currency_symbol + discount.toFixed(2));
                        } else {
                            discount = response.data.discount_value;
                            $('#coupon-discount').text('-' + dtpro_ajax.currency_symbol + discount.toFixed(2));
                        }
                        
                        $('#coupon-row').show();
                        
                        var newTotal = parseFloat($('#final-total').text().replace(/[^0-9.]/g, '')) - discount;
                        $('#final-total').text(dtpro_ajax.currency_symbol + newTotal.toFixed(2));
                    } else {
                        $msg.html('<span style="color: red;">' + response.data.message + '</span>');
                    }
                }
            });
        });
    }
    
    function initTabs() {
        $(document).on('click', '.tab-btn', function() {
            var tabId = $(this).data('tab');
            
            $(this).closest('.tab-buttons').find('.tab-btn').removeClass('active');
            $(this).addClass('active');
            
            $(this).closest('.product-tabs').find('.tab-content').removeClass('active');
            $('#' + tabId).addClass('active');
        });
    }
    
    function initCopyLink() {
        window.copyAffiliateLink = function() {
            var copyText = document.getElementById('affiliate-link');
            if (copyText) {
                copyText.select();
                document.execCommand('copy');
                showNotification('链接已复制到剪贴板', 'success');
            }
        };
        
        window.copyToClipboard = function(elementId) {
            var copyText = document.getElementById(elementId);
            if (copyText) {
                copyText.select();
                document.execCommand('copy');
                showNotification('已复制到剪贴板', 'success');
            }
        };
    }
    
    function initPaymentMethod() {
        $(document).on('change', 'input[name="payment_method"]', function() {
            $('.payment-method').removeClass('selected');
            $(this).closest('.payment-method').addClass('selected');
        });
        
        $('.payment-method input[type="radio"]:checked').closest('.payment-method').addClass('selected');
    }
    
    function updateCartCount(count) {
        $('#cart-count').text(count);
    }
    
    function showNotification(message, type) {
        var $notification = $('<div class="dtpro-notification ' + type + '">' + message + '</div>');
        
        $('body').append($notification);
        
        $notification.fadeIn().delay(3000).fadeOut(function() {
            $(this).remove();
        });
    }
    
    $(document).on('click', '.withdraw-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]');
        
        var amount = $form.find('input[name="withdraw_amount"]').val();
        var method = $form.find('select[name="withdraw_method"]').val();
        var account = $form.find('textarea[name="withdraw_account"]').val();
        
        if (!amount || !method || !account) {
            showNotification('请填写完整信息', 'error');
            return;
        }
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: dtpro_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dtpro_process_withdraw',
                nonce: dtpro_ajax.nonce,
                amount: amount,
                method: method,
                account: account
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification(response.data.message, 'error');
                    $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> 提交提现申请');
                }
            },
            error: function() {
                showNotification(dtpro_object.error_text, 'error');
                $btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> 提交提现申请');
            }
        });
    });
    
})(jQuery);

jQuery(document).ready(function($) {
    $('.hero-slider').each(function() {
        var $slider = $(this);
        var autoplay = $slider.data('autoplay');
        var interval = $slider.data('interval') || 5000;
        var $slides = $slider.find('.hero-slide');
        var $dots = $slider.find('.hero-dot');
        var currentIndex = 0;
        
        if ($slides.length <= 1) return;
        
        function goToSlide(index) {
            $slides.removeClass('active').eq(index).addClass('active');
            $dots.removeClass('active').eq(index).addClass('active');
            currentIndex = index;
        }
        
        function nextSlide() {
            var next = (currentIndex + 1) % $slides.length;
            goToSlide(next);
        }
        
        if (autoplay) {
            setInterval(nextSlide, interval);
        }
        
        $dots.on('click', function() {
            var index = $(this).data('index');
            goToSlide(index);
        });
    });
    
    $(document).on('click', '.purchase-package', function() {
        var packageId = $(this).data('package-id');
        var price = $(this).data('price');
        
        if (confirm('确认购买此会员套餐？价格：' + price)) {
            $.ajax({
                url: dtpro_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dtpro_purchase_membership',
                    nonce: dtpro_ajax.nonce,
                    package_id: packageId
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert(response.data.message);
                    }
                }
            });
        }
    });
});

var dtpro_object = {
    'ajax_url': '',
    'nonce': '',
    'currency_symbol': '¥',
    'add_to_cart_text': '加入购物车',
    'added_text': '已添加',
    'processing_text': '处理中...',
    'submit_order_text': '提交订单',
    'recharge_text': '立即充值',
    'signed_text': '今日已签到',
    'error_text': '操作失败，请重试',
    'checkout_url': '',
    'user_center_url': ''
};
