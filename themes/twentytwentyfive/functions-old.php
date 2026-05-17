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
		.stats-box { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:20px; }
		.stats-box li { flex:1 1 45%; list-style:none; padding:10px; background:#fff; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1); font-size:14px; cursor:pointer; transition:all 0.3s ease; }
		.stats-box li:hover { transform:translateY(-2px); box-shadow:0 4px 8px rgba(0,0,0,0.15); }
		.stats-box li strong { display:block; font-weight:600; margin-bottom:4px; }
		.stats-box li.editable { background:#f8f9fa; border:2px dashed #dee2e6; }
		@media (min-width:600px){ .stats-box li { flex:1 1 22%; } }
		.charts-container { display:flex; flex-direction:column; gap:30px; margin-bottom:30px; }
		.chart-wrapper { background:#fff; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); padding:20px; }
		.chart-wrapper h4 { margin:0 0 20px 0; font-size:18px; color:#333; border-bottom:1px solid #eee; padding-bottom:10px; }
		.chart-wrapper canvas { width:100% !important; height:120px !important; }
		.weight-chart-wrapper { background:#fff; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.1); padding:20px; }
		.weight-chart-wrapper h4 { margin:0 0 20px 0; font-size:18px; color:#333; border-bottom:1px solid #eee; padding-bottom:10px; }
		.weight-chart-wrapper canvas { width:100% !important; height:120px !important; }
		.weight-input-form { display:none; margin:15px 0; padding:15px; background:#f8f9fa; border-radius:8px; }
		.weight-input-form input { margin-right:10px; padding:8px; border:1px solid #ddd; border-radius:4px; }
		.calculator-form { background:#f8f9fa; padding:20px; border-radius:10px; margin-top:30px; display:none; }
		.calculator-form h4 { margin-top:0; margin-bottom:15px; color:#333; }
		.calculator-form .form-row { display:flex; flex-wrap:wrap; gap:15px; margin-bottom:15px; }
		.calculator-form .form-group { flex:1 1 200px; }
		.calculator-form label { display:block; margin-bottom:5px; font-weight:600; }
		.calculator-form input, .calculator-form select { width:100%; padding:8px; border:1px solid #ddd; border-radius:4px; }
		.metabolic-toggle { margin-top:30px; text-align:center; }
		.metabolic-toggle .button { background:#007cba; color:white; border:none; padding:12px 24px; border-radius:5px; cursor:pointer; font-size:16px; }
		.metabolic-toggle .button:hover { background:#005a87; }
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

		// Save calculator settings
		if ( isset($_POST['save_calculator']) ) {
			update_user_meta($user_id,'height',intval($_POST['height']));
			update_user_meta($user_id,'age',intval($_POST['age']));
			update_user_meta($user_id,'sex',sanitize_text_field($_POST['sex']));
			update_user_meta($user_id,'activity_level',sanitize_text_field($_POST['activity_level']));
			update_user_meta($user_id,'goal',sanitize_text_field($_POST['goal']));
			echo '<p><strong>Calculator settings updated!</strong></p>';
		}

		// Latest values
		$latest = $wpdb->get_row($wpdb->prepare("SELECT body_weight, created_at FROM {$wpdb->prefix}body_stats WHERE user_id=%d ORDER BY created_at DESC LIMIT 1",$user_id));
		$weight = $latest ? $latest->body_weight : get_user_meta($user_id,'body_weight',true);

		// ESP32 DATA - Fetch from the ESP32 plugin table
		$esp32_table = $wpdb->prefix . 'esp32_data';
		$esp32_row = $wpdb->get_row($wpdb->prepare("
			SELECT thigh, suprailiac, triceps, bodyfat_percent, created_at 
			FROM {$esp32_table} 
			WHERE user_id = %d 
			AND status = 'assigned'
			ORDER BY created_at DESC LIMIT 1
		", $user_id));
		
		$body_fat = $esp32_row ? floatval($esp32_row->bodyfat_percent) : null;
		$triceps = $esp32_row ? floatval($esp32_row->triceps) : null;
		$thigh = $esp32_row ? floatval($esp32_row->thigh) : null;
		$suprailiac = $esp32_row ? floatval($esp32_row->suprailiac) : null;

		// Calculator inputs
		$height   = get_user_meta($user_id,'height',true);
		$age      = get_user_meta($user_id,'age',true);
		$sex      = get_user_meta($user_id,'sex',true);
		$activity = get_user_meta($user_id,'activity_level',true);
		$goal     = get_user_meta($user_id,'goal',true);

		// Calculate BMR/TDEE
		$bmr=$tdee=$calories=null;
		if ($weight && $height && $age && $sex) {
			if ($sex==='male') { $bmr = 88.36+(13.4*$weight)+(4.8*$height)-(5.7*$age); }
			else { $bmr = 447.6+(9.2*$weight)+(3.1*$height)-(4.3*$age); }
			$factors=['sedentary'=>1.2,'light'=>1.375,'moderate'=>1.55,'active'=>1.725,'very'=>1.9];
			$factor = $factors[$activity]??1.2;
			$tdee = $bmr*$factor;
			if ($goal==='lose'){ $calories=$tdee-500; }
			elseif($goal==='gain'){ $calories=$tdee+500; }
			else{ $calories=$tdee; }
		}

		// History - Get ESP32 data history
		$esp32_history=$wpdb->get_results($wpdb->prepare("
			SELECT thigh, suprailiac, triceps, bodyfat_percent, created_at 
			FROM {$esp32_table} 
			WHERE user_id = %d 
			AND status = 'assigned'
			ORDER BY created_at DESC LIMIT 7
		", $user_id));
		
		$body_history=$wpdb->get_results($wpdb->prepare("SELECT body_weight, created_at FROM {$wpdb->prefix}body_stats WHERE user_id=%d ORDER BY created_at DESC LIMIT 7",$user_id));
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

				<ul class="stats-box">
					<li class="editable" onclick="showWeightInput()">
						<strong>Weight</strong>
						<?php echo $weight ? round($weight,1).' kg' : 'Click to set weight'; ?>
					</li>
					<li><strong>BMR</strong><?php echo $bmr ? round($bmr,1).' kcal/day' : '—'; ?></li>
					<li><strong>TDEE</strong><?php echo $tdee ? round($tdee,1).' kcal/day' : '—'; ?></li>
					<li><strong>Suggested Intake</strong><?php echo $calories ? round($calories,1).' kcal/day' : '—'; ?></li>
					<li><strong>Body Fat %</strong><?php echo $body_fat ? round($body_fat,1).' %' : '—'; ?></li>
				</ul>

				<!-- Separate ESP32 Charts - Each the size of the original combined graph -->
				<div class="charts-container">
					<?php if (!empty($esp32_history)): ?>
					<div class="chart-wrapper">
						<h4>Body Fat %</h4>
						<canvas id="bodyFatMetricsChart"></canvas>
					</div>
					<div class="chart-wrapper">
						<h4>Triceps (mm)</h4>
						<canvas id="tricepsChart"></canvas>
					</div>
					<div class="chart-wrapper">
						<h4>Thigh (mm)</h4>
						<canvas id="thighChart"></canvas>
					</div>
					<div class="chart-wrapper">
						<h4>Suprailiac (mm)</h4>
						<canvas id="suprailiacChart"></canvas>
					</div>
					<?php else: ?>
					<div class="chart-wrapper">
						<h4>Body Composition Data</h4>
						<p style="text-align: center; color: #666; padding: 40px 0;">
							No ESP32 body composition data available yet.<br>
							Your coach will assign measurements to you.
						</p>
					</div>
					<?php endif; ?>
				</div>

				<!-- Weight Chart - Also the same size -->
				<?php if (!empty($body_history)): ?>
				<div class="weight-chart-wrapper">
					<h4>Weight Progress (kg)</h4>
					<canvas id="weightChart"></canvas>
				</div>
				<?php endif; ?>

				<!-- Metabolic Profile Toggle Button at the bottom -->
				<div class="metabolic-toggle">
					<button type="button" class="button" onclick="toggleMetabolicProfile()">
						<span class="fa fa-calculator"></span> Metabolic Profile
					</button>
				</div>

				<!-- Calculator Form (Hidden by default) -->
				<div id="metabolicProfile" class="calculator-form">
					<h4>Metabolic Profile Calculator</h4>
					<form method="post">
						<div class="form-row">
							<div class="form-group">
								<label>Height (cm):</label>
								<input type="number" name="height" value="<?php echo esc_attr($height); ?>" required>
							</div>
							<div class="form-group">
								<label>Age:</label>
								<input type="number" name="age" value="<?php echo esc_attr($age); ?>" required>
							</div>
							<div class="form-group">
								<label>Sex:</label>
								<select name="sex" required>
									<option value="male" <?php selected($sex,'male'); ?>>Male</option>
									<option value="female" <?php selected($sex,'female'); ?>>Female</option>
								</select>
							</div>
						</div>
						<div class="form-row">
							<div class="form-group">
								<label>Activity Level:</label>
								<select name="activity_level" required>
									<option value="sedentary" <?php selected($activity,'sedentary'); ?>>Sedentary</option>
									<option value="light" <?php selected($activity,'light'); ?>>Light</option>
									<option value="moderate" <?php selected($activity,'moderate'); ?>>Moderate</option>
									<option value="active" <?php selected($activity,'active'); ?>>Active</option>
									<option value="very" <?php selected($activity,'very'); ?>>Very Active</option>
								</select>
							</div>
							<div class="form-group">
								<label>Goal:</label>
								<select name="goal" required>
									<option value="maintain" <?php selected($goal,'maintain'); ?>>Maintain</option>
									<option value="lose" <?php selected($goal,'lose'); ?>>Lose</option>
									<option value="gain" <?php selected($goal,'gain'); ?>>Gain</option>
								</select>
							</div>
							<div class="form-group">
								<label>&nbsp;</label>
								<input type="submit" class="button button-primary" name="save_calculator" value="Update Profile">
							</div>
						</div>
					</form>
					
					<?php if ($bmr && $tdee && $calories): ?>
					<div style="margin-top:20px; padding:15px; background:#fff; border-radius:8px; border-left:4px solid #007cba;">
						<h4 style="margin-top:0;">Your Daily Calorie Needs</h4>
						<div style="display:flex; flex-wrap:wrap; gap:15px;">
							<div style="flex:1; min-width:120px;">
								<strong>BMR</strong><br>
								<span style="font-size:18px; color:#007cba;"><?php echo round($bmr,0); ?></span> kcal/day
							</div>
							<div style="flex:1; min-width:120px;">
								<strong>TDEE</strong><br>
								<span style="font-size:18px; color:#28a745;"><?php echo round($tdee,0); ?></span> kcal/day
							</div>
							<div style="flex:1; min-width:120px;">
								<strong>Suggested</strong><br>
								<span style="font-size:18px; color:#dc3545;"><?php echo round($calories,0); ?></span> kcal/day
							</div>
						</div>
					</div>
					<?php endif; ?>
				</div>

				<script>
				function showWeightInput() {
					document.getElementById('weightInputForm').style.display = 'block';
				}

				function toggleMetabolicProfile() {
					var profile = document.getElementById('metabolicProfile');
					if (profile.style.display === 'none' || profile.style.display === '') {
						profile.style.display = 'block';
					} else {
						profile.style.display = 'none';
					}
				}

				document.addEventListener("DOMContentLoaded",function(){
					<?php if (!empty($esp32_history)): ?>
					// Body Fat Chart - Full size
					new Chart(document.getElementById('bodyFatMetricsChart').getContext('2d'),{
						type:'line',
						data:{
							labels:[<?php echo implode(',',array_map(function($d){ return '"'.date('m-d H:i',strtotime($d->created_at)).'"'; },array_reverse($esp32_history))); ?>],
							datasets:[{
								label:'Body Fat %',
								data:[<?php echo implode(',',array_reverse(array_map(function($d){ return $d->bodyfat_percent; },$esp32_history))); ?>],
								borderColor:'#007bff',
								backgroundColor:'rgba(0,123,255,0.1)',
								fill:true,
								tension:0.4,
								pointRadius:5
							}]
						},
						options:{
							responsive:true,
							maintainAspectRatio:false,
							plugins:{legend:{display:true}},
							scales:{
								y:{beginAtZero:false},
								x:{ticks:{maxRotation:45}}
							}
						}
					});

					// Triceps Chart - Full size
					new Chart(document.getElementById('tricepsChart').getContext('2d'),{
						type:'line',
						data:{
							labels:[<?php echo implode(',',array_map(function($d){ return '"'.date('m-d H:i',strtotime($d->created_at)).'"'; },array_reverse($esp32_history))); ?>],
							datasets:[{
								label:'Triceps (mm)',
								data:[<?php echo implode(',',array_reverse(array_map(function($d){ return $d->triceps; },$esp32_history))); ?>],
								borderColor:'#ff6384',
								backgroundColor:'rgba(255,99,132,0.1)',
								fill:true,
								tension:0.4,
								pointRadius:5
							}]
						},
						options:{
							responsive:true,
							maintainAspectRatio:false,
							plugins:{legend:{display:true}},
							scales:{
								y:{beginAtZero:false},
								x:{ticks:{maxRotation:45}}
							}
						}
					});

					// Thigh Chart - Full size
					new Chart(document.getElementById('thighChart').getContext('2d'),{
						type:'line',
						data:{
							labels:[<?php echo implode(',',array_map(function($d){ return '"'.date('m-d H:i',strtotime($d->created_at)).'"'; },array_reverse($esp32_history))); ?>],
							datasets:[{
								label:'Thigh (mm)',
								data:[<?php echo implode(',',array_reverse(array_map(function($d){ return $d->thigh; },$esp32_history))); ?>],
								borderColor:'#28a745',
								backgroundColor:'rgba(40,167,69,0.1)',
								fill:true,
								tension:0.4,
								pointRadius:5
							}]
						},
						options:{
							responsive:true,
							maintainAspectRatio:false,
							plugins:{legend:{display:true}},
							scales:{
								y:{beginAtZero:false},
								x:{ticks:{maxRotation:45}}
							}
						}
					});

					// Suprailiac Chart - Full size
					new Chart(document.getElementById('suprailiacChart').getContext('2d'),{
						type:'line',
						data:{
							labels:[<?php echo implode(',',array_map(function($d){ return '"'.date('m-d H:i',strtotime($d->created_at)).'"'; },array_reverse($esp32_history))); ?>],
							datasets:[{
								label:'Suprailiac (mm)',
								data:[<?php echo implode(',',array_reverse(array_map(function($d){ return $d->suprailiac; },$esp32_history))); ?>],
								borderColor:'#ffc107',
								backgroundColor:'rgba(255,193,7,0.1)',
								fill:true,
								tension:0.4,
								pointRadius:5
							}]
						},
						options:{
							responsive:true,
							maintainAspectRatio:false,
							plugins:{legend:{display:true}},
							scales:{
								y:{beginAtZero:false},
								x:{ticks:{maxRotation:45}}
							}
						}
					});
					<?php endif; ?>

					<?php if (!empty($body_history)): ?>
					// Weight Chart - Full size
					new Chart(document.getElementById('weightChart').getContext('2d'),{
						type:'line',
						data:{
							labels:[<?php echo implode(',',array_map(function($d){ return '"'.date('m-d',strtotime($d->created_at)).'"'; },array_reverse($body_history))); ?>],
							datasets:[{
								label:'Weight (kg)',
								data:[<?php echo implode(',',array_reverse(array_map(function($d){ return $d->body_weight; },$body_history))); ?>],
								borderColor:'#28a745',
								backgroundColor:'rgba(40,167,69,0.1)',
								fill:true,
								tension:0.4,
								pointRadius:5
							}]
						},
						options:{
							responsive:true,
							maintainAspectRatio:false,
							plugins:{legend:{display:true}},
							scales:{
								x:{ticks:{maxRotation:45}}
							}
						}
					});
					<?php endif; ?>
				});
				</script>
			</div>
		</div>
		<?php
	}

	// =========================== Body Stats Calculator ===========================
	if ( isset($menu_items['menu_request']['menu_slug']) && $menu_items['menu_request']['menu_slug']==='body_stats') {
		if ( isset($_POST['save_stats']) ) {
			update_user_meta($user_id,'height',intval($_POST['height']));
			update_user_meta($user_id,'age',intval($_POST['age']));
			update_user_meta($user_id,'sex',sanitize_text_field($_POST['sex']));
			update_user_meta($user_id,'activity_level',sanitize_text_field($_POST['activity_level']));
			update_user_meta($user_id,'goal',sanitize_text_field($_POST['goal']));
			echo '<p><strong>Stats updated!</strong></p>';
		}
		$height=get_user_meta($user_id,'height',true);
		$age=get_user_meta($user_id,'age',true);
		$sex=get_user_meta($user_id,'sex',true);
		$activity=get_user_meta($user_id,'activity_level',true);
		$goal=get_user_meta($user_id,'goal',true);
		?>
		<div class="panel panel-primary fed_dashboard_item">
			<div class="panel-heading"><h3 class="panel-title"><span class="fa fa-calculator"></span> Body Stats / Calculator</h3></div>
			<div class="panel-body">
				<!-- Original calculator form styling -->
				<form method="post">
					<p><label>Height (cm):</label><br><input type="number" name="height" value="<?php echo esc_attr($height); ?>"></p>
					<p><label>Age:</label><br><input type="number" name="age" value="<?php echo esc_attr($age); ?>"></p>
					<p><label>Sex:</label><br>
						<select name="sex">
							<option value="male" <?php selected($sex,'male'); ?>>Male</option>
							<option value="female" <?php selected($sex,'female'); ?>>Female</option>
						</select>
					</p>
					<p><label>Activity Level:</label><br>
						<select name="activity_level">
							<option value="sedentary" <?php selected($activity,'sedentary'); ?>>Sedentary</option>
							<option value="light" <?php selected($activity,'light'); ?>>Light</option>
							<option value="moderate" <?php selected($activity,'moderate'); ?>>Moderate</option>
							<option value="active" <?php selected($activity,'active'); ?>>Active</option>
							<option value="very" <?php selected($activity,'very'); ?>>Very Active</option>
						</select>
					</p>
					<p><label>Goal:</label><br>
						<select name="goal">
							<option value="maintain" <?php selected($goal,'maintain'); ?>>Maintain</option>
							<option value="lose" <?php selected($goal,'lose'); ?>>Lose</option>
							<option value="gain" <?php selected($goal,'gain'); ?>>Gain</option>
						</select>
					</p>
					<p><input type="submit" class="button button-primary" name="save_stats" value="Save Stats"></p>
				</form>
				<h4>Linked Device</h4>
				<p><strong>ESP32 ID:</strong> esp32-001</p>
			</div>
		</div>
		<?php
	}
}