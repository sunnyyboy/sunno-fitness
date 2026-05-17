<?php
/**
 * Plugin Name: Coach Fitness Manager
 * Description: Coach-specific features for SunnoFitness - client registration and multi-client calendar views
 * Version: 1.1
 * Author: Your Name
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CoachFitnessManager {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'coach_client_relationships';
        
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Register activation hook
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Enqueue assets
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        
        // Register shortcodes
        add_shortcode('coach_register_client', array($this, 'coach_register_client_shortcode'));
        add_shortcode('coach_calendar_view', array($this, 'coach_calendar_shortcode'));
        
        // AJAX handlers (namespaced to avoid SunnoFitness collisions)
        add_action('wp_ajax_cfm_register_client', array($this, 'register_client'));
        add_action('wp_ajax_cfm_get_events', array($this, 'get_coach_events'));
        add_action('wp_ajax_cfm_delete_event', array($this, 'delete_coach_event'));
    }
    
    /**
     * Activation hook
     */
    public function activate() {
        $this->create_coach_tables();
        $this->create_coach_role();
    }
    
    private function create_coach_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            coach_id mediumint(9) NOT NULL,
            client_id mediumint(9) NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_relationship (coach_id, client_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_coach_role() {
        if (!get_role('fitness_coach')) {
            add_role('fitness_coach', 'Fitness Coach', array(
                'read' => true,
                'edit_posts' => true,
                'delete_posts' => true,
            ));
        }
    }
    
    /**
     * Enqueue assets
     */
    public function enqueue_assets() {
        global $post;
        if (is_a($post, 'WP_Post') && (has_shortcode($post->post_content, 'coach_register_client') || has_shortcode($post->post_content, 'coach_calendar_view'))) {
            
            wp_enqueue_style('cfm-fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css', array(), '6.1.9');
            wp_enqueue_script('cfm-fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js', array('jquery'), '6.1.9', true);
            
            wp_add_inline_style('cfm-fullcalendar-css', $this->get_custom_css());
        }
    }
    
    private function get_custom_css() {
        return "
        .cfm-client-select { margin-bottom:20px; padding:15px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
        .cfm-client-select label { font-weight:bold; margin-right:10px; }
        .cfm-client-select select { padding:8px; border:1px solid #ccc; border-radius:4px; min-width:200px; }
        .cfm-registration-form { max-width:500px; margin:20px 0; padding:20px; border:1px solid #ddd; border-radius:5px; background:#f9f9f9; }
        .cfm-registration-form input[type='email'] { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:4px; }
        .cfm-registration-form button { padding:10px 20px; background:#007cba; color:white; border:none; border-radius:4px; cursor:pointer; }
        .cfm-registration-form button:hover { background:#005a87; }
        .cfm-client-list { margin:20px 0; }
        .cfm-client-item { padding:12px; border-bottom:1px solid #eee; background:white; }
        .cfm-client-item:nth-child(odd) { background:#f5f5f5; }
        .cfm-event-mine { background:#3788d8 !important; border-color:#2563ac !important; }
        .cfm-event-client { background:#ff6b6b !important; border-color:#e05555 !important; }
        #cfm-calendar-container { margin-top:20px; }
        .fc-event { cursor:pointer; }
        ";
    }
    
    /**
     * Shortcodes
     */
    public function coach_register_client_shortcode() {
        if (!is_user_logged_in()) return '<p>Please log in to access coach features.</p>';
        $uid = get_current_user_id();
        if (!$this->is_user_coach($uid)) return '<p>Only fitness coaches can use this feature.</p>';
        
        ob_start(); ?>
        <div id="cfm-panel">
            <h3>Client Management</h3>
            <div class="cfm-registration-form">
                <h4>Register New Client</h4>
                <form id="cfm-register-client-form">
                    <?php wp_nonce_field('cfm_register_client_nonce', 'cfm_client_nonce'); ?>
                    <label for="cfm_client_email">Client Email Address:</label>
                    <input type="email" id="cfm_client_email" name="client_email" required>
                    <button type="submit">Register Client</button>
                </form>
                <div id="cfm-registration-message" style="margin-top:10px;"></div>
            </div>
            <div class="cfm-client-list">
                <h4>My Clients</h4>
                <div id="cfm-client-list-container"><?php echo $this->get_coach_clients_list($uid); ?></div>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($){
            $('#cfm-register-client-form').on('submit', function(e){
                e.preventDefault();
                var email = $('#cfm_client_email').val();
                var nonce = $('#cfm_client_nonce').val();
                $('#cfm-registration-message').html('<p style="color:blue;">Registering...</p>');
                $.post('<?php echo admin_url('admin-ajax.php'); ?>',{
                    action:'cfm_register_client',
                    client_email:email,
                    client_nonce:nonce
                }, function(res){
                    if(res.success){
                        $('#cfm-registration-message').html('<p style="color:green;">'+res.data.message+'</p>');
                        $('#cfm-client-list-container').html(res.data.html);
                        $('#cfm_client_email').val('');
                    }else{
                        $('#cfm-registration-message').html('<p style="color:red;">'+res.data+'</p>');
                    }
                }).fail(()=>$('#cfm-registration-message').html('<p style="color:red;">Network error</p>'));
            });
        });
        </script>
        <?php return ob_get_clean();
    }
    
    public function coach_calendar_shortcode() {
        if (!is_user_logged_in()) return '<p>Please log in to access coach features.</p>';
        $uid = get_current_user_id();
        if (!$this->is_user_coach($uid)) return '<p>Only coaches can access this calendar.</p>';
        
        $clients = $this->get_coach_clients($uid);
        ob_start(); ?>
        <div id="cfm-calendar-wrapper">
            <h3>Coach Calendar View</h3>
            <div class="cfm-client-select">
                <label for="cfm-client-filter">View Schedule for:</label>
                <select id="cfm-client-filter">
                    <option value="all">All Clients</option>
                    <option value="my_events">My Events Only</option>
                    <?php foreach($clients as $c): ?>
                    <option value="<?php echo esc_attr($c->ID); ?>"><?php echo esc_html($c->display_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="cfm-calendar-container"></div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded',function(){
            var calEl=document.getElementById('cfm-calendar-container');
            var clientFilter=document.getElementById('cfm-client-filter');
            var calendar=new FullCalendar.Calendar(calEl,{
                initialView:'dayGridMonth',
                headerToolbar:{left:'prev,next today',center:'title',right:'dayGridMonth,timeGridWeek,timeGridDay'},
                events:function(fetchInfo,success,failure){
                    fetch('<?php echo admin_url('admin-ajax.php'); ?>?action=cfm_get_events&client_id='+clientFilter.value)
                    .then(r=>r.json()).then(data=>success(data)).catch(err=>failure(err));
                },
                eventDidMount:function(info){
                    if(info.event.extendedProps.created_by_coach) info.el.classList.add('cfm-event-mine');
                    else info.el.classList.add('cfm-event-client');
                },
                eventClick:function(info){
                    var p=info.event.extendedProps;
                    var msg='Schedule:\nClient: '+p.client_name+'\nProgram: '+p.program_name+'\nMuscle: '+p.muscle_group+'\nDate: '+info.event.start.toLocaleDateString();
                    if(p.note) msg+='\nNote: '+p.note;
                    if(p.created_by_coach){
                        if(confirm(msg+'\n\nDelete this event?')){
                            var fd=new FormData();
                            fd.append('action','cfm_delete_event');
                            fd.append('event_id',p.schedule_id);
                            fd.append('_wpnonce','<?php echo wp_create_nonce('cfm_delete_event'); ?>');
                            fetch('<?php echo admin_url('admin-ajax.php'); ?>',{method:'POST',body:fd})
                            .then(r=>r.json()).then(d=>{if(d.success) calendar.refetchEvents(); else alert('Delete error');});
                        }
                    } else { alert(msg); }
                    info.jsEvent.preventDefault();
                }
            });
            calendar.render();
            clientFilter.addEventListener('change',()=>calendar.refetchEvents());
        });
        </script>
        <?php return ob_get_clean();
    }
    
    private function is_user_coach($uid){
        $u=get_userdata($uid); if(!$u) return false;
        return in_array('fitness_coach',(array)$u->roles) || current_user_can('manage_options');
    }
    
    private function get_coach_clients_list($coach_id){
        global $wpdb;
        $rows=$wpdb->get_results($wpdb->prepare("SELECT r.*,u.user_email,u.display_name FROM {$this->table_name} r LEFT JOIN {$wpdb->users} u ON r.client_id=u.ID WHERE r.coach_id=%d AND r.status='active'",$coach_id));
        if(!$rows) return '<p>No clients registered.</p>';
        $out='<div class="cfm-clients">';
        foreach($rows as $c) $out.='<div class="cfm-client-item"><strong>'.esc_html($c->display_name).'</strong> ('.esc_html($c->user_email).')</div>';
        return $out.'</div>';
    }
    
    private function get_coach_clients($coach_id){
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare("SELECT u.ID,u.user_email,u.display_name FROM {$this->table_name} r LEFT JOIN {$wpdb->users} u ON r.client_id=u.ID WHERE r.coach_id=%d AND r.status='active'",$coach_id));
    }
    
    /**
     * AJAX methods
     */
    public function register_client() {
        if (!wp_verify_nonce($_POST['client_nonce'], 'cfm_register_client_nonce')) wp_send_json_error('Security check failed');
        global $wpdb; $coach_id=get_current_user_id();
        if(!$coach_id) wp_send_json_error('Not logged in');
        if(!$this->is_user_coach($coach_id)) wp_send_json_error('Not a coach');
        $email=sanitize_email($_POST['client_email']); $client=get_user_by('email',$email);
        if(!$client) wp_send_json_error('No such user'); $cid=$client->ID;
        if($cid==$coach_id) wp_send_json_error('Cannot register yourself');
        $exists=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->table_name} WHERE coach_id=%d AND client_id=%d",$coach_id,$cid));
        if($exists) wp_send_json_error('Already registered');
        $ok=$wpdb->insert($this->table_name,['coach_id'=>$coach_id,'client_id'=>$cid,'status'=>'active','created_at'=>current_time('mysql')]);
        if($ok){$html=$this->get_coach_clients_list($coach_id); wp_send_json_success(['message'=>'Client registered','html'=>$html]);}
        wp_send_json_error('Database error');
    }
    
    public function get_coach_events() {
        global $wpdb; $coach_id=get_current_user_id(); if(!$coach_id) wp_send_json([]);
        $cid=$_GET['client_id']??'all'; $sched=$wpdb->prefix.'user_schedules'; $prog=$wpdb->prefix.'training_programs'; $users=$wpdb->users;
        if($cid==='all'){
            $sql=$wpdb->prepare("SELECT s.*,p.name as program_name,u.display_name as client_name,CASE WHEN s.user_id=%d THEN 1 ELSE 0 END as created_by_coach FROM {$sched} s LEFT JOIN {$prog} p ON s.program_id=p.id LEFT JOIN {$users} u ON s.user_id=u.ID WHERE s.user_id IN(SELECT client_id FROM {$this->table_name} WHERE coach_id=%d AND status='active') OR s.user_id=%d",$coach_id,$coach_id,$coach_id);
        }elseif($cid==='my_events'){
            $sql=$wpdb->prepare("SELECT s.*,p.name as program_name,u.display_name as client_name,1 as created_by_coach FROM {$sched} s LEFT JOIN {$prog} p ON s.program_id=p.id LEFT JOIN {$users} u ON s.user_id=u.ID WHERE s.user_id=%d",$coach_id);
        }else{
            $cid=intval($cid);
            $sql=$wpdb->prepare("SELECT s.*,p.name as program_name,u.display_name as client_name,CASE WHEN s.user_id=%d THEN 1 ELSE 0 END as created_by_coach FROM {$sched} s LEFT JOIN {$prog} p ON s.program_id=p.id LEFT JOIN {$users} u ON s.user_id=u.ID WHERE s.user_id=%d",$coach_id,$cid);
        }
        $rows=$wpdb->get_results($sql); $ev=[];
        foreach($rows as $r){$ev[]=['id'=>'cfm_'.$r->id,'title'=>$r->muscle_group.' ('.($r->program_name?:'Program').')','start'=>$r->schedule_date,'extendedProps'=>['schedule_id'=>$r->id,'created_by_coach'=>(bool)$r->created_by_coach,'client_name'=>$r->client_name,'program_name'=>$r->program_name,'muscle_group'=>$r->muscle_group,'note'=>$r->note]];}
        wp_send_json($ev);
    }
    
    public function delete_coach_event() {
        if(!wp_verify_nonce($_POST['_wpnonce'],'cfm_delete_event')) wp_send_json_error('Security check failed');
        global $wpdb; $coach_id=get_current_user_id(); if(!$coach_id) wp_send_json_error('Not logged in');
        $id=intval($_POST['event_id']); if($id<=0) wp_send_json_error('Invalid');
        $table=$wpdb->prefix.'user_schedules'; $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d AND user_id=%d",$id,$coach_id));
        if(!$row) wp_send_json_error('Event not found');
        $ok=$wpdb->delete($table,['id'=>$id,'user_id'=>$coach_id],['%d','%d']); if($ok) wp_send_json_success(); else wp_send_json_error('Delete failed');
    }
}

new CoachFitnessManager();
