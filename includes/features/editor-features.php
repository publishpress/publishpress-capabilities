<?php
/**
 * Capability Manager Edit Posts Permission.
 * Edit Posts permission and visibility per roles.
 *
 *    Copyright 2021, PublishPress <help@publishpress.com>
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

require_once (dirname(CME_FILE) . '/includes/features/restrict-editor-features.php');

global $capsman, $_wp_post_type_features;
$roles = $capsman->roles;

$default_role = $capsman->get_last_role();

$classic_editor = pp_capabilities_is_classic_editor_available();

$def_post_types = apply_filters('pp_capabilities_feature_post_types', []);
asort($def_post_types);
$def_post_types = array_unique(array_merge(['post', 'page'], $def_post_types));

//gutenberg element
$gutenberg_elements = PP_Capabilities_Post_Features::elementsLayout();
$gutenberg_post_disabled = [];
$ce_post_disabled = [];

//classic editor element
if ($classic_editor) {
    $ce_elements = PP_Capabilities_Post_Features::elementsLayoutClassic();
}

foreach($def_post_types as $type_name) {

    $_disabled = get_option("capsman_feature_restrict_{$type_name}", []);
    $gutenberg_post_disabled[$type_name] = !empty($_disabled[$default_role]) ? (array)$_disabled[$default_role] : [];

    //classic editor cpt disabled element
    if ($classic_editor) {
        $_disabled = get_option("capsman_feature_restrict_classic_{$type_name}", []);
        $ce_post_disabled[$type_name] = !empty($_disabled[$default_role]) ? (array)$_disabled[$default_role] : [];
    }
}

$active_tab_slug = (!empty($_REQUEST['pp_caps_tab'])) ? sanitize_key($_REQUEST['pp_caps_tab']) : 'post';

$active_tab_type_obj = get_post_type_object($active_tab_slug);

$active_tab_text = is_object($active_tab_type_obj)
    && isset($active_tab_type_obj->labels)
    && isset($active_tab_type_obj->labels->singular_name)
    ?
    $active_tab_type_obj->labels->singular_name : '';
?>

<div class="wrap publishpress-caps-manage pressshack-admin-wrapper pp-capability-menus-wrapper editor-features">
    <div id="icon-capsman-admin" class="icon32"></div>
    <h2><?php esc_html_e('Editor Feature Restrictions', 'capability-manager-enhanced'); ?></h2>

    <form method="post" id="ppc-editor-features-form"
            action="admin.php?page=pp-capabilities-editor-features">
        <?php wp_nonce_field('pp-capabilities-editor-features'); ?>
        <input type="hidden" name="pp_caps_tab" value="<?php echo esc_attr($active_tab_slug);?>" />
        <div class="pp-columns-wrapper pp-enable-sidebar">
            <div class="pp-column-left">
                <table id="akmin">
                    <tr>
                        <td class="content">

                            <div class="publishpress-filters">
                                <select name="ppc-editor-features-role" class="ppc-editor-features-role" aria-label="<?php esc_attr_e('Role to configure', 'capability-manager-enhanced'); ?>">
                                    <?php
                                    foreach ($roles as $role_name => $name) :
                                        $name = translate_user_role($name);
                                        ?>
                                        <option value="<?php echo esc_attr($role_name);?>" <?php selected($default_role, $role_name);?>><?php echo esc_html($name);?></option>
                                    <?php
                                    endforeach;
                                    ?>
                                </select>
                                <button type="button" class="button ppc-switch-role ppc-editor-features-role-switch"><?php esc_html_e('Switch Role', 'capability-manager-enhanced'); ?></button> &nbsp;

                                <img class="loading" src="<?php echo esc_url_raw($capsman->mod_url); ?>/images/wpspin_light.gif" alt="" aria-hidden="true" style="display: none">

                                <input type="hidden" name="ppc-tab" value="<?php echo (!empty($_REQUEST['ppc-tab'])) ? sanitize_key($_REQUEST['ppc-tab']) : 'gutenberg';?>" />
                            </div>

                            <script type="text/javascript">
                            /* <![CDATA[ */
                            jQuery(document).ready(function($) {
                                $('li.gutenberg-tab').click(function() {
                                    $('div.publishpress-filters input[name=ppc-tab]').val('gutenberg');
                                });

                                $('li.classic-tab').click(function() {
                                    $('div.publishpress-filters input[name=ppc-tab]').val('classic');
                                });
                            });
                            /* ]]> */
                            </script>

                            <div>
                                <div class="pp-capabilities-submit-top" style="float:right">
                                    <input type="submit" name="editor-features-all-submit"
                                            value="<?php esc_attr_e('Save for all Post Types', 'capability-manager-enhanced') ?>"
                                            class="button-secondary ppc-editor-features-submit" style="float:right" />

                                    <input type="submit" name="editor-features-submit"
                                        value="<?php echo esc_attr(sprintf(esc_html__('Save %s Restrictions', 'capability-manager-enhanced'), esc_html($active_tab_text))); ?>"
                                        class="button-primary ppc-editor-features-submit" style="float:right"
                                        data-current_cpt="<?php echo esc_attr(sprintf(esc_html__('Save %s Restrictions', 'capability-manager-enhanced'), 'post_type')); ?>" />
                                </div>
                                <div class="clear"></div>

                            <?php if ($classic_editor) : ?>
                                <ul class="nav-tab-wrapper">
                                    <li class="editor-features-tab gutenberg-tab nav-tab <?php if (empty($_REQUEST['ppc-tab']) || ('gutenberg' == $_REQUEST['ppc-tab'])) echo 'nav-tab-active';?>"
                                        data-tab=".editor-features-gutenberg"><a href="#" aria-current="<?php echo (empty($_REQUEST['ppc-tab']) || ('gutenberg' == $_REQUEST['ppc-tab'])) ? 'true' : 'false'; ?>"><?php esc_html_e('Gutenberg', 'capability-manager-enhanced') ?></a></li>

                                    <li class="editor-features-tab classic-tab nav-tab <?php if (!empty($_REQUEST['ppc-tab']) && ('classic' == $_REQUEST['ppc-tab'])) echo 'nav-tab-active';?>"
                                        data-tab=".editor-features-classic"><a href="#" aria-current="<?php echo (!empty($_REQUEST['ppc-tab']) && ('classic' == $_REQUEST['ppc-tab'])) ? 'true' : 'false'; ?>"><?php esc_html_e('Classic', 'capability-manager-enhanced') ?></a></li>
                                </ul>
                            <?php else: ?>
                                <div class="ppc-editor-features-classic-toggle" style="visibility: hidden;">
                                <input type="submit" name="editor-features-classic-editor-toggle"
                                    value="<?php esc_attr_e('show Classic Editor controls', 'capability-manager-enhanced') ?>"
                                    class="button-secondary ppc-editor-classic-toggle-button" />
                                </div>
                            <?php endif; ?>

                            </div>

                            <div id="pp-capability-menu-wrapper" class="postbox">
                                <div class="pp-capability-menus">

                                    <div class="pp-capability-menus-wrap">
                                        <div id="pp-capability-menus-general"
                                                class="pp-capability-menus-content editable-role"
                                                style="display: block;">
                                                <div id="ppc-capabilities-wrapper" class="postbox">

                                                <div class="ppc-capabilities-tabs">
                                                    <ul style="min-width: 200px;" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e('Post types', 'capability-manager-enhanced'); ?>">
                                                        <?php
                                                            $has_active_tab = in_array($active_tab_slug, $def_post_types, true);
                                                            $tab_sn = 0;

                                                            foreach($def_post_types as $type_name) {
                                                                $tab_sn++;
                                                                $type_obj = get_post_type_object($type_name);
                                                                $active_class = ($type_name === $active_tab_slug) ? 'ppc-capabilities-tab-active' : '';
                                                                $tab_focusable = ($type_name === $active_tab_slug) || (!$has_active_tab && $tab_sn === 1);

                                                                $disabled_count  = 0;
                                                                $disabled_count += (is_array($gutenberg_post_disabled) && isset($gutenberg_post_disabled[$type_name])) ? count($gutenberg_post_disabled[$type_name]) : 0;
                                                                $disabled_count += (is_array($ce_post_disabled) && isset($ce_post_disabled[$type_name])) ? count($ce_post_disabled[$type_name]) : 0;

                                                                ?>
                                                                <li id="ppc-tab-<?php echo esc_attr($type_name); ?>"
                                                                    role="tab"
                                                                    aria-controls="cme-cap-type-tables-<?php echo esc_attr($type_name); ?>"
                                                                    aria-selected="<?php echo ($type_name === $active_tab_slug) ? 'true' : 'false'; ?>"
                                                                    tabindex="<?php echo $tab_focusable ? '0' : '-1'; ?>"
                                                                    data-slug="<?php echo esc_attr($type_name); ?>"
                                                                    data-content="cme-cap-type-tables-<?php echo esc_attr($type_name); ?>"
                                                                    data-name="<?php echo esc_attr($type_obj->labels->singular_name); ?>"
                                                                    class="<?php echo esc_attr($active_class); ?>"
                                                                    style="display: flex;justify-content: space-between;">
                                                                    <span class="feature-post-type-title">
                                                                        <?php echo esc_html($type_obj->labels->singular_name); ?>
                                                                    </span>
                                                                    <?php if ($disabled_count > 0) : ?>
                                                                        <span class="pp-capabilities-count-indicator">
                                                                            <?php echo esc_html($disabled_count); ?>
                                                                        </span>
                                                                    <?php endif; ?>
                                                                </li>
                                                                <?php
                                                            }
                                                        ?>
                                                    </ul>
                                                </div>

                                                <div class="ppc-capabilities-content editor-features-content">
                                                    <?php
                                                        //we want to remove empty header for row without feature for post type
                                                        $empty_post_type_feature       = [];
                                                        $empty_post_type_feature_class = [];
                                                        foreach($def_post_types as $type_name) {
                                                            $type_obj = get_post_type_object($type_name);
                                                            $active_style = ($type_name === $active_tab_slug) ? '' : 'display:none;';
                                                            ?>
                                                            <div id="cme-cap-type-tables-<?php echo esc_attr($type_name); ?>" role="tabpanel" aria-labelledby="ppc-tab-<?php echo esc_attr($type_name); ?>" style="<?php echo esc_attr($active_style); ?>">
                                                                <?php
                                                                include(dirname(__FILE__) . '/editor-features-gutenberg.php');

                                                                if ($classic_editor) {
                                                                    include(dirname(__FILE__) . '/editor-features-classic.php');
                                                                }
                                                                ?>
                                                            </div>
                                                            <?php
                                                        }
                                                    ?>
                                                </div>
                                            </div>


                                        </div>
                                    </div>

                                </div>
                            </div>


                            <div class="editor-features-footer-meta">
                                <div style="float:right">

                                <input type="submit" name="editor-features-all-submit"
                                    value="<?php esc_attr_e('Save for all Post Types', 'capability-manager-enhanced') ?>"
                                    class="button-secondary ppc-editor-features-submit" style="float:right" />

                                <input type="submit" name="editor-features-submit"
                                    value="<?php echo esc_attr(sprintf(esc_html__('Save %s Restrictions', 'capability-manager-enhanced'), esc_html($active_tab_text))); ?>"
                                    class="button-primary ppc-editor-features-submit" style="float:right"
                                    data-current_cpt="<?php echo esc_attr(sprintf(esc_html__('Save %s Restrictions', 'capability-manager-enhanced'), 'post_type')); ?>" />

                                </div>
                                <div class="clear"></div>
                            </div>

                        </td>
                    </tr>
                </table>
            </div><!-- .pp-column-left -->
            <div class="pp-column-right pp-capabilities-sidebar">
                <?php
                $banner_messages = ['<p>'];
                $banner_messages[] = esc_html__('Editor Features allows you to remove elements from the post editing screen.', 'capability-manager-enhanced');
                $banner_messages[] = '</p><p>';
                $banner_messages[] = '<input type="checkbox" title="'. esc_attr__('usage key', 'capability-manager-enhanced') .'" disabled> = '
                    . esc_html__('No change', 'capability-manager-enhanced') . ' <br />';
                $banner_messages[] = '<input type="checkbox" title="'. esc_attr__('usage key', 'capability-manager-enhanced') .'" checked disabled> = '
                    . esc_html__('This feature is denied', 'capability-manager-enhanced') . ' <br />';
                $banner_messages[] = '<p>';
                $banner_messages[] = '<p><a class="button ppc-checkboxes-documentation-link" href="https://publishpress.com/knowledge-base/editor-features/"target="blank">' . esc_html__('View Documentation', 'capability-manager-enhanced') . '</a></p>';
                $banner_title  = __('How to use Editor Features', 'capability-manager-enhanced');
                pp_capabilities_sidebox_banner($banner_title, $banner_messages);
                // add promo sidebar
                pp_capabilities_pro_sidebox();
                ?>
            </div><!-- .pp-column-right -->
        </div><!-- .pp-columns-wrapper -->
    </form>

    <?php if (!defined('PUBLISHPRESS_CAPS_PRO_VERSION') || get_option('cme_display_branding')) {
        cme_publishpressFooter();
    }
    ?>
