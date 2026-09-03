<?php if(is_singular('post')) : ?>

    <?php do_action('waboot/article/header'); ?>

    <?php if(has_post_thumbnail()) : ?>
        <figure class="article__image">
            <?php echo get_the_post_thumbnail($post->ID, 'large', ['alt' => '']); ?>
            <?php if($caption = get_the_post_thumbnail_caption()) : ?>
                <figcaption><?php echo esc_html($caption); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php endif ?>

    <div class="article__content">
        <?php the_content(); ?>
    </div>

    <?php do_action('waboot/article/footer'); ?>

<?php else : ?>
    <?php the_content(); ?>
<?php endif; ?>
