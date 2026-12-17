<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('br-site'); ?>>
<?php wp_body_open(); echo br_global('header'); ?>
<main id="main-content"><?php while(have_posts()){the_post(); the_content();} ?></main>
<?php echo br_global('footer');wp_footer(); ?>
</body></html>
