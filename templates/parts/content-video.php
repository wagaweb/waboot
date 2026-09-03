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
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </h2>
                <?php $first_video = \Waboot\inc\getFirstVideo(); ?>
                <?php if ( $first_video ) : ?>
                    <div class="wb-video-container">
                        <?php echo $first_video; ?>
                    </div>
                <?php endif; ?>
                <p class="article__excerpt"><?php \Waboot\inc\trimmedExcerpt(20, '...'); ?></p>

                <?php do_action( 'waboot/article/list/footer' ); ?>

                <span class="more__link" aria-hidden="true"><?php _e('Continue reading', LANG_TEXTDOMAIN) ?></span>
            </div>
        </div>
    </article>
<?php endif; ?>
