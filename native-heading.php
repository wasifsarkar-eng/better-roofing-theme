<?php
defined('ABSPATH') || exit;
// WPBakery stores inline emphasis in an attribute. Decode once, then let its
// stock renderer sanitize and render the independently editable heading.
$atts['text']=html_entity_decode($atts['text']??'',ENT_QUOTES|ENT_HTML5,'UTF-8');
return require WPB_PLUGIN_DIR.'/include/templates/shortcodes/vc_custom_heading.php';
