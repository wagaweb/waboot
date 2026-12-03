<?php if(is_singular()) : ?>
    <?php if(has_post_thumbnail()): ?>
        <?php echo get_the_post_thumbnail( $post->ID, 'large', ['class' => 'alignnone', 'alt' => ''] ); ?>
    <?php endif; ?>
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

                <?php do_action( 'waboot/article/list/footer' ); ?>
            </div>
        </div>
    </article>
<?php endif; ?>
