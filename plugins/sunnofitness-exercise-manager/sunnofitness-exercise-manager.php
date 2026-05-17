<?php
/**
 * Plugin Name: SunnoFitness Exercise Manager
 * Description: Admin UI to add Muscle Groups and Exercises compatible with SunnoFitness (inserts into program_exercises). Includes tasteful CSS & JS matching SunnoFitness styles.
 * Version: 1.0
 * Author: Your Name
 * Text Domain: sunnofitness-exercise-manager
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SunnoFitness_Exercise_Manager {

	private $exercises_table;
	private $programs_table;

	public function __construct() {
		global $wpdb;
		$this->exercises_table = $wpdb->prefix . 'program_exercises';
		$this->programs_table  = $wpdb->prefix . 'training_programs';

		register_activation_hook( __FILE__, array( $this, 'on_activate' ) );

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX
		add_action( 'wp_ajax_sfe_add_exercise', array( $this, 'ajax_add_exercise' ) );
		add_action( 'wp_ajax_sfe_add_musclegroup', array( $this, 'ajax_add_musclegroup' ) );
		add_action( 'wp_ajax_sfe_get_muscles_for_program', array( $this, 'ajax_get_muscles_for_program' ) );
	}

	/** Ensure exercises table exists */
	public function on_activate() {
		global $wpdb;
		if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $this->exercises_table ) ) !== $this->exercises_table ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$this->exercises_table} (
				id mediumint(9) NOT NULL AUTO_INCREMENT,
				program_id mediumint(9) DEFAULT 0,
				exercise_name varchar(255) DEFAULT '',
				sets smallint(5) DEFAULT 0,
				reps smallint(5) DEFAULT 0,
				muscle_group varchar(100) DEFAULT '',
				created_at datetime DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id)
			) $charset_collate;";
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		}
	}

	/** Add menu */
	public function register_admin_menu() {
		add_submenu_page(
			'tools.php',
			'SunnoFitness Exercises',
			'SunnoFitness Exercises',
			'manage_options',
			'sfe-exercise-manager',
			array( $this, 'render_page' )
		);
	}

	/** Enqueue inline CSS + JS */
	public function enqueue_assets( $hook ) {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'sfe-exercise-manager' ) return;

		$css = "
		.sfe-panel { max-width:900px;margin:20px auto;background:#fff;border:1px solid #eee;border-radius:10px;padding:18px;box-shadow:0 6px 20px rgba(0,0,0,0.04);}
		.sfe-row { display:flex;gap:16px;margin-bottom:20px; }
		.sfe-col { flex:1; }
		.sfe-input,.sfe-select {width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;}
		.sfe-btn{padding:8px 12px;border:none;border-radius:6px;background:#0073aa;color:#fff;cursor:pointer;}
		.sfe-btn:hover{background:#005a87;}
		.sfe-notice{margin-top:8px;font-weight:600;}
		.sfe-success{color:#1a7f37;}
		.sfe-error{color:#b00020;}
		.sfe-list{max-height:200px;overflow:auto;background:#fafafa;padding:10px;border:1px solid #eee;border-radius:6px;}
		";
		wp_register_style( 'sfe-inline', false );
		wp_enqueue_style( 'sfe-inline' );
		wp_add_inline_style( 'sfe-inline', $css );

		$js = "
		jQuery(function($){
			function showMsg(target,text,ok){$(target).removeClass('sfe-success sfe-error').text(text).addClass(ok?'sfe-success':'sfe-error');}

			$('#sfe_ex_program').on('change',function(){
				var pid=$(this).val();var $m=$('#sfe_ex_muscle');$m.html('<option>Loading...</option>');
				if(!pid){$m.html('<option value=\"\">-- Select Muscle Group --</option>');$('#sfe_muscle_list').text('Select a program');return;}
				$.get(ajaxurl,{action:'sfe_get_muscles_for_program',program_id:pid},function(res){
					if(res.success){$m.html('<option value=\"\">-- Select Muscle Group --</option>');
						if(res.data.length){res.data.forEach(function(m){$m.append($('<option>').val(m).text(m));});
							$('#sfe_muscle_list').html(res.data.map(m=>'<div>'+m+'</div>').join(''));
						}else{$('#sfe_muscle_list').text('No muscle groups');}
					}else{$m.html('<option>Error</option>');}
				});
			});

			$('#sfe_add_mg_btn').on('click',function(e){
				e.preventDefault();var pid=$('#sfe_mg_program').val(),muscle=$('#sfe_mg_name').val().trim();
				if(!pid||!muscle){showMsg('#sfe_mg_msg','Program and muscle required',false);return;}
				$('#sfe_mg_msg').text('Adding...');
				$.post(ajaxurl,{action:'sfe_add_musclegroup',_wpnonce:'".wp_create_nonce('sfe_add_musclegroup')."',program_id:pid,muscle_group:muscle},function(res){
					if(res.success){showMsg('#sfe_mg_msg','Added muscle group',true);if($('#sfe_ex_program').val()==pid){$('#sfe_ex_program').trigger('change');}}
					else{showMsg('#sfe_mg_msg',res.data||'Error',false);}
				});
			});

			$('#sfe_add_ex_btn').on('click',function(e){
				e.preventDefault();
				var pid=$('#sfe_ex_program').val(),muscle=$('#sfe_ex_muscle').val(),name=$('#sfe_ex_name').val().trim(),sets=$('#sfe_ex_sets').val(),reps=$('#sfe_ex_reps').val();
				if(!pid||!name){showMsg('#sfe_ex_msg','Program and exercise name required',false);return;}
				$('#sfe_ex_msg').text('Adding...');
				$.post(ajaxurl,{action:'sfe_add_exercise',_wpnonce:'".wp_create_nonce('sfe_add_exercise')."',program_id:pid,muscle_group:muscle,exercise_name:name,sets:sets,reps:reps},function(res){
					if(res.success){showMsg('#sfe_ex_msg','Exercise added',true);}else{showMsg('#sfe_ex_msg',res.data||'Error',false);}
				});
			});
		});
		";
		wp_add_inline_script( 'jquery-core', $js );
	}

	/** Render admin page */
	public function render_page() {
		global $wpdb;
		$programs = $wpdb->get_results( "SELECT id, name FROM {$this->programs_table} ORDER BY name ASC" );
		?>
		<div class="wrap">
			<h1>SunnoFitness — Exercise Manager</h1>
			<div class="sfe-panel">
				<div class="sfe-row">
					<div class="sfe-col">
						<h2>Add Muscle Group</h2>
						<select id="sfe_mg_program" class="sfe-select">
							<option value="">-- Select Program --</option>
							<?php foreach($programs as $p): ?>
								<option value="<?php echo intval($p->id); ?>"><?php echo esc_html($p->name); ?></option>
							<?php endforeach; ?>
						</select>
						<input id="sfe_mg_name" class="sfe-input" placeholder="Muscle Group e.g. Chest">
						<button id="sfe_add_mg_btn" class="sfe-btn">Add Muscle Group</button>
						<div id="sfe_mg_msg" class="sfe-notice"></div>
					</div>
					<div class="sfe-col">
						<h2>Add Exercise</h2>
						<select id="sfe_ex_program" class="sfe-select">
							<option value="">-- Select Program --</option>
							<?php foreach($programs as $p): ?>
								<option value="<?php echo intval($p->id); ?>"><?php echo esc_html($p->name); ?></option>
							<?php endforeach; ?>
						</select>
						<select id="sfe_ex_muscle" class="sfe-select"><option value="">-- Select Muscle Group --</option></select>
						<input id="sfe_ex_name" class="sfe-input" placeholder="Exercise Name e.g. Bench Press">
						<div style="display:flex;gap:8px;">
							<input id="sfe_ex_sets" class="sfe-input" type="number" min="0" value="3" placeholder="Sets">
							<input id="sfe_ex_reps" class="sfe-input" type="number" min="0" value="10" placeholder="Reps">
						</div>
						<button id="sfe_add_ex_btn" class="sfe-btn">Add Exercise</button>
						<div id="sfe_ex_msg" class="sfe-notice"></div>
					</div>
				</div>
				<div class="sfe-row">
					<div class="sfe-col">
						<h3>Existing Muscle Groups</h3>
						<div id="sfe_muscle_list" class="sfe-list">Select a program</div>
					</div>
					<div class="sfe-col">
						<h3>Recent Exercises</h3>
						<div id="sfe_ex_list" class="sfe-list">Coming soon</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/** AJAX: add exercise */
	public function ajax_add_exercise() {
		check_ajax_referer( 'sfe_add_exercise' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

		global $wpdb;
		$pid=intval($_POST['program_id']);$muscle=sanitize_text_field($_POST['muscle_group']);$name=sanitize_text_field($_POST['exercise_name']);
		$sets=intval($_POST['sets']);$reps=intval($_POST['reps']);
		if(!$pid||!$name) wp_send_json_error('Program and name required');

		$ok=$wpdb->insert($this->exercises_table,[
			'program_id'=>$pid,'exercise_name'=>$name,'sets'=>$sets,'reps'=>$reps,'muscle_group'=>$muscle,'created_at'=>current_time('mysql')
		],['%d','%s','%d','%d','%s','%s']);
		if($ok) wp_send_json_success(); else wp_send_json_error('DB error');
	}

	/** AJAX: add muscle group (placeholder row) */
	public function ajax_add_musclegroup() {
		check_ajax_referer( 'sfe_add_musclegroup' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

		global $wpdb;
		$pid=intval($_POST['program_id']);$muscle=sanitize_text_field($_POST['muscle_group']);
		if(!$pid||!$muscle) wp_send_json_error('Missing data');

		$exists=$wpdb->get_var($wpdb->prepare("SELECT COUNT(1) FROM {$this->exercises_table} WHERE program_id=%d AND muscle_group=%s",$pid,$muscle));
		if($exists) wp_send_json_error('Already exists');

		$ok=$wpdb->insert($this->exercises_table,[
			'program_id'=>$pid,'exercise_name'=>'__muscle_placeholder__','sets'=>0,'reps'=>0,'muscle_group'=>$muscle,'created_at'=>current_time('mysql')
		],['%d','%s','%d','%d','%s','%s']);
		if($ok) wp_send_json_success(); else wp_send_json_error('DB error');
	}

	/** AJAX: get muscles */
	public function ajax_get_muscles_for_program() {
		if(!current_user_can('manage_options')) wp_send_json_error('No permission');
		global $wpdb;
		$pid=intval($_GET['program_id']);
		$rows=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT muscle_group FROM {$this->exercises_table} WHERE program_id=%d AND muscle_group<>'' ORDER BY muscle_group",$pid));
		wp_send_json_success($rows);
	}
}
new SunnoFitness_Exercise_Manager();
