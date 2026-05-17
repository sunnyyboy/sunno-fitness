jQuery(document).ready(function($) {
    console.log('Coach Analytics DOM Ready');
    console.log('coachAnalytics available:', typeof coachAnalytics !== 'undefined');
    
    if (typeof coachAnalytics !== 'undefined') {
        setTimeout(() => {
            initializeCoachAnalytics();
        }, 500);
    }

    function initializeCoachAnalytics() {
        console.log('=== initializeCoachAnalytics DEBUG ===');
        console.log('Client ID:', coachAnalytics.client_id);
        
        // Load insights first since it's the default tab
        console.log('Loading AI Insights as default tab');
        loadClientInsights();
        
        // Also load charts in background for when user switches to that tab
        fetchRealChartData(coachAnalytics.client_id);
    }

    // Tab switching
    $('.tab-button').on('click', function() {
        const tabId = $(this).data('tab');
        console.log('Switching to tab:', tabId);
        
        $('.tab-button').removeClass('active');
        $('.tab-content').removeClass('active');
        $(this).addClass('active');
        $(`#${tabId}-tab`).addClass('active');
        
        // Load data for the specific tab
        if (tabId === 'data-charts') {
            console.log('Loading charts data');
            fetchRealChartData(coachAnalytics.client_id);
        } else if (tabId === 'data-table') {
            console.log('Loading data table');
            const activeDataTab = $('.data-tab.active').data('tab') || 'overview';
            const activePeriod = $('.time-period-btn.active').data('period') || '7days';
            loadTabDataForPeriod(activeDataTab, activePeriod, coachAnalytics.client_id);
        } else if (tabId === 'insights') {
            console.log('Loading insights');
            loadClientInsights();
        }
    });
    
    // Data tab switching (within the data-table tab)
    $('.data-tab').on('click', function() {
        const tab = $(this).data('tab');
        console.log('Switching to data tab:', tab);
        $('.data-tab').removeClass('active');
        $('.tab-pane').removeClass('active');
        $(this).addClass('active');
        $(`#${tab}-tab`).addClass('active');
        
        loadTabDataForPeriod(tab, $('.time-period-btn.active').data('period'), coachAnalytics.client_id);
    });
    
    // Time period switching
    $('.time-period-btn').on('click', function() {
        const period = $(this).data('period');
        console.log('Time period selected:', period);
        $('.time-period-btn').removeClass('active');
        $(this).addClass('active');
        
        if (period === 'custom') {
            $('#custom-range-selector').show();
        } else {
            $('#custom-range-selector').hide();
            // Only load data if we're currently on the data-table tab
            if ($('#data-table-tab').hasClass('active')) {
                const activeTab = $('.data-tab.active').data('tab') || 'overview';
                loadTabDataForPeriod(activeTab, period, coachAnalytics.client_id);
            }
        }
    });

    // Client selector change handler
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

function loadTabDataForPeriod(tab, period, clientId) {
    console.log(`Loading data for tab: ${tab}, period: ${period}, client: ${clientId}`);
    
    jQuery.post(coachAnalytics.ajax_url, {
        action: 'get_enhanced_client_data',
        client_id: clientId,
        tab: tab,
        period: period,
        nonce: coachAnalytics.nonce
    }, function(response) {
        console.log(`Table data loaded for ${tab}`, response);
        if (response.success) {
            // Update table
            jQuery(`#${tab}-table tbody`).html(response.data.data);
            
            // Update stats
            if (response.data.stats) {
                jQuery('#total-data-points').text(response.data.stats.total_data_points || 0);
                jQuery('#bodyfat-change').text(response.data.stats.bodyfat_change || '--');
                jQuery('#training-sessions').text(response.data.stats.training_sessions || 0);
                jQuery('#data-confidence').text((response.data.stats.data_confidence || 0) + '%');
            }
        }
    }).fail(function(xhr, status, error) {
        console.error(`Error loading ${tab} data:`, error);
    });
}

function fetchRealChartData(clientId) {
    console.log('=== fetchRealChartData DEBUG ===');
    console.log('Fetching real data for client:', clientId);
    
    jQuery.post(coachAnalytics.ajax_url, {
        action: 'get_real_chart_data',
        client_id: clientId,
        nonce: coachAnalytics.nonce
    }, function(response) {
        console.log('=== REAL DATA AJAX SUCCESS ===');
        console.log('Response:', response);
        
        if (response.success && response.data.data) {
            console.log('Real data received successfully');
            renderRealData(response.data);
            // Only update status if we're on the charts tab
            if (jQuery('#data-charts-tab').hasClass('active')) {
                jQuery('#charts-data-status').html('<div class="real-data-indicator">✅ Displaying enhanced client data with AI analysis</div>');
            }
        } else {
            console.log('No real data available in response');
            if (jQuery('#data-charts-tab').hasClass('active')) {
                jQuery('#charts-data-status').html('<div class="demo-data-indicator">⚠️ No chart data available for this client</div>');
            }
        }
    }).fail(function(xhr, status, error) {
        console.error('=== REAL DATA AJAX ERROR ===');
        console.error('Error:', error);
        console.error('Status:', status);
        console.error('Response:', xhr.responseText);
        if (jQuery('#data-charts-tab').hasClass('active')) {
            jQuery('#charts-data-status').html('<div class="demo-data-indicator">❌ Error loading chart data</div>');
        }
    });
    
    console.log('Sending real data request...');
}

function renderRealData(responseData) {
    console.log('=== renderRealData DEBUG ===');
    console.log('Real data structure:', responseData);
    
    if (responseData && responseData.data) {
        console.log('Initializing charts with real data');
        renderCharts(responseData.data);
    } else {
        console.log('No data available for charts');
    }
}

function loadClientInsights() {
    console.log('=== loadClientInsights DEBUG ===');
    console.log('Loading client insights for:', coachAnalytics.client_id);
    
    jQuery.post(coachAnalytics.ajax_url, {
        action: 'get_client_insights',
        client_id: coachAnalytics.client_id,
        nonce: coachAnalytics.nonce
    }, function(response) {
        console.log('Insights response:', response);
        if (response.success) {
            console.log('Enhanced AI insights loaded successfully');
            renderInsights(response.data.insights);
            jQuery('#insights-data-status').html('<div class="real-data-indicator">✅ AI Insights generated using advanced trend analysis algorithms</div>');
        } else {
            console.log('No insights available');
            jQuery('#insights-data-status').html('<div class="demo-data-indicator">⚠️ No insights available for this client</div>');
        }
    }).fail(function(xhr, status, error) {
        console.error('Error loading insights:', error);
        jQuery('#insights-data-status').html('<div class="demo-data-indicator">❌ Error loading insights</div>');
    });
}

function renderInsights(insights) {
    console.log('=== renderInsights DEBUG ===');
    console.log('Enhanced insights data:', insights);
    
    const container = jQuery('#insights-container');
    container.empty();
    
    if (!insights || !Array.isArray(insights) || insights.length === 0) {
        console.log('No insights available or insights is not an array');
        container.html('<div class="no-data-message">🤖 No AI insights available for this client. Connect devices and trackers to generate personalized insights.</div>');
        return;
    }
    
    console.log('Rendering', insights.length, 'enhanced insights');
    
    // Add a header for the insights
    container.append('<div style="margin-bottom: 20px; font-size: 16px; color: #666;">🤖 AI Coach has analyzed your client data using advanced algorithms and generated the following insights:</div>');
    
    // Group insights by type for better organization
    const insightGroups = {
        excellent: [],
        good: [],
        info: [],
        warning: []
    };
    
    // Sort insights by priority and type
    insights.forEach(insight => {
        const type = insight.type || 'info';
        if (insightGroups[type]) {
            insightGroups[type].push(insight);
        }
    });
    
    // Render insights in order of importance
    ['excellent', 'good', 'info', 'warning'].forEach(type => {
        if (insightGroups[type].length > 0) {
            insightGroups[type].forEach((insight, index) => {
                console.log(`Insight ${type}-${index}:`, insight);
                const insightHtml = `
                    <div class="insight-card ${insight.type || 'info'}">
                        <div class="insight-header">
                            <span class="insight-icon">${insight.icon || 'ℹ️'}</span>
                            <span class="insight-title">${insight.title || 'Insight'}</span>
                            <span class="insight-priority priority-${insight.priority || 'medium'}">${(insight.priority || 'medium').toUpperCase()}</span>
                        </div>
                        <div class="insight-text">${insight.message || 'No message available'}</div>
                        ${insight.confidence ? `<div class="insight-confidence">Confidence: ${Math.round(insight.confidence * 100)}%</div>` : ''}
                    </div>
                `;
                container.append(insightHtml);
            });
        }
    });
    
    // Add algorithm explanation
    container.append(`
        <div style="margin-top: 25px; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 10px; font-size: 14px;">
            <strong>🔬 Analysis Methods:</strong>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li>📈 <strong>Trend Analysis:</strong> Rolling slope detection using 3-point moving windows</li>
                <li>🔍 <strong>Anomaly Detection:</strong> Statistical outlier identification</li>
                <li>📊 <strong>Variance Analysis:</strong> Consistency monitoring across metrics</li>
                <li>🎯 <strong>Threshold-based Classification:</strong> Using fitness-specific thresholds</li>
            </ul>
        </div>
    `);
    
    // Add a footer with refresh suggestion
    container.append('<div style="margin-top: 20px; font-size: 14px; color: #888; text-align: center;">💡 Insights update automatically when new data is available. Algorithms continuously monitor trends and anomalies.</div>');
}

function renderCharts(data) {
    console.log('Rendering enhanced charts with data:', data);
    
    // Clear existing chart containers first - use jQuery instead of $
    jQuery('.chart-section .no-data-message').remove();
    
    // Body Fat Chart with trend analysis
    if (data.bodyStats && data.bodyStats.body_fat && data.bodyStats.body_fat.length > 0) {
        console.log('Rendering enhanced body fat chart with', data.bodyStats.body_fat.length, 'data points');
        renderBodyFatChart(data.bodyStats);
    } else {
        console.log('No body fat data available for chart');
        if (jQuery('#data-charts-tab').hasClass('active')) {
            jQuery('#bodyFatChart').closest('.chart-section').append('<div class="no-data-message">No body fat data available for analysis</div>');
        }
    }
    
    // Exercise Volume Chart with trend analysis
    if (data.exerciseData && data.exerciseData.volumes && data.exerciseData.volumes.length > 0) {
        console.log('Rendering enhanced exercise volume chart with', data.exerciseData.volumes.length, 'data points');
        renderExerciseVolumeChart(data.exerciseData);
    } else {
        console.log('No exercise data available for chart');
        if (jQuery('#data-charts-tab').hasClass('active')) {
            jQuery('#exerciseVolumeChart').closest('.chart-section').append('<div class="no-data-message">No exercise data available for analysis</div>');
        }
    }
    
    // Nutrition Chart with consistency analysis
    if (data.nutritionData && data.nutritionData.calories && data.nutritionData.calories.length > 0) {
        console.log('Rendering enhanced nutrition chart with', data.nutritionData.calories.length, 'data points');
        renderNutritionChart(data.nutritionData);
    } else {
        console.log('No nutrition data available for chart');
        if (jQuery('#data-charts-tab').hasClass('active')) {
            jQuery('#nutritionChart').closest('.chart-section').append('<div class="no-data-message">No nutrition data available for analysis</div>');
        }
    }
}

function renderBodyFatChart(bodyStats) {
    const ctx = document.getElementById('bodyFatChart');
    if (!ctx) {
        console.error('Body fat chart canvas not found');
        return;
    }
    
    // Clear any existing chart
    const existingChart = Chart.getChart(ctx);
    if (existingChart) {
        existingChart.destroy();
    }
    
    const chartCtx = ctx.getContext('2d');
    
    // Calculate simple trend line for visualization
    const trendLine = calculateTrendLine(bodyStats.body_fat);
    
    new Chart(chartCtx, {
        type: 'line',
        data: {
            labels: bodyStats.dates,
            datasets: [
                {
                    label: 'Body Fat %',
                    data: bodyStats.body_fat,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2
                },
                {
                    label: 'Trend Line',
                    data: trendLine,
                    borderColor: '#c0392b',
                    borderWidth: 1,
                    borderDash: [5, 5],
                    fill: false,
                    pointRadius: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Body Fat % with Trend Analysis',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Body Fat %'
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            }
        }
    });
}

function renderExerciseVolumeChart(exerciseData) {
    const ctx = document.getElementById('exerciseVolumeChart');
    if (!ctx) {
        console.error('Exercise volume chart canvas not found');
        return;
    }
    
    // Clear any existing chart
    const existingChart = Chart.getChart(ctx);
    if (existingChart) {
        existingChart.destroy();
    }
    
    const chartCtx = ctx.getContext('2d');
    
    new Chart(chartCtx, {
        type: 'bar',
        data: {
            labels: exerciseData.dates,
            datasets: [{
                label: 'Training Volume',
                data: exerciseData.volumes,
                backgroundColor: 'rgba(52, 152, 219, 0.7)',
                borderColor: '#2980b9',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Training Volume Consistency',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Volume (Reps)'
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            }
        }
    });
}

function renderNutritionChart(nutritionData) {
    const ctx = document.getElementById('nutritionChart');
    if (!ctx) {
        console.error('Nutrition chart canvas not found');
        return;
    }
    
    // Clear any existing chart
    const existingChart = Chart.getChart(ctx);
    if (existingChart) {
        existingChart.destroy();
    }
    
    const chartCtx = ctx.getContext('2d');
    
    new Chart(chartCtx, {
        type: 'line',
        data: {
            labels: nutritionData.dates,
            datasets: [
                {
                    label: 'Actual Calories',
                    data: nutritionData.calories,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2
                },
                {
                    label: 'Target Calories',
                    data: nutritionData.target_calories,
                    borderColor: '#e67e22',
                    borderDash: [5, 5],
                    borderWidth: 1,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Nutrition Intake vs Targets',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Calories'
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            }
        }
    });
}

// Helper function to calculate trend line
function calculateTrendLine(data) {
    if (!data || data.length === 0) return [];
    
    const n = data.length;
    const x = Array.from({length: n}, (_, i) => i);
    const sumX = x.reduce((a, b) => a + b, 0);
    const sumY = data.reduce((a, b) => a + b, 0);
    const sumXY = x.reduce((sum, xi, i) => sum + xi * data[i], 0);
    const sumXX = x.reduce((sum, xi) => sum + xi * xi, 0);
    
    const slope = (n * sumXY - sumX * sumY) / (n * sumXX - sumX * sumX);
    const intercept = (sumY - slope * sumX) / n;
    
    return x.map(xi => slope * xi + intercept);
}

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

function applyCustomRange() {
    const startDate = jQuery('#start-date').val();
    const endDate = jQuery('#end-date').val();
    
    if (!startDate || !endDate) {
        alert('Please select both start and end dates');
        return;
    }
    
    const activeTab = jQuery('.data-tab.active').data('tab');
    console.log('Custom range:', startDate, 'to', endDate, 'for tab:', activeTab);
    
    // Implement custom range data loading here
    // This would need additional backend support
}