</div>

<style>
    <?php
        if (!empty($empty_post_type_feature_class)) {
            echo esc_html(implode(', ', $empty_post_type_feature_class));
            echo esc_html('{display: none !important}');
        }
    ?>
    span.menu-item-link {
        webkit-user-select: none; /* Safari */
        -moz-user-select: none; /* Firefox */
        -ms-user-select: none; /* IE10+/Edge */
        user-select: none; /* Standard */
    }

    input.check-all-menu-item {margin-top: 5px !important;}

    .pp-promo-overlay-row .pp-promo-upgrade-notice {
        left: calc(50% - 125px) !important;
    }
    table#akmin .pp-capability-menus-select .restrict-column {
        text-align: right !important;
    }
    table#akmin .pp-capability-menus-select tr:first-of-type {
        border-right: 1px solid #c3c4c7;
    }
    table#akmin .pp-capability-menus-select tr:first-of-type th {
        border-top: 1px solid #c3c4c7;
    }
    input[name="editor-features-all-submit"].ppc-editor-features-submit {
        margin-left: 10px;
    }
    .pp-column-left .nav-tab-wrapper,
    .pp-column-left .postbox {
        border: unset;
    }
    .pp-capability-menus {
        overflow: initial;
    }
    .pp-capability-menus-wrapper.editor-features #pp-capability-menus-general #ppc-capabilities-wrapper {
        border: 1px solid #c3c4c7;
    }
    .pp-capability-menus-wrapper.editor-features #ppc-capabilities-wrapper .ppc-capabilities-content > div {
        padding-bottom: 0 !important;
    }
    .ppc-flex-item {
        max-width: 350px;
    }
