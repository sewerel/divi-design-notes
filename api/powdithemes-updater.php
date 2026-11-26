<?php

/**
 * PowdiThemes Updater
 * Version: 1.0.10
 */

if (!defined('ABSPATH')) exit;
if (!class_exists('PowdiThemes_Updater')) {
    class PowdiThemes_Updater {

        /** @var string 'plugin' or 'theme'. */
        private $type;

        /** @var string Plugin/theme folder slug. */
        private $slug;

        /** @var string Plugin main file path relative to the plugins dir, e.g. "slug/slug.php". */
        private $plugin_slug;

        /** @var string Currently installed version, as passed to the constructor. */
        private $current_version;

        /** @var string Remote info.json endpoint for this product. */
        private $api_url;

        /** @var string Account page URL used for the "Download" link. */
        private $update_url = 'https://powdithemes.com/my-account/';

        /** @var string Homepage URL for the product. */
        private $homepage;

        /** @var string Transient cache key for this product (caching is currently disabled). */
        private $cache_key;

        /**
         * @param string $slug            Plugin/theme folder slug.
         * @param string $product_id      PowdiThemes product ID, used to build the info.json URL.
         * @param string $current_version Currently installed version.
         * @param string $type            'plugin' or 'theme'.
         * @param string $homepage        Homepage URL for the product.
         */
        public function __construct($slug, $product_id, $current_version, $type = 'plugin', $homepage = null) {

            $this->current_version = $current_version;
            $this->slug = $slug;
            $this->type = $type;
            $this->plugin_slug = "{$slug}/{$slug}.php";
            $this->api_url = 'https://powdithemes.com/updates/' . $product_id . '/info.json';
            $this->cache_key = 'powdi_update_' . $product_id;
            $this->homepage = $homepage ?? "https://powdithemes.com/{$this->slug}/";
            if ($this->type === 'plugin') {
                add_filter('pre_set_site_transient_update_plugins', [$this, 'check_update']);
                add_filter('plugins_api', [$this, 'plugin_info'], 10, 3);
                add_action('in_plugin_update_message-' . $this->plugin_slug, [$this, 'update_message']);
            } else {

                add_filter('pre_set_site_transient_update_themes', [$this, 'check_update']);
                add_filter('themes_api', [$this, 'theme_info'], 10, 3);
                add_action('in_theme_update_message-' . $this->slug, [$this, 'update_message']);
            }
        }

        /**
         * Appends a "Download" link to the account page in place of WP's
         * built-in "Update now" (there's no package, so no in-place update).
         */
        public function update_message() {
            printf(
                ' <a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                esc_url($this->update_url),
                esc_html__('Download')
            );
        }

        /**
         * Get update data (with transient cache)
         *
         * @return object|false
         */
        private function get_remote_data() {

            // Bypass the cache when the user clicks "Check Again" on Dashboard > Updates
            // (that page appends ?force-check=1, which is otherwise only honored by WP core's own transients).
            $force_check = isset($_GET['force-check']);

            if (!$force_check) {
                $cached = get_transient($this->cache_key);
                if ($cached !== false) {
                    return $cached;
                }
            }

            $response = wp_remote_get($this->api_url);

            if (is_wp_error($response)) return false;
            if (wp_remote_retrieve_response_code($response) !== 200) return false;

            $data = json_decode(wp_remote_retrieve_body($response), false);

            // Don't cache a broken or non-object response for 24 hours
            if (!is_object($data)) return false;

            if (isset($data->sections->changelog)) {
                $data->sections->changelog = nl2br($data->sections->changelog);
            }
            //Cache for 24 hours
            set_transient($this->cache_key, $data, 24 * HOUR_IN_SECONDS);

            return $data;
        }

        /**
         * Check for updates
         *
         * @param object $transient
         * @return object
         */
        public function check_update($transient) {

            if (empty($transient->checked)) {
                return $transient;
            }

            $data = $this->get_remote_data();
            if (!$data || empty($data->version)) return $transient;

            if (version_compare($this->current_version, $data->version, '<')) {


                if ($this->type === 'plugin') {
                    $transient->response[$this->plugin_slug] = (object) [
                        'slug'         => $this->slug,
                        'plugin'       => $this->plugin_slug,
                        'new_version'  => $data->version,
                        'url'          => '',
                        'package'      => '', // no auto update
                        'tested'       => $data->tested ?? '7.1',
                        'requires_php' => $data->requires_php ?? '7.4',
                    ];
                } else {

                    $transient->response[$this->slug] = [
                        'new_version'  => $data->version,
                        'url'          => trailingslashit($this->homepage) . 'changelog/',
                        'package'      => '',
                        'requires_php' => $data->requires_php ?? '7.4',
                    ];
                }
            }

            return $transient;
        }

        /**
         * Plugin details modal
         *
         * @param false|object $res
         * @param string       $action
         * @param object       $args
         * @return false|object
         */
        public function plugin_info($res, $action, $args) {

            if ($action !== 'plugin_information') {
                return $res;
            }

            if ($args->slug !== $this->slug) {
                return $res;
            }

            $data = $this->get_remote_data();
            if (!$data) return $res;

            return (object) [
                'name'         => $data->name ?? '',
                'slug'         => $this->slug,
                'version'      => $data->version ?? '',
                'author'       => $data->author ?? '<a href="https://powdithemes.com/">Powdi Themes</a>',
                'homepage'     => $data->homepage ?? $this->homepage,
                'requires'     => $data->requires ?? '',
                'tested'       => $data->tested ?? '7.1',
                'requires_php' => $data->requires_php ?? '7.4',
                'last_updated' => $data->last_updated ?? '',
                'sections'     => (array) ($data->sections ?? []),
                'banners'      => (array) ($data->banners ?? []),
                'external'     => true, // not on WordPress.org, so hide the "WordPress.org Plugin Page" link
            ];
        }
        /**
         * Theme details modal
         *
         * @param false|object $res
         * @param string       $action
         * @param object       $args
         * @return false|object
         */
        public function theme_info($res, $action, $args) {

            if ($action !== 'theme_information') {
                return $res;
            }

            if ($args->slug !== $this->slug) {
                return $res;
            }

            $data = $this->get_remote_data();
            if (!$data) return $res;

            return (object) [
                'name'    => $data->name ?? '',
                'slug'    => $this->slug,
                'version' => $data->version ?? '',
            ];
        }
    }
}
