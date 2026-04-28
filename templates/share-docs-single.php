<?php
get_header();

$post = $GLOBALS['document_post'] ?? null;

if (!$post) {
    wp_die('No document loaded');
}
?>

<main id="primary">

    <article>

        <h1><?php echo esc_html($post->post_title); ?></h1>

        <div class="entry-content">
            <?php echo apply_filters('the_content', $post->post_content); ?>
        </div>

    </article>

</main>

<?php
get_footer();