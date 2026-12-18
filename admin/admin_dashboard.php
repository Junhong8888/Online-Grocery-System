<?php
require_once __DIR__ . '/../_base.php';
require_once __DIR__ . '/../member/member.php';

Member::requireAdmin($pdo);

// Date range filter
$range = get('range', 'all');
$allowedRanges = [
    'all'   => 'All Time',
    'month' => 'This Month',
    '30d'   => 'Last 30 Days',
    '7d'    => 'Last 7 Days',
];
if (!array_key_exists($range, $allowedRanges)) {
    $range = 'all';
}

$dateWhere = '';
if ($range === '30d') {
    $dateWhere = ' AND o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
} elseif ($range === '7d') {
    $dateWhere = ' AND o.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
} elseif ($range === 'month') {
    $dateWhere = " AND DATE_FORMAT(o.order_date, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')";
}

// Exclude cancelled orders from sales analytics
$activeStatus = "LOWER(COALESCE(o.order_status, '')) NOT IN ('cancelled', 'canceled')";

// 1. Summary KPIs
$kpiOrders = $pdo->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(o.total_amount), 0) AS total_revenue
    FROM orders o
    WHERE {$activeStatus}{$dateWhere}
")->fetch();

$totalUnitsSold = (int) $pdo->query("
    SELECT COALESCE(SUM(oi.quantity), 0)
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    WHERE {$activeStatus}{$dateWhere}
")->fetchColumn();

$totalRevenue = (float) ($kpiOrders['total_revenue'] ?? 0);
$totalOrders  = (int) ($kpiOrders['total_orders'] ?? 0);
$avgOrderVal  = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.0;

// 2. Column Chart: Monthly Sales Revenue (RM)
$monthlySales = $pdo->query("
    SELECT
        DATE_FORMAT(o.order_date, '%Y-%m') AS ym,
        DATE_FORMAT(o.order_date, '%b %Y') AS month_label,
        COUNT(DISTINCT o.order_id) AS order_count,
        COALESCE(SUM(o.total_amount), 0) AS revenue
    FROM orders o
    WHERE {$activeStatus}{$dateWhere}
    GROUP BY DATE_FORMAT(o.order_date, '%Y-%m'), DATE_FORMAT(o.order_date, '%b %Y')
    ORDER BY ym ASC
")->fetchAll();

// 3. Pie Chart: Sales Revenue by Category
$categorySales = $pdo->query("
    SELECT
        c.category_name,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
        COALESCE(SUM(oi.quantity), 0) AS units_sold
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    JOIN products p ON p.product_id = oi.product_id
    JOIN categories c ON c.category_id = p.category_id
    WHERE {$activeStatus}{$dateWhere}
    GROUP BY c.category_id, c.category_name
    ORDER BY revenue DESC
")->fetchAll();

// 4. Bar Chart & Table: Top 5 Selling Products
$topProducts = $pdo->query("
    SELECT
        p.product_id,
        p.product_name,
        p.product_image,
        p.stock_quantity,
        c.category_name,
        COALESCE(SUM(oi.quantity), 0) AS total_sold,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_revenue
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    JOIN products p ON p.product_id = oi.product_id
    JOIN categories c ON c.category_id = p.category_id
    WHERE {$activeStatus}{$dateWhere}
    GROUP BY p.product_id, p.product_name, p.product_image, p.stock_quantity, c.category_name
    ORDER BY total_sold DESC, total_revenue DESC
    LIMIT 5
")->fetchAll();

// Safe JSON payloads for Chart.js
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

$monthlyLabels   = array_column($monthlySales, 'month_label');
$monthlyRevenues = array_map('floatval', array_column($monthlySales, 'revenue'));
$monthlyOrders   = array_map('intval', array_column($monthlySales, 'order_count'));

$categoryLabels   = array_column($categorySales, 'category_name');
$categoryRevenues = array_map('floatval', array_column($categorySales, 'revenue'));

$topLabels   = array_column($topProducts, 'product_name');
$topUnits    = array_map('intval', array_column($topProducts, 'total_sold'));
$topRevenues = array_map('floatval', array_column($topProducts, 'total_revenue'));

$_title = 'Admin | Sales Dashboard';
require __DIR__ . '/../_head.php';
?>

<div class="auth-wrapper">
    <div class="auth-card orders-card dashboard-card">
        <!-- Header & Navigation -->
        <div class="dashboard-header">
            <div>
                <h2 style="margin: 0;">Admin Sales Dashboard</h2>
                <p class="auth-subtitle" style="margin: 4px 0 0 0;">
                    Showing analytics for <strong><?= encode($allowedRanges[$range]) ?></strong>
                </p>
            </div>
            <div class="dashboard-header-actions">
                <a href="/index.php" class="btn-pill btn-pill-outline">Back to Home</a>
            </div>
        </div>

        <!-- Date Range Filter Pills -->
        <div class="dashboard-filters">
            <?php foreach ($allowedRanges as $key => $label): ?>
                <a
                    href="?range=<?= urlencode($key) ?>"
                    class="dashboard-filter-pill<?= $range === $key ? ' is-active' : '' ?>"
                >
                    <?= encode($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- KPI Summary Cards -->
        <div class="dashboard-kpi-grid">
            <div class="kpi-card">
                <span class="kpi-label">Total Revenue</span>
                <strong class="kpi-value">RM <?= number_format($totalRevenue, 2) ?></strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Total Orders</span>
                <strong class="kpi-value"><?= number_format($totalOrders) ?></strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Units Sold</span>
                <strong class="kpi-value"><?= number_format($totalUnitsSold) ?></strong>
            </div>
            <div class="kpi-card">
                <span class="kpi-label">Avg. Order Value</span>
                <strong class="kpi-value">RM <?= number_format($avgOrderVal, 2) ?></strong>
            </div>
        </div>

        <!-- Row 1: Column Chart & Pie Chart -->
        <div class="dashboard-charts-grid">
            <div class="chart-panel">
                <h3>Monthly Sales Revenue (Column Chart)</h3>
                <?php if (empty($monthlySales)): ?>
                    <p class="chart-empty">No sales data available for this period.</p>
                <?php else: ?>
                    <div class="chart-canvas-wrap">
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chart-panel">
                <h3>Revenue by Category (Pie Chart)</h3>
                <?php if (empty($categorySales)): ?>
                    <p class="chart-empty">No category sales data available for this period.</p>
                <?php else: ?>
                    <div class="chart-canvas-wrap">
                        <canvas id="categoryPieChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Row 2: Top 5 Selling Products (Horizontal Bar Chart) -->
        <div class="chart-panel" style="margin-top: 20px;">
            <h3>Top 5 Selling Products (Bar Chart)</h3>
            <?php if (empty($topProducts)): ?>
                <p class="chart-empty">No product sales recorded for this period.</p>
            <?php else: ?>
                <div class="chart-canvas-wrap chart-canvas-bar">
                    <canvas id="topProductsBarChart"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Row 3: Top 5 Selling Products Ranked Table -->
        <div class="dashboard-table-section">
            <h3>Top 5 Selling Products Breakdown</h3>
            <?php if (empty($topProducts)): ?>
                <p class="chart-empty">No orders found to rank products yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table dashboard-table">
                        <thead>
                            <tr>
                                <th class="col-rank">Rank</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th class="right">Units Sold</th>
                                <th class="right">Revenue (RM)</th>
                                <th class="right">Current Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProducts as $idx => $p): ?>
                                <?php
                                    $rank  = $idx + 1;
                                    $stock = (int) $p['stock_quantity'];
                                    $img   = trim((string) ($p['product_image'] ?? ''));
                                ?>
                                <tr>
                                    <td class="col-rank">
                                        <span class="rank-badge rank-<?= $rank ?>">#<?= $rank ?></span>
                                    </td>
                                    <td>
                                        <div class="dashboard-product-cell">
                                            <?php if ($img !== ''): ?>
                                                <img
                                                    src="/products/<?= encode($img) ?>"
                                                    alt="<?= encode($p['product_name']) ?>"
                                                    class="dashboard-prod-thumb"
                                                >
                                            <?php endif; ?>
                                            <span><?= encode($p['product_name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= encode($p['category_name']) ?></td>
                                    <td class="right"><strong><?= number_format((int) $p['total_sold']) ?></strong></td>
                                    <td class="right">RM <?= number_format((float) $p['total_revenue'], 2) ?></td>
                                    <td class="right">
                                        <span class="stock-pill<?= $stock <= 10 ? ' is-low' : '' ?>">
                                            <?= number_format($stock) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="auth-footer" style="display: flex; justify-content: center; gap: 20px; margin-top: 24px;">
            <a href="/index.php">Back to Home</a>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const palette = ['#00665c', '#0d9488', '#0284c7', '#f59e0b', '#8b5cf6', '#ef4444', '#10b981', '#6366f1'];

    // 1. Column Chart: Monthly Sales Revenue
    const monthlyCtx = document.getElementById('monthlyRevenueChart');
    if (monthlyCtx) {
        const monthlyOrders = <?= json_encode($monthlyOrders, $jsonFlags) ?>;
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlyLabels, $jsonFlags) ?>,
                datasets: [{
                    label: 'Revenue (RM)',
                    data: <?= json_encode($monthlyRevenues, $jsonFlags) ?>,
                    backgroundColor: '#00665c',
                    hoverBackgroundColor: '#004d45',
                    borderRadius: 6,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const orders = monthlyOrders[ctx.dataIndex] || 0;
                                return 'RM ' + Number(ctx.parsed.y).toFixed(2) + ' (' + orders + ' orders)';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (v) { return 'RM ' + v; }
                        }
                    }
                }
            }
        });
    }

    // 2. Pie Chart: Revenue by Category
    const categoryCtx = document.getElementById('categoryPieChart');
    if (categoryCtx) {
        const catValues = <?= json_encode($categoryRevenues, $jsonFlags) ?>;
        const catTotal  = catValues.reduce(function (a, b) { return a + b; }, 0);

        new Chart(categoryCtx, {
            type: 'pie',
            data: {
                labels: <?= json_encode($categoryLabels, $jsonFlags) ?>,
                datasets: [{
                    data: catValues,
                    backgroundColor: catValues.map(function (_, i) { return palette[i % palette.length]; }),
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 14, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const val = Number(ctx.parsed);
                                const pct = catTotal > 0 ? ((val / catTotal) * 100).toFixed(1) : '0.0';
                                return ctx.label + ': RM ' + val.toFixed(2) + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. Horizontal Bar Chart: Top 5 Selling Products
    const topCtx = document.getElementById('topProductsBarChart');
    if (topCtx) {
        const topRevenues = <?= json_encode($topRevenues, $jsonFlags) ?>;
        new Chart(topCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($topLabels, $jsonFlags) ?>,
                datasets: [{
                    label: 'Units Sold',
                    data: <?= json_encode($topUnits, $jsonFlags) ?>,
                    backgroundColor: ['#00665c', '#0d9488', '#14b8a6', '#2dd4bf', '#5eead4'],
                    borderRadius: 6,
                    maxBarThickness: 32
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const rev = Number(topRevenues[ctx.dataIndex] || 0).toFixed(2);
                                return ctx.parsed.x + ' units sold (RM ' + rev + ')';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }
})();
</script>

<?php require __DIR__ . '/../_foot.php'; ?>