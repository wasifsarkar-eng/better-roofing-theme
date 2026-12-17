<?php
// Customer reviews: stored as a private post type, synced from Google (Places API)
// and Facebook (Graph API) on a schedule, and shown by the [br_reviews] builder element.
defined('ABSPATH') || exit;

const BR_REVIEWS_OPTION='br_reviews_settings';
const BR_REVIEWS_STATUS='br_reviews_status';
const BR_REVIEWS_EVENT='br_reviews_sync';

function br_reviews_settings(){
 return wp_parse_args(get_option(BR_REVIEWS_OPTION,[]),[
  'google_api_key'=>'','google_place_id'=>'','google_query'=>'A Better Roofing LLC, 3624 Del Prado Blvd S, Cape Coral, FL 33904',
  'google_rating'=>'4.8','google_count'=>'35',
  'google_reviews_url'=>'https://www.google.com/search?q=A+Better+Roofing+LLC+Cape+Coral#lrd=0x88db4772050a7d49:0x6b8e1d1ca4555f61,1,,,,',
  'google_write_url'=>'https://www.google.com/search?q=A+Better+Roofing+LLC+Cape+Coral#lrd=0x88db4772050a7d49:0x6b8e1d1ca4555f61,3,,,,',
  'facebook_page_id'=>'100095557143780','facebook_token'=>'','facebook_count'=>'3',
  'facebook_url'=>'https://www.facebook.com/people/A-Better-Roofing-LLC/100095557143780/?sk=reviews',
  'min_rating'=>'4',
 ]);
}

