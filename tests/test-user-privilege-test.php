<?php

$held = ['manage_capabilities_user_testing', 'edit_user', 'read', 'edit_posts'];
$multisite = false;
$site_member = true;
function current_user_can($capability, ...$arguments) { return in_array($capability, $GLOBALS['held'], true); }
function user_can($user, $capability, ...$arguments) { return 'manage_links' !== $capability && !empty($user->allcaps[$capability]); }
function get_current_user_id() { return 1; }
$current_roles = ['editor'];
function wp_get_current_user() { return (object) ['ID' => 1, 'roles' => $GLOBALS['current_roles']]; }
function get_option($key, $default) { return $default; }
function is_multisite() { return $GLOBALS['multisite']; }
function is_super_admin() { return false; }
function is_user_member_of_blog($user_id) { return $GLOBALS['site_member']; }

require dirname(__DIR__) . '/includes/test-user.php';

$target = (object) ['ID' => 2, 'roles' => ['author'], 'allcaps' => ['author' => true, 'read' => true, 'edit_posts' => true]];
$check = static function ($expected) use ($target) {
    if ($expected !== PP_Capabilities_Test_User::canTestUser($target)) {
        throw new RuntimeException('Unexpected User Testing privilege decision.');
    }
};
$check(true);
$target->allcaps['manage_capabilities_admin_menus'] = true;
$check(false);
$target->allcaps['manage_capabilities_admin_menus'] = false;
$check(true);
// A capability that map_meta_cap() denies to everyone, like manage_links with the Link Manager off, must not block testing.
$target->allcaps['manage_links'] = true;
$check(true);
unset($target->allcaps['manage_links']);

// A status capability the tester lacks blocks a non-administrator tester only.
$target->allcaps['approve_posts'] = true;
$check(false);
$current_roles = ['administrator'];
$check(true);
// Privileged capabilities still block an administrator tester who lacks them.
$target->allcaps['manage_capabilities_admin_menus'] = true;
$check(false);
unset($target->allcaps['approve_posts'], $target->allcaps['manage_capabilities_admin_menus']);
$target->roles = ['administrator'];
$target->allcaps = ['administrator' => true, 'read' => true];
$check(false);
$target->roles = ['author'];
$target->allcaps = ['read' => true];
$multisite = true;
$site_member = false;
$check(false);
echo "User Testing privilege checks passed.\n";
