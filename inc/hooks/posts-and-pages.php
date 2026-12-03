<?php

namespace Waboot\inc\hooks;

use Waboot\inc\core\utils\Utilities;
use function Waboot\inc\getArchivePageTitle;
use function Waboot\inc\getIndexPageTitle;
use function Waboot\inc\getTheTermsListHierarchical;
use function Waboot\inc\core\Waboot;

add_action('waboot/layout/title',__NAMESPACE__."\\displayTitle");
add_action('waboot/layout/title/after',__NAMESPACE__."\\displayTaxonomyDescription",20);

/* Intestazione dell'articolo: contesto sopra la lettura. Prima data, autore e categorie stavano
   solo in fondo, dopo il contenuto, dove nessuno li cerca. */
add_action('waboot/article/header',__NAMESPACE__."\\articleListMetaStart",5);
add_action('waboot/article/header',__NAMESPACE__."\\displayPostCategories",10);
add_action('waboot/article/header',__NAMESPACE__."\\displayPostDate",20);
add_action('waboot/article/header',__NAMESPACE__."\\displayReadingTime",30);
add_action('waboot/article/header',__NAMESPACE__."\\displayPostAuthor",40);
add_action('waboot/article/header',__NAMESPACE__."\\articleListMetaEnd",9999);

//Article Footer:
add_action('waboot/article/footer',__NAMESPACE__."\\articleFooterWrapperStart",10);
add_action('waboot/article/footer',__NAMESPACE__."\\displayPostTags",50);
add_action('waboot/article/footer',__NAMESPACE__."\\displayPostCommentLink",60);
add_action('waboot/article/footer',__NAMESPACE__."\\articleFooterWrapperEnd",9999);

/* Elenco: prima queste due azioni non avevano alcun callback, quindi nelle card non compariva
   nessun metadato. Sopra il titolo la riga di contesto, sotto la firma. */
add_action('waboot/article/list/header',__NAMESPACE__."\\articleListMetaStart",5);
add_action('waboot/article/list/header',__NAMESPACE__."\\displayStickyLabel",8);
add_action('waboot/article/list/header',__NAMESPACE__."\\displayPostCategories",10);
add_action('waboot/article/list/header',__NAMESPACE__."\\displayPostDate",20);
add_action('waboot/article/list/header',__NAMESPACE__."\\displayReadingTime",30);
add_action('waboot/article/list/header',__NAMESPACE__."\\articleListMetaEnd",9999);

add_action('waboot/article/list/footer',__NAMESPACE__."\\articleListBylineStart",5);
add_action('waboot/article/list/footer',__NAMESPACE__."\\displayPostAuthor",10);
add_action('waboot/article/list/footer',__NAMESPACE__."\\displayCommentCount",20);
add_action('waboot/article/list/footer',__NAMESPACE__."\\articleListBylineEnd",9999);

function articleListMetaStart(){ echo '<div class="article__meta">'; }

/* WordPress porta in cima i post in evidenza solo nella prima pagina dell'elenco principale:
   altrove is_sticky() e' vera ma il post non e' in apertura, e l'etichetta mentirebbe. */
function displayStickyLabel(): void
{
    if (!is_sticky() || !is_home() || is_paged()) {
        return;
    }
    printf('<span class="sticky-label">%s</span>', esc_html__('In evidenza', LANG_TEXTDOMAIN));
}
function articleListMetaEnd(){ echo '</div>'; }
function articleListBylineStart(){ echo '<div class="article__byline">'; }
function articleListBylineEnd(){ echo '</div>'; }

/**
 * Minuti di lettura stimati.
 *
 * str_word_count() non e' affidabile sul testo accentato: conta "perche'" come due parole. Si divide
 * sugli spazi con il modificatore unicode.
 */
function getReadingTime($postId = null): int
{
    $postId = $postId ?? get_the_ID();
    $text = strip_tags(strip_shortcodes(get_post_field('post_content', $postId)));
    $words = \count(array_filter(preg_split('/\s+/u', trim($text)) ?: []));
    $wpm = (int) apply_filters('waboot/reading_time/words_per_minute', 200);

    return max(1, (int) ceil($words / max(1, $wpm)));
}

function displayReadingTime(): void
{
    $minutes = getReadingTime();
    printf(
        '<span class="reading-time">%s</span>',
        esc_html(sprintf(
            /* translators: %d: minuti di lettura stimati */
            _n('%d minuto di lettura', '%d minuti di lettura', $minutes, LANG_TEXTDOMAIN),
            $minutes
        ))
    );
}

function displayCommentCount(): void
{
    $count = (int) get_comments_number();
    if ($count === 0) {
        return;
    }
    printf(
        '<span class="comment-count"><a href="%s">%s</a></span>',
        esc_url(get_comments_link()),
        esc_html(sprintf(
            /* translators: %d: numero di commenti */
            _n('%d commento', '%d commenti', $count, LANG_TEXTDOMAIN),
            $count
        ))
    );
}

/**
 * Display the main title of page
 */
