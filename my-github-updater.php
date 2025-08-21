<?php
/**
 * Plugin Name: My GitHub Updater
 * Description: Example plugin that updates itself from a GitHub repository.
 * Version: 1.0.0
 * Author: Noor Alam
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class My_GitHub_Updater {

    private $plugin_file;
    private $plugin_slug;
    private $github_user   = 'nooralam143';  // GitHub username
    private $github_repo   = 'update-from-github'; // Repository name
    private $github_branch = 'main'; // Or 'master'

    public function __construct() {
        $this->plugin_file = __FILE__;
        $this->plugin_slug = plugin_basename(__FILE__);

        add_filter( 'pre_set_site_transient_update_plugins', [ $this, 'check_update' ] );
        add_filter( 'plugins_api', [ $this, 'plugin_info' ], 10, 3 );
        add_filter( 'upgrader_post_install', [ $this, 'after_install' ], 10, 3 );
    }

    /**
     * Check GitHub for update
     */
    public function check_update( $transient ) {
        if ( empty( $transient->checked ) ) return $transient;

        $remote = wp_remote_get(
            "https://raw.githubusercontent.com/{$this->github_user}/{$this->github_repo}/{$this->github_branch}/my-github-updater.php"
        );

        if ( is_wp_error( $remote ) || wp_remote_retrieve_response_code( $remote ) !== 200 ) {
            return $transient;
        }

        $remote_code = wp_remote_retrieve_body( $remote );

        // Parse "Version:" header
        if ( preg_match( '/Version:\s*(.*)/i', $remote_code, $matches ) ) {
            $remote_version = trim( $matches[1] );
            $plugin_data = get_plugin_data( $this->plugin_file );
            $current_version = $plugin_data['Version'];

            if ( version_compare( $remote_version, $current_version, '>' ) ) {
                $transient->response[ $this->plugin_slug ] = (object) [
                    'slug'        => $this->plugin_slug,
                    'plugin'      => $this->plugin_slug,
                    'new_version' => $remote_version,
                    'package'     => "https://github.com/{$this->github_user}/{$this->github_repo}/archive/refs/heads/{$this->github_branch}.zip",
                    'url'         => "https://github.com/{$this->github_user}/{$this->github_repo}",
                ];
            }
        }

        return $transient;
    }

    /**
     * Show plugin info popup (when clicking "View details")
     */
    public function plugin_info( $res, $action, $args ) {
        if ( $action !== 'plugin_information' || $args->slug !== $this->plugin_slug ) {
            return $res;
        }

        $res = (object)[
            'name'          => 'My GitHub Updater',
            'slug'          => $this->plugin_slug,
            'version'       => '1.0.0',
            'author'        => '<a href="https://noorwork.com">Noor Alam</a>',
            'homepage'      => "https://github.com/{$this->github_user}/{$this->github_repo}",
            'download_link' => "https://github.com/{$this->github_user}/{$this->github_repo}/archive/refs/heads/{$this->github_branch}.zip",
            'sections'      => [
                'description' => 'This is an example plugin that updates from GitHub.',
            ],
        ];
        return $res;
    }

    /**
     * After install → move folder correctly
     */
    public function after_install( $response, $hook_extra, $result ) {
        global $wp_filesystem;

        $install_dir = plugin_dir_path( $this->plugin_file );
        $source_dir  = trailingslashit( $result['destination']);

        // GitHub zip adds "-main" or "-master", fix that
        if ( strpos( $source_dir, $this->github_repo . '-' ) !== false ) {
            $wp_filesystem->move( $source_dir, $install_dir );
            $result['destination'] = $install_dir;
        }

        return $result;
    }
}

new My_GitHub_Updater();
