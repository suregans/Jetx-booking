<?php
namespace JetX\Booking;

class Admin {
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_init', array( $this, 'handle_disconnect' ) );
        add_action( 'admin_notices', array( $this, 'display_oauth_messages' ) );
    }

    public function handle_disconnect() {
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'disconnect' && isset( $_GET['page'] ) && $_GET['page'] === 'jetx-booking' ) {
            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'jetx_disconnect_nonce' ) ) {
                wp_die( 'Security check failed.' );
            }
            delete_option( 'jetx_google_token' );
            set_transient( 'jetx_booking_oauth_success', 'Successfully disconnected from Google.', 60 );
            wp_redirect( admin_url( 'admin.php?page=jetx-booking' ) );
            exit;
        }
    }

    public function add_admin_menu() {
        add_menu_page(
            'JetX Booking Settings',
            'JetX Booking',
            'manage_options',
            'jetx-booking',
            array( $this, 'settings_page' ),
            'dashicons-calendar-alt'
        );
    }

    public function register_settings() {
        register_setting( 'jetx_booking_group', 'jetx_google_client_id' );
        register_setting( 'jetx_booking_group', 'jetx_google_client_secret' );
        register_setting( 'jetx_booking_group', 'jetx_google_token' );
        register_setting( 'jetx_booking_group', 'jetx_meeting_services' );
    }

    public function display_oauth_messages() {
        $success_message = get_transient( 'jetx_booking_oauth_success' );
        if ( $success_message ) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $success_message ) . '</p></div>';
            delete_transient( 'jetx_booking_oauth_success' );
        }

        $error_message = get_transient( 'jetx_booking_oauth_error' );
        if ( $error_message ) {
            echo '<div class="notice notice-error is-dismissible"><p>JetX Booking Error: ' . esc_html( $error_message ) . '</p></div>';
            delete_transient( 'jetx_booking_oauth_error' );
        }
    }

    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>JetX Booking Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'jetx_booking_group' ); ?>
                <?php do_settings_sections( 'jetx_booking_group' ); ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Google Client ID</th>
                        <td><input type="text" name="jetx_google_client_id" value="<?php echo esc_attr( get_option( 'jetx_google_client_id' ) ); ?>" size="50" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Google Client Secret</th>
                        <td><input type="password" name="jetx_google_client_secret" value="<?php echo esc_attr( get_option( 'jetx_google_client_secret' ) ); ?>" size="50" /></td>
                    </tr>
                </table>
                <hr>
                <h2>Meeting Details (Frontend View)</h2>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Services (Session Types)</th>
                        <td>
                            <?php 
                            $default_services = '[{"title":"Consultation","duration":"30","description":"Let’s quickly explore how we can turn your website into a lead-generating revenue engine.\nIn this call we will:\n• Review your current website or digital system\n• Identify missed opportunities\n• Discuss AI automation","type":"Web conferencing details provided upon confirmation."}]';
                            $services_json = get_option('jetx_meeting_services', $default_services);
                            ?>
                            <input type="hidden" name="jetx_meeting_services" id="jetx_meeting_services" value="<?php echo esc_attr($services_json); ?>" />
                            <table id="jetx-services-table" style="width:100%; border-collapse: collapse; margin-bottom:10px; max-width:900px;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Service Title</th>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Description</th>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Duration (mins)</th>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Meeting Type / Location</th>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Timezone</th>
                                        <th style="text-align:left; padding:5px; border-bottom:1px solid #ccc;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                            <button type="button" class="button" onclick="JetXAdmin.addService('', '30', '', '')">+ Add Service</button>
                            <?php
                            $tz_options = '';
                            foreach ( timezone_identifiers_list() as $tz ) {
                                $tz_options .= sprintf( '<option value="%1$s">%1$s</option>', esc_attr( $tz ) );
                            }
                            ?>
                            <script>
                            var tzOptionsHTML = '<?php echo $tz_options; ?>';
                            var JetXAdmin = {
                                init: function() {
                                    var data = JSON.parse(document.getElementById('jetx_meeting_services').value || '[]');
                                    data.forEach(function(s) { JetXAdmin.addService(s.title, s.duration, s.description || '', s.type || '', s.timezone || 'America/New_York'); });
                                    if(data.length === 0) JetXAdmin.addService('Consultation', '30', 'Meet with us to discuss your goals.', 'Zoom', 'America/New_York');
                                },
                                addService: function(title, duration, description, type, timezone) {
                                    var tbody = document.querySelector('#jetx-services-table tbody');
                                    var tr = document.createElement('tr');
                                    var titleSafe = (title||'').replace(/"/g, '&quot;');
                                    var descSafe = (description||'').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                                    var typeSafe = (type||'').replace(/"/g, '&quot;');
                                    var tzSafe = (timezone||'America/New_York').replace(/"/g, '&quot;');
                                    tr.innerHTML = '<td style="padding:5px;"><input type="text" class="svc-title regular-text" value="'+titleSafe+'" style="width:100%" onchange="JetXAdmin.updateJSON()" onkeyup="JetXAdmin.updateJSON()"></td>' + 
                                                   '<td style="padding:5px;"><textarea class="svc-desc" rows="3" style="width:100%; min-width:200px;" onchange="JetXAdmin.updateJSON()" onkeyup="JetXAdmin.updateJSON()">'+descSafe+'</textarea></td>' + 
                                                   '<td style="padding:5px; vertical-align: top;"><input type="number" class="svc-duration small-text" value="'+duration+'" step="5" style="width:100%" onchange="JetXAdmin.updateJSON()" onkeyup="JetXAdmin.updateJSON()"></td>' + 
                                                   '<td style="padding:5px;"><input type="text" class="svc-type regular-text" value="'+typeSafe+'" style="width:100%" onchange="JetXAdmin.updateJSON()" onkeyup="JetXAdmin.updateJSON()"></td>' + 
                                                   '<td style="padding:5px;"><select class="svc-timezone regular-text" style="width:100%" onchange="JetXAdmin.updateJSON()">' + tzOptionsHTML + '</select></td>' + 
                                                   '<td style="padding:5px; vertical-align: top;"><button type="button" class="button" onclick="this.parentNode.parentNode.remove(); JetXAdmin.updateJSON();">Remove</button></td>';
                                    tbody.appendChild(tr);
                                    tr.querySelector('.svc-timezone').value = tzSafe || 'America/New_York';
                                    JetXAdmin.updateJSON();
                                },
                                updateJSON: function() {
                                    var rows = document.querySelectorAll('#jetx-services-table tbody tr');
                                    var data = [];
                                    rows.forEach(function(row) {
                                        var t = row.querySelector('.svc-title').value;
                                        var desc = row.querySelector('.svc-desc').value;
                                        var d = row.querySelector('.svc-duration').value;
                                        var type = row.querySelector('.svc-type').value;
                                        var tz = row.querySelector('.svc-timezone').value;
                                        if(t) data.push({title: t, description: desc, duration: d, type: type, timezone: tz});
                                    });
                                    document.getElementById('jetx_meeting_services').value = JSON.stringify(data);
                                }
                            };
                            document.addEventListener('DOMContentLoaded', JetXAdmin.init);
                            </script>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            <hr>
            <h2>Google Authorization</h2>
            <?php
            $client_id = get_option( 'jetx_google_client_id' );
            $client_secret = get_option( 'jetx_google_client_secret' );
            $token = get_option( 'jetx_google_token' );

            if ( $token ) {
                echo '<p><strong style="color: green;">✓ Connected to Google Calendar</strong></p>';
                echo '<p><a href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=jetx-booking&action=disconnect' ), 'jetx_disconnect_nonce' ) ) . '" class="button button-secondary">Disconnect from Google</a></p>';
            } elseif ( $client_id && $client_secret ) {
                $google_api = new Google_API();
                $auth_url = $google_api->get_auth_url();
                echo '<p>Click the button below to authorize the plugin with your Google account:</p>';
                echo '<a href="' . esc_url( $auth_url ) . '" class="button button-primary">Authorize with Google</a>';
            } else {
                echo '<p>Please enter your Google Client ID and Secret first, then save changes.</p>';
            }
            ?>
        </div>
        <?php
    }
}
