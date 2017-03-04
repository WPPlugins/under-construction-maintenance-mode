<?php
/**
* Plugin Name: Under Construction & Maintenance Mode
* Plugin URI: https://wpbrigade.com/wordpress/plugins/construction-maintenance-mode/
* Description: This plugin will Display an Under Construction, Maintenance Mode or Coming Soon landing Page that takes 5 seconds to setup, while you're doing maintenance work on your site.
* Version: 1.0.1
* Author: WPBrigade
* Author URI: http://www.WPBrigade.com/
* Requires at least: 4.0
* Tested up to: 4.7.3
* Text Domain: ucmm-wpbrigade
* Domain Path: /languages
*
* @package ucmm-wpbrigade
* @category Core
* @author WPBrigade
*/

/**
*
*/

if ( ! class_exists( 'UCMM_WPBrigade' ) ) :

  class UCMM_WPBrigade {

    /**
    * @var string
    */
    public $version = '1.0.1';

    function __construct() {

      $this->define_constants();
      $this->_hooks();
      $this->includes();
    }

    public function define_constants() {

      $this->define( 'UCMM_WPBRIGADE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
      $this->define( 'UCMM_WPBRIGADE_DIR_PATH', plugin_dir_path( __FILE__ ) );
      $this->define( 'UCMM_WPBRIGADE_DIR_URL', plugin_dir_url( __FILE__ ) );
      $this->define( 'UCMM_WPBRIGADE_ROOT_PATH',  dirname( __FILE__ ) . '/' );
      $this->define( 'UCMM_WPBRIGADE_VERSION', $this->version );
      $this->define( 'UCMM_WPBRIGADE_FEEDBACK_SERVER', 'https://wpbrigade.com/' );
      $this->define( 'UCMM_WPBRIGADE_MAIN_FILE', 'under-construction-maintenance-mode.php' );
    }

    public function _hooks() {

      register_activation_hook  ( __FILE__, array( $this, 'ucmm_activation' ) );
      register_deactivation_hook( __FILE__, array( $this, 'ucmm_deactivation') );

      add_action( 'init',                   array( $this, 'ucmm_redirect_customizer' ) );
      add_action( 'plugins_loaded',         array( $this, 'ucmm_textdomain' ) );
      add_filter( 'plugin_row_meta',        array( $this, 'ucmm_row_meta'), 10, 2 );
      add_action( 'admin_enqueue_scripts',  array( $this, 'ucmm_admin_scripts' ) );
      add_action( 'parse_request',          array( $this, 'ucmm_parse_request'), 10, 1  );
      add_action( 'admin_menu',				 	    array( $this, 'ucmm_callback_url' ), 99 );
      add_action( 'admin_footer',           array( $this, 'ucmm_add_deactive_modal' ) );
      add_action( 'wp_ajax_ucmm_deactivate',array( $this, 'ucmm_deactivate' ) );
    }

    public function includes() {

      include_once ( UCMM_WPBRIGADE_DIR_PATH . 'classes/customizer.php' );
      new UCMM_WPBrigade_Entities();
      include_once ( UCMM_WPBRIGADE_DIR_PATH . 'classes/ucmm-wpbrigade-setup.php' );
      new UCMM_WPBrigade_Setting();
    }

    /**
    * Load Languages
    * @since 1.0.0
    */
    public function ucmm_textdomain() {

      $plugin_dir =  dirname( plugin_basename( __FILE__ ) ) ;
      load_plugin_textdomain( 'ucmm-wpbrigade', false, $plugin_dir . '/languages/');
    }

    public function ucmm_activation() {

      /*Activation Plugin*/
      $this::ucmm_remove_cache();

    }

    public function ucmm_deactivation() {

      /*Deactivation Plugin*/
      $this::ucmm_remove_cache();
    }

    public static function ucmm_remove_cache() {

      global $file_prefix;
      if ( function_exists( 'w3tc_pgcache_flush' ) ) w3tc_pgcache_flush();
      if ( function_exists( 'wp_cache_clean_cache' ) ) wp_cache_clean_cache( $file_prefix, true );
    }

    function ucmm_redirect_customizer() {

      if ( ! empty($_GET['page'] ) ) {
        if( $_GET['page'] == "under-construction-maintenance-mode" ){

          wp_redirect(get_admin_url()."customize.php?url=".home_url()."/ucmm-customize.php?watch=ucmm-customizer");
        }
      }
    }

    function ucmm_parse_request( $wp ) {

      global $wp_customize, $current_user;
      $current_user_role = current($current_user->roles);

      // For front page.
      $ucmm_settings = get_option( 'ucmm_wpbrigade_setting' );

      if ( isset( $ucmm_settings['ucmm-status'] ) && 'on' == $ucmm_settings['ucmm-status'] && ! $wp_customize ) {

          if ( ! isset( $ucmm_settings["ucmm-enable"]["ucmm-wpbrigade_role_" . $current_user_role] ) ) {

            include UCMM_WPBRIGADE_DIR_PATH . 'ucmm-customize.php';
            exit();
          }

        return;
      }

      // For customizer.
      if ( isset( $wp_customize ) && isset( $_GET['watch'] ) && $_GET['watch'] == 'ucmm-customizer' ) {

            include UCMM_WPBRIGADE_DIR_PATH . 'ucmm-customize.php';
            exit();
        return;
      }

    }


    /**
    * Define constant if not already set
    * @param  string $name
    * @param  string|bool $value
    */
    private function define( $name, $value ) {
      if ( ! defined( $name ) ) {
        define( $name, $value );
      }
    }


    public function ucmm_row_meta( $links, $file ) {

      if ( strpos( $file, UCMM_WPBRIGADE_MAIN_FILE ) !== false ) {

        // Set link for Reviews.
        $new_links = array('<a href="https://wordpress.org/support/view/plugin-reviews/under-construction-maintenance-mode/" target="_blank"><span class="dashicons dashicons-thumbs-up"></span> ' . __( 'Vote!', 'ucmm-wpbrigade' ) . '</a>',
        );

        $links = array_merge( $links, $new_links );
      }

      return $links;
    }

    public function ucmm_admin_scripts() {
      wp_enqueue_style( 'ucmm_stlye', plugins_url( 'assets/css/style.css', __FILE__ ), array(), UCMM_WPBRIGADE_VERSION );
      // wp_enqueue_script( 'ucmm_js', plugins_url( 'js/admin-custom.js', __FILE__ ), array(), time() );
    }

    /**
     * Add deactivate modal layout.
     */
    public function ucmm_add_deactive_modal() {
      global $pagenow;

      if ( 'plugins.php' !== $pagenow ) {
        return;
      }

      include UCMM_WPBRIGADE_DIR_PATH . 'includes/deactivate_modal.php';
    }

    function ucmm_deactivate() {

      $email         = get_option( 'admin_email' );
      $_reason       = sanitize_text_field( wp_unslash( $_POST['reason'] ) );
      $reason_detail = sanitize_text_field( wp_unslash( $_POST['reason_detail'] ) );
      $reason        = '';

      if ( '1' == $_reason ) {
        $reason = 'I only needed the plugin for a short period';
      } elseif ( '2' == $_reason ) {
        $reason = 'I found a better plugin';
      } elseif ( '3' == $_reason ) {
        $reason = 'The plugin broke my site';
      } elseif ( '4' == $_reason ) {
        $reason = 'The plugin suddenly stopped working';
      } elseif ( '5' == $_reason ) {
        $reason = 'I no longer need the plugin';
      } elseif ( '6' == $_reason ) {
        $reason = 'It\'s a temporary deactivation. I\'m just debugging an issue.';
      } elseif ( '7' == $_reason ) {
        $reason = 'Other';
      }
      $fields = array(
        'email' 		        => $email,
        'website' 			    => get_site_url(),
        'action'            => 'Deactivate',
        'reason'            => $reason,
        'reason_detail'     => $reason_detail,
        'blog_language'     => get_bloginfo( 'language' ),
        'wordpress_version' => get_bloginfo( 'version' ),
        'plugin_version'    => UCMM_WPBRIGADE_VERSION,
        'plugin_name' 			=> 'Under Construction Free',
      );

      $response = wp_remote_post( UCMM_WPBRIGADE_FEEDBACK_SERVER, array(
        'method'      => 'POST',
        'timeout'     => 5,
        'httpversion' => '1.0',
        'blocking'    => false,
        'headers'     => array(),
        'body'        => $fields,
      ) );

      wp_die();
    }

    public function ucmm_callback_url() {

      global $submenu;

      $parent = "index.php";
      $page   = "under-construction-maintenance-mode";

      // Create specific url for login view
      $login_url = wp_login_url();
      $url			 = add_query_arg(
      array(
        'url'		 => urlencode( $login_url ),
        'return' => admin_url( 'themes.php' ),
      ),
      admin_url( 'customize.php' )
      );

      // If is Not Design Menu, return
      if ( ! isset( $submenu[ $parent ] ) ) :
        return NULL;
      endif;

      foreach ( $submenu[ $parent ] as $key => $value ) :
        // Set new URL for menu item
        if ( $page === $value[ 2 ] ) :
          $submenu[ $parent ][ $key ][ 2 ] = $url;
          break;
        endif;
      endforeach;
    }

  }

endif;

new UCMM_WPBrigade();