function displayTitle(): void {
    if(is_404()) return;

    global $post;
    $page_type = Utilities::getCurrentPageType();

    $can_display_title = true;
    $classes = '';

    if($page_type === Utilities::PAGE_TYPE_DEFAULT_HOME || $page_type === Utilities::PAGE_TYPE_BLOG_PAGE){
        $title = getIndexPageTitle();
        if(!isset($title)){
            //We are in the "default_home" case
            $title = apply_filters('waboot/blog/title','');
        }
        if(empty($title)){
            $title = get_bloginfo('name');
            $classes = 'screen-reader-text';
        }
    }elseif(is_search()){
        $title = sprintf( __( 'Search Results for: %s', LANG_TEXTDOMAIN ), '<span>' . get_search_query() . '</span>' );
    }elseif(is_archive()){
        $title = getArchivePageTitle();
    }elseif(is_singular()){
        $title = get_the_title($post->ID);
    }

    if(!isset($title)){
        $title = $post instanceof \WP_Post ? get_the_title($post->ID) : '';
    }

    $title = apply_filters('waboot/main/title',$title,$post,Utilities::getCurrentPageType());
    $can_display_title = apply_filters('waboot/main/title/display_flag',$can_display_title,$post,Utilities::getCurrentPageType());

    if(!$can_display_title) return;

    $tpl = 'templates/view-parts/main-title.php';

    $tpl_args = [
        'title' => $title,
        'classes' => $classes
    ];

    if(is_archive()){
        $tpl_args['classes'] = 'main__title--archive';
    }

    $tpl_args['title_context'] = Utilities::getCurrentPageType();

    $tpl = apply_filters('waboot/main/title/tpl',$tpl,Utilities::getCurrentPageType());
    $tpl_args = apply_filters('waboot/main/title/tpl_args',$tpl_args);

    Waboot()->renderView($tpl,$tpl_args);
}


/**
 * Nasconde il titolo del tema quando il contenuto si apre già con un H1 suo (due H1 = due inizi).
 *
 * Guarda il contenuto grezzo e non quello renderizzato: il filtro scatta prima della stampa,
 * quindi un H1 che arrivasse da un blocco dinamico non verrebbe visto.
 */
add_filter('waboot/main/title/display_flag', function($canDisplay, $post, $pageType){
    if(!$canDisplay || !$post instanceof \WP_Post || !is_singular()){
        return $canDisplay;
    }

    return preg_match('/<h1[\s>]/i', $post->post_content) !== 1;
}, 10, 3);

/**
 * Prints HTML with date posted information for the current post.
 *
 * @param null $print_relative
 */
function displayPostDate($print_relative = null){
	$tpl = 'templates/view-parts/entry-date.php';

    if(!isset($print_relative)){
        $relative_time = \Waboot\functions\get_option('show_post_relative_time', false);
    }else{
        $relative_time = $print_relative;
    }

    Waboot()->renderView($tpl,[
        'tag_date' => esc_attr(get_the_date('c')),
        'date' => !$relative_time ? esc_html( get_the_date() ) : sprintf( _x( '%s ago', 'Relative date output for entry footer' ,LANG_TEXTDOMAIN ), human_time_diff( get_the_date( 'U' ), current_time( 'timestamp' ) ) )
    ]);
}

/**
 * Prints HTML with meta information for the current post's author.
 */
function displayPostAuthor(){
	$tpl = 'templates/view-parts/entry-author.php';
	Waboot()->renderView($tpl,[
        'author_url' =>  esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ),
        'author_name' => esc_html(get_the_author())
    ]);
}

/**
 * Display the list of categories on a post in hierarchical order
 */
function displayPostCategories(){
	echo getTheTermsListHierarchical(get_the_ID(), 'category', '<span class="cat-links">', ', ', '</span>');
}

/**
 * Display the list of post tags
 */
function displayPostTags(){
	$post_tags = get_the_tags();

	if(is_array($post_tags) && !empty($post_tags)){
		$wrapper_start = '<span class="tags-links">';
		$wrapper_end = '</span>';
		$num_tags = count( $post_tags );

		echo $wrapper_start;

		$tag_count = 1;
		foreach( $post_tags as $tag ) {
			$html_before = '<a href="%s" rel="tag nofollow" class="tag-text">';
			$html_after = '</a>';
			$sep = $tag_count < $num_tags ? ', ' : '';

			echo sprintf($html_before,get_tag_link($tag->term_id)) . $tag->name . $html_after . $sep;

			$tag_count++;
		}

		echo $wrapper_end;
	}
}

/**
 * Display the "leave comment" link.
 */
function displayPostCommentLink(){
	$tpl = 'templates/view-parts/entry-comment-link.php';

	Waboot()->renderView($tpl);
}

/**
 * Prints out the entry footer wrapper start
 */
function articleFooterWrapperStart(){
	echo '<div class="article__footer">';
}

/**
 * Prints out the entry footer wrapper end
 */
function articleFooterWrapperEnd(){
	echo '</div>';
}

/**
 * Prints out the taxonomy descriptions
 */
function displayTaxonomyDescription(){
    if(is_archive()){
        $tpl = 'templates/view-parts/archive-description.php';
        Waboot()->renderView($tpl);
    }
}
