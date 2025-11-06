<?php
/**
 * The Header for our theme.
 *
 * Displays all of the <head> section and everything up till <div class="container">
 *
 * @package SKT Design Agency
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-WLHWQ8G');</script>
<!-- End Google Tag Manager -->
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="facebook-domain-verification" content="ww8w85hjs6vuawik56ywh6e82ut1cx" />
<link rel="profile" href="http://gmpg.org/xfn/11">
<?php if ( is_singular() && pings_open( get_queried_object() ) ) : ?>
 <link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
<?php endif; ?>
<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.1/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">
<!-- Facebook Pixel Code -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '242215119598175'); // Insert your pixel ID here.
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=242215119598175&ev=PageView&noscript=1"
/></noscript>
<!-- DO NOT MODIFY -->
<!-- End Facebook Pixel Code -->
<?php wp_head(); ?>
	
	


	<!-- CLIENGO -->
<script type="text/javascript">(function () {
    var ldk = document.createElement('script');
    ldk.type = 'text/javascript';
    ldk.async = true;
    ldk.src = 'https://s.cliengo.com/weboptimizer/55ad6173e4b053121e656257/5c59a080e4b0ddc4708a2f48.js';
    var s = document.getElementsByTagName('script')[0];
    s.parentNode.insertBefore(ldk, s);
})();</script>

	
<!-- Start of Async Callbell Code -->
<!--	
<script>
  if (!window.callbellSettings) {
    window.callbellSettings = {}
  }
  window.callbellSettings["uuid"] = "a7a08531-2fb9-46f8-921d-d1c3117fd747";
  window.callbellSettings["script_token"] = "fvcVNccy7oTbPxYbWNM95cps";
</script>
<script>
  (function(){var w=window;var d=document;var l=function(){var s=d.createElement('script');s.async=true;s.src='https://dash.callbell.eu/include/livechat/'+window.callbellSettings.script_token+'/'+window.callbellSettings.uuid+'.js';var x=d.getElementsByTagName('script')[0];x.parentNode.insertBefore(s,x);};w.addEventListener('load',l,false);})();
</script>
-->
<!-- End of Async Callbell Code -->

	
	
</head>

<body <?php body_class(''); ?>>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-WLHWQ8G"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
<div class="header">
  <div class="header-inner">
    <div class="logo"><?php skt_design_agency_the_site_logo(); ?> <a href="<?php echo esc_url( home_url('/') ); ?>"></a> </div>
    <!-- logo -->
    <div class="header-right">
      <div class="signin_wrap">
        <?php if( '' !== get_theme_mod('contact_no')){ ?>
		  <span class="mail"><i class="fa fa-whatsapp" aria-hidden="true"></i> <a href="https://wa.me/5491153191011?text=Contacto%20desde%20site%20Genda">+54 9 11 5319-1011</a></span>
        <span class="phno"><i class="fas fa-mobile-alt"></i> <?php echo esc_attr( get_theme_mod('contact_no', '+01 23 456 7890', 'skt-design-agency' )); ?></span>
        <span class="mail"><i class="fa fa-paper-plane" aria-hidden="true"></i> <a href="mailto:contacto@genda.com.ar">contacto@genda.com.ar</a></span>
		<a class="listado-precios" href="listado-de-precios"><i class="fa fa-list"></i> Listado de Precios</a>
        <?php } ?>
      </div>
      <!--end signin_wrap-->
      
      <div class="clear"></div>
      <div class="toggle"> <a class="toggleMenu" href="<?php echo esc_url('#');?>">
        <?php esc_attr_e('Menu','skt-design-agency'); ?>
        </a> </div>
      <!-- toggle -->
      <div class="nav">
        <?php wp_nav_menu( array( 'theme_location' => 'primary') ); ?>
      </div>
      <!-- nav -->
      <div class="clear"></div>
    </div>
    <div class="clear"></div>
  </div>
  <!-- header-inner --> 
</div>
<!-- header -->
<?php if (is_front_page() && !is_home()) { ?> 
<!-- Slider Section -->
<?php for($sld=7; $sld<10; $sld++) { ?>
<?php if( get_theme_mod('page-setting'.$sld)) { ?>
<?php $slidequery = new WP_query('page_id='.get_theme_mod('page-setting'.$sld,true)); ?>
<?php while( $slidequery->have_posts() ) : $slidequery->the_post();
$image = wp_get_attachment_url( get_post_thumbnail_id($post->ID));
$img_arr[] = $image;
$id_arr[] = $post->ID;
endwhile;
}
}
?>
<?php if(is_front_page()): ?>

<?php echo get_masterslider (1); ?>

<?php endif; ?>

<?php if(!empty($id_arr)){ ?>
<section id="slider-main" <?php if( get_theme_mod( 'hide_slides' ) != '') { ?> class="none"<?php } ?>>
<div id="slider" class="nivoSlider">
	<?php 
	$i=1;
	foreach($img_arr as $url){ ?>
    <img src="<?php echo esc_url($url); ?>" title="#slidecaption<?php echo $i; ?>" />
    <?php $i++; }  ?>
</div>   
<?php 
$i=1;
foreach($id_arr as $id){ 
$title = get_the_title( $id ); 
$post = get_post($id); 
$content = apply_filters('the_content', substr(strip_tags($post->post_content), 0, 150)); 
?>                 
<div id="slidecaption<?php echo $i; ?>" class="nivo-html-caption">
<div class="slide_info">
<h2><?php echo $title; ?></h2>
<?php echo $content; ?>
<a class="sldbutton" href="<?php the_permalink(); ?>"><?php esc_attr_e('Read More', 'skt-design-agency');?></a>
</div>
</div>      
<?php $i++; } ?>       
<div class="clear"></div>        
</section>
<?php } else { ?>
<?php if ( current_user_can( 'edit_theme_options' ) ) { ?>
<section id="slider-main" <?php if( get_theme_mod( 'hide_slides' ) != '') { ?> class="none"<?php } ?>>
<div class="infomessage"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/images/slide-info.jpg" /></div>
</section>
<?php } ?>
<?php } ?>
<!-- Slider Section -->
<div class="clear"></div>
<?php wp_reset_postdata(); ?>
<?php if( get_theme_mod( 'hide_about' ) == '') { ?>
<div id="wrapTwo">
  <div class="container">
    <div class="wrap_two">
      <?php 
    if( get_theme_mod('aboutpage-setting')) { 
    $queryabout = new WP_query('page_id='.get_theme_mod('aboutpage-setting' ,true)); 
    while( $queryabout->have_posts() ) : $queryabout->the_post();
    ?>
      <h2 class="section_title">
        <?php the_title(); ?>
        <span></span></h2>
      <?php the_content(); ?>
      <?php endwhile; } else { ?>
      <?php if ( current_user_can( 'edit_theme_options' ) ) { ?>
	  <div class="infomessageabout"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/images/info-about-us.jpg" /></div>
      <?php
    }
    ?>
    <?php
    }
    ?>
    </div>
    <!-- .wrap_two-->
    <div class="clear"></div>
  </div>
  <!-- .container --> 
</div>
<?php } ?>
<?php wp_reset_postdata(); ?>
<?php if( get_theme_mod( 'hide_page_box' ) == '') { ?>
<div id="wrapOne">
  <div class="container">
    <div class="services-wrap">
       <?php
$pages = array();
for ( $count = 1; $count <= 3; $count++ ) {
	$mod = get_theme_mod( 'page-setting' . $count );
	if ( 'page-none-selected' != $mod ) {
		$pages[] = $mod;
	}
}
$filterArray = array_filter($pages);
if(count($filterArray) == 0){ ?>
<?php if ( current_user_can( 'edit_theme_options' ) ) { ?>
<div class="infomessageabout"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/images/info-featured-box.jpg" /></div>
<?php } ?>
<?php 	
}else{

$filled_array=array_filter($pages);
	
$args = array(
	'posts_per_page' => 3,
	'post_type' => 'page',
	'post__in' => $pages,
	'orderby' => 'post__in'
);
$query = new WP_Query( $args );
if ( $query->have_posts() ) :
	$count = 1;
	while ( $query->have_posts() ) : $query->the_post();
	?>
	<div class="one_third_page <?php if($count%3==0) { ?>last_column<?php } ?>"> <a href="<?php the_permalink(); ?>">
        <?php if(has_post_thumbnail()){ the_post_thumbnail(); } ?>
        <h4>
          <?php the_title(); ?>
        </h4>
        </a>
        <p><?php the_excerpt(); ?></p>
      </div>
        <?php if($count == 0) { ?>
        <div class="clear"></div>
        <?php } ?>
	<?php
	$count++;
	endwhile;
 endif;
}
 
?>
    </div>
    <!-- .services-wrap-->
    <div class="clear"></div>
  </div>
  <!-- .container --> 
</div>
<?php } ?>
<?php wp_reset_postdata(); ?>
<div class="clear"></div>
<?php if( get_theme_mod( 'hide_why_choose' ) == '') { ?>
<section>
  <div class="container">
       
      <div class="whychooseus">
        <?php
$choosepages = array();
for ( $mcount = 1; $mcount <= 3; $mcount++ ) {
	$imod = get_theme_mod( 'box-setting' . $mcount );
	if ( 'page-none-selected' != $imod ) {
		$choosepages[] = $imod;
	}
}
$filterArray = array_filter($choosepages);
if(count($filterArray) == 0){ ?>
<?php if ( current_user_can( 'edit_theme_options' ) ) { ?>
<div class="infomessageabout"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/images/info-why-choose.jpg" /></div>
<?php } ?>
<?php 	
}else{
?>
<h2 class="section_title"><?php esc_attr_e('Why Choose Us','skt-design-agency');?><span></span></h2>
<?php 
$filled_array=array_filter($choosepages);
$classNo = count($filled_array);	
	
$args = array(
	'posts_per_page' => 3,
	'post_type' => 'page',
	'post__in' => $choosepages,
	'orderby' => 'post__in'
);
$threeboxquery = new WP_Query( $args );
if ( $threeboxquery->have_posts() ) :
	$tbx = 1;
	while ( $threeboxquery->have_posts() ) : $threeboxquery->the_post();
	?>
	<div class="threebox <?php if($tbx%3==0) { ?>last<?php } ?>">
        <a href="<?php the_permalink(); ?>">
          <?php if(has_post_thumbnail()){?>
          <div class="chooseus-image">
             <?php if(has_post_thumbnail()){ the_post_thumbnail(); } ?>
          </div>
          <?php } ?>
          <h4>
            <?php the_title(); ?>
          </h4>
          </a>
          <div class="chooseus-content"><?php the_excerpt(); ?></div>
          <a class="read-more" href="<?php the_permalink(); ?>">
          <?php esc_attr_e('Read More','skt-design-agency');?>
          </a> </div>
        <?php if($tbx == 0) { ?>
        <div class="clear"></div>
        <?php } ?>
	<?php
	$tbx++;
	endwhile;
 endif;
}
 
?>
      </div>
    <!-- middle-align -->
    <div class="clear"></div>
  </div>
  <!-- container --> 
</section>
<?php } ?>
<div class="clear"></div>


<?php } ?>