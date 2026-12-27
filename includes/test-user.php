<?php

class PP_Capabilities_Test_User
{
    /**
     * Cookie expiration seconds
     */
    const AUTH_COOKIE_EXPIRATION = DAY_IN_SECONDS;

    /**
     * Cookie hour in seconds
     */
    const AUTH_COOKIE_HOUR_IN_SECONDS = HOUR_IN_SECONDS;

    private static $cookie_name;

    public function __construct()
    {
        self::$cookie_name = defined('PPC_TEST_USER_COOKIE_NAME') ? PPC_TEST_USER_COOKIE_NAME : 'ppc_test_user_tester_' . COOKIEHASH;
        //clear test user cookie on logout and login
        add_action('wp_logout', [$this, 'clearTestUserCookie']);
        add_action('wp_login', [$this, 'clearTestUserCookie']);

        $this->handleUserAction();

        if (is_admin() || self::testerAuth()) {
            require_once (PUBLISHPRESS_CAPS_ABSPATH . '/includes/test-user-ui.php');
            new PP_Capabilities_Test_User_UI();
        }
    }

    /**
     * Initialize test user component
     */
    public static function init()
    {
        $instance = new self;
        return $instance;
    }

    /**
     * Test user process
     */
    public function handleUserAction()
    {
        global $current_user;

        if (!is_user_logged_in() || !isset($_GET['ppc_test_user']) || !isset($_GET['_wpnonce'])) {
            return;
        }

        if (!wp_verify_nonce(sanitize_key(wp_unslash($_GET['_wpnonce'])), 'ppc-test-user')) {
            wp_die(esc_html__('Your link has expired, refresh the page and try again.', 'capability-manager-enhanced'));
        }

        $request_user_id = isset($_GET['ppc_test_user']) ? (int) base64_decode(sanitize_text_field(wp_unslash($_GET['ppc_test_user']))) : 0;
        $ppc_return_back = isset($_GET['ppc_return_back']) ? (int) sanitize_text_field(wp_unslash($_GET['ppc_return_back'])) : 0;
        $current_user_id = get_current_user_id();
        $request_user    = get_userdata($request_user_id);

        if (!$request_user || (is_object($request_user) && !isset($request_user->ID))) {
            wp_die(esc_html__('Unable to retrieve user data.', 'capability-manager-enhanced'));
        } else {
            $profile_feature_action = isset($_GET['profile_feature_action']) ? (int) sanitize_text_field(wp_unslash($_GET['profile_feature_action'])) : 0;
            if ($ppc_return_back > 0) {
                $user_auth        = wp_unslash(self::testerAuth());
                $original_user_id = wp_validate_auth_cookie($user_auth, 'logged_in');

                if ($profile_feature_action === 1) {
                    $redirect_url = admin_url('admin.php?page=pp-capabilities-profile-features');
                } else {
                    $redirect_url = admin_url();
                }

                if ($original_user_id) {
                    $original_session_token = self::getRestorableSessionToken($user_auth, $original_user_id);

                    if ($original_session_token) {
                        wp_set_auth_cookie($original_user_id, false, '', $original_session_token);
                    } else {
                        wp_set_auth_cookie($original_user_id, false);
                    }

                    // Unset the cookie
                    $this->clearTestUserCookie();

                    /**
                     * Action called before redirecting user back
                     *
                     * @param integer $original_user_id The original user ID. This is the User that's been logged in back.
                     * @param integer $request_user_id The tested account user ID
                     */
                    do_action('pp_capabilities_test_user_restored', $original_user_id, $request_user_id);

                    //redirect back to admin dashboard
                    wp_safe_redirect($redirect_url);
                    exit;
                }
            } elseif (is_admin() && self::canTestUser($request_user)) {

                if ($profile_feature_action === 1) {
                    $redirect_url = admin_url('profile.php?ppc_profile_element=1');
                } elseif (user_can($request_user->ID, 'read')) {
                    $redirect_url = admin_url();
                } else {
                    $redirect_url = home_url();;
                }

                $original_user_id = $current_user_id;

                // Create and set auth cookie for current user before switching
                $token = function_exists('wp_get_session_token') ? wp_get_session_token() : '';
                $orig_auth_cookie = wp_generate_auth_cookie($current_user->ID, time() + self::AUTH_COOKIE_EXPIRATION, 'logged_in', $token);

                // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
                setcookie(self::$cookie_name, $orig_auth_cookie, [
                    'expires'  => time() + self::AUTH_COOKIE_EXPIRATION,
                    'path'     => COOKIEPATH,
                    'domain'   => COOKIE_DOMAIN,
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Strict',
                ]);

                // Login as the other user
                wp_set_auth_cookie($request_user_id, false);

                /**
                 * Action called before redirecting user after setting
                 * authentication for testing user.
                 *
                 * @param integer $request_user_id The tested account user ID. This is the User that's been logged in to.
                 * @param integer $original_user_id The original user ID
                 */
                do_action('pp_capabilities_test_user_authenticated', $request_user_id, $original_user_id);

                //redirect user to admin dashboard
                wp_safe_redirect($redirect_url);
                exit;
            }
        }
    }

