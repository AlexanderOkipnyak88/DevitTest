<?php

/**
 * Plugin Name: Share Documents
 * Description: Share Documents
 * Version: 1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Share_Documents_Plugin {

    private const LINK = 'doc_link';

    public function __construct(){

        add_action('init', [$this, 'register_posttype']);
        add_action('add_meta_boxes', [$this, 'add_meta_box']);
        add_action('admin_post_generate_doc_link', [$this, 'generate_link']);
        add_action('template_redirect', [$this, 'document_view']);
    }

    /*
        Register Post Type
    */
    public function register_posttype(): void {

        register_post_type('document', [
            'label' => __('Документы'),
            'public' => false,
            'has_archive' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'supports' => ['title', 'editor'],
        ]);
    }

    /*
        Create Metabox
     */
    public function add_meta_box(): void {

        add_meta_box(
            'doc_access',
            __('Управление доступом'),
            [$this, 'render_meta_box'],
            'document',
            'side'
        );
    }
    /*
        Render Metabox
     */
    public function render_meta_box($post): void {

        $link = get_post_meta($post->ID, self::LINK, true);

        $url = admin_url('admin-post.php');
        $action_url = add_query_arg([
            'action' => 'generate_doc_link',
            'post_id' => $post->ID,
        ], $url);

        echo '<p>';
        echo '<a href="' . esc_url($action_url) . '" class="button button-primary">'.__('Сгенерировать ссылку').'</a>';
        echo '</p>';

        if ($link) {
            echo '<p><strong>'.__('Ссылка').':</strong></p>';
            echo '<p style="overflow:hidden"><a href="'.esc_url($link).'">'.esc_url($link).'</a></p>';
        }
    }

    /*
        Generate Link
     */
    public function generate_link(): void {

        if (!current_user_can('edit_posts')) {
            wp_die('Forbidden', '', ['response' => 403]);
        }

        $post_id = isset($_GET['post_id']) ? absint($_GET['post_id']) : 0;

        if (!$post_id) {
            wp_die('Invalid Post');
        }

        //$expires = time() + 60; // 1 minute
        $expires = time() + 60 * 60; // 1 hour

        $token = $this->generate_token($post_id, $expires);

        $link = add_query_arg([
            'view_doc' => $post_id,
            'token' => $token,
            'expires' => $expires,
        ], home_url('/'));

        update_post_meta($post_id, self::LINK, esc_url_raw($link));

        wp_redirect(get_edit_post_link($post_id, ''));
        exit;
    }

    /*
        Generate Token
     */
    private function generate_token(int $post_id, int $expires): string {

        $data = $post_id . '|' . $expires;
        return hash_hmac('sha256', $data, wp_salt());
    }

    /*
        Document View
     */
    public function document_view(): void {

        if (!isset($_GET['view_doc'], $_GET['token'], $_GET['expires'])) {
            return;
        }

        $post_id = absint($_GET['view_doc']);
        $token   = sanitize_text_field($_GET['token']);
        $expires = absint($_GET['expires']);

        if (!$this->check_token($post_id, $expires, $token)) {
            wp_die('403 Forbidden', '', ['response' => 403]);
        }

        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'document') {
            wp_die('Document not found', '', ['response' => 404]);
        }
        $GLOBALS['document_post'] = $post;

        add_filter('template_include', function ($template) {

            $custom_template = plugin_dir_path(__FILE__) . 'templates/share-docs-single.php';

            if (file_exists($custom_template)) {
                return $custom_template;
            }

            return $template;
        });
    }
    /*
        Check Token
     */
    private function check_token(int $post_id, int $expires, string $token): bool {
        if ($expires < time()) {
            return false;
        }

        $expected = $this->generate_token($post_id, $expires);

        return hash_equals($expected, $token);
    }
}

new Share_Documents_Plugin();