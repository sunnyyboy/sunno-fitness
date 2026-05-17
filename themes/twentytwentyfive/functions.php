<?php
/**
 * Twenty Twenty-Five functions and definitions.
 *
 * @package WordPre
 * @subpackage Twenty_Twenty_Five
 * @since Twenty Twenty-Five 1.0
 */

/**
 * =====================
 * THEME DEFAULT SETUP
 * =====================
 */
if ( ! function_exists( 'twentytwentyfive_post_format_setup' ) ) :
	function twentytwentyfive_post_format_setup() {
		add_theme_support( 'post-formats', array( 'aside', 'audio', 'chat', 'gallery', 'image', 'link', 'quote', 'status', 'video' ) );
	}
endif;
add_action( 'after_setup_theme', 'twentytwentyfive_post_format_setup' );

if ( ! function_exists( 'twentytwentyfive_editor_style' ) ) :
	function twentytwentyfive_editor_style() {
		add_editor_style( 'assets/css/editor-style.css' );
	}
endif;
add_action( 'after_setup_theme', 'twentytwentyfive_editor_style' );

if ( ! function_exists( 'twentytwentyfive_enqueue_styles' ) ) :
	function twentytwentyfive_enqueue_styles() {
		wp_enqueue_style(
			'twentytwentyfive-style',
			get_parent_theme_file_uri( 'style.css' ),
			array(),
			wp_get_theme()->get( 'Version' )
		);
	}
endif;
add_action( 'wp_enqueue_scripts', 'twentytwentyfive_enqueue_styles' );

if ( ! function_exists( 'twentytwentyfive_block_styles' ) ) :
	function twentytwentyfive_block_styles() {
		register_block_style(
			'core/list',
			array(
				'name'         => 'checkmark-list',
				'label'        => __( 'Checkmark', 'twentytwentyfive' ),
				'inline_style' => '
				ul.is-style-checkmark-list {
					list-style-type: "\2713";
				}
				ul.is-style-checkmark-list li {
					padding-inline-start: 1ch;
				}',
			)
		);
	}
endif;
add_action( 'init', 'twentytwentyfive_block_styles' );

if ( ! function_exists( 'twentytwentyfive_pattern_categories' ) ) :
	function twentytwentyfive_pattern_categories() {
		register_block_pattern_category(
			'twentytwentyfive_page',
			array(
				'label'       => __( 'Pages', 'twentytwentyfive' ),
				'description' => __( 'A collection of full page layouts.', 'twentytwentyfive' ),
			)
		);
		register_block_pattern_category(
			'twentytwentyfive_post-format',
			array(
				'label'       => __( 'Post formats', 'twentytwentyfive' ),
				'description' => __( 'A collection of post format patterns.', 'twentytwentyfive' ),
			)
		);
	}
endif;
add_action( 'init', 'twentytwentyfive_pattern_categories' );

if ( ! function_exists( 'twentytwentyfive_register_block_bindings' ) ) :
	function twentytwentyfive_register_block_bindings() {
		register_block_bindings_source(
			'twentytwentyfive/format',
			array(
				'label'              => _x( 'Post format name', 'Label for the block binding placeholder in the editor', 'twentytwentyfive' ),
				'get_value_callback' => 'twentytwentyfive_format_binding',
			)
		);
	}
endif;
add_action( 'init', 'twentytwentyfive_register_block_bindings' );

if ( ! function_exists( 'twentytwentyfive_format_binding' ) ) :
	function twentytwentyfive_format_binding() {
		$post_format_slug = get_post_format();
		if ( $post_format_slug && 'standard' !== $post_format_slug ) {
			return get_post_format_string( $post_format_slug );
		}
	}
endif;

/**
 * =====================
 * CUSTOM DASHBOARD
 * =====================
 */
add_filter( 'wp_is_application_passwords_available', '__return_true' );