</style>

<script type="text/javascript">
    /* <![CDATA[ */
    jQuery(document).ready(function ($) {

         // Tabs and Content display
         $('.ppc-capabilities-tabs > ul > li').click( function() {
            var $pp_tab = $(this).attr('data-content');
            var $current_cpt = $('input[name="editor-features-submit"]').attr('data-current_cpt');
            var $button_text = $current_cpt.replace("post_type", $(this).attr('data-name'));

            $("[name='pp_caps_tab']").val($(this).attr('data-slug'));

            // Show current Content
            $('.ppc-capabilities-content > div').hide();
            $('#' + $pp_tab).show();

            // Active current Tab
            $('.ppc-capabilities-tabs > ul > li').removeClass('ppc-capabilities-tab-active').attr('aria-selected', 'false').attr('tabindex', '-1');
            $(this).addClass('ppc-capabilities-tab-active').attr('aria-selected', 'true').attr('tabindex', '0');

            //Update button text
            $('input[name="editor-features-submit"]').val($button_text);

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
        //   Set form action attribute to include role
        // -------------------------------------------------------------
        $('#ppc-editor-features-form').attr('action', '<?php echo esc_url_raw(admin_url('admin.php?page=pp-capabilities-editor-features&role=' . $default_role . '')); ?>');

        // -------------------------------------------------------------
        //   Instant restricted item class
        // -------------------------------------------------------------
        $(document).on('change', '.pp-capability-menus-wrapper .ppc-menu-row .check-item', function () {
            var current_tab;

            <?php if ($classic_editor) { ?>
                if ($('.nav-tab-wrapper .classic-tab').hasClass('nav-tab-active')) {
                    current_tab = 'classic';
                } else {
                    current_tab = 'gutenberg';
                }
            <?php } else { ?>
                current_tab = 'gutenberg';
            <?php } ?>

            //add class if feature is restricted for any post type
            var anyRestricted = $(this).closest('tr').find('input:checked').length > 0;
            $(this).closest('tr').find('.menu-item-link').toggleClass('restricted', anyRestricted);

            var isChecked = $(this).is(':checked');

            //toggle all checkbox
            if ($(this).hasClass('check-all-menu-item')) {
                var suffix = ('gutenberg' == current_tab) ? '' : current_tab + '_';
                $("input[type='checkbox'][name='capsman_feature_restrict_" + suffix + $(this).data('pp_type') + "[]']").prop('checked', isChecked);

                $('.' + current_tab + '.menu-item-link').each(function(i,e) {
                    $(this).toggleClass('restricted', $(this).closest('tr').find('input:checked').length > 0);
                });
            } else {
                $('.' + current_tab + '.check-all-menu-link').removeClass('restricted').prop('checked', false);
            }
        });

        $(document).on("click", "span.menu-item-link", function (e) {
            if($(e.target).parent().hasClass('ppc-custom-features-delete')){
                return;
            }
            var chks = $(this).closest('tr').find('input');
            $(chks).prop('checked', !$(this).hasClass('restricted'));
            $(this).toggleClass('restricted', $(chks).filter(':checked').length);
        });

        // -------------------------------------------------------------
        //   Load selected roles menu
        // -------------------------------------------------------------
        $(document).on('click', '.pp-capability-menus-wrapper .ppc-editor-features-role-switch', function () {
            var role = $('.pp-capability-menus-wrapper .ppc-editor-features-role').val();

            $(this).attr('disabled', true);

            //disable select
            $('.pp-capability-menus-wrapper .ppc-editor-features-role').attr('disabled', true);

            //hide button
            $('.pp-capability-menus-wrapper .ppc-editor-features-submit').hide();

            //show loading
            $('#pp-capability-menu-wrapper').hide();
            $('div.publishpress-caps-manage img.loading').show();

            //go to url
            window.location = '<?php echo esc_url_raw(admin_url('admin.php?page=pp-capabilities-editor-features&role=')); ?>' + role + '';

        });

        // Save always applies to the loaded role, even if the role selector was changed without switching.
        $(document).on('submit', 'form', function () {
            $(this).find('select.ppc-editor-features-role option').prop('selected', function () {
                return this.defaultSelected;
            });
        });


        // -------------------------------------------------------------
        //   Editor features tab
        // -------------------------------------------------------------
        $('.editor-features-tab').click(function (e) {
            e.preventDefault();
            $('.editor-features-tab').removeClass('nav-tab-active');
            $('.editor-features-tab a').attr('aria-current', 'false');
            $(this).addClass('nav-tab-active');
            $(this).find('a').attr('aria-current', 'true');
            $('.pp-capability-menus-select').hide();
            $('.editor-features-classic-show').hide();
            $('.editor-features-gutenberg-show').hide();
            $($(this).attr('data-tab')).show();
            $($(this).attr('data-tab')+'-show').show();
        });

    });
    /* ]]> */
</script>
<?php
