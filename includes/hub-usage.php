<?php

/**
 * Registers local PublishPress Hub Usage counts for PublishPress Capabilities.
 */

defined('ABSPATH') || exit;

class PP_Capabilities_Hub_Usage
{
    /**
     * Adds the plugin's Usage section when Hub requests it.
     */
    public static function register(array $sections): array
    {
        $sections[] = [
            'id' => 'capabilities',
            'label' => __('PublishPress Capabilities', 'capability-manager-enhanced'),
            'edition' => 'free',
            'items' => [
                self::item('roles', 'format_roles'),
                self::item('editor_restrictions', 'format_editor_restrictions'),
                self::item('admin_features', 'format_admin_features'),
                self::item('frontend_features', 'format_frontend_features'),
                self::item('profile_features', 'format_profile_features'),
                self::item('admin_menus', 'format_admin_menus'),
                self::item('nav_menus', 'format_nav_menus'),
                self::item('redirects', 'format_redirects'),
            ],
            'count' => [self::class, 'count'],
        ];

        return $sections;
    }

    private static function item(string $id, string $formatter): array
    {
        $callback = [self::class, $formatter];

        return [
            'id' => $id,
            'screen' => $callback,
            'email' => $callback,
        ];
    }

    public static function count(): array
    {
        $editorConfigurations = 0;
        foreach (get_post_types() as $postType) {
            $editorConfigurations += self::countConfiguredRoles('capsman_feature_restrict_' . $postType);
            $editorConfigurations += self::countConfiguredRoles('capsman_feature_restrict_classic_' . $postType);
        }

        $adminMenuRoles = array_filter((array) get_option('capsman_admin_menus', []))
            + array_filter((array) get_option('capsman_admin_child_menus', []));

        return [
            'roles' => count(wp_roles()->roles),
            'editor_restrictions' => $editorConfigurations,
            'admin_features' => self::countConfiguredRoles('capsman_disabled_admin_features'),
            'frontend_features' => self::countConfiguredRoles('capsman_disabled_frontend_features'),
            'profile_features' => self::countConfiguredRoles('capsman_disabled_profile_features'),
            'admin_menus' => count($adminMenuRoles),
            'nav_menus' => self::countConfiguredRoles('capsman_nav_item_menus'),
            'redirects' => self::countConfiguredRoles('capsman_role_redirects'),
        ];
    }

    private static function countConfiguredRoles(string $option): int
    {
        return count(array_filter((array) get_option($option, [])));
    }

    public static function format_roles(int $count): string
    {
        // translators: %d: Number of roles.
        return sprintf(_n('%d registered role', '%d registered roles', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_editor_restrictions(int $count): string
    {
        // translators: %d: Number of editor restrictions.
        return sprintf(_n('%d editor restriction configuration', '%d editor restriction configurations', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_admin_features(int $count): string
    {
        // translators: %d: Number of admin features.
        return sprintf(_n('%d role with admin feature restrictions', '%d roles with admin feature restrictions', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_frontend_features(int $count): string
    {
        // translators: %d: Number of frontend features.
        return sprintf(_n('%d role with frontend feature restrictions', '%d roles with frontend feature restrictions', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_profile_features(int $count): string
    {
        // translators: %d: Number of profile features.
        return sprintf(_n('%d role with profile feature restrictions', '%d roles with profile feature restrictions', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_admin_menus(int $count): string
    {
        // translators: %d: Number of admin menus.
        return sprintf(_n('%d role with admin menu restrictions', '%d roles with admin menu restrictions', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_nav_menus(int $count): string
    {
        // translators: %d: Number of nav menus.
        return sprintf(_n('%d role with navigation menu restrictions', '%d roles with navigation menu restrictions', $count, 'capability-manager-enhanced'), $count);
    }

    public static function format_redirects(int $count): string
    {
        // translators: %d: Number of redirects.
        return sprintf(_n('%d role with redirect settings', '%d roles with redirect settings', $count, 'capability-manager-enhanced'), $count);
    }
}

add_filter('publishpress_hub_usage_stats', [PP_Capabilities_Hub_Usage::class, 'register']);