// Enqueue Chart.js + responsive card styles
add_action('wp_enqueue_scripts', function() {
	wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), null, true);
	wp_add_inline_style('wp-block-library', "
		/* --- GENERAL DARK MODE & LAYOUT --- */
		.fed_dashboard_item .panel-body { 
			background-color: #000; 
			color: #fff; 
		}
		.fed_dashboard_item .panel-heading { 
			background-color: #000; 
			border-bottom: none; 
		}
		.fed_dashboard_item .panel-title { 
			color: #fff; 
			font-size: 24px; 
			padding: 0; 
			margin-bottom: 20px;
		}
		
		/* --- STATS BOX GRID LAYOUT (8 CARDS) --- */
		.stats-box { 
			display:grid; 
			grid-template-columns: repeat(2, 1fr); 
			gap:10px; 
			margin-bottom:20px; 
			padding: 0; 
			list-style:none; 
		}
		.stats-box li { 
			padding:15px; 
			background:#1a1a1a;
			border-radius:10px; 
			box-shadow: none; 
			font-size:14px; 
			cursor:pointer; 
			transition:all 0.3s ease; 
			height: 100px;
			display: flex; 
			flex-direction: column;
			justify-content: space-between;
		}
		.stats-box li:hover { 
			transform: none; 
			box-shadow: 0 0 10px rgba(255,255,255,0.1); 
		}
		.stats-box li strong { 
			display:block; 
			font-weight:400; 
			margin-bottom:0; 
			font-size: 13px; 
			color: #999; 
		}
		.stats-box li .stat-value { 
			font-size: 36px; 
			font-weight: 700; 
			color: #fff; 
			line-height: 1;
		}
		.stats-box li .stat-date { 
			font-size: 10px; 
			color: #999; 
		}
		.stats-box li .stat-unit { 
			font-size: 14px; 
			font-weight: 400; 
			color: #ccc; 
			margin-left: 5px;
		}
		
		/* Workout Adherence Card (Purple Border) */
		.stats-box li.adherence-card { 
			border: 2px solid #9333ea; 
			background-color: #1a1a1a; 
		}
		
		/* --- CHART STYLES (Single Chart Look) --- */
		.charts-container { 
			display:flex; 
			flex-direction:column; 
			gap:20px; 
			margin-bottom:30px; 
			padding: 10px 0;
		}
		.chart-wrapper { 
			background:#1a1a1a;
			border-radius:10px; 
			box-shadow:0 0 10px rgba(0,0,0,0.5); 
			padding:20px; 
		}
		.chart-wrapper h4 { 
			margin:0 0 20px 0; 
			font-size:18px; 
			color:#fff; 
			border-bottom:1px solid #333; 
			padding-bottom:10px; 
		}
		.chart-wrapper canvas { 
			width:100% !important; 
			height:300px !important;
		}
		
		/* --- FORMS & CALCULATOR --- */
		.weight-input-form { 
			display:none; 
			margin:15px 0; 
			padding:15px; 
			background:#2c2c2c; 
			border-radius:8px; 
			color: #fff;
		}
		.weight-input-form input { 
			margin-right:10px; 
			padding:8px; 
			border:1px solid #444; 
			border-radius:4px; 
			background: #1a1a1a; 
			color: #fff;
		}
		
		/* --- MEDIA QUERIES --- */
		@media (min-width:768px){ 
			.stats-box { grid-template-columns: repeat(4, 1fr); } 
		}
		@media (max-width:767px){ 
			.stats-box li { height: auto; }
			.stats-box li .stat-value { font-size: 28px; } 
		}
	");
});

// Add menus
add_filter( 'fed_add_custom_menu', 'sunno_add_custom_menus' );
add_action( 'fed_frontend_dashboard_menu_container', 'sunno_custom_menu_content', 10, 2 );

function sunno_add_custom_menus( $custom ) {
	$custom['my_progress'] = array(
		'id'=>777,'menu_slug'=>'my_progress','menu'=>'My Progress','menu_type'=>'custom','menu_order'=>5,
		'menu_image_id'=>'fa fa-chart-line','show_user_profile'=>'Disable','extra'=>'yes',
		'user_role'=>serialize(array('administrator','subscriber','client'))
	);
	$custom['body_stats'] = array(
		'id'=>778,'menu_slug'=>'body_stats','menu'=>'Body Stats / Calculator','menu_type'=>'custom','menu_order'=>6,
		'menu_image_id'=>'fa fa-calculator','show_user_profile'=>'Disable','extra'=>'yes',
		'user_role'=>serialize(array('administrator','subscriber'))
	);
	return $custom;
}

