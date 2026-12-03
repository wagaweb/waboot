<nav class="pagination" aria-label="<?php esc_attr_e( 'Navigazione articoli', LANG_TEXTDOMAIN ); ?>">
	<ul>
		<?php if(is_singular() && !is_home() && !is_archive() && !is_search()): ?>
			<?php previous_post_link(
				'<li class="prev__link">%link</li>',
				'<span class="meta-nav" aria-hidden="true">&larr;</span><span class="nav__label">' . esc_html__( 'Articolo precedente', LANG_TEXTDOMAIN ) . '</span><span class="nav__title">%title</span>'
			); ?>
			<?php next_post_link(
				'<li class="next__link">%link</li>',
				'<span class="meta-nav" aria-hidden="true">&rarr;</span><span class="nav__label">' . esc_html__( 'Articolo successivo', LANG_TEXTDOMAIN ) . '</span><span class="nav__title">%title</span>'
			); ?>
		<?php else : ?>
			<?php echo $pagination; ?>
		<?php endif; ?>
	</ul>
</nav>
