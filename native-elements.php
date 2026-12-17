<?php
defined('ABSPATH') || exit;

// Keep genuine Salient element settings and add only layout hooks absent from
// a handful of stock elements (for example Icon List and Image Comparison).
add_action('vc_after_init',function(){
 foreach(['vc_column','vc_column_inner','nectar_icon_list','nectar_icon_list_item','nectar_icon','image_with_animation','nectar_video_player_self_hosted','nectar_image_comparison','contact-form-7'] as $base){
  foreach(['br_class'=>'Roofing layout class','br_id'=>'Anchor ID'] as $name=>$label)vc_add_param($base,['type'=>'textfield','heading'=>$label,'param_name'=>$name,'group'=>'Extra']);
 }
 vc_add_param('image_with_animation',['type'=>'textfield','heading'=>'Caption for this image','param_name'=>'br_caption','group'=>'Extra']);
});
add_filter('vc_shortcode_output',function($output,$element,$atts){
 if(!empty($atts['br_caption'])){
  $caption='<p class="img-caption">'.esc_html(html_entity_decode($atts['br_caption'],ENT_QUOTES|ENT_HTML5,'UTF-8')).'</p>';
  if(preg_match('/<p class="img-caption">.*?<\/p>/s',$output))$output=preg_replace('/<p class="img-caption">.*?<\/p>/s',$caption,$output,1);
  else {$pos=strrpos($output,'</div>');if($pos!==false)$output=substr_replace($output,$caption,$pos,0);}
 }
 if(empty($atts['br_class']) && empty($atts['br_id']))return $output;
 $p=new WP_HTML_Tag_Processor($output);
 if($p->next_tag()){
  foreach(preg_split('/\s+/',trim($atts['br_class']??'')) as $class)if($class)$p->add_class(sanitize_html_class($class));
  if(!empty($atts['br_id']))$p->set_attribute('id',sanitize_html_class($atts['br_id']));
  if(str_contains($atts['br_class']??'','br-hero-video'))$p->set_attribute('aria-hidden','true');
 }
 return $p->get_updated_html();
},10,3);
add_filter('wpcf7_autop_or_not',function($autop){$form=WPCF7_ContactForm::get_current();return $form&&in_array((int)$form->id(),[(int)get_option('br_quote_form'),(int)get_option('br_contact_form')],true)?false:$autop;});
add_filter('vc_shortcode_set_template_vc_custom_heading',function(){return get_stylesheet_directory().'/native-heading.php';});
add_filter('wpcf7_skip_mail',function($skip,$form){
 return in_array((int)$form->id(),[(int)get_option('br_quote_form'),(int)get_option('br_contact_form')],true)?true:$skip;
},10,2);
add_action('wp_enqueue_scripts',function(){
 if(!br_is_reference_page())return;
 wp_enqueue_script('br-native',get_stylesheet_directory_uri().'/native.js',['jquery'],filemtime(get_stylesheet_directory().'/native.js'),true);
 // The comparison widget needs its own lightweight plugin, not the parent
 // theme's global page-layout script.
 if(is_front_page()){
  wp_enqueue_script('twentytwenty');
  wp_enqueue_style('twentytwenty');
 }
 wp_add_inline_script('br-native','window.brNativeForms='.wp_json_encode(['quote'=>(int)get_option('br_quote_form'),'contact'=>(int)get_option('br_contact_form')]).';','before');
},90);
