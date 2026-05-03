<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>插件组件 - <?php echo defined('SITE_NAME') ? SITE_NAME : 'PHP Login System'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4a90e2;
            --secondary-color: #5c6bc0;
            --success-color: #66bb6a;
            --danger-color: #ef5350;
            --warning-color: #ffa726;
            --info-color: #29b6f6;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
        }

        .widget-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 15px;
        }

        .widget-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }

        .widget-body {
            background: white;
            padding: 20px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .widget-tabs {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 20px;
        }

        .widget-tab {
            flex: 1;
            padding: 10px;
            text-align: center;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.3s;
            color: #666;
            font-weight: 500;
        }

        .widget-tab:hover { color: var(--primary-color); }
        .widget-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .widget-content { display: none; }
        .widget-content.active { display: block; }

        .checkin-calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-bottom: 20px;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 14px;
            background: #f0f0f0;
            color: #999;
        }

        .calendar-day.checked {
            background: var(--success-color);
            color: white;
        }

        .calendar-day.today {
            border: 2px solid var(--primary-color);
        }

        .calendar-day-header {
            font-weight: 600;
            color: #666;
            font-size: 12px;
        }

        .streak-info {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .streak-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .streak-label {
            color: #666;
            font-size: 0.9rem;
        }

        .btn-checkin {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-checkin:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(74, 144, 226, 0.4);
        }

        .btn-checkin:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .level-badge {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .experience-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .experience-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--info-color));
            transition: width 0.5s ease;
        }

        .points-display {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .points-value {
            font-size: 3rem;
            font-weight: 700;
        }

        .points-label {
            font-size: 1rem;
            opacity: 0.9;
        }

        .vip-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }

        .vip-badge {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .vip-features {
            list-style: none;
            padding: 0;
            margin: 15px 0;
            text-align: left;
        }

        .vip-features li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .vip-features li:last-child { border-bottom: none; }

        .package-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .package-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 4px 12px rgba(74, 144, 226, 0.2);
        }

        .package-price {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .package-period {
            color: #999;
            font-size: 0.9rem;
        }

        .reward-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .reward-info h5 { margin: 0 0 5px 0; }
        .reward-info p { margin: 0; color: #666; font-size: 0.9rem; }
        .reward-cost { font-weight: 700; color: var(--primary-color); }

        @media (max-width: 576px) {
            .widget-container { padding: 10px; }
            .widget-body { padding: 15px; }
        }
    </style>
</head>
<body>
    <div class="widget-container">
        <div class="widget-header">
            <h4><i class="fas fa-gift"></i> 会员中心</h4>
        </div>

        <div class="widget-body">
            <div class="widget-tabs">
                <div class="widget-tab active" data-tab="checkin">
                    <i class="fas fa-calendar-check"></i> 签到
                </div>
                <div class="widget-tab" data-tab="level">
                    <i class="fas fa-star"></i> 等级
                </div>
                <div class="widget-tab" data-tab="points">
                    <i class="fas fa-coins"></i> 积分
                </div>
                <div class="widget-tab" data-tab="vip">
                    <i class="fas fa-crown"></i> VIP
                </div>
            </div>

            <div id="checkin-tab" class="widget-content active">
                <div class="streak-info">
                    <div class="streak-number" id="consecutive-days">0</div>
                    <div class="streak-label">连续签到天数</div>
                </div>

                <div class="checkin-calendar" id="calendar"></div>

                <button class="btn-checkin" id="btn-checkin">
                    <i class="fas fa-check-circle"></i> 立即签到
                </button>

                <div id="checkin-message" class="mt-3"></div>
            </div>

            <div id="level-tab" class="widget-content">
                <div class="text-center mb-3">
                    <span class="level-badge" id="level-badge">
                        <i class="fas fa-star"></i> <span id="level-name">新手</span>
                    </span>
                </div>

                <div class="experience-bar">
                    <div class="experience-fill" id="experience-fill" style="width: 0%"></div>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <small id="current-exp">0</small>
                    <small id="next-level-exp">100</small>
                </div>

                <div id="level-privileges" class="mt-3"></div>
            </div>

            <div id="points-tab" class="widget-content">
                <div class="points-display">
                    <div class="points-value" id="points-balance">0</div>
                    <div class="points-label">可用积分</div>
                </div>

                <h6 class="mb-3">积分明细</h6>
                <div id="points-history"></div>
            </div>

            <div id="vip-tab" class="widget-content">
                <div class="vip-card" id="vip-status">
                    <div class="vip-badge" id="vip-level">VIP会员</div>
                    <div id="vip-expiry">有效期至：-</div>
                </div>

                <h6 class="mb-3">开通VIP会员</h6>
                <div id="vip-packages"></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const API_BASE = '<?php echo defined("SITE_URL") ? SITE_URL : ""; ?>/api/v1';
        let authToken = localStorage.getItem('auth_token');

        $(document).ready(function() {
            $('.widget-tab').click(function() {
                $('.widget-tab').removeClass('active');
                $('.widget-content').removeClass('active');
                $(this).addClass('active');
                const tab = $(this).data('tab');
                $(`#${tab}-tab`).addClass('active');

                switch(tab) {
                    case 'checkin': loadCheckinData(); break;
                    case 'level': loadLevelData(); break;
                    case 'points': loadPointsData(); break;
                    case 'vip': loadVipData(); break;
                }
            });

            $('#btn-checkin').click(function() {
                performCheckin();
            });

            if (authToken) {
                loadAllData();
            } else {
                showLoginPrompt();
            }
        });

        function loadAllData() {
            loadCheckinData();
        }

        function loadCheckinData() {
            $.get(`${API_BASE}/checkin/status`, function(response) {
                if (response.success) {
                    const data = response.data;
                    $('#consecutive-days').text(data.current_consecutive_days);

                    if (data.checked_in_today) {
                        $('#btn-checkin').prop('disabled', true).html('<i class="fas fa-check"></i> 今日已签到');
                    } else {
                        $('#btn-checkin').prop('disabled', false).html('<i class="fas fa-check-circle"></i> 立即签到');
                    }

                    renderCalendar(data.checkin_data);
                }
            }).fail(function() {
                showLoginPrompt();
            });
        }

        function renderCalendar(checkinData) {
            const calendar = $('#calendar');
            calendar.empty();

            const weekDays = ['日', '一', '二', '三', '四', '五', '六'];
            weekDays.forEach(day => {
                calendar.append(`<div class="calendar-day calendar-day-header">${day}</div>`);
            });

            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);

            for (let i = 0; i < firstDay.getDay(); i++) {
                calendar.append('<div class="calendar-day"></div>');
            }

            const checkedDates = {};
            if (checkinData) {
                checkedDates[checkinData.checkin_date] = true;
            }

            for (let day = 1; day <= lastDay.getDate(); day++) {
                const date = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                let classes = 'calendar-day';

                if (checkedDates[date]) classes += ' checked';
                if (day === today.getDate()) classes += ' today';

                calendar.append(`<div class="${classes}">${day}</div>`);
            }
        }

        function performCheckin() {
            $.post(`${API_BASE}/checkin/daily`, function(response) {
                if (response.success) {
                    showMessage('签到成功！获得 ' + response.data.points + ' 积分', 'success');
                    loadCheckinData();
                } else {
                    showMessage(response.error.message, 'danger');
                }
            }).fail(function(xhr) {
                showMessage('签到失败：' + xhr.responseJSON.error.message, 'danger');
            });
        }

        function loadLevelData() {
            $.get(`${API_BASE}/user/level`, function(response) {
                if (response.success) {
                    const data = response.data;
                    $('#level-name').text(data.level_name);
                    $('#level-badge').css('background', data.badge_color).css('color', 'white');

                    const minExp = data.min_experience || 0;
                    const maxExp = data.max_experience || 100;
                    const currentExp = data.experience_points || 0;
                    const progress = Math.min(100, ((currentExp - minExp) / (maxExp - minExp)) * 100);

                    $('#experience-fill').css('width', progress + '%');
                    $('#current-exp').text(currentExp + ' 经验值');
                    $('#next-level-exp').text(maxExp + ' 经验值');
                }
            }).fail(function() {
                showLoginPrompt();
            });
        }

        function loadPointsData() {
            $.get(`${API_BASE}/points/balance`, function(response) {
                if (response.success) {
                    $('#points-balance').text(response.data.balance);
                    loadPointsHistory();
                }
            }).fail(function() {
                showLoginPrompt();
            });
        }

        function loadPointsHistory() {
            $.get(`${API_BASE}/points/history?per_page=5`, function(response) {
                if (response.success && response.data.transactions) {
                    let html = '';
                    response.data.transactions.forEach(tx => {
                        const typeClass = tx.points > 0 ? 'text-success' : 'text-danger';
                        const sign = tx.points > 0 ? '+' : '';
                        html += `
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span>${tx.description}</span>
                                <span class="${typeClass}">${sign}${tx.points}</span>
                            </div>
                        `;
                    });
                    $('#points-history').html(html || '<p class="text-muted">暂无积分记录</p>');
                }
            });
        }

        function loadVipData() {
            $.get(`${API_BASE}/vip/packages`, function(response) {
                if (response.success) {
                    let html = '';
                    response.data.forEach(pkg => {
                        html += `
                            <div class="package-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5>${pkg.name}</h5>
                                        <p class="text-muted mb-0">${pkg.description}</p>
                                    </div>
                                    <div class="text-right">
                                        <div class="package-price">¥${pkg.price}</div>
                                        <small class="package-period">${pkg.duration_days}天</small>
                                    </div>
                                </div>
                                <button class="btn btn-primary btn-sm mt-2" onclick="purchaseVip(${pkg.id})">
                                    立即购买
                                </button>
                            </div>
                        `;
                    });
                    $('#vip-packages').html(html);
                }
            });

            $.get(`${API_BASE}/vip/status`, function(response) {
                if (response.success && response.data.is_active) {
                    $('#vip-level').text(response.data.package_name);
                    $('#vip-expiry').text('有效期至：' + response.data.end_date);
                } else {
                    $('#vip-level').text('普通会员');
                    $('#vip-expiry').text('开通VIP享受更多特权');
                }
            });
        }

        function purchaseVip(packageId) {
            if (!authToken) {
                showMessage('请先登录', 'warning');
                return;
            }

            $.post(`${API_BASE}/vip/purchase`, {package_id: packageId}, function(response) {
                if (response.success) {
                    showMessage('订单创建成功！订单号：' + response.data.order_no, 'success');
                }
            }).fail(function(xhr) {
                showMessage('购买失败：' + xhr.responseJSON.error.message, 'danger');
            });
        }

        function showMessage(message, type) {
            const html = `<div class="alert alert-${type} alert-dismissible">${message}</div>`;
            $('#checkin-message').html(html);
            setTimeout(() => $('#checkin-message').empty(), 3000);
        }

        function showLoginPrompt() {
            $('#checkin-tab').html(`
                <div class="text-center py-5">
                    <i class="fas fa-user-circle fa-3x text-muted mb-3"></i>
                    <h5>请先登录</h5>
                    <p class="text-muted">登录后即可使用签到功能</p>
                    <a href="login.php" class="btn btn-primary">去登录</a>
                </div>
            `);
        }
    </script>
</body>
</html>