function sunno_custom_menu_content( $request, $menu_items ) {
	global $wpdb;
	$user_id = get_current_user_id();

	// =========================== My Progress ===========================
if ( isset($menu_items['menu_request']['menu_slug']) && $menu_items['menu_request']['menu_slug']==='my_progress') {

    // Save progress via AJAX or form submission
    if ( isset($_POST['save_progress']) ) {
        $weight = floatval($_POST['body_weight']);
        $wpdb->insert($wpdb->prefix.'body_stats',array('user_id'=>$user_id,'body_weight'=>$weight));
        update_user_meta($user_id,'body_weight',$weight);
        echo '<p><strong>Progress updated!</strong></p>';
    }

    // Latest values - EXACT SAME QUERY AS COACH DASHBOARD
    $latest = $wpdb->get_row($wpdb->prepare("SELECT body_weight, body_fat, lean_mass, created_at FROM {$wpdb->prefix}body_stats WHERE user_id=%d ORDER BY created_at DESC LIMIT 1",$user_id));
    $weight = $latest ? $latest->body_weight : get_user_meta($user_id,'body_weight',true);
    $body_fat = $latest ? $latest->body_fat : null;
    $lean_body_mass = $latest ? $latest->lean_mass : null;

    // ESP32 DATA - EXACT SAME QUERY LOGIC AS COACH DASHBOARD
    $esp32_table = $wpdb->prefix . 'esp32_data';
    
    // Check if table exists (same as dashboard)
    $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$esp32_table'") == $esp32_table;
    
    $esp32_row = null;
    $esp32_history = array();
    
    if ($table_exists) {
        // EXACT SAME QUERY as coach-analytics-dashboard.php get_esp32_data() method
        $esp32_data = $wpdb->get_results($wpdb->prepare("
            SELECT thigh, suprailiac, triceps, bodyfat_percent, created_at
            FROM {$esp32_table} 
            WHERE user_id = %d 
            AND status = 'assigned'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY created_at DESC
            LIMIT 50
        ", $user_id));
        
        if (!empty($esp32_data)) {
            $esp32_row = $esp32_data[0]; // Get most recent (same ordering as dashboard)
            $esp32_history = array_slice($esp32_data, 0, 7); // Last 7 records for history
            
            // Use ESP32 body fat if body_stats doesn't have it
            if (!$body_fat && $esp32_row->bodyfat_percent) {
                $body_fat = floatval($esp32_row->bodyfat_percent);
            }
        }
    }
    
    $triceps = $esp32_row ? floatval($esp32_row->triceps) : null;
    $thigh = $esp32_row ? floatval($esp32_row->thigh) : null;
    $suprailiac = $esp32_row ? floatval($esp32_row->suprailiac) : null;

    // =================================================================
    // FIXED: GET METABOLIC DATA FROM CORRECT USER META FIELDS
    // =================================================================
    
    // Check if user is coach or client and get the correct field names
    $user = get_userdata($user_id);
    $is_coach = in_array('coach', (array) $user->roles);
    
    if ($is_coach) {
        // Coach profile fields
        $height   = get_user_meta($user_id, 'coach_height', true);
        $age      = get_user_meta($user_id, 'coach_age', true);
        $sex      = get_user_meta($user_id, 'coach_sex', true);
        $activity = get_user_meta($user_id, 'coach_activity_level', true);
        $goal     = get_user_meta($user_id, 'coach_fitness_goal', true);
    } else {
        // Client profile fields  
        $height   = get_user_meta($user_id, 'client_height', true);
        $age      = get_user_meta($user_id, 'client_age', true);
        $sex      = get_user_meta($user_id, 'client_sex', true);
        $activity = get_user_meta($user_id, 'client_activity_level', true);
        $goal     = get_user_meta($user_id, 'client_fitness_goal', true);
    }
    
    // Fallback to old field names if new ones don't exist
    if (empty($height)) $height = get_user_meta($user_id, 'height', true);
    if (empty($age)) $age = get_user_meta($user_id, 'age', true);
    if (empty($sex)) $sex = get_user_meta($user_id, 'sex', true);
    if (empty($activity)) $activity = get_user_meta($user_id, 'activity_level', true);
    if (empty($goal)) $goal = get_user_meta($user_id, 'goal', true);

    // =================================================================
    // ORIGINAL CALCULATION FORMULAS - UNCHANGED
    // =================================================================
    
    // Calculate BMR/TDEE - EXACT SAME CALCULATION LOGIC AS ORIGINAL
    $bmr=$tdee=$calories=null;
    if ($weight && $height && $age && $sex) {
        // ORIGINAL FORMULA - UNCHANGED
        if ($sex==='male') { $bmr = 88.36+(13.4*$weight)+(4.8*$height)-(5.7*$age); }
        else { $bmr = 447.6+(9.2*$weight)+(3.1*$height)-(4.3*$age); }
        
        // ORIGINAL ACTIVITY FACTORS - UNCHANGED
        $factors=['sedentary'=>1.2,'light'=>1.375,'moderate'=>1.55,'active'=>1.725,'very'=>1.9];
        $factor = $factors[$activity]??1.2;
        $tdee = $bmr*$factor;
        
        // ORIGINAL CALORIE CALCULATION - UNCHANGED
        if ($goal==='lose'){ $calories=$tdee-500; }
        elseif($goal==='gain'){ $calories=$tdee+500; }
        else{ $calories=$tdee; }
    }

    // Body composition calculations - EXACT SAME LOGIC as dashboard
    $body_fat_mass = null;
    
    // FIXED: Calculate actual workout adherence (last 30 days)
    $workout_adherence = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(DISTINCT DATE(completed_at)) 
        FROM {$wpdb->prefix}exercise_history 
        WHERE user_id = %d 
        AND completed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ", $user_id));
    
    // If no workouts found, set to 0
    $workout_adherence = $workout_adherence ? intval($workout_adherence) : 0;

    if ($body_fat && $weight) {
        // EXACT SAME CALCULATION as dashboard process_body_stats_data()
        $body_fat_mass = $weight * ($body_fat / 100);
        // Use existing lean_body_mass from database if available, otherwise calculate
        if (!$lean_body_mass) {
            $lean_body_mass = $weight - $body_fat_mass;
        }
    }

    // Body stats history - EXACT SAME LOGIC as dashboard
    $body_history = $wpdb->get_results($wpdb->prepare("
        SELECT body_weight, body_fat, lean_mass, created_at 
        FROM {$wpdb->prefix}body_stats 
        WHERE user_id=%d 
        ORDER BY created_at DESC 
        LIMIT 7
    ", $user_id));
    
    // Format the date for the "Current Body Weight" card
    $weight_date = $latest ? date('M j Y', strtotime($latest->created_at)) : 'N/A';
    
    // =============================================
    // PROPER DATA PROCESSING FOR GRAPHS - USE ALL BODY_STATS COLUMNS
    // =============================================
    $combined_history = [];

    // Get ALL body stats data WITH ALL COLUMNS
    $all_body_stats = $wpdb->get_results($wpdb->prepare("
        SELECT body_weight, body_fat, lean_mass, tdee, created_at 
        FROM {$wpdb->prefix}body_stats 
        WHERE user_id=%d 
        ORDER BY created_at ASC
    ", $user_id));

    // Get ALL ESP32 data (not just 7 records)
    $all_esp32_data = array();
    if ($table_exists) {
        $all_esp32_data = $wpdb->get_results($wpdb->prepare("
            SELECT bodyfat_percent, created_at
            FROM {$esp32_table} 
            WHERE user_id = %d 
            AND status = 'assigned'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            ORDER BY created_at ASC
        ", $user_id));
    }

    // Combine data by date - USE ACTUAL BODY STATS DATA
    foreach ($all_body_stats as $body_record) {
        $date_key = date('Y-m-d', strtotime($body_record->created_at));
        if (!isset($combined_history[$date_key])) {
            $combined_history[$date_key] = [
                'date_display' => date('M j', strtotime($body_record->created_at)),
                'weight' => floatval($body_record->body_weight),
                'bfp' => floatval($body_record->body_fat), // USE ACTUAL BODY FAT FROM BODY_STATS
                'lbm' => floatval($body_record->lean_mass)  // USE ACTUAL LEAN MASS FROM BODY_STATS
            ];
        } else {
            $combined_history[$date_key]['weight'] = floatval($body_record->body_weight);
            // Also update BFP and LBM if they exist in body_stats
            if ($body_record->body_fat) {
                $combined_history[$date_key]['bfp'] = floatval($body_record->body_fat);
            }
            if ($body_record->lean_mass) {
                $combined_history[$date_key]['lbm'] = floatval($body_record->lean_mass);
            }
        }
    }

    // Add ESP32 data to existing dates or create new entries
    foreach ($all_esp32_data as $esp32_record) {
        $date_key = date('Y-m-d', strtotime($esp32_record->created_at));
        $date_display = date('M j', strtotime($esp32_record->created_at));
        
        if (isset($combined_history[$date_key])) {
            // Only use ESP32 body fat if body_stats doesn't have it
            if (!$combined_history[$date_key]['bfp']) {
                $combined_history[$date_key]['bfp'] = floatval($esp32_record->bodyfat_percent);
            }
        } else {
            $combined_history[$date_key] = [
                'date_display' => $date_display,
                'weight' => null,
                'bfp' => floatval($esp32_record->bodyfat_percent),
                'lbm' => null
            ];
        }
    }

    // Sort by date and limit to most recent 7 entries
    ksort($combined_history);
    $recent_history = array_slice($combined_history, -7, 7, true); // Last 7 entries

    // Prepare chart data arrays
    $chart_labels = array();
    $weight_data = array();
    $lbm_data = array();
    $bfp_data = array();

    foreach ($recent_history as $entry) {
        $chart_labels[] = $entry['date_display'];
        $weight_data[] = $entry['weight'];
        $lbm_data[] = $entry['lbm'];
        $bfp_data[] = $entry['bfp'];
    }

    // Convert to JSON strings for JavaScript
    $chart_labels_json = json_encode($chart_labels);
    $weight_data_json = json_encode($weight_data);
    $lbm_data_json = json_encode($lbm_data);
    $bfp_data_json = json_encode($bfp_data);
    ?>
    <div class="panel panel-primary fed_dashboard_item">
        <div class="panel-heading"><h3 class="panel-title"><span class="fa fa-chart-line"></span> My Progress</h3></div>
        <div class="panel-body">

            <!-- Hidden weight input form -->
            <div id="weightInputForm" class="weight-input-form">
                <form method="post" id="weightForm">
                    <label><strong>Update Weight (kg):</strong></label><br>
                    <input type="number" step="0.1" name="body_weight" value="<?php echo esc_attr($weight); ?>" required>
                    <input type="submit" class="button button-primary" name="save_progress" value="Save Weight">
                    <button type="button" class="button" onclick="document.getElementById('weightInputForm').style.display='none'">Cancel</button>
                </form>
            </div>
            
            <ul class="stats-box stats-grid">
                <li class="editable" onclick="showWeightInput()">
                    <strong>Current Body Weight</strong>
                    <span class="stat-date"><?php echo $weight_date; ?></span>
                    <span class="stat-value"><?php echo $weight ? number_format($weight, 1) : 'N/A'; ?></span>
                    <span class="stat-unit">kg</span>
                </li>
                <li>
                    <strong>Body Fat Percentage</strong>
                    <span class="stat-value"><?php echo $body_fat ? number_format($body_fat, 1) : 'N/A'; ?></span>
                    <span class="stat-unit">%</span>
                </li>
                <li>
                    <strong>Lean Body Mass</strong>
                    <span class="stat-value"><?php echo $lean_body_mass ? number_format($lean_body_mass, 1) : 'N/A'; ?></span>
                    <span class="stat-unit">kg</span>
                </li>
                <li>
                    <strong>Body Fat Mass</strong>
                    <span class="stat-value"><?php echo $body_fat_mass ? number_format($body_fat_mass, 1) : 'N/A'; ?></span>
                    <span class="stat-unit">kg</span>
                </li>
                <li>
                    <strong>Basal Metabolic Rate</strong>
                    <span class="stat-value"><?php echo $bmr ? number_format($bmr, 0) : 'N/A'; ?></span>
                    <span class="stat-unit">kcal/day</span>
                </li>
                <li>
                    <strong>Total Daily Energy Expenditure</strong>
                    <span class="stat-value"><?php echo $tdee ? number_format($tdee, 0) : 'N/A'; ?></span>
                    <span class="stat-unit">kcal/day</span>
                </li>
                <li>
                    <strong>Suggested Calorie Intake</strong>
                    <span class="stat-value"><?php echo $calories ? number_format($calories, 0) : 'N/A'; ?></span>
                    <span class="stat-unit">kcal/day</span>
                </li>
                <li class="adherence-card">
                    <strong>Workout Adherence</strong>
                    <span class="stat-value"><?php echo $workout_adherence; ?></span>
                    <span class="stat-unit">days (30d)</span>
                </li>
            </ul>

            <div class="charts-container">
                <div class="chart-wrapper full-width-chart">
                    <h4>Body Composition History</h4>
                    <?php if (!empty($combined_history)): ?>
                    <canvas id="combinedHistoryChart"></canvas>
                    <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 40px 0;">No history data available yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <script>
            function showWeightInput() {
                document.getElementById('weightInputForm').style.display = 'block';
            }

            document.addEventListener("DOMContentLoaded", function() {
                if (document.getElementById('combinedHistoryChart')) {
                    const chartData = {
                        labels: <?php echo $chart_labels_json; ?>,
                        datasets: [
                            {
                                label: 'Weight (kg)',
                                data: <?php echo $weight_data_json; ?>,
                                borderColor: '#fff',
                                backgroundColor: 'transparent',
                                tension: 0.5,
                                pointRadius: 4,
                                pointBackgroundColor: '#fff',
                                pointBorderColor: '#fff',
                                pointHitRadius: 8,
                                borderWidth: 1,
                                yAxisID: 'yPrimary',
                            },
                            {
                                label: 'LBM (kg)',
                                data: <?php echo $lbm_data_json; ?>,
                                borderColor: '#eee',
                                backgroundColor: 'transparent',
                                tension: 0.5,
                                pointRadius: 4,
                                pointBackgroundColor: '#eee',
                                pointBorderColor: '#eee',
                                pointHitRadius: 8,
                                borderDash: [5, 5],
                                borderWidth: 1,
                                yAxisID: 'yPrimary',
                            },
                            {
                                label: 'BFP (%)',
                                data: <?php echo $bfp_data_json; ?>,
                                borderColor: '#999',
                                backgroundColor: 'transparent',
                                tension: 0.5,
                                pointRadius: 4,
                                pointBackgroundColor: '#999',
                                pointBorderColor: '#999',
                                pointHitRadius: 8,
                                borderWidth: 1,
                                yAxisID: 'yPrimary',
                            }
                        ]
                    };

                    new Chart(document.getElementById('combinedHistoryChart').getContext('2d'), {
                        type: 'line',
                        data: chartData,
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { 
                                    display: true,
                                    position: 'right',
                                    labels: {
                                        color: '#fff',
                                        font: {
                                            size: 12
                                        },
                                        usePointStyle: true,
                                        padding: 15
                                    }
                                }
                            },
                            scales: {
                                yPrimary: { 
                                    type: 'linear',
                                    display: false,
                                    position: 'left',
                                    beginAtZero: false,
                                    grid: { display: false },
                                    ticks: { display: false },
                                    title: { display: false }
                                },
                                x: {
                                    display: true,
                                    grid: { 
                                        display: false,
                                        color: 'rgba(255, 255, 255, 0.1)'
                                    },
                                    ticks: { 
                                        color: '#fff',
                                        font: {
                                            size: 11
                                        }
                                    }
                            }
                            },
                            interaction: {
                                mode: 'nearest',
                                intersect: false,
                                    axis: 'x'
                            },
                            layout: { 
                                padding: { top: 10, bottom: 10, left: 0, right: 0 } 
                            }
                        }
                    });
                }
            });
            </script>
        </div>
    </div>
    <?php
}

	// =========================== Body Stats Calculator ===========================
	if ( isset($menu_items['menu_request']['menu_slug']) && $menu_items['menu_request']['menu_slug']==='body_stats') {
		?>
		<div class="panel panel-primary fed_dashboard_item">
			<div class="panel-heading"><h3 class="panel-title"><span class="fa fa-calculator"></span> Body Stats / Calculator</h3></div>
			<div class="panel-body">
				<p><strong>Metabolic profile settings have been moved to your profile page.</strong></p>
				<p>Please update your height, age, sex, activity level, and fitness goals in your profile to see personalized calorie calculations in the My Progress section.</p>
				
				<h4>Linked Device</h4>
				<p><strong>ESP32 ID:</strong> esp32-001</p>
			</div>
		</div>
		<?php
	}
}