// ---------------------------------------------------------------- data model
add_action('init',function(){
 register_post_type('br_review',[
  'labels'=>['name'=>'Reviews','singular_name'=>'Review','add_new_item'=>'Add review','edit_item'=>'Edit review','menu_name'=>'Reviews','all_items'=>'All reviews'],
  'public'=>false,'show_ui'=>true,'show_in_menu'=>true,'menu_icon'=>'dashicons-star-filled','menu_position'=>25,
  'supports'=>['title','editor'],'capability_type'=>'post','map_meta_cap'=>true,
 ]);
});
function br_review_meta($id){
 return ['source'=>get_post_meta($id,'_br_source',true)?:'google','rating'=>(int)get_post_meta($id,'_br_rating',true),'avatar'=>get_post_meta($id,'_br_avatar',true),'link'=>get_post_meta($id,'_br_link',true),'hidden'=>(bool)get_post_meta($id,'_br_hidden',true),'external_id'=>get_post_meta($id,'_br_external_id',true),'origin'=>get_post_meta($id,'_br_origin',true)?:'manual'];
}
add_action('add_meta_boxes',function(){add_meta_box('br_review_details','Review details','br_review_details_box','br_review','side','high');});
function br_review_details_box($post){
 $m=br_review_meta($post->ID);wp_nonce_field('br_review_save','br_review_nonce');
 echo '<p><label>Source<br><select name="br_source" style="width:100%"><option value="google"'.selected($m['source'],'google',false).'>Google</option><option value="facebook"'.selected($m['source'],'facebook',false).'>Facebook</option></select></label></p>';
 echo '<p><label>Rating<br><select name="br_rating" style="width:100%">';
 foreach([5,4,3,2,1,0] as $r)echo '<option value="'.$r.'"'.selected($m['rating'],$r,false).'>'.($r?$r.' stars':'Facebook “recommends” (no stars)').'</option>';
 echo '</select></label></p>';
 echo '<p><label>Reviewer photo URL<br><input type="url" name="br_avatar" value="'.esc_attr($m['avatar']).'" style="width:100%"></label></p>';
 echo '<p><label>Link to review<br><input type="url" name="br_link" value="'.esc_attr($m['link']).'" style="width:100%"></label></p>';
 echo '<p><label><input type="checkbox" name="br_hidden" value="1"'.checked($m['hidden'],true,false).'> Hide on website</label></p>';
 echo '<p class="description">The title is the reviewer’s name, the editor holds the review text and the publish date is the review date.'.($m['origin']==='api'?' This review is updated by the automatic sync.':'').'</p>';
}
add_action('save_post_br_review',function($id){
 if(!isset($_POST['br_review_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['br_review_nonce'])),'br_review_save')||!current_user_can('edit_post',$id)||wp_is_post_autosave($id))return;
 update_post_meta($id,'_br_source',in_array($_POST['br_source']??'',['google','facebook'],true)?$_POST['br_source']:'google');
 update_post_meta($id,'_br_rating',max(0,min(5,(int)($_POST['br_rating']??5))));
 update_post_meta($id,'_br_avatar',esc_url_raw(wp_unslash($_POST['br_avatar']??'')));
 update_post_meta($id,'_br_link',esc_url_raw(wp_unslash($_POST['br_link']??'')));
 update_post_meta($id,'_br_hidden',empty($_POST['br_hidden'])?'':'1');
});
add_filter('manage_br_review_posts_columns',function($c){return ['cb'=>$c['cb'],'title'=>'Reviewer','br_source'=>'Source','br_rating'=>'Rating','br_visible'=>'On website','date'=>'Review date'];});
add_action('manage_br_review_posts_custom_column',function($col,$id){
 $m=br_review_meta($id);
 if($col==='br_source')echo $m['source']==='facebook'?'Facebook':'Google';
 if($col==='br_rating')echo $m['rating']?str_repeat('★',$m['rating']).str_repeat('☆',5-$m['rating']):'Recommends';
 if($col==='br_visible')echo br_review_is_visible($id,$m)?'Yes':'No';
},10,2);

function br_review_is_visible($id,$m=null){
 $m=$m??br_review_meta($id);$min=(int)br_reviews_settings()['min_rating'];
 return !$m['hidden']&&get_post_status($id)==='publish'&&($m['rating']===0?$m['source']==='facebook':$m['rating']>=$min)&&trim((string)get_post_field('post_content',$id))!=='';
}

// ---------------------------------------------------------------- sync
add_action('init',function(){if(!wp_next_scheduled(BR_REVIEWS_EVENT))wp_schedule_event(time()+300,'twicedaily',BR_REVIEWS_EVENT);});
add_action(BR_REVIEWS_EVENT,'br_reviews_sync');

function br_reviews_upsert($source,array $r){
 $found=get_posts(['post_type'=>'br_review','post_status'=>'any','numberposts'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_br_external_id','value'=>$r['external_id']]]]);
 if(!$found){ // a hand-entered copy of the same review: same source and reviewer name
  foreach(get_posts(['post_type'=>'br_review','post_status'=>'any','numberposts'=>-1,'title'=>$r['author']]) as $p)if(br_review_meta($p->ID)['source']===$source&&br_review_meta($p->ID)['origin']!=='api'){$found=[$p->ID];break;}
 }
 $post=['post_type'=>'br_review','post_title'=>$r['author'],'post_content'=>$r['text'],'post_date_gmt'=>gmdate('Y-m-d H:i:s',$r['time']),'post_date'=>get_date_from_gmt(gmdate('Y-m-d H:i:s',$r['time']))];
 if($found){$post['ID']=$found[0];$id=wp_update_post($post,true);}else{$post['post_status']='publish';$id=wp_insert_post($post,true);}
 if(is_wp_error($id))return false;
 foreach(['_br_source'=>$source,'_br_rating'=>$r['rating'],'_br_avatar'=>$r['avatar'],'_br_link'=>$r['link'],'_br_external_id'=>$r['external_id'],'_br_origin'=>'api','_br_fetched'=>time()] as $k=>$v)update_post_meta($id,$k,$v);
 return $found?'updated':'added';
}
function br_reviews_http($response){
 if(is_wp_error($response))throw new RuntimeException($response->get_error_message());
 $body=json_decode(wp_remote_retrieve_body($response),true);$code=wp_remote_retrieve_response_code($response);
 if($code>=300)throw new RuntimeException('HTTP '.$code.': '.($body['error']['message']??wp_remote_retrieve_response_message($response)));
 return is_array($body)?$body:[];
}
function br_reviews_sync_google(array &$s){
 if(!$s['google_api_key'])return 'Skipped — no Google API key.';
 $headers=['X-Goog-Api-Key'=>$s['google_api_key']];
 if(!$s['google_place_id']){
  $found=br_reviews_http(wp_remote_post('https://places.googleapis.com/v1/places:searchText',['timeout'=>15,'headers'=>$headers+['Content-Type'=>'application/json','X-Goog-FieldMask'=>'places.id,places.displayName'],'body'=>wp_json_encode(['textQuery'=>$s['google_query']])]));
  foreach($found['places']??[] as $place)if(stripos($place['displayName']['text']??'','Better Roofing')!==false){$s['google_place_id']=$place['id'];break;}
  if(!$s['google_place_id'])throw new RuntimeException('Google listing not found for “'.$s['google_query'].'”.');
 }
 $place=br_reviews_http(wp_remote_get('https://places.googleapis.com/v1/places/'.rawurlencode($s['google_place_id']).'?languageCode=en',['timeout'=>15,'headers'=>$headers+['X-Goog-FieldMask'=>'id,rating,userRatingCount,googleMapsUri,reviews']]));
 if(isset($place['rating']))$s['google_rating']=number_format((float)$place['rating'],1);
 if(isset($place['userRatingCount']))$s['google_count']=(string)(int)$place['userRatingCount'];
 $s['google_reviews_url']='https://search.google.com/local/reviews?placeid='.rawurlencode($s['google_place_id']);
 $s['google_write_url']='https://search.google.com/local/writereview?placeid='.rawurlencode($s['google_place_id']);
 $counts=['added'=>0,'updated'=>0];
 foreach($place['reviews']??[] as $rev){
  $text=trim($rev['originalText']['text']??$rev['text']['text']??'');if($text==='')continue;
  $result=br_reviews_upsert('google',['external_id'=>$rev['name'],'author'=>$rev['authorAttribution']['displayName']??'Google user','text'=>$text,'rating'=>(int)($rev['rating']??0),'time'=>strtotime($rev['publishTime']??'now'),'avatar'=>$rev['authorAttribution']['photoUri']??'','link'=>$rev['googleMapsUri']??($place['googleMapsUri']??'')]);
  if($result)$counts[$result]++;
 }
 // Google Maps Platform terms limit how long Places content may be cached: retire API reviews not returned for 30 days.
 foreach(get_posts(['post_type'=>'br_review','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_br_origin','value'=>'api'],['key'=>'_br_source','value'=>'google'],['key'=>'_br_fetched','value'=>time()-30*DAY_IN_SECONDS,'compare'=>'<','type'=>'NUMERIC']]]) as $old)wp_update_post(['ID'=>$old,'post_status'=>'draft']);
 return sprintf('Google: %s★ from %s reviews; %d new, %d updated.',$s['google_rating'],$s['google_count'],$counts['added'],$counts['updated']);
}
function br_reviews_sync_facebook(array &$s){
 if(!$s['facebook_token']||!$s['facebook_page_id'])return 'Skipped — no Facebook Page access token.';
 $base='https://graph.facebook.com/v21.0/'.rawurlencode($s['facebook_page_id']);$token=['access_token'=>$s['facebook_token']];
 $page=br_reviews_http(wp_remote_get(add_query_arg($token+['fields'=>'rating_count,overall_star_rating'],$base),['timeout'=>15]));
 if(isset($page['rating_count']))$s['facebook_count']=(string)(int)$page['rating_count'];
 $ratings=br_reviews_http(wp_remote_get(add_query_arg($token+['fields'=>'created_time,recommendation_type,rating,review_text,reviewer{name,picture.type(normal)},open_graph_story{id}','limit'=>50],$base.'/ratings'),['timeout'=>15]));
 $counts=['added'=>0,'updated'=>0];
 foreach($ratings['data']??[] as $rev){
  $text=trim($rev['review_text']??'');if($text===''||($rev['recommendation_type']??'positive')==='negative')continue;
  $name=$rev['reviewer']['name']??'Facebook user';$story=$rev['open_graph_story']['id']??'';
  $result=br_reviews_upsert('facebook',['external_id'=>$story?:'fb-'.md5($name.($rev['created_time']??'')),'author'=>$name,'text'=>$text,'rating'=>(int)($rev['rating']??0),'time'=>strtotime($rev['created_time']??'now'),'avatar'=>$rev['reviewer']['picture']['data']['url']??'','link'=>$story?'https://www.facebook.com/'.$story:$s['facebook_url']]);
  if($result)$counts[$result]++;
 }
 return sprintf('Facebook: %s recommendations; %d new, %d updated.',$s['facebook_count'],$counts['added'],$counts['updated']);
}
function br_reviews_sync(){
 $s=br_reviews_settings();$log=[];
 foreach(['br_reviews_sync_google','br_reviews_sync_facebook'] as $fn){try{$log[]=$fn($s);}catch(Throwable $e){$log[]=($fn==='br_reviews_sync_google'?'Google':'Facebook').' error: '.$e->getMessage();}}
 update_option(BR_REVIEWS_OPTION,$s,false);update_option(BR_REVIEWS_STATUS,['time'=>time(),'log'=>$log],false);
 return $log;
}

// ---------------------------------------------------------------- admin settings
add_action('admin_menu',function(){add_submenu_page('edit.php?post_type=br_review','Review sync','Sync settings','manage_options','br-reviews-sync','br_reviews_settings_page');});
add_action('admin_init',function(){register_setting('br_reviews','br_reviews_settings',['sanitize_callback'=>'br_reviews_sanitize']);});
function br_reviews_sanitize($in){
 $s=br_reviews_settings();$in=is_array($in)?wp_unslash($in):[];
 foreach(['google_api_key','google_place_id','google_query','facebook_page_id','facebook_token','google_rating','google_count','facebook_count','min_rating'] as $k)if(isset($in[$k]))$s[$k]=sanitize_text_field($in[$k]);
 foreach(['google_reviews_url','google_write_url','facebook_url'] as $k)if(isset($in[$k]))$s[$k]=esc_url_raw($in[$k]);
 return $s;
}
add_action('admin_post_br_reviews_sync',function(){
 if(!current_user_can('manage_options'))wp_die('Not allowed.');check_admin_referer('br_reviews_sync_now');
 br_reviews_sync();wp_safe_redirect(admin_url('edit.php?post_type=br_review&page=br-reviews-sync&synced=1'));exit;
});
function br_reviews_settings_page(){
 $s=br_reviews_settings();$st=get_option(BR_REVIEWS_STATUS,[]);
 $field=function($k,$label,$help='',$type='text')use($s){echo '<tr><th scope="row"><label for="br-'.$k.'">'.esc_html($label).'</label></th><td><input class="regular-text" type="'.$type.'" id="br-'.$k.'" name="br_reviews_settings['.$k.']" value="'.esc_attr($s[$k]).'" autocomplete="off">'.($help?'<p class="description">'.$help.'</p>':'').'</td></tr>';};
 echo '<div class="wrap"><h1>Review sync</h1>';
 if(isset($_GET['synced']))echo '<div class="notice notice-success"><p>Sync finished.</p></div>';
 echo '<p>New Google and Facebook reviews are imported automatically twice a day. Reviews below the minimum rating are kept in the admin but not shown on the website. You can also add, edit or hide reviews under <a href="'.esc_url(admin_url('edit.php?post_type=br_review')).'">All reviews</a>.</p>';
 echo '<h2>Last sync</h2><p>'.(!empty($st['time'])?esc_html(wp_date('F j, Y g:i a',$st['time'])).'<br>'.implode('<br>',array_map('esc_html',$st['log']??[])):'Not run yet.').'</p>';
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="br_reviews_sync">';wp_nonce_field('br_reviews_sync_now');submit_button('Sync now','secondary','submit',false);echo '</form>';
 echo '<form method="post" action="options.php">';settings_fields('br_reviews');
 echo '<h2>Google</h2><p class="description">Create an API key in Google Cloud with <strong>Places API (New)</strong> enabled and restricted to that API. Google returns up to 5 reviews per sync; new ones are added as they appear.</p><table class="form-table">';
 $field('google_api_key','Places API key','','password');$field('google_place_id','Place ID','Found automatically from the search text on the first sync.');$field('google_query','Search text for the listing');
 $field('google_rating','Star rating','Updated by the sync; edit by hand if you are not using the API.');$field('google_count','Number of reviews','Updated by the sync.');
 $field('google_reviews_url','“Read all reviews” link','','url');$field('google_write_url','“Write a review” link','','url');
 echo '</table><h2>Facebook</h2><p class="description">Needs a long-lived <strong>Page access token</strong> with the <code>pages_read_user_content</code> permission, generated by a Page admin in Meta for Developers.</p><table class="form-table">';
 $field('facebook_page_id','Page ID');$field('facebook_token','Page access token','','password');$field('facebook_count','Number of recommendations','Updated by the sync.');$field('facebook_url','Reviews page link','','url');
 echo '</table><h2>Display</h2><table class="form-table">';$field('min_rating','Minimum stars to show','Facebook recommendations without stars are always shown.','number');
 echo '</table>';submit_button();echo '</form></div>';
}

// ---------------------------------------------------------------- front end
add_action('vc_before_init',function(){
 vc_map(['name'=>'Customer Reviews','base'=>'br_reviews','category'=>'Better Roofing','icon'=>'icon-wpb-ui-separator','description'=>'Google and Facebook reviews, updated automatically','params'=>[
  ['type'=>'textfield','heading'=>'Eyebrow','param_name'=>'eyebrow','value'=>'Reviews'],
  ['type'=>'textfield','heading'=>'Heading','param_name'=>'heading','value'=>'What our customers say'],
  ['type'=>'textarea','heading'=>'Intro','param_name'=>'intro','value'=>''],
  ['type'=>'textfield','heading'=>'Reviews shown before “Show more”','param_name'=>'count','value'=>'6'],
  ['type'=>'dropdown','heading'=>'Sources','param_name'=>'source','value'=>['Google and Facebook'=>'all','Google only'=>'google','Facebook only'=>'facebook']],
 ]]);
});
function br_reviews_icon($source){
 return $source==='facebook'
  ?'<svg class="br-rv__logo" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1877F2"/><path fill="#fff" d="M13.4 19.5v-6.1h2.1l.3-2.4h-2.4V9.5c0-.7.2-1.2 1.2-1.2h1.3V6.2a17 17 0 0 0-1.9-.1c-1.9 0-3.1 1.1-3.1 3.2V11H8.8v2.4h2.1v6.1z"/></svg>'
  :'<svg class="br-rv__logo" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.8z"/><path fill="#34A853" d="M12 24c3.2 0 6-1.1 7.9-2.9l-3.9-3c-1.1.7-2.4 1.1-4 1.1-3.1 0-5.7-2.1-6.7-4.9h-4v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6h-4a12 12 0 0 0 0 10.8z"/><path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.3 6.6l4 3.1C6.3 6.9 8.9 4.8 12 4.8z"/></svg>';
}
function br_reviews_stars($rating){
 $o='<span class="br-rv__stars" role="img" aria-label="'.esc_attr($rating.' out of 5 stars').'">';
 for($i=1;$i<=5;$i++)$o.='<svg viewBox="0 0 24 24" aria-hidden="true" class="'.($i<=round($rating)?'on':'').'"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>';
 return $o.'</span>';
}
add_shortcode('br_reviews',function($atts){
 $a=shortcode_atts(['eyebrow'=>'Reviews','heading'=>'What our customers say','intro'=>'','count'=>6,'source'=>'all'],$atts,'br_reviews');$s=br_reviews_settings();
 $q=['post_type'=>'br_review','post_status'=>'publish','numberposts'=>60,'orderby'=>'date','order'=>'DESC'];
 if(in_array($a['source'],['google','facebook'],true))$q['meta_query']=[['key'=>'_br_source','value'=>$a['source']]];
 $reviews=array_values(array_filter(get_posts($q),fn($p)=>br_review_is_visible($p->ID)));
 wp_enqueue_style('br-reviews',get_stylesheet_directory_uri().'/reviews.css',[],filemtime(get_stylesheet_directory().'/reviews.css'));
 wp_enqueue_script('br-reviews',get_stylesheet_directory_uri().'/reviews.js',[],filemtime(get_stylesheet_directory().'/reviews.js'),true);
 $o='<div class="br-rv"><div class="br-rv__head"><div><span class="eyebrow">'.esc_html($a['eyebrow']).'</span><h2 class="br-rv__title">'.esc_html($a['heading']).'</h2>'.($a['intro']?'<p class="br-rv__intro">'.esc_html($a['intro']).'</p>':'').'</div><div class="br-rv__badges">';
 if($a['source']!=='facebook')$o.='<a class="br-rv__badge" href="'.esc_url($s['google_reviews_url']).'" target="_blank" rel="noopener">'.br_reviews_icon('google').'<span><b>'.esc_html($s['google_rating']).'</b>'.br_reviews_stars((float)$s['google_rating']).'<small>'.esc_html($s['google_count']).' Google reviews</small></span></a>';
 if($a['source']!=='google')$o.='<a class="br-rv__badge" href="'.esc_url($s['facebook_url']).'" target="_blank" rel="noopener">'.br_reviews_icon('facebook').'<span><b>Recommended</b><small>'.esc_html($s['facebook_count']).' Facebook recommendations</small></span></a>';
 $o.='</div></div><ul class="br-rv__grid" tabindex="0" aria-label="Customer reviews">';
 foreach($reviews as $i=>$p){
  $m=br_review_meta($p->ID);$name=$p->post_title;$initial=function_exists('mb_substr')?mb_strtoupper(mb_substr($name,0,1)):strtoupper(substr($name,0,1));
  // The initial shows until the photo loads, and stays if it fails.
  $avatar='<span class="br-rv__avatar br-rv__avatar--initial" aria-hidden="true">'.esc_html($initial).($m['avatar']?'<img src="'.esc_url($m['avatar']).'" alt="" width="44" height="44" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">':'').'</span>';
  $when=sprintf('%s ago',human_time_diff(get_post_time('U',true,$p),time()));
  $o.='<li class="br-rv__card"'.($i>=(int)$a['count']?' hidden data-more':'').'><div class="br-rv__who">'.$avatar.'<div><b>'.esc_html($name).'</b><small>'.esc_html($when).'</small></div>'.br_reviews_icon($m['source']).'</div>';
  $o.=$m['rating']?br_reviews_stars($m['rating']):'<span class="br-rv__rec">Recommends A Better Roofing</span>';
  $o.='<blockquote class="br-rv__text" data-clamp><p>'.nl2br(esc_html(trim($p->post_content))).'</p></blockquote><button type="button" class="br-rv__toggle" hidden aria-expanded="false">Read more</button>';
  if($m['link'])$o.='<a class="br-rv__src" href="'.esc_url($m['link']).'" target="_blank" rel="noopener">View on '.($m['source']==='facebook'?'Facebook':'Google').'</a>';
  $o.='</li>';
 }
 $o.='</ul>';
 if(count($reviews)>1)$o.='<div class="br-rv__nav"><button type="button" class="br-rv__arrow" data-dir="-1" aria-label="Previous review"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button><span class="br-rv__count" aria-live="polite"></span><button type="button" class="br-rv__arrow" data-dir="1" aria-label="Next review"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button></div>';
 $o.='<div class="br-rv__actions">';
 if(count($reviews)>(int)$a['count'])$o.='<button type="button" class="btn br-rv__more">Show more reviews</button>';
 if($a['source']!=='facebook')$o.='<a class="btn btn--primary" href="'.esc_url($s['google_write_url']).'" target="_blank" rel="noopener">Review us on Google</a><a class="btn br-rv__ghost" href="'.esc_url($s['google_reviews_url']).'" target="_blank" rel="noopener">Read all Google reviews</a>';
 if($a['source']!=='google')$o.='<a class="btn br-rv__ghost" href="'.esc_url($s['facebook_url']).'" target="_blank" rel="noopener">Facebook reviews</a>';
 return $o.'</div></div>';
});
