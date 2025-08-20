<?php
/**
 * Plugin Name: GHL Email Campaign Integration
 * Description: Adds WordPress form submissions to Go High Level campaigns.
 * Version: 1.1
 * Author: Cary Briel
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 1. Register Settings Page
 */
add_action('admin_menu', 'ghl_add_settings_page');
function ghl_add_settings_page() {
    add_options_page(
        'GHL Email Integration',
        'GHL Email Integration',
        'manage_options',
        'ghl-email-integration',
        'ghl_render_settings_page'
    );
}

add_action('admin_init', 'ghl_register_settings');
function ghl_register_settings() {
    register_setting('ghl_settings_group', 'ghl_api_key');
    register_setting('ghl_settings_group', 'ghl_campaign_id');
}

function ghl_render_settings_page() { ?>
    <div class="wrap">
        <h1>Go High Level Integration</h1>
        <form method="post" action="options.php">
            <?php settings_fields('ghl_settings_group'); ?>
            <?php do_settings_sections('ghl_settings_group'); ?>

            <table class="form-table">
                <tr valign="top">
                    <th scope="row">API Key</th>
                    <td><input type="text" name="ghl_api_key" value="<?php echo esc_attr(get_option('ghl_api_key')); ?>" style="width:400px;" /></td>
                </tr>
                <tr valign="top">
                    <th scope="row">Campaign ID</th>
                    <td><input type="text" name="ghl_campaign_id" value="<?php echo esc_attr(get_option('ghl_campaign_id')); ?>" style="width:200px;" /></td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
    </div>
<?php }

/**
 * 2. Shortcode for Form
 */
add_shortcode('ghl_form', 'ghl_render_form');
function ghl_render_form() {
    ob_start(); ?>
    <form method="post">
        <input type="text" name="first_name" placeholder="First Name" required>
        <input type="text" name="last_name" placeholder="Last Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <button type="submit" name="ghl_submit">Get Free Guide</button>
    </form>
    <?php
    return ob_get_clean();
}

/**
 * 3. Handle Form Submission
 */
add_action('init', 'ghl_handle_form');
function ghl_handle_form() {
    if ( isset($_POST['ghl_submit']) ) {
        $first = sanitize_text_field($_POST['first_name']);
        $last  = sanitize_text_field($_POST['last_name']);
        $email = sanitize_email($_POST['email']);

        $contact_id = ghl_create_contact($first, $last, $email);
        if ($contact_id) {
            $campaign_id = get_option('ghl_campaign_id');
            if ($campaign_id) {
                ghl_add_to_campaign($contact_id, $campaign_id);
            }
        }
    }
}

/**
 * 4. API Helper Functions
 */
function ghl_api_request($endpoint, $body = [], $method = 'POST') {
    $api_key = get_option('ghl_api_key');
    if (!$api_key) {
        error_log("GHL API Key not set.");
        return false;
    }

    $url = "https://rest.gohighlevel.com/v1" . $endpoint;

    $response = wp_remote_request($url, [
        'method'  => $method,
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json'
        ],
        'body'    => !empty($body) ? json_encode($body) : null
    ]);

    if (is_wp_error($response)) {
        error_log("GHL API Error: " . $response->get_error_message());
        return false;
    }

    return json_decode(wp_remote_retrieve_body($response), true);
}

function ghl_create_contact($first, $last, $email) {
    $data = [
        'firstName' => $first,
        'lastName'  => $last,
        'email'     => $email
    ];
    $result = ghl_api_request("/contacts/", $data);
    return $result['contact']['id'] ?? false;
}

function ghl_add_to_campaign($contact_id, $campaign_id) {
    $data = ['contactId' => $contact_id];
    return ghl_api_request("/campaigns/{$campaign_id}/enroll", $data);
}
