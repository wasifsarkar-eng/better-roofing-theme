<?php
defined('ABSPATH') || exit;
// Keep semantic source markup intact inside the editable WPBakery text element.
echo '<div class="wpb_text_column wpb_content_element">'.do_shortcode($content).'</div>';
