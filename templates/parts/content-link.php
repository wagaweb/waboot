<?php if(is_singular()) : ?>
    <?php the_content(); ?>
    <?php do_action( 'waboot/article/footer' ); ?>
<?php else : ?>
    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
        <div class="article__inner">
        <?php \Waboot\inc\displayArticleCover(); ?>
            <div class="article__content">
                <?php do_action('waboot/article/list/header'); ?>

                <h2 class="article__title">
                    <a rel="bookmark noopener" href="<?php echo \Waboot\inc\getFilteredLinkPostContent( 'link' ); ?>" target="_blank">
                    <?php the_title(); ?> &rarr;
                        <span class="screen-reader-text"><?php _e('si apre in una nuova finestra', LANG_TEXTDOMAIN); ?></span>
                    </a>
                </h2>
                <?php echo \Waboot\inc\getFilteredLinkPostContent( 'post_content' ); ?>
                <?php do_action( 'waboot/article/list/footer' ); ?>
            </div>
        </div>
    </article>
<?php endif; ?>
