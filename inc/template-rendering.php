<?php

namespace Waboot\inc;

use Waboot\inc\core\mvc\HTMLView;
use function Waboot\inc\core\Waboot;/**
 * Display the content navigation
 *
 * @param string $nav_id (you can use 'nav-below' or 'nav-above')
 * @param bool $show_pagination
 * @param bool $query
 * @param bool $current_page
 * @param string $paged_var_name You can supply different paged var name for multiple pagination. The name must be previously registered with add_rewrite_tag()
 *@throws \Exception
 *
 */
function renderPostNavigation($nav_id, $show_pagination = true, $query = false, $current_page = false, $paged_var_name = 'paged'){
    //Setting up the query
    if(!$query){
        global $wp_query;
        $query = $wp_query;
    }else{
        if(!$query instanceof \WP_Query){
            throw new \Exception("Invalid query provided for post_navigation $nav_id");
        }
    }

    /* Sul singolo la navigazione e' precedente/successivo, non la paginazione. Prima $show_pagination
       veniva messo a false e la guardia qui sotto usciva subito: il ramo is_single() di
       pagination.php non e' mai stato raggiungibile. */
    $isSingularPost = is_singular() && !is_home() && !is_archive() && !is_search();

    if($isSingularPost){
        if(!get_previous_post() && !get_next_post()){ return; }
        $show_pagination = false;
        $can_display_pagination = false;
    }elseif(is_home() || is_archive() || is_search()){
        $show_pagination = true;
        $can_display_pagination = $query->max_num_pages > 1;
    }else{
        $show_pagination = false;
        $can_display_pagination = true;
    }

    $show_pagination = apply_filters('waboot/layout/post_navigation/display_pagination_flag',$show_pagination,$nav_id);

    if(!$isSingularPost && (!$show_pagination || !$can_display_pagination)){ return; }

    if($can_display_pagination && $show_pagination){
        $big = 999999999; // need an unlikely integer
        if($paged_var_name !== 'paged'){
            $base =  add_query_arg([
                $paged_var_name => "%#%"
            ]);
            $base = home_url().$base;
        }else{
            $base =  str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) );
        }
        if($current_page === false){
            $current_page = 1;
            if($paged_var_name !== 'paged' && isset($_GET[$paged_var_name])){
                $current_page = (int) $_GET[$paged_var_name];
            }else{
                $current_page = max(1, (int) get_query_var('paged'));
            }
        }
        $paginate = paginate_links([
            'base' => $base,
            'format' => '?'.$paged_var_name.'=%#%',
            'current' => $current_page,
            'total' => $query->max_num_pages,
            'prev_text' => '<span aria-hidden="true">&larr;</span> '.__('Precedente', LANG_TEXTDOMAIN),
            'next_text' => __('Successivo', LANG_TEXTDOMAIN).' <span aria-hidden="true">&rarr;</span>',
        ]);
        $paginate_array = explode("\n",$paginate);
        foreach($paginate_array as $k => $link){
            $paginate_array[$k] = '<li>' .$link. '</li>';
        }
        $pagination = implode("\n",$paginate_array);
    }else{
        $pagination = '';
    }

    Waboot()->renderView('templates/view-parts/pagination.php',[
        'nav_id' => $nav_id,
        'can_display_pagination' => $can_display_pagination,
        'show_pagination' => $show_pagination,
        'pagination' => $pagination,
        'max_num_pages' => $query->max_num_pages
    ],true);
}

/**
 * Display the post gallery
 *
 * @return bool|string
 */
function displayPostGallery() {
    $attachments_ids = [];
    $srcs = [];

    if ( function_exists( 'get_post_galleries' ) ) {
        $galleries = get_post_galleries( get_the_ID(), false );

        if ( empty( $galleries ) ) return false;

        /* Le gallerie a blocchi non espongono 'ids' ma 'src': senza questo ramo si finiva sempre
           sul ripiego per post_parent, che e' vuoto per le immagini caricate in libreria. */
        foreach ( $galleries as $gallery ) {
            if ( ! empty( $gallery['ids'] ) ) {
                $attachments_ids = array_merge( $attachments_ids, explode( ',', $gallery['ids'] ) );
            } elseif ( ! empty( $gallery['src'] ) ) {
                $srcs = array_merge( $srcs, (array) $gallery['src'] );
            }
        }

        if ( empty( $attachments_ids ) && empty( $srcs ) ) {
            $attachments_ids = get_posts( array(
                'fields'         => 'ids',
                'numberposts'    => 999,
                'order'          => 'ASC',
                'orderby'        => 'menu_order',
                'post_mime_type' => 'image',
                'post_parent'    => get_the_ID(),
                'post_type'      => 'attachment',
            ) );
        }
    } else {
        $pattern = get_shortcode_regex();
        preg_match( "/$pattern/s", get_the_content(), $match );
        $atts = shortcode_parse_atts( $match[3] ?? '' );

        if ( isset( $atts['ids'] ) ) {
            $attachments_ids = explode( ',', $atts['ids'] );
        } else {
            return false;
        }
    }

    foreach ( $srcs as $src ) {
        $id = attachment_url_to_postid( $src );
        if ( $id ) $attachments_ids[] = $id;
    }

    $attachments_ids = array_unique( array_filter( $attachments_ids ) );

    /* Niente immagini, niente contenitore: una region ARIA vuota viene comunque annunciata */
    if ( empty( $attachments_ids ) ) return false;

    echo '<div class="gallery-format-carousel" role="region" aria-label="' . esc_attr__('Galleria immagini', LANG_TEXTDOMAIN) . '">';
    foreach ( $attachments_ids as $attachment_id ) {
        $alt = trim( strip_tags( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) );
        printf( '<div>%s</div>', wp_get_attachment_image( $attachment_id, 'large', false, [ 'alt' => $alt ] ) );
    }
    echo '</div>';
}

/**
 * @param $areaId
 */
function renderWidgetArea($areaId){
    Waboot()->renderView('templates/view-parts/widget-area.php', ['areaId' => $areaId]);
}

/**
 * Template for comments and pingbacks.
 *
 * Used as a callback by wp_list_comments() for displaying the comments. (@see comments.php)
 */
function renderComment($comment, $args, $depth){
    $vars = [
        'additional_comment_class' => empty( $args['has_children'] ) ? '' : 'parent',
        'is_approved' => $comment->comment_approved  != '0',
        'has_avatar' => $args['avatar_size'] != '0',
        'avatar' => get_avatar( $comment, $args['avatar_size'] ),
        'comment' => $comment,
        'args' => $args,
        'depth' => $depth
    ];

    $template_file = 'templates/view-parts/single-comment.php';

    Waboot()->renderView($template_file,$vars);
}

/**
 * Renders a custom template inside <head> tags.
 * This behavior is activated by 'waboot/head/use_custom_head' filter (see: \Waboot\inc\site_head())
 */
function renderCustomHead(){
    $tpl = apply_filters('waboot/head/custom_head/tpl',null);
    if(!isset($tpl) || !locate_template($tpl)){
        wp_head();
    }
    $args = apply_filters('waboot/head/custom_head/args',[]);
    try{
        (new HTMLView($tpl))->display($args);
    }catch(\Exception $e){
        trigger_error($e->getMessage());
    }
}
