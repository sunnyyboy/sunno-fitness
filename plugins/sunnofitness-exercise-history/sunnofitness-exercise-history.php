<?php
/**
 * Plugin Name: SunnoFitness Exercise History
 * Description: Simple exercise history table with volume graph
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class SimpleExerciseHistory {

    private $history_table;
    private $set_table;

	public function __construct() {
		global $wpdb;
        $this->history_table = $wpdb->prefix . 'exercise_history';
        $this->set_table = $wpdb->prefix . 'exercise_sets';

		add_shortcode( 'new_exercise_history', array( $this, 'shortcode' ) );
		add_action( 'wp_ajax_sf_get_history', array( $this, 'ajax_get_history' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'scripts' ) );
	}

	public function scripts() {
		wp_enqueue_script( 'chart-js-sf', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '3.9.1', true );
		$this->css();
		$this->js();
	}

	private function css() {
		$css = "
		.sf-exercise-history { 
			max-width: 1200px; 
			margin: 0 auto; 
			padding: 20px; 
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
			color: #e0e0e0;
			background: #000000;
		}
		.sf-exercise-history h3 { 
			text-align: center; 
			margin-bottom: 20px; 
			color: #ffffff; 
			font-size: 24px;
			font-weight: 600;
		}
		.sf-history-table { 
			width: 100%; 
			border-collapse: collapse; 
			background: #000000; 
			border-radius: 8px; 
			overflow: hidden; 
			box-shadow: 0 4px 10px rgba(0,0,0,0.3); 
			margin-bottom: 30px; 
			border: 1px solid #333;
		}
		.sf-history-table th { 
			background: #1a1a1a; 
			color: white; 
			padding: 15px 10px; 
			text-align: center; 
			font-weight: bold;
			border-bottom: 2px solid #333;
			font-size: 14px;
		}
		.sf-history-table td { 
			padding: 12px 10px; 
			border-bottom: 1px solid #333; 
			text-align: center; 
			color: #e0e0e0;
			background: #000000;
		}
		.sf-history-table tr { 
			background: #000000; 
		}
		.sf-history-table tr:hover { 
			background: #111111; 
		}
		.sf-history-table tr:last-child td {
			border-bottom: none;
		}
		.sf-program { 
			font-weight: bold; 
			color: #3498db; 
			text-align: left; 
		}
		.sf-exercise { 
			font-weight: bold; 
			color: #e0e0e0; 
			text-align: left; 
		}
		.sf-sets { 
			color: #e74c3c; 
			font-weight: bold; 
		}
		.sf-reps { 
			color: #27ae60; 
			font-weight: bold; 
			font-family: monospace; 
			font-size: 13px;
		}
		.sf-weights { 
			color: #e67e22; 
			font-weight: bold; 
			font-family: monospace; 
			font-size: 13px;
		}
		.sf-graph-box { 
			background: #000000; 
			border-radius: 8px; 
			padding: 25px; 
			box-shadow: 0 4px 10px rgba(0,0,0,0.3); 
			margin-top: 20px;
			border: 1px solid #333;
		}
		.sf-loading, .sf-error, .sf-empty { 
			text-align: center; 
			padding: 40px; 
			color: #888; 
			font-size: 16px;
			background: #000000;
		}
		.sf-error { 
			color: #e74c3c; 
		}
		";
		wp_add_inline_style( 'wp-block-library', $css );
	}

	private function js() {
		$ajax_url = admin_url( 'admin-ajax.php' );
		$nonce = wp_create_nonce('sf_history_nonce');
		
		wp_add_inline_script( 'chart-js-sf', "
		jQuery(document).ready(function($) {
			console.log('Exercise History loaded');
			
			var container = $('#sf-history-data');
			var graph = $('#sf-graph-data');
			
			if (container.length) {
				container.html('<div class=\"sf-loading\">Loading exercise history...</div>');
				graph.html('<div class=\"sf-loading\">Loading volume graph...</div>');
				
				$.get('" . $ajax_url . "', {
					action: 'sf_get_history',
					nonce: '" . $nonce . "'
				}, function(response) {
					console.log('History response:', response);
					
					if (response.success && response.data && response.data.length > 0) {
						buildTable(response.data);
						buildGraph(response.data);
					} else {
						container.html('<div class=\"sf-empty\">No exercise history found</div>');
						graph.html('<div class=\"sf-empty\">No data for volume graph</div>');
					}
				}).fail(function() {
					container.html('<div class=\"sf-error\">Error loading data</div>');
					graph.html('<div class=\"sf-error\">Error loading graph</div>');
				});
			}
			
			function buildTable(history) {
				var html = '<table class=\"sf-history-table\"><thead><tr><th>Program</th><th>Exercise</th><th>Sets</th><th>Reps</th><th>Weight (kg)</th></tr></thead><tbody>';
				
				for (var i = 0; i < history.length; i++) {
					var entry = history[i];
					var reps = entry.reps && entry.reps.length > 0 ? entry.reps.join(' / ') : '-';
					var weights = entry.weights && entry.weights.length > 0 ? entry.weights.join(' / ') : '-';
					
					html += '<tr>';
					html += '<td class=\"sf-program\">' + (entry.program_name || 'General') + '</td>';
					html += '<td class=\"sf-exercise\">' + entry.exercise_name + '</td>';
					html += '<td class=\"sf-sets\">' + entry.sets_done + '</td>';
					html += '<td class=\"sf-reps\">' + reps + '</td>';
					html += '<td class=\"sf-weights\">' + weights + '</td>';
					html += '</tr>';
				}
				
				html += '</tbody></table>';
				container.html(html);
			}
			
			function buildGraph(historyData) {
				var volumeByDate = {};
				
				for (var i = 0; i < historyData.length; i++) {
					var entry = historyData[i];
					var date = entry.date;
					var total = 0;
					
					if (entry.weights && entry.reps && entry.weights.length === entry.reps.length) {
						for (var j = 0; j < entry.weights.length; j++) {
							total += entry.weights[j] * entry.reps[j];
						}
					}
					
					volumeByDate[date] = (volumeByDate[date] || 0) + total;
				}
				
				var dates = Object.keys(volumeByDate).reverse();
				var volumes = dates.map(function(date) { return volumeByDate[date]; });
				
				if (dates.length === 0) {
					graph.html('<div class=\"sf-empty\">No data for volume graph</div>');
					return;
				}
				
				var shortDates = dates.map(function(date) {
					var d = new Date(date);
					return (d.getMonth() + 1) + '/' + d.getDate();
				});
				
				graph.html('<div style=\"text-align: center; font-weight: bold; margin-bottom: 20px; color: #e0e0e0;\">Daily Total Volume (kg)</div><div style=\"height: 300px;\"><canvas id=\"sf-chart\"></canvas></div>');
				
				var ctx = document.getElementById('sf-chart').getContext('2d');
				
				// Chart.js dark theme configuration
				Chart.defaults.color = '#e0e0e0';
				Chart.defaults.borderColor = '#444';
				
				new Chart(ctx, {
					type: 'bar',
					data: {
						labels: shortDates,
						datasets: [{
							data: volumes,
							backgroundColor: '#3498db',
							borderColor: '#2980b9',
							borderWidth: 1
						}]
					},
					options: {
						responsive: true,
						maintainAspectRatio: false,
						plugins: { 
							legend: { display: false },
							tooltip: {
								backgroundColor: '#1a1a1a',
								titleColor: '#ffffff',
								bodyColor: '#e0e0e0',
								borderColor: '#3498db',
								borderWidth: 1
							}
						},
						scales: {
							y: { 
								beginAtZero: true, 
								title: { 
									display: true, 
									text: 'Volume (kg)',
									color: '#e0e0e0'
								},
								grid: {
									color: '#333'
								},
								ticks: {
									color: '#e0e0e0'
								}
							},
							x: { 
								title: { 
									display: true, 
									text: 'Date',
									color: '#e0e0e0'
								},
								grid: {
									color: '#333'
								},
								ticks: {
									color: '#e0e0e0'
								}
							}
						}
					}
				});
			}
		});
		" );
	}

	public function shortcode() {
		if ( ! is_user_logged_in() ) {
			return '<div class="sf-exercise-history"><p>Please log in.</p></div>';
		}
		
		return '
		<div class="sf-exercise-history">
			<h3>Exercise History</h3>
			<div id="sf-history-data"></div>
			<div id="sf-graph-data" class="sf-graph-box"></div>
		</div>';
	}

	public function ajax_get_history() {
		if ( ! wp_verify_nonce( $_GET['nonce'], 'sf_history_nonce' ) ) {
			wp_send_json_error( 'Security error' );
		}
		
		global $wpdb;
		$user_id = get_current_user_id();
		
		if ( $user_id <= 0 ) {
			wp_send_json_error( 'Not logged in' );
		}

		$query = "
			SELECT 
				h.exercise_name,
				h.sets_done,
				h.reps_done,
				DATE(h.completed_at) as date,
				p.name as program_name,
				GROUP_CONCAT(s.weight_kg ORDER BY s.set_number) as weight_list,
				GROUP_CONCAT(s.reps_done ORDER BY s.set_number) as rep_list
			FROM {$this->history_table} h
			LEFT JOIN {$this->set_table} s ON h.id = s.history_id
			LEFT JOIN {$wpdb->prefix}training_programs p ON h.program_id = p.id
			WHERE h.user_id = %d
			GROUP BY h.id
			ORDER BY h.completed_at DESC
			LIMIT 50
		";

		$history = $wpdb->get_results( $wpdb->prepare( $query, $user_id ), ARRAY_A );

		if ( ! $history ) {
			wp_send_json_success( array() );
		}

		$processed = array();
		
		foreach ( $history as $entry ) {
			$weights = $entry['weight_list'] ? array_map( 'floatval', explode( ',', $entry['weight_list'] ) ) : [];
			$reps = $entry['rep_list'] ? array_map( 'intval', explode( ',', $entry['rep_list'] ) ) : [];
			
			$processed[] = array(
				'exercise_name' => $entry['exercise_name'],
				'program_name' => $entry['program_name'] ?: 'General',
				'sets_done' => $entry['sets_done'],
				'reps_done' => $entry['reps_done'],
				'date' => $entry['date'],
				'weights' => $weights,
				'reps' => $reps
			);
		}

		wp_send_json_success( $processed );
	}
}

new SimpleExerciseHistory();