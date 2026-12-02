<?php
/**
 * Capability Manager Admin Features.
 * Hide and block selected Admin Features like toolbar, dashboard widgets etc per-role.
 *
 *    Copyright 2020, PublishPress <help@publishpress.com>
 *
 *    This program is free software; you can redistribute it and/or
 *    modify it under the terms of the GNU General Public License
 *    version 2 as published by the Free Software Foundation.
 *
 *    This program is distributed in the hope that it will be useful,
 *    but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

require_once(dirname(CME_FILE) . '/includes/features/restrict-admin-features.php');

global $capsman;

$roles        = $capsman->roles;
$default_role = $capsman->get_last_role();


$disabled_admin_items = !empty(get_option('capsman_disabled_admin_features')) ? (array)get_option('capsman_disabled_admin_features') : [];
$disabled_admin_items = array_key_exists($default_role, $disabled_admin_items) ? (array)$disabled_admin_items[$default_role] : [];
$disabled_admin_items = array_filter($disabled_admin_items);

$admin_features_elements    = PP_Capabilities_Admin_Features::elementsLayout();
$icon_list                  = (array)PP_Capabilities_Admin_Features::elementLayoutItemIcons();
$title_lists                = (array)PP_Capabilities_Admin_Features::elementLayoutItemTitles();
$section_actions            = (array)PP_Capabilities_Admin_Features::elementLayoutItemActions();

$active_tab_slug = (!empty($_REQUEST['pp_caps_tab'])) ? sanitize_key($_REQUEST['pp_caps_tab']) : 'admintoolbar';

$admin_menu_settings = (array) get_option('ppc_admin_features_settings', []);
$hide_submenu        = !empty($admin_menu_settings['hide_submenu']);
?>

    <div class="wrap publishpress-caps-manage pressshack-admin-wrapper pp-capability-menus-wrapper admin-features">
        <div id="icon-capsman-admin" class="icon32"></div>
        <h2><?php esc_html_e('Admin Feature Restrictions', 'capability-manager-enhanced'); ?></h2>

        <form method="post" id="ppc-admin-features-form" action="admin.php?page=pp-capabilities-admin-features">
            <?php wp_nonce_field('pp-capabilities-admin-features'); ?>
            <input type="hidden" name="pp_caps_tab" value="<?php echo esc_attr($active_tab_slug);?>" />

            <div class="pp-columns-wrapper pp-enable-sidebar clear">
                <div class="pp-column-left">
                    <fieldset>
                        <table id="akmin">
                            <tr>
                                <td class="content">
                                    <div>

                                        <p>
                                        <div class="publishpress-filters">
                                            <div class="pp-capabilities-submit-top" style="float:right;">
                                                <input type="submit" name="admin-features-submit"
                                                    value="<?php esc_attr_e('Save Changes');?>"
                                                    class="button-primary ppc-admin-features-submit" />
                                            </div>
                                            <div class="clear"></div>

                                            <select name="ppc-admin-features-role" class="ppc-admin-features-role" aria-label="<?php esc_attr_e('Role to configure', 'capability-manager-enhanced'); ?>">
                                                <?php
                                                foreach ($roles as $role_name => $name) :
                                                    $name = translate_user_role($name);
                                                    ?>
                                                    <option value="<?php echo esc_attr($role_name); ?>" <?php selected($default_role,
                                                        $role_name); ?>><?php echo esc_html($name); ?></option>
                                                <?php
                                                endforeach;
                                                ?>
                                            </select>
                                            <button type="button" class="button ppc-switch-role ppc-admin-features-role-switch"><?php esc_html_e('Switch Role', 'capability-manager-enhanced'); ?></button> &nbsp;

                                            <img class="loading" src="<?php echo esc_url_raw($capsman->mod_url); ?>/images/wpspin_light.gif"
                                                    alt="" aria-hidden="true" style="display: none">
                                        </div>
                                        </p>
                                    </div>
                                    <div id="pp-capability-menu-wrapper" class="postbox">
                                        <div class="pp-capability-menus">

		                                    <div class="pp-capability-menus-wrap">
		                                        <div id="pp-capability-menus-general"
		                                             class="pp-capability-menus-content editable-role" style="display: block;">

                                                    <div id="ppc-capabilities-wrapper" class="postbox">
                                                        <div class="ppc-capabilities-tabs">
                                                            <ul style="min-width: 220px;" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e('Admin Feature sections', 'capability-manager-enhanced'); ?>">
                                                                <?php
                                                                    $has_active_tab = false;
                                                                    foreach (array_keys($admin_features_elements) as $section_title) {
                                                                        if (strtolower(ppc_remove_non_alphanumeric_space_characters($section_title)) === $active_tab_slug) {
                                                                            $has_active_tab = true;
                                                                            break;
                                                                        }
                                                                    }

                                                                    $sn = 0;
                                                                    foreach ($admin_features_elements as $section_title => $section_elements) {
                                                                        $sn++;
                                                                        if (is_array($title_lists) && isset($title_lists[$section_title])) {
                                                                            $translated_title = $title_lists[$section_title];
                                                                        } else {
                                                                            $translated_title = $section_title;
                                                                        }

                                                                        $feature_action = is_array($section_actions) && isset($section_actions[$section_title]) ? $section_actions[$section_title] : '';

                                                                        $section_slug = strtolower(ppc_remove_non_alphanumeric_space_characters($section_title));

                                                                        $active_class = ($section_slug === $active_tab_slug) ? 'ppc-capabilities-tab-active' : '';
                                                                        $tab_focusable = ($section_slug === $active_tab_slug) || (!$has_active_tab && $sn === 1);

                                                                        $disabled_count  = count(PP_Capabilities_Admin_Features::adminFeaturesRestrictedElements($disabled_admin_items, $feature_action));

                                                                        $pro_icon = '';
                                                                        if (! defined('PUBLISHPRESS_CAPS_PRO_VERSION') &&
                                                                            in_array($section_slug, ['hidecsselement', 'blockedbyurl'])
                                                                        ) {
                                                                            $pro_icon = ! defined('PUBLISHPRESS_CAPS_PRO_VERSION') ? '<span class="dashicons dashicons-lock"></span> ' : '';

                                                                        }
                                                                        ?>
                                                                        <li id="ppc-tab-<?php echo esc_attr($section_slug); ?>"
                                                                            role="tab"
                                                                            aria-controls="cme-cap-type-tables-<?php echo esc_attr($section_slug); ?>"
                                                                            aria-selected="<?php echo ($section_slug === $active_tab_slug) ? 'true' : 'false'; ?>"
                                                                            tabindex="<?php echo $tab_focusable ? '0' : '-1'; ?>"
                                                                            data-slug="<?php echo esc_attr($section_slug); ?>"
                                                                            data-content="cme-cap-type-tables-<?php echo esc_attr($section_slug); ?>"
                                                                            data-name="<?php echo esc_attr($translated_title); ?>"
                                                                            class="<?php echo esc_attr($active_class); ?>"
                                                                            style="display: flex;justify-content: space-between;">
                                                                            <div>
                                                                                <?php echo $pro_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html($translated_title); ?>
                                                                            </div>
                                                                            <?php if ($disabled_count > 0) : ?>
                                                                                <div class="pp-capabilities-count-indicator">
                                                                                    <?php echo esc_html($disabled_count); ?>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                        </li>
                                                                        <?php
                                                                    }
                                                                ?>
                                                            </ul>
                                                        </div>

                                                        <div class="ppc-capabilities-content admin-features-content">
                                                            <?php
                                                            foreach ($admin_features_elements as $section_title => $section_elements) :
                                                                $sn++;
                                                                if (is_array($title_lists) && isset($title_lists[$section_title])) {
                                                                    $translated_title = $title_lists[$section_title];
                                                                } else {
                                                                    $translated_title = $section_title;
                                                                }

                                                                $section_slug = strtolower(ppc_remove_non_alphanumeric_space_characters($section_title));

                                                                $active_style = ($section_slug === $active_tab_slug) ? '' : 'display:none;';
                                                                ?>
                                                                <div id="cme-cap-type-tables-<?php echo esc_attr($section_slug); ?>" role="tabpanel" aria-labelledby="ppc-tab-<?php echo esc_attr($section_slug); ?>" style="<?php echo esc_attr($active_style); ?>">

                                                                    <h3 class="admin-features-title">
                                                                        <?php echo esc_html($translated_title);?>
                                                                    </h3>

                                                                    <table class="wp-list-table widefat fixed striped pp-capability-menus-select section-table">
                                                                        <?php foreach(['thead', 'tfoot'] as $tag_name):?>
                                                                            <<?php echo esc_attr($tag_name);?>>
                                                                                <tr class="ppc-menu-row parent-menu">
                                                                                    <th class="restrict-column ppc-menu-checkbox">
                                                                                        <input id="<?php echo esc_attr('check-all-item-' . $section_slug . '-' . $tag_name); ?>"
                                                                                            class="check-item check-all-menu-item"
                                                                                            type="checkbox"  data-pp_type="<?php echo esc_attr($section_slug);?>"/>
                                                                                    </th>
                                                                                    <th class="menu-column ppc-menu-item">
                                                                                        <label for="<?php echo esc_attr('check-all-item-' . $section_slug . '-' . $tag_name); ?>">
                                                                                            <span class="menu-item-link check-all-menu-link">
                                                                                                <strong>
                                                                                                <?php esc_html_e('Toggle all', 'capability-manager-enhanced'); ?>
                                                                                                </strong>
                                                                                            </span>
                                                                                        </label>
                                                                                    </th>
                                                                                </tr>
                                                                            </<?php echo esc_attr($tag_name);?>>
                                                                        <?php endforeach;?>

                                                                        <tbody>
                                                                            <?php do_action("pp_capabilities_admin_features_{$section_slug}_before_subsection_tr"); ?>
                                                                            <?php
                                                                            foreach ($section_elements as $section_id => $section_array) :
                                                                                $sn++;
                                                                                if (!$section_id) {
                                                                                    continue;
                                                                                }
                                                                                $item_name      = $section_array['label'];
                                                                                $item_action    = $section_array['action'];
                                                                                $restrict_value = $item_action.'||'.$section_id;
                                                                                if($item_action === 'ppc_dashboard_widget'){
                                                                                    $restrict_value .= '||'.$section_array['context'];
                                                                                }

                                                                                if (isset($section_array['custom_element']) && ($section_array['custom_element'] === true)) {
                                                                                    $additional_class = 'custom-item-' . $section_array['button_data_id'];
                                                                                } else {
                                                                                    $additional_class = '';
                                                                                }

                                                                                if ((isset($section_array['step']) && $section_array['step'] > 0) && isset($section_array['parent']) && !empty($section_array['parent'])) {
                                                                                    if ($hide_submenu) {
                                                                                        $tr_style = 'display: none;';
                                                                                    } else {
                                                                                        $tr_style = '';
                                                                                    }
                                                                                    $additional_class .= ' child-subitem';
                                                                                } else {
                                                                                    $tr_style = '';
                                                                                }
                                                                                ?>
                                                                                <tr class="ppc-menu-row child-menu <?php echo esc_attr($section_slug); ?> <?php echo esc_attr($additional_class); ?>" style="<?php echo esc_attr($tr_style);?>">
                                                                                    <td class="restrict-column ppc-menu-checkbox">
                                                                                        <input
                                                                                            id="check-item-<?php echo (int) $sn; ?>"
                                                                                            class="check-item" type="checkbox"
                                                                                            name="capsman_disabled_admin_features[]"
                                                                                            value="<?php echo esc_attr($restrict_value); ?>"
                                                                                            <?php echo (in_array($restrict_value, $disabled_admin_items)) ? 'checked' : ''; ?>/>
                                                                                    </td>

                                                                                    <?php if (isset($section_array['custom_element']) && ($section_array['custom_element'] === true)) : ?>
                                                                                        <td class="menu-column ppc-menu-item custom-item-row ppc-flex">
                                                                                            <div class="ppc-flex-item">
                                                                                                <div>
                                                                                                    <label for="check-item-<?php echo (int) $sn; ?>">
                                                                                                        <span
                                                                                                            class="menu-item-link<?php echo (in_array($restrict_value,
                                                                                                                    $disabled_admin_items)) ? ' restricted' : ''; ?>">
                                                                                                            <strong>
                                                                                                                <?php
                                                                                                                if ((isset($section_array['step']) && $section_array['step'] > 0) && isset($section_array['parent']) && !empty($section_array['parent'])) {
                                                                                                                    $step_margin = $section_array['step'] * 20;
                                                                                                                    echo '<span style="margin-left: ' . (int) $step_margin . 'px;"></span>';
                                                                                                            echo ' <i class="dashicons dashicons-arrow-right"></i> ';
                                                                                                                } else {
                                                                                                                    if (isset($icon_list[$section_id])) {
                                                                                                                        echo '<i class="dashicons dashicons-' . esc_attr($icon_list[$section_id]) . '"></i>';
                                                                                                                    } else {
                                                                                                                        echo '<i class="dashicons dashicons-arrow-right"></i>';
                                                                                                                    }
                                                                                                                }
                                                                                                                ?>
                                                                                                                <?php echo esc_html($section_array['element_label']); ?>
                                                                                                                <?php if ($section_slug === 'blockedbyurl' && !empty($section_array['wildcard'])) : ?>
                                                                                                                    <span class="ppc-wildcard-badge"><?php esc_html_e('Wildcard enabled', 'capability-manager-enhanced'); ?></span>
                                                                                                                <?php elseif ($section_slug === 'hidecsselement' && isset($section_array['target_urls']) && trim((string) $section_array['target_urls']) !== '') : ?>
                                                                                                                    <span class="ppc-url-target-badge"><?php esc_html_e('URL targeted', 'capability-manager-enhanced'); ?></span>
                                                                                                                    <?php if (!empty($section_array['url_wildcard'])) : ?>
                                                                                                                        <span class="ppc-wildcard-badge"><?php esc_html_e('URL wildcard', 'capability-manager-enhanced'); ?></span>
                                                                                                                    <?php endif; ?>
                                                                                                                <?php endif; ?>
                                                                                                                </strong>
                                                                                                            </span>
                                                                                                        </label>
                                                                                                    </div>
                                                                                                    <div class="custom-item-output">
                                                                                                        <div class="custom-item-display">
                                                                                                            <?php echo esc_html($section_array['element_items']); ?>
                                                                                                        </div>
                                                                                                    </div>
                                                                                                </div>
                                                                                                <div class="ppc-flex-item" style="max-width: unset;">
                                                                                                    <button type="button" class="button view-custom-item" aria-expanded="false"><?php esc_html_e('View'); ?></button>
                                                                                                        <button type="button" class="button edit-features-custom-item <?php echo esc_attr($section_array['edit_class']); ?>"
                                                                                                            data-section="<?php echo esc_attr($section_slug); ?>"
                                                                                                            data-label="<?php echo esc_attr($section_array['label']); ?>"
                                                                                                            data-element="<?php echo esc_attr($section_array['element_items']); ?>"
                                                                                                            data-wildcard="<?php echo !empty($section_array['wildcard']) ? '1' : '0'; ?>"
                                                                                                            data-target-urls="<?php echo isset($section_array['target_urls']) ? esc_attr($section_array['target_urls']) : ''; ?>"
                                                                                                            data-url-wildcard="<?php echo !empty($section_array['url_wildcard']) ? '1' : '0'; ?>"
                                                                                                            data-id="<?php echo esc_attr($section_array['button_data_id']); ?>">
                                                                                                            <?php esc_html_e('Edit', 'capability-manager-enhanced'); ?>
                                                                                                        </button>
                                                                                                        <button type="button"
                                                                                                            class="button <?php echo esc_attr($section_array['button_class']); ?> feature-red"
                                                                                                            aria-label="<?php echo esc_attr(sprintf(__('Delete %s', 'capability-manager-enhanced'), $section_array['element_label'])); ?>"
                                                                                                            data-id="<?php echo esc_attr($section_array['button_data_id']); ?>">
                                                                                                            <?php esc_html_e('Delete'); ?>
                                                                                                        </button>
                                                                                                    </div>
                                                                                                </div>
                                                                                        </td>
                                                                                    <?php else : ?>
                                                                                        <td class="menu-column ppc-menu-item">

                                                                                            <label for="check-item-<?php echo (int) $sn; ?>">
                                                                                                <span
                                                                                                    class="menu-item-link<?php echo (in_array($restrict_value,
                                                                                                            $disabled_admin_items)) ? ' restricted' : ''; ?>">
                                                                                                    <strong>
                                                                                                        <?php
                                                                                                        if ((isset($section_array['step']) && $section_array['step'] > 0) && isset($section_array['parent']) && !empty($section_array['parent'])) {
                                                                                                            $step_margin = $section_array['step'] * 20;
                                                                                                            echo '<span style="margin-left: ' . (int) $step_margin . 'px;"></span>';
                                                                                                    echo ' <i class="dashicons dashicons-arrow-right"></i> ';
                                                                                                        } else {
                                                                                                            if (isset($icon_list[$section_id])) {
                                                                                                                echo '<i class="dashicons dashicons-' . esc_attr($icon_list[$section_id]) . '"></i>';
                                                                                                            } else {
                                                                                                                echo '<i class="dashicons dashicons-arrow-right"></i>';
                                                                                                            }
                                                                                                        }
                                                                                                        ?>
                                                                                                        <?php echo esc_html($item_name); ?>
                                                                                                    </strong>
                                                                                                </span>
                                                                                            </label>
                                                                                        </td>
                                                                                    <?php endif; ?>
                                                                                </tr>
                                                                            <?php
                                                                            endforeach; // $section_elements subsection loop
                                                                            ?>
                                                                        </tbody>
                                                                    </table>
                                                                </div>
                                                            <?php
                                                            endforeach; // $admin_features_elements section loop
                                                            do_action('pp_capabilities_admin_features_after_table_tr');
                                                            ?>
                                                        </div>
                                                    </div>
		                                            <?php do_action('pp_capabilities_admin_features_after_table'); ?>
		                                        </div>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="submit" name="admin-features-submit"
                                           value="<?php esc_attr_e('Save Changes');?>"
                                           class="button-primary ppc-admin-features-submit" style="float:right"/>
                                    <div class="clear"></div>
                                </td>
                            </tr>
                        </table>

                    </fieldset>
                </div><!-- .pp-column-left -->
                <div class="pp-column-right pp-capabilities-sidebar">
                <?php
                $banner_messages = ['<p>'];
                $banner_messages[] = esc_html__('Admin Features allows you to remove elements from the admin area and toolbar.', 'capability-manager-enhanced');
                $banner_messages[] = '</p><p>';
                $banner_messages[] = '<input type="checkbox" title="'. esc_attr__('usage key', 'capability-manager-enhanced') .'" disabled> = '
                    . esc_html__('No change', 'capability-manager-enhanced') . ' <br />';
                $banner_messages[] = '<input type="checkbox" title="'. esc_attr__('usage key', 'capability-manager-enhanced') .'" checked disabled> = '
                    . esc_html__('This feature is denied', 'capability-manager-enhanced') . ' <br />';
                $banner_messages[] = '</p>';
                $banner_messages[] = '<p><a class="button ppc-checkboxes-documentation-link" href="https://publishpress.com/knowledge-base/admin-features-screen/"target="blank">' . esc_html__('View Documentation', 'capability-manager-enhanced') . '</a></p>';
                $banner_title  = __('How to use Admin Features', 'capability-manager-enhanced');
                pp_capabilities_sidebox_banner($banner_title, $banner_messages);
                ?>
                <?php
                $banner_title  = __('Admin Features Settings', 'capability-manager-enhanced');
                $banner_messages = ['<p>'];
                $banner_messages[] = '<input type="checkbox" aria-label="' . esc_attr__('Hide Submenus', 'capability-manager-enhanced') . '" class="admin-features-setting-field hide-submenu" ' . checked($hide_submenu, true, false) . '> '
                    . esc_html__('Hide Submenus', 'capability-manager-enhanced') . ' <br />';
                $banner_messages[] = '</p>';
                pp_capabilities_sidebox_banner($banner_title, $banner_messages);
                ?>
                <?php
                // add promo sidebar
                pp_capabilities_pro_sidebox();
                ?>
                </div><!-- .pp-column-right -->
            </div><!-- .pp-columns-wrapper -->
        </form>

        <style>
            span.menu-item-link {
                webkit-user-select: none; /* Safari */
                -moz-user-select: none; /* Firefox */
                -ms-user-select: none; /* IE10+/Edge */
                user-select: none; /* Standard */
            }

            input.check-all-menu-item {margin-top: 5px !important;}

            table#akmin .pp-capability-menus-select .restrict-column {
                text-align: right !important;
            }
            table#akmin .pp-capability-menus-select tr:first-of-type {
                border-right: 1px solid #c3c4c7;
            }
            table#akmin .pp-capability-menus-select tr:first-of-type th {
                border-top: 1px solid #c3c4c7;
            }
            .pp-column-left .nav-tab-wrapper,
            .pp-column-left .postbox {
                border: unset;
            }
            .pp-capability-menus {
                overflow: initial;
            }
            .pp-capability-menus-wrapper.admin-features #pp-capability-menus-general #ppc-capabilities-wrapper {
                border: 1px solid #c3c4c7;
            }
            .pp-capability-menus-wrapper.admin-features #ppc-capabilities-wrapper .ppc-capabilities-content > div {
                padding-bottom: 0 !important;
            }
            .ppc-flex-item {
                flex-basis: -moz-available;
                max-width: 250px;
            }
        </style>

        <script type="text/javascript">
            /* <![CDATA[ */
            jQuery(document).ready(function($) {

                // Tabs and Content display
                $('.ppc-capabilities-tabs > ul > li').click( function() {
                    var $pp_tab = $(this).attr('data-content');

                    $("[name='pp_caps_tab']").val($(this).attr('data-slug'));

                    // Show current Content
                    $('.ppc-capabilities-content > div').hide();
                    $('#' + $pp_tab).show();

                    // Active current Tab
                    $('.ppc-capabilities-tabs > ul > li').removeClass('ppc-capabilities-tab-active').attr('aria-selected', 'false').attr('tabindex', '-1');
                    $(this).addClass('ppc-capabilities-tab-active').attr('aria-selected', 'true').attr('tabindex', '0');
                });

                // Keyboard support for tabs
                $('.ppc-capabilities-tabs > ul > li[role="tab"]').on('keydown', function(event) {
                    var $tabs = $('.ppc-capabilities-tabs > ul > li[role="tab"]:visible');
                    var current_index = $tabs.index(this);
                    var target_index;

                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        $(this).trigger('click');
                        return;
                    }

                    if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
                        target_index = (current_index + 1) % $tabs.length;
                    } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
                        target_index = (current_index - 1 + $tabs.length) % $tabs.length;
                    } else if (event.key === 'Home') {
                        target_index = 0;
                    } else if (event.key === 'End') {
                        target_index = $tabs.length - 1;
                    } else {
                        return;
                    }

                    event.preventDefault();
                    $tabs.eq(target_index).trigger('focus').trigger('click');
                });

                // -------------------------------------------------------------
                //   reload page for instant reflection if user is updating own role
                // -------------------------------------------------------------
                <?php if(isset($ppc_page_reload) && !empty($ppc_page_reload) && (int)$ppc_page_reload === 1){ ?>
                window.location = '<?php echo esc_url_raw(admin_url('admin.php?page=pp-capabilities-admin-features&role=' . $default_role . '&pp_caps_tab=' . $active_tab_slug . '')); ?>'
                <?php } ?>

                // -------------------------------------------------------------
                //   Set form action attribute to include role
                // -------------------------------------------------------------
                $('#ppc-admin-features-form').attr('action', '<?php echo esc_url_raw(admin_url('admin.php?page=pp-capabilities-admin-features&role=' . $default_role . '')); ?>')

                // -------------------------------------------------------------
                //   Instant restricted item class
                // -------------------------------------------------------------
                $(document).on('change', '.pp-capability-menus-wrapper .ppc-menu-row .check-item', function() {

                    if ($(this).is(':checked')) {
                        //add class if value is checked
                        $(this).closest('tr').find('.menu-item-link').addClass('restricted')

                        //toggle all checkbox
                        if ($(this).hasClass('check-all-menu-item')) {
                            $(this).closest('table.section-table').find("input[type='checkbox'][name='capsman_disabled_admin_features[]']").prop('checked', true)
                            $(this).closest('table.section-table').find('.menu-item-link').addClass('restricted')
                        } else {
                            $(this).closest('table.section-table').find('.check-all-menu-link').removeClass('restricted')
                            $(this).closest('table.section-table').find('.check-all-menu-item').prop('checked', false)
                        }

                    } else {
                        //unchecked value
                        $(this).closest('tr').find('.menu-item-link').removeClass('restricted')

                        //toggle all checkbox
                        if ($(this).hasClass('check-all-menu-item')) {
                            $(this).closest('table.section-table').find("input[type='checkbox'][name='capsman_disabled_admin_features[]']").prop('checked', false)
                            $(this).closest('table.section-table').find('.menu-item-link').removeClass('restricted')
                        } else {
                            $(this).closest('table.section-table').find('.check-all-menu-link').removeClass('restricted')
                            $(this).closest('table.section-table').find('.check-all-menu-item').prop('checked', false)
                        }

                    }

                })

                // -------------------------------------------------------------
                //   Load selected roles menu
                // -------------------------------------------------------------
                $(document).on('click', '.pp-capability-menus-wrapper .ppc-admin-features-role-switch', function () {
                    var role = $('.pp-capability-menus-wrapper .ppc-admin-features-role').val();

                    $(this).attr('disabled', true)

                    //disable select
                    $('.pp-capability-menus-wrapper .ppc-admin-features-role').attr('disabled', true)

                    //hide button
                    $('.pp-capability-menus-wrapper .ppc-admin-features-submit').hide()

                    //show loading
                    $('#pp-capability-menu-wrapper').hide()
                    $('div.publishpress-caps-manage img.loading').show()

                    //go to url
                    window.location = '<?php echo esc_url_raw(admin_url('admin.php?page=pp-capabilities-admin-features&role=')); ?>' + role + ''

                })

                // Save always applies to the loaded role, even if the role selector was changed without switching.
                $(document).on('submit', 'form', function () {
                    $(this).find('select.ppc-admin-features-role option').prop('selected', function () {
                        return this.defaultSelected;
                    });
                })

                // -------------------------------------------------------------
                //   Admin Toolbar Check
                // -------------------------------------------------------------
                $(document).on('change', '.pp-capability-menus-wrapper .ppc-menu-row.parent-menu.admintoolbar .check-item', function() {

                    if ($(this).is(':checked')) {
                        //add class if value is checked
                        $('.ppc-menu-row.child-menu.admintoolbar').find('.menu-item-link').addClass('restricted')

                        //toggle all checkbox
                        $('.ppc-menu-row.child-menu.admintoolbar').find("input[type='checkbox'][name='capsman_disabled_admin_features[]']").prop('checked', true)
                        $('.ppc-menu-row.child-menu.admintoolbar').find('.menu-item-link').addClass('restricted')

                    } else {
                        //unchecked value
                        $('.ppc-menu-row.child-menu.admintoolbar').find('.menu-item-link').removeClass('restricted')

                        //toggle all checkbox
                        $('.ppc-menu-row.child-menu.admintoolbar').find("input[type='checkbox'][name='capsman_disabled_admin_features[]']").prop('checked', false)
                        $('.ppc-menu-row.child-menu.admintoolbar').find('.menu-item-link').removeClass('restricted')

                    }

                })
            })
            /* ]]> */
        </script>

        <?php if (!defined('PUBLISHPRESS_CAPS_PRO_VERSION') || get_option('cme_display_branding')) {
            cme_publishpressFooter();
        }
        ?>
    </div>
<?php
