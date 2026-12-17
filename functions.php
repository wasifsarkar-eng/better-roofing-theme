<?php
require_once __DIR__.'/native-elements.php';
require_once __DIR__.'/reviews.php';
function br_is_reference_page(){return is_page() && (bool)get_post_meta(get_queried_object_id(),'br_source',true);}
function br_is_builder_editor(){return isset($_GET['vc_editable']) || isset($_GET['vc_action']) || (function_exists('vc_is_inline') && vc_is_inline());}
add_action('wp',function(){
 if(br_is_reference_page() && !br_is_builder_editor()){
  remove_filter('the_content','wpautop');
  remove_filter('the_content','shortcode_unautop');
 }
});
// Reference pages own their presentation; parent globals must not restyle them.
add_action('wp_enqueue_scripts',function(){
 if(!br_is_reference_page() || br_is_builder_editor())return;
 global $wp_styles,$wp_scripts;
 foreach($wp_styles->registered as $handle=>$asset){
  if(in_array($handle,['font-awesome','br-fonts'],true))continue;
  if(str_contains((string)$asset->src,'/salient/') || str_contains((string)$asset->src,'js_composer') || $handle==='nectar_default_font_open_sans')wp_dequeue_style($handle);
 }
 foreach($wp_scripts->registered as $handle=>$asset){
  if(str_contains((string)$asset->src,'/themes/salient/') || str_contains((string)$asset->src,'/plugins/salient-core/') || $handle==='wpb_composer_front_js')wp_dequeue_script($handle);
 }
},1000);
add_filter('style_loader_tag',function($tag,$handle){
 if(br_is_reference_page() && !br_is_builder_editor() && (str_starts_with($handle,'nectar-element-')||in_array($handle,['js_composer_front','main-styles-non-critical','fancyBox','nectar-ocm-core','nectar-ocm-slide-out-right-material','nectar-ocm-slide-out-right-hover'],true)))return '';
 return $tag;
},10,2);
add_filter('vc_shortcode_set_template_vc_column_text',function(){return get_stylesheet_directory().'/text-element.php';});
function br_global($part){
 $html=do_shortcode(get_post_field('post_content',get_option('br_global_'.$part)));
 $html=str_replace(['href="#quote"','href="#crew"','href="#why"'],['href="/#quote"','href="/#crew"','href="/#why"'],$html);
 $html=str_replace(' aria-current="page"','',$html);
 $path=is_front_page()?'/':wp_make_link_relative(get_permalink(get_queried_object_id()));
 // Page menu items link with absolute URLs, custom links with relative ones.
 foreach(array_unique([$path,home_url($path)]) as $href)$html=str_replace('href="'.$href.'"','aria-current="page" href="'.$href.'"',$html);
 return $html;
}
// The page's own CSS/JS file name, from post meta. Only plain slugs with an existing file are allowed (no "../").
function br_page_slug(){
 $slug=sanitize_key((string)get_post_meta(get_queried_object_id(),'br_source',true));
 return $slug!==''&&is_file(get_stylesheet_directory().'/'.$slug.'.css')&&is_file(get_stylesheet_directory().'/'.$slug.'.js')?$slug:'index';
}
add_filter('template_include',function($template){return is_page()?get_stylesheet_directory().'/page.php':$template;},99);
add_filter('pre_get_document_title',function($title){return get_post_meta(get_queried_object_id(),'br_title',true)?:$title;});
add_action('wp_enqueue_scripts',function(){
 wp_enqueue_style('br-fonts',get_stylesheet_directory_uri().'/fonts.css',[],filemtime(get_stylesheet_directory().'/fonts.css'));
 $slug=br_page_slug();
 wp_enqueue_script('br-page',get_stylesheet_directory_uri().'/'.$slug.'.js',['br-native'],filemtime(get_stylesheet_directory().'/'.$slug.'.js'),true);
},100);
add_action('wp_head',function(){
 $slug=br_page_slug();
 $generated=get_stylesheet_directory().'/native-generated.css';
 echo '<style id="br-reference">'.file_get_contents(get_stylesheet_directory().'/'.$slug.'.css').file_get_contents(get_stylesheet_directory().'/layout.css').(file_exists($generated)?file_get_contents($generated):'').file_get_contents(get_stylesheet_directory().'/native.css').'</style>';
},999);
// Subfolder-safe links: page content and menus use root-relative URLs ("/contact/"). When the site lives under a path
// (e.g. https://dev.example.com/mysite) prefix them with that path. No effect on a site at the domain root.
function br_home_path(){return rtrim((string)parse_url(home_url(),PHP_URL_PATH),'/');}
add_action('template_redirect',function(){
 $base=br_home_path();
 if($base===''||is_admin()||wp_doing_ajax())return;
 ob_start(function($html)use($base){
  return preg_replace_callback('/\b(href|action)=(["\'])\/(?!\/)([^"\']*)\2/i',function($m)use($base){
   $path='/'.$m[3];
   if($path===$base||str_starts_with($path,$base.'/'))return $m[0];
   return $m[1].'='.$m[2].$base.$path.$m[2];
  },$html);
 });
},0);
add_action('wp_head',function(){echo '<script>window.brHome='.wp_json_encode(br_home_path()).';</script>';},1);
add_action('wp_enqueue_scripts',function(){
 $dir=get_stylesheet_directory();$uri=get_stylesheet_directory_uri();
 wp_enqueue_style('br-lightbox',$uri.'/lightbox.css',[],filemtime($dir.'/lightbox.css'));
 wp_enqueue_script('br-lightbox',$uri.'/lightbox.js',[],filemtime($dir.'/lightbox.js'),true);
},101);
// Security hardening: hide the user list and author archives from visitors (stops username discovery for login attacks),
// turn off XML-RPC (not used; a common brute-force target) and drop the WordPress version from the page source.
add_filter('rest_endpoints',function($endpoints){
 if(!is_user_logged_in())foreach(array_keys($endpoints) as $route)if(str_starts_with($route,'/wp/v2/users'))unset($endpoints[$route]);
 return $endpoints;
});
add_action('template_redirect',function(){if(is_author()||(isset($_GET['author'])&&!is_admin())){wp_safe_redirect(home_url('/'),301);exit;}},1);
add_filter('xmlrpc_enabled','__return_false');
add_filter('wp_headers',function($h){unset($h['X-Pingback']);return $h;});
remove_action('wp_head','wp_generator');
add_filter('the_generator','__return_empty_string');
