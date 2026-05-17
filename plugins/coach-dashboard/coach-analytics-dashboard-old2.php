<?php
/**
 * Plugin Name: Coach Analytics Dashboard
 * Description: Interactive analytics dashboard for fitness coaches with real data integration
 * Version: 3.5
 * Author: Your Name
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CoachAnalyticsDashboard {
    
    private $current_client_id;
    private $current_user_id;
    
    // Algorithm thresholds
    private $BF_PLATEAU = 2.0;
    private $ACTIVITY_THRESHOLD = 0.05;
    private $DIET_PLATEAU_LOW = 0.05;
    private $DIET_PLATEAU_HIGH = 0.10;
    
    public function __construct() {
        $this->current_user_id = get_current_user_id();
        $this->current_client_id = $this->get_current_client_id();
        
        add_shortcode('coach_analytics', array($this, 'render_coach_dashboard_shortcode'));
        add_shortcode('coach_body_composition', array($this, 'render_body_composition_shortcode')); // NEW SHORTCODE
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // AJAX handlers
        add_action('wp_ajax_get_enhanced_client_data', array($this, 'ajax_get_enhanced_client_data'));
        add_action('wp_ajax_get_custom_range_data', array($this, 'ajax_get_custom_range_data'));
        add_action('wp_ajax_get_real_chart_data', array($this, 'ajax_get_real_chart_data'));
        add_action('wp_ajax_get_client_insights', array($this, 'ajax_get_client_insights'));
        add_action('wp_ajax_switch_client', array($this, 'ajax_switch_client'));
        add_action('wp_ajax_get_client_stats', array($this, 'ajax_get_client_stats'));
        add_action('wp_ajax_debug_client_data', array($this, 'ajax_debug_client_data'));
        add_action('wp_ajax_get_body_composition_data', array($this, 'ajax_get_body_composition_data')); // NEW AJAX
    }
    
    private function get_current_client_id() {
        if (isset($_GET['client_id']) && is_numeric($_GET['client_id'])) {
            return intval($_GET['client_id']);
        }
        
        $clients = $this->get_coach_clients($this->current_user_id);
        if (!empty($clients)) {
            return $clients[0]->ID;
        }
        
        return $this->current_user_id;
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true);
        wp_enqueue_script('coach-analytics-js', plugin_dir_url(__FILE__) . 'coach-analytics.js', array('jquery', 'chart-js'), '3.5', true);
        wp_enqueue_style('coach-analytics-css', plugin_dir_url(__FILE__) . 'coach-analytics.css', array(), '3.5');
        
        wp_add_inline_style('coach-analytics-css', $this->get_enhanced_css());
        
        wp_localize_script('coach-analytics-js', 'coachAnalytics', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'client_id' => $this->current_client_id,
            'nonce' => wp_create_nonce('coach_analytics_nonce'),
            'custom_nonce' => wp_create_nonce('coach_custom_range_nonce')
        ));
    }
    
    private function get_enhanced_css() {
        return '
        <style>
        .coach-analytics-dashboard { max-width: 1400px; margin: 0 auto; padding: 20px; font-family: system-ui; }
        .client-selector { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .client-selector select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; min-width: 250px; }
        .client-stats { margin-left: auto; color: #495057; font-size: 14px; }
        .no-clients-message, .no-data-message { background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px; }
        .real-data-indicator { background: #d4edda; color: #155724; padding: 10px 15px; border-radius: 6px; margin-bottom: 15px; }
        .demo-data-indicator { background: #fff3cd; color: #856404; padding: 10px 15px; border-radius: 6px; margin-bottom: 15px; }
        .debug-info { background: #e9ecef; padding: 15px; border-radius: 8px; margin: 10px 0; font-family: monospace; font-size: 12px; }
        .debug-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .debug-table th, .debug-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .debug-table th { background: #34495e; color: white; }
        .coach-tabs { display: flex; border-bottom: 2px solid #dee2e6; margin-bottom: 20px; flex-wrap: wrap; }
        .tab-button { padding: 12px 24px; background: none; border: none; border-bottom: 3px solid transparent; cursor: pointer; transition: all 0.3s ease; color: #6c757d; }
        .tab-button:hover { color: #495057; background: #f8f9fa; }
        .tab-button.active { border-bottom-color: #007cba; color: #007cba; font-weight: 600; }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .enhanced-data-table-view { background: white; border-radius: 12px; padding: 25px; margin: 20px 0; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .quick-stats-overview { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid #3498db; display: flex; align-items: center; gap: 15px; }
        .stat-value { font-size: 1.8em; font-weight: bold; color: #2c3e50; }
        .stat-label { color: #6c757d; font-size: 0.9em; margin-top: 5px; }
        .time-period-selector { display: flex; gap: 8px; margin-bottom: 15px; flex-wrap: wrap; }
        .time-period-btn { padding: 10px 20px; background: #f8f9fa; border: 2px solid #e9ecef; border-radius: 8px; cursor: pointer; transition: all 0.3s ease; }
        .time-period-btn.active { background: #3498db; color: white; border-color: #3498db; }
        .data-table-tabs { display: flex; border-bottom: 2px solid #dee2e6; margin-bottom: 20px; flex-wrap: wrap; }
        .data-tab { padding: 12px 24px; background: none; border: none; border-bottom: 3px solid transparent; cursor: pointer; color: #6c757d; transition: all 0.3s ease; }
        .data-tab.active { border-bottom-color: #3498db; color: #3498db; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
        .table-container { background: white; border-radius: 8px; border: 1px solid #e9ecef; margin-bottom: 20px; overflow: hidden; }
        .table-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: #f8f9fa; border-bottom: 1px solid #e9ecef; flex-wrap: wrap; gap: 10px; }
        .table-wrapper { overflow-x: auto; max-height: 600px; overflow-y: auto; }
        .data-table { width: 100%; border-collapse: collapse; background: white; min-width: 800px; }
        .data-table th { background: #34495e; color: white; padding: 15px 12px; text-align: left; font-weight: 600; position: sticky; top: 0; }
        .data-table td { padding: 12px 15px; border-bottom: 1px solid #ecf0f1; }
        .data-table tr:hover { background: #f8f9fa; }
        .metric-badge { display: inline-block; padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: 600; }
        .badge-excellent { background: #d4edda; color: #155724; }
        .badge-good { background: #d1ecf1; color: #0c5460; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .loading-row { text-align: center; color: #6c757d; font-style: italic; padding: 30px !important; }
        .chart-section { background: white; border-radius: 8px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); }
        .chart-container { position: relative; height: 300px; width: 100%; }
        .insight-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px; padding: 20px; margin: 10px 0; color: white; }
        .insight-card.excellent { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .insight-card.good { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .insight-card.warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .insight-card.info { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); color: #333; }
        .loading-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255,255,255,0.8); display: flex; align-items: center; justify-content: center; z-index: 1000; }
        .spinner { border: 4px solid #f3f3f3; border-top: 4px solid #3498db; border-radius: 50%; width: 40px; height: 40px; animation: spin 2s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        /* NEW: ESP32 Body Composition Section */
        .body-composition-dashboard { max-width: 1400px; margin: 0 auto; padding: 20px; font-family: system-ui; }
        .esp32-data-section { background: white; border-radius: 12px; padding: 25px; margin: 20px 0; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .esp32-data-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .esp32-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .esp32-stat-card { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #3498db; }
        .esp32-stat-value { font-size: 1.5em; font-weight: bold; color: #2c3e50; }
        .esp32-stat-label { color: #6c757d; font-size: 0.85em; margin-top: 5px; }
        .esp32-measurement-card { background: white; border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-bottom: 10px; }
        .esp32-measurement-card.pending { border-left: 4px solid #ffb900; background: #fffbf0; }
        .esp32-measurement-card.assigned { border-left: 4px solid #28a745; background: #f8fff9; }
        .measurement-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 10px; }
        .measurement-value { font-weight: bold; color: #2c3e50; }
        .measurement-meta { font-size: 0.8em; color: #6c757d; }
        .assign-measurement-btn { background: #007cba; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; margin-top: 10px; }
        .assign-measurement-btn:hover { background: #005a87; }
        </style>
        ';
    }

    // NEW: Separate shortcode for body composition data
    public function render_body_composition_shortcode($atts) {
        if (!$this->user_has_access()) {
            return '<div class="coach-analytics-error">Access denied. Coach role required.</div>';
        }
        
        $atts = shortcode_atts(array(
            'client_id' => '',
            'show_chart' => 'yes',
            'show_table' => 'yes',
            'days' => '30'
        ), $atts);
        
        ob_start();
        $this->render_body_composition_dashboard($atts);
        return ob_get_clean();
    }

    // NEW: Render body composition dashboard
    private function render_body_composition_dashboard($atts = array()) {
        $clients = $this->get_coach_clients($this->current_user_id);
        $default_client_id = !empty($clients) ? $clients[0]->ID : $this->current_user_id;
        $client_id = !empty($atts['client_id']) ? intval($atts['client_id']) : $default_client_id;
        ?>
        <div class="body-composition-dashboard" id="body-composition-dashboard">
            <div class="client-selector-section">
                <?php $this->render_body_composition_client_selector($clients, $client_id); ?>
            </div>
            
            <div id="body-composition-data-status">
                <?php $this->render_body_composition_data_status($client_id); ?>
            </div>
            
            <div class="esp32-data-section">
                <div class="esp32-data-header">
                    <h3>⚖️ Body Composition Analytics - <span id="body-comp-client-name"><?php echo $this->get_client_name($client_id); ?></span></h3>
                    <div class="time-period-selector">
                        <button class="time-period-btn active" data-period="30days">Last 30 Days</button>
                        <button class="time-period-btn" data-period="90days">Last 90 Days</button>
                        <button class="time-period-btn" data-period="all">All Time</button>
                    </div>
                </div>
                
                <div class="real-data-indicator" id="body-comp-data-status">
                    Loading body composition data from ESP32 measurements...
                </div>
                
                <div class="esp32-stats-grid" id="body-comp-stats-overview">
                    <div class="esp32-stat-card">
                        <div class="esp32-stat-value" id="body-comp-total-measurements">0</div>
                        <div class="esp32-stat-label">Total Measurements</div>
                    </div>
                    <div class="esp32-stat-card">
                        <div class="esp32-stat-value" id="body-comp-latest-bodyfat">--</div>
                        <div class="esp32-stat-label">Latest Body Fat %</div>
                    </div>
                    <div class="esp32-stat-card">
                        <div class="esp32-stat-value" id="body-comp-bodyfat-change">--</div>
                        <div class="esp32-stat-label">Body Fat Change</div>
                    </div>
                    <div class="esp32-stat-card">
                        <div class="esp32-stat-value" id="body-comp-avg-skinfold">--</div>
                        <div class="esp32-stat-label">Avg Skinfold (mm)</div>
                    </div>
                </div>

                <?php if ($atts['show_chart'] !== 'no'): ?>
                <div class="chart-section">
                    <h4>🔄 Body Fat Percentage Trend</h4>
                    <div class="chart-container">
                        <canvas id="bodyCompFatChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($atts['show_table'] !== 'no'): ?>
                <div class="table-container">
                    <div class="table-header">
                        <h4>Body Composition Measurements</h4>
                        <div>
                            <select id="body-comp-data-filter">
                                <option value="all">All Measurements</option>
                                <option value="assigned">Assigned Only</option>
                                <option value="pending">Pending Only</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-wrapper">
                        <table class="data-table" id="body-comp-data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Body Fat %</th>
                                    <th>Thigh (mm)</th>
                                    <th>Suprailiac (mm)</th>
                                    <th>Triceps (mm)</th>
                                    <th>Status</th>
                                    <th>Assigned By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="7" class="loading-row">Loading body composition data...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            let bodyCompChart = null;
            let currentBodyCompClientId = <?php echo $client_id; ?>;
            
            // Client selector change
            $('#body-comp-client-select').on('change', function() {
                const clientId = $(this).val();
                const clientName = $(this).find('option:selected').text();
                
                console.log('Switching to client:', clientId, clientName);
                currentBodyCompClientId = clientId;
                
                // Update client name
                $('#body-comp-client-name').text(clientName);
                
                // Load body composition data
                loadBodyCompositionData();
            });

            // Time period filter
            $('.body-composition-dashboard .time-period-btn').on('click', function() {
                $('.body-composition-dashboard .time-period-btn').removeClass('active');
                $(this).addClass('active');
                loadBodyCompositionData();
            });

            // Data filter
            $('#body-comp-data-filter').on('change', function() {
                loadBodyCompositionData();
            });

            function loadBodyCompositionData() {
                const clientId = currentBodyCompClientId;
                const period = $('.body-composition-dashboard .time-period-btn.active').data('period');
                const filter = $('#body-comp-data-filter').val();

                // Update status
                $('#body-comp-data-status').html('Loading body composition data...');

                // Show loading
                $('#body-composition-dashboard').append('<div class="loading-overlay"><div class="spinner"></div></div>');

                // Load via REST API
                $.ajax({
                    url: '<?php echo rest_url('esp32/v1/client-data/'); ?>' + clientId + '?days=' + (period === 'all' ? 365 : (period === '90days' ? 90 : 30)),
                    method: 'GET',
                    beforeSend: function(xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', '<?php echo wp_create_nonce('wp_rest'); ?>');
                    },
                    success: function(response) {
                        displayBodyCompositionData(response, filter);
                        $('.loading-overlay').remove();
                    },
                    error: function(xhr, status, error) {
                        $('#body-comp-data-status').html('<div class="demo-data-indicator">Error loading body composition data: ' + error + '</div>');
                        $('.loading-overlay').remove();
                    }
                });
            }

            function displayBodyCompositionData(data, filter) {
                // Update stats
                $('#body-comp-total-measurements').text(data.data_points || 0);
                
                if (data.readings && data.readings.length > 0) {
                    const latest = data.readings[0];
                    const first = data.readings[data.readings.length - 1];
                    
                    $('#body-comp-latest-bodyfat').text(latest.bodyfat_percent.toFixed(1) + '%');
                    
                    const bodyfatChange = latest.bodyfat_percent - first.bodyfat_percent;
                    $('#body-comp-bodyfat-change').text((bodyfatChange > 0 ? '+' : '') + bodyfatChange.toFixed(1) + '%');
                    
                    // Calculate average skinfold
                    const avgSkinfold = (latest.thigh + latest.suprailiac + latest.triceps) / 3;
                    $('#body-comp-avg-skinfold').text(avgSkinfold.toFixed(1));
                    
                    // Update status
                    $('#body-comp-data-status').html('<div class="real-data-indicator">✅ Displaying ' + data.data_points + ' body composition measurements</div>');
                    
                    // Display table data
                    displayBodyCompositionTable(data.readings, filter);
                    
                    // Create chart
                    <?php if ($atts['show_chart'] !== 'no'): ?>
                    createBodyCompositionChart(data.readings);
                    <?php endif; ?>
                } else {
                    $('#body-comp-data-status').html('<div class="demo-data-indicator">No body composition data available for this client.</div>');
                    $('#body-comp-data-table tbody').html('<tr><td colspan="7" class="no-data-message">No body composition measurements found.</td></tr>');
                }
            }

            function displayBodyCompositionTable(readings, filter) {
                const tbody = $('#body-comp-data-table tbody');
                let html = '';
                
                const filteredReadings = readings.filter(reading => {
                    if (filter === 'assigned') return reading.status === 'assigned';
                    if (filter === 'pending') return reading.status === 'pending';
                    return true;
                });

                if (filteredReadings.length === 0) {
                    html = '<tr><td colspan="7" class="no-data-message">No measurements match the selected filter.</td></tr>';
                } else {
                    filteredReadings.forEach(reading => {
                        const assignedBy = reading.measured_by ? 'Coach' : 'System';
                        const statusClass = reading.status === 'pending' ? 'badge-warning' : 'badge-good';
                        const statusText = reading.status === 'pending' ? 'Pending' : 'Assigned';
                        
                        html += `
                            <tr>
                                <td>${new Date(reading.created_at).toLocaleDateString()}</td>
                                <td><strong>${reading.bodyfat_percent.toFixed(1)}%</strong></td>
                                <td>${reading.thigh.toFixed(1)}</td>
                                <td>${reading.suprailiac.toFixed(1)}</td>
                                <td>${reading.triceps.toFixed(1)}</td>
                                <td><span class="metric-badge ${statusClass}">${statusText}</span></td>
                                <td>${assignedBy}</td>
                            </tr>
                        `;
                    });
                }
                
                tbody.html(html);
            }

            function createBodyCompositionChart(readings) {
                const ctx = document.getElementById('bodyCompFatChart');
                if (!ctx) return;

                // Sort readings chronologically for chart
                const sortedReadings = [...readings].sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
                
                const dates = sortedReadings.map(r => new Date(r.created_at).toLocaleDateString());
                const bodyFat = sortedReadings.map(r => r.bodyfat_percent);
                const thigh = sortedReadings.map(r => r.thigh);
                const suprailiac = sortedReadings.map(r => r.suprailiac);
                const triceps = sortedReadings.map(r => r.triceps);

                // Destroy existing chart
                if (bodyCompChart) {
                    bodyCompChart.destroy();
                }

                bodyCompChart = new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: dates,
                        datasets: [
                            {
                                label: 'Body Fat %',
                                data: bodyFat,
                                borderColor: '#3498db',
                                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                                tension: 0.4,
                                fill: true,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Thigh (mm)',
                                data: thigh,
                                borderColor: '#e74c3c',
                                backgroundColor: 'rgba(231, 76, 60, 0.1)',
                                tension: 0.4,
                                fill: false,
                                yAxisID: 'y1'
                            },
                            {
                                label: 'Suprailiac (mm)',
                                data: suprailiac,
                                borderColor: '#f39c12',
                                backgroundColor: 'rgba(243, 156, 18, 0.1)',
                                tension: 0.4,
                                fill: false,
                                yAxisID: 'y1'
                            },
                            {
                                label: 'Triceps (mm)',
                                data: triceps,
                                borderColor: '#9b59b6',
                                backgroundColor: 'rgba(155, 89, 182, 0.1)',
                                tension: 0.4,
                                fill: false,
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                title: {
                                    display: true,
                                    text: 'Body Fat %'
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: 'Skinfold (mm)'
                                },
                                grid: {
                                    drawOnChartArea: false,
                                },
                            }
                        }
                    }
                });
            }

            // Initial load
            loadBodyCompositionData();
        });
        </script>
        <?php
    }

    // NEW: Client selector for body composition
    private function render_body_composition_client_selector($clients, $current_client_id) {
        if (empty($clients)) {
            echo '<div class="no-clients-message">No clients found. Clients must be registered and assigned to you.</div>';
            return;
        }
        ?>
        <div class="client-selector">
            <label for="body-comp-client-select"><strong>👤 Select Client:</strong></label>
            <select id="body-comp-client-select">
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client->ID; ?>" <?php selected($current_client_id, $client->ID); ?>>
                        <?php echo esc_html($client->display_name . ' (' . $client->user_email . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="client-stats">
                Currently viewing: <strong><?php echo $this->get_client_name($current_client_id); ?></strong>
                | My Clients: <?php echo count($clients); ?>
            </span>
        </div>
        <?php
    }

    // NEW: Data status for body composition
    private function render_body_composition_data_status($client_id) {
        $real_data_available = $this->check_esp32_data_availability($client_id);
        
        if ($real_data_available) {
            echo '<div class="real-data-indicator">✅ Displaying body composition data from ESP32 measurements</div>';
        } else {
            echo '<div class="demo-data-indicator">⚠️ No body composition data available for client ID ' . $client_id . '. Use ESP32 device to take measurements.</div>';
        }
    }

    // NEW: Check ESP32 data availability
    private function check_esp32_data_availability($client_id) {
        $esp32_data = $this->get_esp32_data($client_id);
        return !empty($esp32_data);
    }

    // NEW: AJAX handler for body composition data
    public function ajax_get_body_composition_data() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        $period = sanitize_text_field($_POST['period']);
        
        $data = $this->get_esp32_data_for_period($client_id, $period);
        
        if (!empty($data)) {
            wp_send_json_success(['data' => $data]);
        } else {
            wp_send_json_error('No body composition data available for client ' . $client_id);
        }
    }

    // NEW: Get ESP32 data for specific period
    private function get_esp32_data_for_period($client_id, $period) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'esp32_data';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return null;
        }
        
        $days = 30;
        if ($period === '90days') $days = 90;
        if ($period === 'all') $days = 365;
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT id, device_id, thigh, suprailiac, triceps, bodyfat_percent, 
                   user_id, measured_by, status, created_at, assigned_at
            FROM {$table_name} 
            WHERE (user_id = %d OR status = 'pending')
            AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
            ORDER BY created_at DESC
            LIMIT 50
        ", $client_id, $days));
        
        return empty($results) ? null : $results;
    }

    // =========================================================================
    // EXISTING MAIN DASHBOARD CODE (UNCHANGED)
    // =========================================================================

    public function render_coach_dashboard_shortcode($atts) {
        if (!$this->user_has_access()) {
            return '<div class="coach-analytics-error">Access denied. Coach role required.</div>';
        }
        
        ob_start();
        $this->render_coach_dashboard();
        return ob_get_clean();
    }
    
    public function render_coach_dashboard() {
        $clients = $this->get_coach_clients($this->current_user_id);
        ?>
        <div class="coach-analytics-dashboard" id="coach-analytics-dashboard">
            <div class="client-selector-section">
                <?php $this->render_client_selector($clients); ?>
            </div>
            
            <!-- Debug Button -->
            <div style="margin-bottom: 20px;">
                <button class="action-btn" onclick="debugClientData()" style="background: #e74c3c;">🐛 Debug Data</button>
            </div>
            
            <div id="debug-container"></div>
            
            <div id="data-status-indicator">
                <?php $this->render_data_status_indicator(); ?>
            </div>
            
            <!-- Dashboard Tabs - AI Insights First -->
            <div class="coach-tabs">
                <button class="tab-button active" data-tab="insights">🤖 AI Insights</button>
                <button class="tab-button" data-tab="data-table">📊 Data Overview</button>
                <button class="tab-button" data-tab="data-charts">📈 Analytics</button>
            </div>
            
            <!-- Insights Dashboard - Now First -->
            <div id="insights-tab" class="tab-content active">
                <?php $this->render_insights_dashboard(); ?>
            </div>
            
            <!-- Enhanced Data Table Dashboard -->
            <div id="data-table-tab" class="tab-content">
                <?php $this->render_enhanced_data_table_dashboard(); ?>
            </div>
            
            <!-- Data Charts Dashboard -->
            <div id="data-charts-tab" class="tab-content">
                <?php $this->render_data_charts_dashboard(); ?>
            </div>
        </div>

        <script type="text/javascript">
        function debugClientData() {
            console.log('=== DEBUG CLIENT DATA ===');
            console.log('Current Client ID:', coachAnalytics.client_id);
            
            jQuery.post(coachAnalytics.ajax_url, {
                action: 'debug_client_data',
                client_id: coachAnalytics.client_id,
                nonce: coachAnalytics.nonce
            }, function(response) {
                console.log('Debug Response:', response);
                if (response.success) {
                    jQuery('#debug-container').html('<div class="debug-info">' + response.data.debug_html + '</div>');
                }
            });
        }
        
        jQuery(document).ready(function($) {
            $('#coach-client-select').on('change', function() {
                const clientId = $(this).val();
                const clientName = $(this).find('option:selected').text();
                
                console.log('Switching to client:', clientId, clientName);
                
                // Show loading state
                $('#coach-analytics-dashboard').append('<div class="loading-overlay"><div class="spinner"></div></div>');
                
                // Update URL without refresh
                const newUrl = new URL(window.location);
                newUrl.searchParams.set('client_id', clientId);
                window.history.pushState({}, '', newUrl);
                
                // Update coachAnalytics object
                if (typeof coachAnalytics !== 'undefined') {
                    coachAnalytics.client_id = clientId;
                }
                
                // Update client name displays
                $('.client-stats strong').text(clientName);
                $('#current-client-name').text(clientName);
                $('#charts-client-name').text(clientName);
                $('#insights-client-name').text(clientName);
                
                // Reload all data - start with insights
                reloadAllClientData(clientId);
            });
            
            function reloadAllClientData(clientId) {
                // Update data status
                $.post(coachAnalytics.ajax_url, {
                    action: 'get_client_stats',
                    client_id: clientId,
                    nonce: coachAnalytics.nonce
                }, function(response) {
                    if (response.success) {
                        $('#data-status-indicator').html(response.data.status_html);
                    }
                });
                
                // Load insights first since it's the default tab
                loadClientInsights();
                
                // Hide loading
                setTimeout(() => $('.loading-overlay').remove(), 1000);
            }
            
            window.addEventListener('popstate', function() {
                const urlParams = new URLSearchParams(window.location.search);
                const clientId = urlParams.get('client_id');
                if (clientId) {
                    $('#coach-client-select').val(clientId).trigger('change');
                }
            });
        });
        </script>
        <?php
    }
    
    private function user_has_access() {
        $user = wp_get_current_user();
        return in_array('coach', $user->roles) || in_array('administrator', $user->roles);
    }
    
    private function render_client_selector($clients) {
        if (empty($clients)) {
            echo '<div class="no-clients-message">No clients found. Clients must be registered and assigned to you.</div>';
            return;
        }
        ?>
        <div class="client-selector">
            <label for="coach-client-select"><strong>👤 Select Client:</strong></label>
            <select id="coach-client-select">
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client->ID; ?>" <?php selected($this->current_client_id, $client->ID); ?>>
                        <?php echo esc_html($client->display_name . ' (' . $client->user_email . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="client-stats">
                Currently viewing: <strong><?php echo $this->get_client_name($this->current_client_id); ?></strong>
                | My Clients: <?php echo count($clients); ?>
            </span>
        </div>
        <?php
    }
    
    private function render_data_status_indicator() {
        $real_data_available = $this->check_real_data_availability($this->current_client_id);
        
        if ($real_data_available) {
            echo '<div class="real-data-indicator">✅ Displaying real client data from database tables</div>';
        } else {
            echo '<div class="demo-data-indicator">⚠️ No real data available for client ID ' . $this->current_client_id . '. Check database tables.</div>';
        }
    }

    private function render_enhanced_data_table_dashboard() {
        ?>
        <div class="enhanced-data-table-view">
            <h3>📊 Client Data Overview - <span id="current-client-name"><?php echo $this->get_client_name($this->current_client_id); ?></span></h3>
            
            <div class="quick-stats-overview">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-content">
                        <div class="stat-value" id="total-data-points">0</div>
                        <div class="stat-label">Total Data Points</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⚖️</div>
                    <div class="stat-content">
                        <div class="stat-value" id="bodyfat-change">--</div>
                        <div class="stat-label">Body Fat Change</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💪</div>
                    <div class="stat-content">
                        <div class="stat-value" id="training-sessions">0</div>
                        <div class="stat-label">Training Sessions</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-content">
                        <div class="stat-value" id="data-confidence">0%</div>
                        <div class="stat-label">Data Confidence</div>
                    </div>
                </div>
            </div>

            <div class="time-period-section">
                <div class="time-period-selector">
                    <button class="time-period-btn active" data-period="7days">Last 7 Days</button>
                    <button class="time-period-btn" data-period="30days">Last 30 Days</button>
                    <button class="time-period-btn" data-period="90days">Last 90 Days</button>
                </div>
            </div>

            <div class="data-tabs-container">
                <div class="data-table-tabs">
                    <button class="data-tab active" data-tab="overview">📈 Overview</button>
                    <button class="data-tab" data-tab="body-stats">⚖️ Body Stats</button>
                    <button class="data-tab" data-tab="training">💪 Training</button>
                    <button class="data-tab" data-tab="nutrition">🍎 Nutrition</button>
                </div>

                <div id="overview-tab" class="tab-pane active">
                    <div class="table-container">
                        <div class="table-header">
                            <h4>Daily Overview</h4>
                        </div>
                        <div class="table-wrapper">
                            <table class="data-table" id="overview-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Body Metrics</th>
                                        <th>Training</th>
                                        <th>Nutrition</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="loading-row">Loading data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="body-stats-tab" class="tab-pane">
                    <div class="table-container">
                        <div class="table-header">
                            <h4>Body Composition</h4>
                        </div>
                        <div class="table-wrapper">
                            <table class="data-table" id="body-stats-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Weight</th>
                                        <th>Body Fat %</th>
                                        <th>Lean Mass</th>
                                        <th>TDEE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="loading-row">Loading data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="training-tab" class="tab-pane">
                    <div class="table-container">
                        <div class="table-header">
                            <h4>Training Sessions</h4>
                        </div>
                        <div class="table-wrapper">
                            <table class="data-table" id="training-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Muscle Group</th>
                                        <th>Exercise</th>
                                        <th>Sets x Reps</th>
                                        <th>Volume</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="loading-row">Loading data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="nutrition-tab" class="tab-pane">
                    <div class="table-container">
                        <div class="table-header">
                            <h4>Nutrition Logs</h4>
                        </div>
                        <div class="table-wrapper">
                            <table class="data-table" id="nutrition-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Calories</th>
                                        <th>Protein</th>
                                        <th>Carbs</th>
                                        <th>Fat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="5" class="loading-row">Loading data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_data_charts_dashboard() {
        ?>
        <div class="data-charts-dashboard">
            <h3>📈 Analytics Dashboard - <span id="charts-client-name"><?php echo $this->get_client_name($this->current_client_id); ?></span></h3>
            
            <div class="real-data-indicator" id="charts-data-status">
                Loading real data from integrated systems...
            </div>
            
            <div class="chart-section">
                <h4>🔄 Body Fat Percentage Trend</h4>
                <div class="chart-container">
                    <canvas id="bodyFatChart"></canvas>
                </div>
            </div>
            
            <div class="chart-section">
                <h4>💪 Training Volume Over Time</h4>
                <div class="chart-container">
                    <canvas id="exerciseVolumeChart"></canvas>
                </div>
            </div>
            
            <div class="chart-section">
                <h4>🍎 Nutrition Intake vs Targets</h4>
                <div class="chart-container">
                    <canvas id="nutritionChart"></canvas>
                </div>
            </div>
        </div>
        <?php
    }

    private function render_insights_dashboard() {
        ?>
        <div class="insights-dashboard">
            <h3>🤖 AI Coach Insights - <span id="insights-client-name"><?php echo $this->get_client_name($this->current_client_id); ?></span></h3>
            
            <div class="real-data-indicator" id="insights-data-status">
                Analyzing client data for insights...
            </div>
            
            <div id="insights-container">
                <div class="loading-row">Generating insights based on client data...</div>
            </div>
        </div>
        <?php
    }

    // =========================================================================
    // CLIENT MANAGEMENT - ONLY SHOW COACH'S CLIENTS
    // =========================================================================

    private function get_coach_clients($coach_id) {
        global $wpdb;
        
        // Method 1: Check if coach-client relationship table exists
        $relationship_table = $wpdb->prefix . 'coach_client_relationships';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$relationship_table'") == $relationship_table;
        
        if ($table_exists) {
            // Use coach-client relationship table
            $clients = $wpdb->get_results($wpdb->prepare("
                SELECT u.ID, u.display_name, u.user_email 
                FROM {$wpdb->users} u
                INNER JOIN $relationship_table ccr ON u.ID = ccr.client_id
                WHERE ccr.coach_id = %d AND ccr.status = 'active'
                ORDER BY u.display_name ASC
            ", $coach_id));
            
            if (!empty($clients)) {
                error_log("Coach Analytics: Found " . count($clients) . " clients via relationship table for coach $coach_id");
                return $clients;
            }
        }
        
        // Method 2: Check user meta for coach assignment
        $clients = $wpdb->get_results($wpdb->prepare("
            SELECT u.ID, u.display_name, u.user_email 
            FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
            WHERE um.meta_key = 'assigned_coach' AND um.meta_value = %d
            ORDER BY u.display_name ASC
        ", $coach_id));
        
        if (!empty($clients)) {
            error_log("Coach Analytics: Found " . count($clients) . " clients via user meta for coach $coach_id");
            return $clients;
        }
        
        // Method 3: Fallback - get users with 'client' role (only if coach has no specific assignments)
        $client_users = get_users(array(
            'role' => 'client',
            'number' => 10,
            'orderby' => 'display_name',
            'order' => 'ASC'
        ));
        
        if (!empty($client_users)) {
            error_log("Coach Analytics: Found " . count($client_users) . " clients with 'client' role for coach $coach_id");
            return $client_users;
        }
        
        // Method 4: Ultimate fallback - get any users except current coach and other coaches
        $clients = $wpdb->get_results($wpdb->prepare("
            SELECT ID, display_name, user_email 
            FROM {$wpdb->users} 
            WHERE ID != %d 
            AND ID NOT IN (
                SELECT user_id FROM {$wpdb->usermeta} 
                WHERE meta_key = '{$wpdb->prefix}capabilities' 
                AND meta_value LIKE '%coach%'
            )
            ORDER BY display_name ASC
            LIMIT 10
        ", $coach_id));
        
        error_log("Coach Analytics: Found " . count($clients) . " clients via fallback for coach $coach_id");
        return $clients;
    }

    // =========================================================================
    // DATA INTEGRATION METHODS WITH DEBUG OUTPUT
    // =========================================================================

    public function ajax_debug_client_data() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        
        $debug_info = $this->get_debug_info($client_id);
        
        wp_send_json_success([
            'debug_html' => $debug_info,
            'client_id' => $client_id
        ]);
    }

    private function get_debug_info($client_id) {
        global $wpdb;
        
        $debug_html = "<h4>🔍 DEBUG INFO - Client ID: {$client_id}</h4>";
        
        // Check if tables exist
        $tables = ['body_stats', 'exercise_history', 'nutrition_history', 'esp32_data'];
        $debug_html .= "<h5>📊 Table Existence Check:</h5>";
        $debug_html .= "<table class='debug-table'>";
        $debug_html .= "<tr><th>Table Name</th><th>Exists</th><th>Row Count</th></tr>";
        
        foreach ($tables as $table) {
            $table_name = $wpdb->prefix . $table;
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
            $row_count = $table_exists ? $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE user_id = $client_id") : 0;
            $debug_html .= "<tr>";
            $debug_html .= "<td>{$table_name}</td>";
            $debug_html .= "<td>" . ($table_exists ? '✅' : '❌') . "</td>";
            $debug_html .= "<td>{$row_count}</td>";
            $debug_html .= "</tr>";
        }
        $debug_html .= "</table>";
        
        // Check ESP32 data specifically
        $esp32_table = $wpdb->prefix . 'esp32_data';
        if ($wpdb->get_var("SHOW TABLES LIKE '$esp32_table'") == $esp32_table) {
            $esp32_data = $wpdb->get_results($wpdb->prepare("SELECT * FROM $esp32_table WHERE user_id = %d OR status = 'pending' LIMIT 10", $client_id));
            $debug_html .= "<h6>ESP32 Data (First 10 records):</h6>";
            if (!empty($esp32_data)) {
                $debug_html .= "<table class='debug-table'>";
                $debug_html .= "<tr><th>ID</th><th>Body Fat %</th><th>Status</th><th>User ID</th><th>Created</th></tr>";
                foreach ($esp32_data as $data) {
                    $debug_html .= "<tr>";
                    $debug_html .= "<td>{$data->id}</td>";
                    $debug_html .= "<td>{$data->bodyfat_percent}</td>";
                    $debug_html .= "<td>{$data->status}</td>";
                    $debug_html .= "<td>{$data->user_id}</td>";
                    $debug_html .= "<td>{$data->created_at}</td>";
                    $debug_html .= "</tr>";
                }
                $debug_html .= "</table>";
            } else {
                $debug_html .= "<p>No ESP32 data found for client ID {$client_id}</p>";
            }
        }
        
        return $debug_html;
    }

    private function check_real_data_availability($client_id) {
        $body_stats = $this->get_body_stats_data($client_id);
        $exercise_data = $this->get_exercise_data($client_id);
        $nutrition_data = $this->get_nutrition_data($client_id);
        $esp32_data = $this->get_esp32_data($client_id);
        
        return !empty($body_stats) || !empty($exercise_data) || !empty($nutrition_data) || !empty($esp32_data);
    }

    // Get body stats from wp_body_stats table
    private function get_body_stats_data($client_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'body_stats';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            error_log("Coach Analytics: Table $table_name does not exist");
            return null;
        }
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT body_weight, body_fat, lean_mass, tdee, created_at 
            FROM {$table_name} 
            WHERE user_id = %d
            ORDER BY created_at DESC 
            LIMIT 30
        ", $client_id));
        
        error_log("Coach Analytics: Body stats query for client $client_id returned " . count($results) . " results");
        
        return empty($results) ? null : $results;
    }

    // Get exercise data from wp_exercise_history table with actual exercise names
    private function get_exercise_data($client_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'exercise_history';
        $exercises_table = $wpdb->prefix . 'program_exercises';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            error_log("Coach Analytics: Table $table_name does not exist");
            return null;
        }
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT eh.muscle_group, eh.exercise_id, eh.sets_done, eh.reps_done, eh.completed_at,
                   pe.exercise_name 
            FROM {$table_name} eh
            LEFT JOIN {$exercises_table} pe ON eh.exercise_id = pe.id
            WHERE eh.user_id = %d 
            AND eh.completed_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY eh.completed_at DESC
            LIMIT 50
        ", $client_id));
        
        error_log("Coach Analytics: Exercise data query for client $client_id returned " . count($results) . " results");
        
        return empty($results) ? null : $results;
    }

    // Get nutrition data from wp_nutrition_history table
    private function get_nutrition_data($client_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'nutrition_history';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            error_log("Coach Analytics: Table $table_name does not exist");
            return null;
        }
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT date, daily_target, totals
            FROM {$table_name} 
            WHERE user_id = %d 
            AND date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY date DESC
            LIMIT 30
        ", $client_id));
        
        error_log("Coach Analytics: Nutrition data query for client $client_id returned " . count($results) . " results");
        
        return empty($results) ? null : $results;
    }

    // NEW: Get ESP32 body composition data
    private function get_esp32_data($client_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'esp32_data';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            error_log("Coach Analytics: Table $table_name does not exist");
            return null;
        }
        
        $results = $wpdb->get_results($wpdb->prepare("
            SELECT id, device_id, thigh, suprailiac, triceps, bodyfat_percent, 
                   user_id, measured_by, status, created_at, assigned_at
            FROM {$table_name} 
            WHERE (user_id = %d OR status = 'pending')
            AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY created_at DESC
            LIMIT 50
        ", $client_id));
        
        error_log("Coach Analytics: ESP32 data query for client $client_id returned " . count($results) . " results");
        
        return empty($results) ? null : $results;
    }

    // =========================================================================
    // AJAX HANDLERS
    // =========================================================================

    public function ajax_get_real_chart_data() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        $real_data = $this->get_real_client_data($client_id);
        
        if (!empty($real_data)) {
            wp_send_json_success(['data' => $real_data]);
        } else {
            wp_send_json_error('No real data available for client ' . $client_id);
        }
    }

    public function ajax_get_enhanced_client_data() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        $tab = sanitize_text_field($_POST['tab']);
        $period = sanitize_text_field($_POST['period']);
        
        $data = $this->generate_table_data($client_id, $tab, $period);
        $stats = $this->calculate_quick_stats($client_id, $period);
        
        wp_send_json_success([
            'data' => $data,
            'stats' => $stats
        ]);
    }

    public function ajax_get_client_insights() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        $insights = $this->generate_real_insights($client_id);
        
        wp_send_json_success(['insights' => $insights]);
    }

    public function ajax_get_client_stats() {
        check_ajax_referer('coach_analytics_nonce', 'nonce');
        
        $client_id = intval($_POST['client_id']);
        $real_data_available = $this->check_real_data_availability($client_id);
        
        if ($real_data_available) {
            $status_html = '<div class="real-data-indicator">✅ Displaying real client data from database tables</div>';
        } else {
            $status_html = '<div class="demo-data-indicator">⚠️ No real data available for client ID ' . $client_id . '. Check database tables.</div>';
        }
        
        wp_send_json_success([
            'status_html' => $status_html,
            'client_name' => $this->get_client_name($client_id)
        ]);
    }

    // =========================================================================
    // DATA PROCESSING METHODS
    // =========================================================================

    private function get_real_client_data($client_id) {
        $data = [
            'bodyStats' => $this->process_body_stats_data($client_id),
            'exerciseData' => $this->process_exercise_data($client_id),
            'nutritionData' => $this->process_nutrition_data($client_id),
            'esp32Data' => $this->process_esp32_data($client_id),
            'hasRealData' => $this->check_real_data_availability($client_id)
        ];
        
        return $data;
    }

    private function process_body_stats_data($client_id) {
        $body_stats = $this->get_body_stats_data($client_id);
        
        if (empty($body_stats)) {
            return null;
        }
        
        $dates = [];
        $weights = [];
        $body_fat = [];
        $lean_mass = [];
        $tdee = [];
        
        foreach ($body_stats as $record) {
            $dates[] = date('M j', strtotime($record->created_at));
            $weights[] = floatval($record->body_weight);
            $body_fat[] = floatval($record->body_fat);
            $lean_mass[] = floatval($record->lean_mass);
            $tdee[] = intval($record->tdee);
        }
        
        return [
            'dates' => array_reverse($dates),
            'weights' => array_reverse($weights),
            'body_fat' => array_reverse($body_fat),
            'lean_mass' => array_reverse($lean_mass),
            'tdee' => array_reverse($tdee)
        ];
    }

    private function process_exercise_data($client_id) {
        $exercise_data = $this->get_exercise_data($client_id);
        
        if (empty($exercise_data)) {
            return null;
        }
        
        // Group by date
        $grouped_data = [];
        foreach ($exercise_data as $record) {
            $date = date('Y-m-d', strtotime($record->completed_at));
            if (!isset($grouped_data[$date])) {
                $grouped_data[$date] = [
                    'volume' => 0,
                    'exercises' => [],
                    'muscle_groups' => [],
                    'exercise_names' => []
                ];
            }
            
            $volume = $record->sets_done * $record->reps_done;
            $grouped_data[$date]['volume'] += $volume;
            $grouped_data[$date]['exercises'][] = $record->muscle_group;
            $grouped_data[$date]['muscle_groups'][] = $record->muscle_group;
            $grouped_data[$date]['exercise_names'][] = $record->exercise_name ?: 'Exercise #' . $record->exercise_id;
        }
        
        $dates = [];
        $volumes = [];
        $exercise_counts = [];
        $exercise_names = [];
        
        foreach ($grouped_data as $date => $data) {
            $dates[] = date('M j', strtotime($date));
            $volumes[] = $data['volume'];
            $exercise_counts[] = count(array_unique($data['exercises']));
            $exercise_names[$date] = $data['exercise_names'];
        }
        
        return [
            'dates' => array_reverse($dates),
            'volumes' => array_reverse($volumes),
            'exercise_counts' => array_reverse($exercise_counts),
            'exercise_names' => $exercise_names,
            'raw_data' => $exercise_data
        ];
    }

    private function process_nutrition_data($client_id) {
        $nutrition_data = $this->get_nutrition_data($client_id);
        
        if (empty($nutrition_data)) {
            return null;
        }
        
        $dates = [];
        $calories = [];
        $protein = [];
        $carbs = [];
        $fat = [];
        $target_calories = [];
        $target_protein = [];
        
        foreach ($nutrition_data as $record) {
            $dates[] = date('M j', strtotime($record->date));
            
            // Parse totals
            $totals = unserialize($record->totals);
            $calories[] = intval($totals['calories'] ?? 0);
            $protein[] = intval($totals['protein'] ?? 0);
            $carbs[] = intval($totals['carbs'] ?? 0);
            $fat[] = intval($totals['fat'] ?? 0);
            
            // Parse targets
            $targets = unserialize($record->daily_target);
            $target_calories[] = intval($targets['calories'] ?? 0);
            $target_protein[] = intval($targets['protein'] ?? 0);
        }
        
        return [
            'dates' => array_reverse($dates),
            'calories' => array_reverse($calories),
            'protein' => array_reverse($protein),
            'carbs' => array_reverse($carbs),
            'fat' => array_reverse($fat),
            'target_calories' => array_reverse($target_calories),
            'target_protein' => array_reverse($target_protein)
        ];
    }

    // NEW: Process ESP32 data for analytics
    private function process_esp32_data($client_id) {
        $esp32_data = $this->get_esp32_data($client_id);
        
        if (empty($esp32_data)) {
            return null;
        }
        
        $dates = [];
        $body_fat = [];
        $thigh = [];
        $suprailiac = [];
        $triceps = [];
        $status = [];
        
        foreach ($esp32_data as $record) {
            $dates[] = date('M j', strtotime($record->created_at));
            $body_fat[] = floatval($record->bodyfat_percent);
            $thigh[] = floatval($record->thigh);
            $suprailiac[] = floatval($record->suprailiac);
            $triceps[] = floatval($record->triceps);
            $status[] = $record->status;
        }
        
        return [
            'dates' => array_reverse($dates),
            'body_fat' => array_reverse($body_fat),
            'thigh' => array_reverse($thigh),
            'suprailiac' => array_reverse($suprailiac),
            'triceps' => array_reverse($triceps),
            'status' => array_reverse($status),
            'raw_data' => $esp32_data
        ];
    }

    private function generate_table_data($client_id, $tab, $period = '7days') {
        $real_data = $this->get_real_client_data($client_id);
        
        if (empty($real_data) || !$real_data['hasRealData']) {
            return '<tr><td colspan="5" class="no-data-message">No data available for client ID ' . $client_id . '</td></tr>';
        }
        
        switch ($tab) {
            case 'overview':
                return $this->generate_overview_table($client_id, $real_data, $period);
            case 'body-stats':
                return $this->generate_body_stats_table($client_id, $real_data, $period);
            case 'training':
                return $this->generate_training_table($client_id, $real_data, $period);
            case 'nutrition':
                return $this->generate_nutrition_table($client_id, $real_data, $period);
            default:
                return '<tr><td colspan="5" class="no-data-message">Invalid tab selected</td></tr>';
        }
    }

    private function generate_overview_table($client_id, $real_data, $period) {
        $html = '';
        
        if (!empty($real_data['bodyStats'])) {
            $dates = $real_data['bodyStats']['dates'];
            $body_fat = $real_data['bodyStats']['body_fat'];
            $weights = $real_data['bodyStats']['weights'];
            
            for ($i = 0; $i < min(10, count($dates)); $i++) {
                $workout_data = $this->get_workout_data_for_date($real_data, $dates[$i]);
                $nutrition_data = $this->get_nutrition_data_for_date($real_data, $dates[$i]);
                
                $status = $this->calculate_daily_status(!empty($body_fat[$i]), !empty($workout_data), !empty($nutrition_data));
                
                $html .= "
                <tr>
                    <td>{$dates[$i]}</td>
                    <td>" . (isset($body_fat[$i]) ? "BF: " . $body_fat[$i] . "%, W: " . $weights[$i] . "kg" : "No data") . "</td>
                    <td>" . ($workout_data ? "Volume: " . number_format($workout_data['volume']) : "No workout") . "</td>
                    <td>" . ($nutrition_data ? "Cal: " . number_format($nutrition_data['calories']) : "No data") . "</td>
                    <td><span class='metric-badge badge-{$status}'>" . ucfirst($status) . "</span></td>
                </tr>";
            }
        }
        
        return $html ?: '<tr><td colspan="5" class="no-data-message">No overview data available</td></tr>';
    }

    private function generate_body_stats_table($client_id, $real_data, $period) {
        $html = '';
        
        if (!empty($real_data['bodyStats'])) {
            $dates = $real_data['bodyStats']['dates'];
            $weights = $real_data['bodyStats']['weights'];
            $body_fat = $real_data['bodyStats']['body_fat'];
            $lean_mass = $real_data['bodyStats']['lean_mass'];
            $tdee = $real_data['bodyStats']['tdee'];
            
            for ($i = 0; $i < min(10, count($dates)); $i++) {
                $html .= "
                <tr>
                    <td>{$dates[$i]}</td>
                    <td>" . (isset($weights[$i]) ? number_format($weights[$i], 1) . " kg" : "--") . "</td>
                    <td>" . (isset($body_fat[$i]) ? $body_fat[$i] . "%" : "--") . "</td>
                    <td>" . (isset($lean_mass[$i]) ? number_format($lean_mass[$i], 1) . " kg" : "--") . "</td>
                    <td>" . (isset($tdee[$i]) ? number_format($tdee[$i]) : "--") . "</td>
                </tr>";
            }
        }
        
        return $html ?: '<tr><td colspan="5" class="no-data-message">No body stats data available</td></tr>';
    }

    private function generate_training_table($client_id, $real_data, $period) {
        $html = '';
        $exercise_data = $this->get_exercise_data($client_id);
        
        if (!empty($exercise_data)) {
            $count = 0;
            foreach ($exercise_data as $record) {
                if ($count >= 15) break;
                
                // Use actual exercise name if available, otherwise fall back to ID
                $exercise_name = $record->exercise_name ?: 'Exercise #' . $record->exercise_id;
                
                $html .= "
                <tr>
                    <td>" . date('M j', strtotime($record->completed_at)) . "</td>
                    <td>{$record->muscle_group}</td>
                    <td>{$exercise_name}</td>
                    <td>{$record->sets_done} x {$record->reps_done}</td>
                    <td>" . number_format($record->sets_done * $record->reps_done) . "</td>
                </tr>";
                $count++;
            }
        }
        
        return $html ?: '<tr><td colspan="5" class="no-data-message">No training data available</td></tr>';
    }

    private function generate_nutrition_table($client_id, $real_data, $period) {
        $html = '';
        
        if (!empty($real_data['nutritionData'])) {
            $dates = $real_data['nutritionData']['dates'];
            $calories = $real_data['nutritionData']['calories'];
            $protein = $real_data['nutritionData']['protein'];
            $carbs = $real_data['nutritionData']['carbs'];
            $fat = $real_data['nutritionData']['fat'];
            
            for ($i = 0; $i < min(10, count($dates)); $i++) {
                $html .= "
                <tr>
                    <td>{$dates[$i]}</td>
                    <td>" . (isset($calories[$i]) ? number_format($calories[$i]) : "--") . "</td>
                    <td>" . (isset($protein[$i]) ? $protein[$i] . "g" : "--") . "</td>
                    <td>" . (isset($carbs[$i]) ? $carbs[$i] . "g" : "--") . "</td>
                    <td>" . (isset($fat[$i]) ? $fat[$i] . "g" : "--") . "</td>
                </tr>";
            }
        }
        
        return $html ?: '<tr><td colspan="5" class="no-data-message">No nutrition data available</td></tr>';
    }

    private function generate_real_insights($client_id) {
        $real_data = $this->get_real_client_data($client_id);
        
        if (empty($real_data) || !$real_data['hasRealData']) {
            return [
                [
                    'type' => 'info',
                    'icon' => 'ℹ️',
                    'title' => 'Data Collection Needed',
                    'message' => 'No client data found in database tables for client ID ' . $client_id . '. Connect devices and trackers to generate insights.',
                    'priority' => 'medium'
                ]
            ];
        }
        
        $insights = [];
        
        // Enhanced insights using the Python algorithms
        $trend_insights = $this->generate_trend_analysis_insights($real_data);
        $anomaly_insights = $this->generate_anomaly_insights($real_data);
        $performance_insights = $this->generate_performance_insights($real_data);
        
        $insights = array_merge($insights, $trend_insights, $anomaly_insights, $performance_insights);
        
        // NEW: ESP32-specific insights
        $esp32_insights = $this->generate_esp32_insights($real_data);
        $insights = array_merge($insights, $esp32_insights);
        
        // If no specific insights, provide general analysis
        if (empty($insights)) {
            $insights[] = [
                'type' => 'info',
                'icon' => '📊',
                'title' => 'Data Analysis Complete',
                'message' => 'All metrics are within expected ranges. Continue current program.',
                'priority' => 'low'
            ];
        }
        
        return $insights;
    }
    
    /**
     * NEW: Generate ESP32-specific insights
     */
    private function generate_esp32_insights($real_data) {
        $insights = [];
        
        if (!empty($real_data['esp32Data'])) {
            $body_fat = $real_data['esp32Data']['body_fat'];
            $thigh = $real_data['esp32Data']['thigh'];
            $suprailiac = $real_data['esp32Data']['suprailiac'];
            $triceps = $real_data['esp32Data']['triceps'];
            
            // Body fat trend analysis
            if (count($body_fat) >= 3) {
                $trend = $this->analyze_trend($body_fat, $this->BF_PLATEAU/100);
                
                if ($trend['classification'] === 'Improving') {
                    $insights[] = [
                        'type' => 'excellent',
                        'icon' => '📉',
                        'title' => 'Body Fat: Positive Trend',
                        'message' => 'Client shows consistent body fat reduction based on caliper measurements.',
                        'priority' => 'low'
                    ];
                } elseif ($trend['classification'] === 'Regression') {
                    $insights[] = [
                        'type' => 'warning',
                        'icon' => '📈',
                        'title' => 'Body Fat: Concerning Trend',
                        'message' => 'Body fat measurements show increasing trend. Consider nutritional adjustments.',
                        'priority' => 'high'
                    ];
                }
                
                // Check for significant changes
                if (count($body_fat) >= 2) {
                    $latest_change = $body_fat[0] - $body_fat[1];
                    if (abs($latest_change) > 1.0) {
                        $insights[] = [
                            'type' => 'info',
                            'icon' => '⚡',
                            'title' => 'Significant Body Fat Change',
                            'message' => 'Recent body fat measurement changed by ' . abs($latest_change) . '%. Verify measurement consistency.',
                            'priority' => 'medium'
                        ];
                    }
                }
            }
            
            // Skinfold consistency analysis
            if (count($thigh) >= 3) {
                $thigh_variance = $this->calculate_variance($thigh);
                $suprailiac_variance = $this->calculate_variance($suprailiac);
                $triceps_variance = $this->calculate_variance($triceps);
                
                $total_variance = ($thigh_variance + $suprailiac_variance + $triceps_variance) / 3;
                
                if ($total_variance > 5.0) { // High variance threshold for skinfolds
                    $insights[] = [
                        'type' => 'warning',
                        'icon' => '🎯',
                        'title' => 'Measurement Consistency',
                        'message' => 'Skinfold measurements show high variability. Ensure consistent measurement technique.',
                        'priority' => 'medium'
                    ];
                }
            }
        }
        
        return $insights;
    }
    
    /**
     * Enhanced trend analysis using Python algorithms - FIXED VERSION
     */
    private function generate_trend_analysis_insights($real_data) {
        $insights = [];
        
        // Body fat trend analysis
        if (!empty($real_data['bodyStats']['body_fat'])) {
            $body_fat_values = $real_data['bodyStats']['body_fat'];
            $trend = $this->analyze_trend($body_fat_values, $this->BF_PLATEAU/100);
            
            if ($trend['classification'] === 'Improving') {
                $insights[] = [
                    'type' => 'excellent',
                    'icon' => '📉',
                    'title' => 'Body Fat Trend: Improving',
                    'message' => 'Client shows consistent body fat reduction trend. Current program is effective.',
                    'priority' => 'low'
                ];
            } elseif ($trend['classification'] === 'Regression') {
                $insights[] = [
                    'type' => 'warning',
                    'icon' => '📈',
                    'title' => 'Body Fat Trend: Concerning',
                    'message' => 'Body fat shows increasing trend. Consider nutritional adjustments.',
                    'priority' => 'high'
                ];
            } elseif ($trend['classification'] === 'Plateau') {
                $insights[] = [
                    'type' => 'info',
                    'icon' => '➡️',
                    'title' => 'Body Fat Plateau',
                    'message' => 'Body fat has stabilized. May need program variation to break plateau.',
                    'priority' => 'medium'
                ];
            }
        }
        
        // Training volume trend analysis - FIXED: Better detection
        if (!empty($real_data['exerciseData']['volumes'])) {
            $volumes = $real_data['exerciseData']['volumes'];
            if (count($volumes) >= 5) {
                $trend = $this->analyze_trend($volumes, $this->ACTIVITY_THRESHOLD);
                
                // Only flag as regression if there's a clear downward trend
                if ($trend['classification'] === 'Improving' && $trend['confidence'] > 0.1) {
                    $insights[] = [
                        'type' => 'good',
                        'icon' => '💪',
                        'title' => 'Training Volume Increasing',
                        'message' => 'Client is progressively overloading effectively. Strength gains likely.',
                        'priority' => 'low'
                    ];
                } elseif ($trend['classification'] === 'Regression' && $trend['confidence'] > 0.15) {
                    // Only show regression if confidence is high enough
                    $insights[] = [
                        'type' => 'warning',
                        'icon' => '😴',
                        'title' => 'Training Volume Decreasing',
                        'message' => 'Training volume shows significant decline. Check recovery, motivation, or program adherence.',
                        'priority' => 'medium'
                    ];
                } elseif ($trend['classification'] === 'Plateau') {
                    $insights[] = [
                        'type' => 'info',
                        'icon' => '⚖️',
                        'title' => 'Training Volume Stable',
                        'message' => 'Training volume is consistent. Consider increasing intensity for continued progress.',
                        'priority' => 'low'
                    ];
                }
                
                // Add volume consistency insight
                $consistency = $this->analyze_volume_consistency($volumes);
                if ($consistency['is_consistent']) {
                    $insights[] = [
                        'type' => 'good',
                        'icon' => '✅',
                        'title' => 'Excellent Training Consistency',
                        'message' => 'Client maintains very consistent training volume. Great adherence to program.',
                        'priority' => 'low'
                    ];
                }
            }
        }
        
        return $insights;
    }
    
    /**
     * Analyze volume consistency - NEW METHOD
     */
    private function analyze_volume_consistency($volumes) {
        if (count($volumes) < 3) {
            return ['is_consistent' => false, 'variation' => 0];
        }
        
        $mean = array_sum($volumes) / count($volumes);
        $variance = 0;
        foreach ($volumes as $volume) {
            $variance += pow($volume - $mean, 2);
        }
        $variance /= count($volumes);
        $coefficient_of_variation = sqrt($variance) / $mean;
        
        // Low variation = consistent training
        return [
            'is_consistent' => $coefficient_of_variation < 0.3, // Less than 30% variation
            'variation' => $coefficient_of_variation
        ];
    }
    
    /**
     * Anomaly detection using simplified Isolation Forest algorithm
     */
    private function generate_anomaly_insights($real_data) {
        $insights = [];
        
        // Body fat anomalies
        if (!empty($real_data['bodyStats']['body_fat'])) {
            $anomalies = $this->detect_anomalies($real_data['bodyStats']['body_fat']);
            $anomaly_count = count(array_filter($anomalies));
            
            if ($anomaly_count > 0) {
                $insights[] = [
                    'type' => 'warning',
                    'icon' => '🔍',
                    'title' => 'Data Anomalies Detected',
                    'message' => "Found $anomaly_count unusual body fat measurements. Verify data accuracy.",
                    'priority' => 'medium'
                ];
            }
        }
        
        // Training volume anomalies
        if (!empty($real_data['exerciseData']['volumes'])) {
            $anomalies = $this->detect_anomalies($real_data['exerciseData']['volumes']);
            $anomaly_count = count(array_filter($anomalies));
            
            if ($anomaly_count > 0) {
                $insights[] = [
                    'type' => 'info',
                    'icon' => '🏋️',
                    'title' => 'Training Irregularities',
                    'message' => "Detected $anomaly_count unusual training sessions. Could indicate testing maxes or off-days.",
                    'priority' => 'low'
                ];
            }
        }
        
        return $insights;
    }
    
    /**
     * Performance and variance insights
     */
    private function generate_performance_insights($real_data) {
        $insights = [];
        
        // Training consistency analysis
        if (!empty($real_data['exerciseData']['volumes'])) {
            $volumes = $real_data['exerciseData']['volumes'];
            $variance_analysis = $this->analyze_variance($volumes);
            
            if ($variance_analysis['is_irregular']) {
                $insights[] = [
                    'type' => 'info',
                    'icon' => '🔄',
                    'title' => 'Inconsistent Training Pattern',
                    'message' => 'Training volume shows high variability. Consider more structured programming.',
                    'priority' => 'medium'
                ];
            } else {
                $insights[] = [
                    'type' => 'good',
                    'icon' => '✅',
                    'title' => 'Consistent Training',
                    'message' => 'Training volume shows good consistency. Client is adhering well to program.',
                    'priority' => 'low'
                ];
            }
        }
        
        // Nutrition consistency
        if (!empty($real_data['nutritionData']['calories'])) {
            $calories = $real_data['nutritionData']['calories'];
            $variance_analysis = $this->analyze_variance($calories);
            
            if ($variance_analysis['is_irregular']) {
                $insights[] = [
                    'type' => 'warning',
                    'icon' => '🍽️',
                    'title' => 'Inconsistent Nutrition',
                    'message' => 'Caloric intake shows high variability. This may affect progress consistency.',
                    'priority' => 'medium'
                ];
            }
        }
        
        return $insights;
    }
    
    /**
     * Implement trend analysis algorithm (step2_rolling_slope equivalent)
     */
    private function analyze_trend($values, $threshold_low, $threshold_high = null, $window = 3) {
        if (count($values) < $window + 1) {
            return ['classification' => 'Unknown', 'confidence' => 0];
        }
        
        $slopes = [];
        for ($i = $window; $i < count($values); $i++) {
            $window_vals = array_slice($values, $i - $window, $window + 1);
            $x_range = range(0, count($window_vals) - 1);
            
            // Simple linear regression
            $n = count($window_vals);
            $sum_x = array_sum($x_range);
            $sum_y = array_sum($window_vals);
            $sum_xy = 0;
            $sum_xx = 0;
            
            for ($j = 0; $j < $n; $j++) {
                $sum_xy += $x_range[$j] * $window_vals[$j];
                $sum_xx += $x_range[$j] * $x_range[$j];
            }
            
            $slope = ($n * $sum_xy - $sum_x * $sum_y) / ($n * $sum_xx - $sum_x * $sum_x);
            $window_mean = array_sum($window_vals) / count($window_vals);
            $normalized_slope = $window_mean != 0 ? $slope / $window_mean : $slope;
            
            $slopes[] = $normalized_slope;
        }
        
        $avg_slope = array_sum($slopes) / count($slopes);
        
        if ($threshold_high === null) {
            if ($avg_slope < -$threshold_low) {
                return ['classification' => 'Improving', 'confidence' => abs($avg_slope)];
            } elseif ($avg_slope > $threshold_low) {
                return ['classification' => 'Regression', 'confidence' => abs($avg_slope)];
            } else {
                return ['classification' => 'Plateau', 'confidence' => abs($avg_slope)];
            }
        } else {
            if (abs($avg_slope) >= $threshold_low && abs($avg_slope) <= $threshold_high) {
                return ['classification' => 'Plateau', 'confidence' => abs($avg_slope)];
            } elseif ($avg_slope > $threshold_high) {
                return ['classification' => 'Improving', 'confidence' => abs($avg_slope)];
            } elseif ($avg_slope < -$threshold_high) {
                return ['classification' => 'Regression', 'confidence' => abs($avg_slope)];
            }
        }
        
        return ['classification' => 'Unknown', 'confidence' => abs($avg_slope)];
    }
    
    /**
     * Simple anomaly detection (simplified Isolation Forest)
     */
    private function detect_anomalies($values, $contamination = 0.1) {
        if (count($values) < 5) {
            return array_fill(0, count($values), false);
        }
        
        // Remove NaN values
        $clean_values = array_filter($values, function($v) { return !is_nan($v); });
        $mean = array_sum($clean_values) / count($clean_values);
        $std = sqrt(array_sum(array_map(function($x) use ($mean) { 
            return pow($x - $mean, 2); 
        }, $clean_values)) / count($clean_values));
        
        $anomalies = [];
        foreach ($values as $value) {
            $z_score = abs($value - $mean) / ($std ?: 1);
            $anomalies[] = $z_score > 2.0; // Simple threshold-based anomaly detection
        }
        
        return $anomalies;
    }
    
    /**
     * Variance analysis (step3_rolling_variance equivalent)
     */
    private function analyze_variance($values, $window = 3, $percentile = 90) {
        if (count($values) <= $window) {
            return ['is_irregular' => false, 'threshold_used' => 0];
        }
        
        $variances = [];
        for ($i = $window; $i < count($values); $i++) {
            $window_vals = array_slice($values, $i - $window, $window + 1);
            $variance = $this->calculate_variance($window_vals);
            $window_mean = array_sum($window_vals) / count($window_vals);
            $normalized_var = $window_mean != 0 ? $variance / ($window_mean * $window_mean) : $variance;
            $variances[] = $normalized_var;
        }
        
        if (empty($variances)) {
            return ['is_irregular' => false, 'threshold_used' => 0];
        }
        
        sort($variances);
        $threshold_index = (int)($percentile / 100 * (count($variances) - 1));
        $threshold = $variances[$threshold_index];
        
        $current_variance = $this->calculate_variance(array_slice($values, -$window));
        $current_mean = array_sum(array_slice($values, -$window)) / $window;
        $current_normalized_var = $current_mean != 0 ? $current_variance / ($current_mean * $current_mean) : $current_variance;
        
        return [
            'is_irregular' => $current_normalized_var > $threshold,
            'threshold_used' => $threshold
        ];
    }
    
    private function calculate_variance($values) {
        $mean = array_sum($values) / count($values);
        $sum_squares = 0;
        foreach ($values as $value) {
            $sum_squares += pow($value - $mean, 2);
        }
        return $sum_squares / count($values);
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================

    private function get_client_name($client_id) {
        $user = get_userdata($client_id);
        return $user ? ($user->display_name ?: $user->user_login) : 'Unknown Client';
    }

    private function calculate_quick_stats($client_id, $period) {
        $real_data = $this->get_real_client_data($client_id);
        
        $total_points = 0;
        $bodyfat_change = '--';
        $training_sessions = 0;
        
        if (!empty($real_data['bodyStats'])) {
            $total_points += count($real_data['bodyStats']['dates']);
            $body_fat = $real_data['bodyStats']['body_fat'];
            if (count($body_fat) >= 2) {
                $first = $body_fat[0];
                $last = end($body_fat);
                $change = $last - $first;
                $bodyfat_change = ($change > 0 ? '+' : '') . number_format($change, 1) . '%';
            }
        }
        
        if (!empty($real_data['exerciseData'])) {
            $total_points += count($real_data['exerciseData']['dates']);
            $training_sessions = count($real_data['exerciseData']['dates']);
        }
        
        if (!empty($real_data['nutritionData'])) {
            $total_points += count($real_data['nutritionData']['dates']);
        }
        
        // NEW: Include ESP32 data points
        if (!empty($real_data['esp32Data'])) {
            $total_points += count($real_data['esp32Data']['dates']);
        }
        
        $confidence = min(100, ($total_points / 30) * 100);
        
        return [
            'total_data_points' => $total_points,
            'bodyfat_change' => $bodyfat_change,
            'training_sessions' => $training_sessions,
            'data_confidence' => round($confidence)
        ];
    }

    private function get_workout_data_for_date($real_data, $date) {
        if (empty($real_data['exerciseData'])) return null;
        
        $dates = $real_data['exerciseData']['dates'];
        $volumes = $real_data['exerciseData']['volumes'];
        
        $index = array_search($date, $dates);
        if ($index !== false && isset($volumes[$index])) {
            return ['volume' => $volumes[$index]];
        }
        
        return null;
    }

    private function get_nutrition_data_for_date($real_data, $date) {
        if (empty($real_data['nutritionData'])) return null;
        
        $dates = $real_data['nutritionData']['dates'];
        $calories = $real_data['nutritionData']['calories'];
        
        $index = array_search($date, $dates);
        if ($index !== false && isset($calories[$index])) {
            return ['calories' => $calories[$index]];
        }
        
        return null;
    }

    private function calculate_daily_status($has_body_data, $has_workout, $has_nutrition) {
        $data_points = 0;
        if ($has_body_data) $data_points++;
        if ($has_workout) $data_points++;
        if ($has_nutrition) $data_points++;
        
        if ($data_points >= 2) return 'excellent';
        if ($data_points >= 1) return 'good';
        return 'warning';
    }
}

// Initialize the plugin
new CoachAnalyticsDashboard();