    /**
     * Clear test user cookie on logout and login
     *
     * @return void
     */
    public function clearTestUserCookie() {
        // Unset the cookie
        // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
        setcookie(self::$cookie_name, 0, [
            'expires'  => time() - self::AUTH_COOKIE_HOUR_IN_SECONDS,
            'path'     => COOKIEPATH,
            'domain'   => COOKIE_DOMAIN,
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    /**
     * Get tester user from cookie
     */
    protected static function testerAuth()
    {
        $auth_key = self::$cookie_name;
        if (isset($_COOKIE[$auth_key]) && !empty($_COOKIE[$auth_key])) {
            // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___COOKIE
            return wp_unslash($_COOKIE[$auth_key]);
        } else {
            return false;
        }
    }

    /**
     * Get the original verified session token from the stored tester cookie.
     *
     * Reusing this token keeps nonces in other open browser tabs valid after
     * returning from a tested account.
     *
     * @param string $auth_cookie      Stored original logged-in cookie.
     * @param int    $original_user_id Original administrator user ID.
     *
     * @return string
     */
    protected static function getRestorableSessionToken($auth_cookie, $original_user_id)
    {
        $original_user_id = (int) $original_user_id;

        if (!$original_user_id || $original_user_id !== (int) wp_validate_auth_cookie($auth_cookie, 'logged_in')) {
            return '';
        }

        $parsed_cookie = wp_parse_auth_cookie($auth_cookie, 'logged_in');

        if (empty($parsed_cookie['token'])) {
            return '';
        }

        $session_manager = WP_Session_Tokens::get_instance($original_user_id);

        return $session_manager->verify($parsed_cookie['token']) ? $parsed_cookie['token'] : '';
    }

    /**
     * Check if current user can test user
     */
    public static function canTestUser($user)
    {
        $excluded_roles = (array) get_option('cme_test_user_excluded_roles', []);

        if (!current_user_can('manage_capabilities_user_testing')
            || !current_user_can('edit_user', $user->ID)
            || (int) $user->ID === get_current_user_id()
            || array_intersect($excluded_roles, $user->roles)
            || (is_multisite() && !is_user_member_of_blog($user->ID))
        ) {
            return false;
        }

        if (is_multisite() && is_super_admin()) {
            return true;
        }

        // An administrator can already grant any ordinary capability, so only privileged capabilities block them.
        $current_user = wp_get_current_user();
        $tester_is_admin = !empty($current_user->roles) && in_array('administrator', (array) $current_user->roles, true);

        foreach ($user->allcaps as $capability => $granted) {
            $is_role = in_array($capability, $user->roles, true);
            $is_privileged = 'administrator' === $capability || strpos($capability, 'manage_capabilities') === 0;
            if ($granted
                && (!$is_role || $is_privileged)
                && (!$tester_is_admin || $is_privileged)
                && user_can($user, $capability)
                && !current_user_can($capability)
            ) {
                return false;
            }
        }

        return true;
    }
}
