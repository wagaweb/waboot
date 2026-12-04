<?php
/**
 * Every search form of the theme comes from here, through get_search_form().
 *
 * @var array $args 'input_attrs': extra attributes for the search field (name => value)
 */

$label = apply_filters('waboot/search/label', __('Search the site', LANG_TEXTDOMAIN));
$fieldId = wp_unique_id('search-field-');
$inputAttrs = $args['input_attrs'] ?? [];
?>
<form class="search__form" role="search"
      aria-label="<?php echo esc_attr($label); ?>"
      action="<?php echo esc_url(home_url('/')); ?>" method="get">
    <label for="<?php echo esc_attr($fieldId); ?>" class="screen-reader-text"><?php echo esc_html($label); ?></label>
    <input id="<?php echo esc_attr($fieldId); ?>" name="s" type="search"
           placeholder="<?php echo esc_attr($label); ?>&hellip;"
           value="<?php echo esc_attr(get_search_query()); ?>"
           autocomplete="off"<?php foreach ($inputAttrs as $name => $value) { printf(' %s="%s"', esc_attr($name), esc_attr($value)); } ?>>
    <button class="btn" type="submit"><?php esc_html_e('Search', LANG_TEXTDOMAIN); ?></button>
</form>
