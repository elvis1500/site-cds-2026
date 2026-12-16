<?php
/**
 * Template Name: Elementor — largura total (Cidade dos Sims)
 * Template Post Type: page
 */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main" class="cds-elementor-wide" role="main">
<?php while(have_posts()):the_post(); ?>
<article <?php post_class('cds-elementor-article'); ?> id="post-<?php the_ID(); ?>">
<?php the_content(); wp_link_pages(); ?>
</article>
<?php endwhile; ?>
</main>
<?php get_footer();
