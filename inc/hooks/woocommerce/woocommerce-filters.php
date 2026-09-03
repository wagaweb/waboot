<?php

namespace Waboot\inc\woocommerce\filters;

if(!\function_exists('is_woocommerce')){
    return; //Do not load any of the following if WooCommerce is not enabled
}

//I filtri viaggiano sui query var che WooCommerce già capisce (filter_{attributo} SENZA
//prefisso pa_, query_type_{attributo}, min_price/max_price, product_cat), così compongono da
//soli con ordinamento e paginazione. Il form è un GET puro: funziona anche senza JavaScript.

//WC_Query::get_layered_nav_chosen_attributes() legge $_GET e fa explode su virgola: un valore
//array lo manderebbe in errore. Gira su init, prima che sia costruita qualsiasi query.
function normaliseFilterInput(): void
{
    if(!isset($_GET) || !\is_array($_GET)){
        return;
    }
    foreach($_GET as $key => $value){
        if(!\is_array($value)){
            continue;
        }
        if($key !== 'product_cat' && $key !== 'rating_filter' && strpos($key, 'filter_') !== 0){
            continue;
        }
        $values = array_filter(array_map('sanitize_title', $value));
        if(\count($values) === 0){
            unset($_GET[$key]);
            continue;
        }
        $_GET[$key] = implode(',', $values);
    }

    //Un campo prezzo lasciato vuoto viene comunque inviato dal form ("max_price="), e WooCommerce
    //lo legge come 0: l'intervallo diventa 20-0 e il catalogo si svuota. Va rimosso, non corretto.
    foreach(['min_price','max_price'] as $priceKey){
        if(isset($_GET[$priceKey]) && trim((string) $_GET[$priceKey]) === ''){
            unset($_GET[$priceKey]);
        }
    }

    //Slider agli estremi = nessun limite: senza questo il solo invio del form aggiungerebbe chip
    //attivi che non filtrano niente
    if(isset($_GET['min_price']) || isset($_GET['max_price'])){
        [$boundMin, $boundMax] = getPriceBounds();
        if(isset($_GET['min_price']) && (float) $_GET['min_price'] <= $boundMin){
            unset($_GET['min_price']);
        }
        if(isset($_GET['max_price']) && (float) $_GET['max_price'] >= $boundMax){
            unset($_GET['max_price']);
        }
    }

    //Il query_type è utile solo se il filtro corrispondente è attivo: senza, sporca l'URL
    foreach(array_keys($_GET) as $key){
        if(strpos($key, 'query_type_') !== 0){
            continue;
        }
        if(empty($_GET['filter_'.substr($key, \strlen('query_type_'))])){
            unset($_GET[$key]);
        }
    }
}
add_action('init', __NAMESPACE__.'\\normaliseFilterInput', 1);

function getActiveFilters(): array
{
    $active = [];
    foreach(['product_cat'] as $key){
        if(!empty($_GET[$key])){
            $active[$key] = array_filter(array_map('sanitize_title', explode(',', wc_clean(wp_unslash($_GET[$key])))));
        }
    }
    foreach(getFilterableAttributes() as $taxonomy => $attribute){
        $key = 'filter_'.$attribute->attribute_name;
        if(!empty($_GET[$key])){
            $active[$key] = array_filter(array_map('sanitize_title', explode(',', wc_clean(wp_unslash($_GET[$key])))));
        }
    }
    if(!empty($_GET['rating_filter'])){
        $ratings = array_filter(array_map('absint', explode(',', wc_clean(wp_unslash($_GET['rating_filter'])))));
        if(\count($ratings) > 0){
            $active['rating_filter'] = array_map('strval', $ratings);
        }
    }

    foreach(['min_price','max_price'] as $key){
        if(isset($_GET[$key]) && $_GET[$key] !== ''){
            $active[$key] = [wc_clean(wp_unslash($_GET[$key]))];
        }
    }

    foreach(STATUS_FILTERS as $key => $condition){
        if(!empty($_GET[$key])){
            $active[$key] = ['1'];
        }
    }

    //Slider non mosso = nessun filtro. normaliseFilterInput() non può accorgersene: gira su init,
    //prima che la query principale esista, quindi conosce solo gli estremi globali.
    if(isset($active['min_price']) || isset($active['max_price'])){
        [$boundMin, $boundMax] = getFilteredPriceBounds();
        if(isset($active['min_price']) && (float) $active['min_price'][0] <= $boundMin){
            unset($active['min_price']);
        }
        if(isset($active['max_price']) && (float) $active['max_price'][0] >= $boundMax){
            unset($active['max_price']);
        }
    }

    return $active;
}

function getFilterableAttributes(): array
{
    $attributes = [];
    foreach(wc_get_attribute_taxonomies() as $attribute){
        $taxonomy = wc_attribute_taxonomy_name($attribute->attribute_name);
        if(!taxonomy_exists($taxonomy)){
            continue;
        }
        $attributes[$taxonomy] = $attribute;
    }
    return apply_filters('waboot/woocommerce/filters/attributes', $attributes);
}

//Su una ricerca prodotti is_shop() è già vera: quello che non funziona da sè è conservare la
//ricerca quando un filtro viene applicato o tolto.
function isProductSearch(): bool
{
    if(!is_search()){
        return false;
    }
    $postType = get_query_var('post_type');
    $postType = \is_array($postType) ? $postType : [$postType];

    return \in_array('product', $postType, true);
}

function getFilterBaseUrl(): string
{
    //con ?product_cat=... anche il negozio è un archivio di categoria: il permalink del termine
    //sposterebbe l'utente e si porterebbe dietro il filtro che voleva togliere
    if(isProductSearch()){
        return add_query_arg(
            ['s' => get_search_query(), 'post_type' => 'product'],
            home_url('/')
        );
    }
    if(is_product_taxonomy() && empty($_GET['product_cat'])){
        $term = get_queried_object();
        if($term instanceof \WP_Term){
            $link = get_term_link($term);
            if(!is_wp_error($link)){
                return $link;
            }
        }
    }
    return wc_get_page_permalink('shop');
}

function getActiveFilterArgs(array $skipKeys = [], array $override = []): array
{
    $args = [];
    foreach(getActiveFilters() as $key => $values){
        if(\in_array($key, $skipKeys, true)){
            continue;
        }
        $args[$key] = implode(',', $values);
    }
    foreach($override as $key => $values){
        if(\count($values) === 0){
            unset($args[$key]);
            continue;
        }
        $args[$key] = implode(',', $values);
    }
    if(!empty($_GET['orderby'])){
        $args['orderby'] = wc_clean(wp_unslash($_GET['orderby']));
    }
    //Senza il query_type i filtri di attributo tornerebbero in AND
    foreach(array_keys($args) as $key){
        if(strpos($key, 'filter_') !== 0){
            continue;
        }
        $args['query_type_'.str_replace('filter_', '', $key)] = 'or';
    }

    return $args;
}

function getRemoveFilterUrl(string $key, string $value): string
{
    $remaining = array_filter(getActiveFilters()[$key] ?? [], static fn($v) => $v !== $value);
    $args = getActiveFilterArgs([], [$key => array_values($remaining)]);

    return \count($args) > 0 ? add_query_arg($args, getFilterBaseUrl()) : getFilterBaseUrl();
}

function getFilterLabel(string $key, string $value): string
{
    $statusLabels = getStatusFilterLabels();
    if(isset($statusLabels[$key])){
        return $statusLabels[$key];
    }
    if($key === 'rating_filter'){
        /* translators: %d: rating in stars */
        return sprintf(_n('%d stella', '%d stelle', (int) $value, LANG_TEXTDOMAIN), (int) $value);
    }
    if($key === 'min_price'){
        /* translators: %s: formatted price */
        return sprintf(__('Da %s', LANG_TEXTDOMAIN), wp_strip_all_tags(wc_price((float) $value)));
    }
    if($key === 'max_price'){
        /* translators: %s: formatted price */
        return sprintf(__('Fino a %s', LANG_TEXTDOMAIN), wp_strip_all_tags(wc_price((float) $value)));
    }
    $taxonomy = $key === 'product_cat' ? 'product_cat' : wc_attribute_taxonomy_name(str_replace('filter_', '', $key));
    $term = get_term_by('slug', $value, $taxonomy);
    return $term instanceof \WP_Term ? $term->name : $value;
}

function getPriceBounds(): array
{
    global $wpdb;
    $row = $wpdb->get_row("SELECT MIN(min_price) AS min_price, MAX(max_price) AS max_price FROM {$wpdb->wc_product_meta_lookup}");
    $min = isset($row->min_price) ? (int) floor((float) $row->min_price) : 0;
    $max = isset($row->max_price) ? (int) ceil((float) $row->max_price) : 0;
    if($max <= $min){
        $max = $min + 1; //Un intervallo nullo renderebbe gli slider inutilizzabili
    }
    return apply_filters('waboot/woocommerce/filters/price_bounds', [$min, $max]);
}

//Una sola definizione di "in offerta"/"disponibile": filtro, conteggi ed estremi di prezzo devono
//restare d'accordo. wc_product_meta_lookup è la tabella che WooCommerce tiene aggiornata apposta.
const STATUS_FILTERS = [
    'on_sale' => [
        'column' => 'onsale',
        'sql' => '%s.onsale = 1',
    ],
    'in_stock' => [
        'column' => 'stock_status',
        'sql' => "%s.stock_status = 'instock'",
    ],
];

//Le etichette non stanno nella costante: __() girerebbe prima del caricamento dei file di lingua.
function getStatusFilterLabels(): array
{
    return [
        'on_sale' => __('Solo in offerta', LANG_TEXTDOMAIN),
        'in_stock' => __('Solo disponibili', LANG_TEXTDOMAIN),
    ];
}

function getStatusFilterSql(string $alias, array $skip = []): array
{
    global $wpdb;

    $conditions = [];
    foreach(STATUS_FILTERS as $key => $filter){
        if(\in_array($key, $skip, true) || empty($_GET[$key])){
            continue;
        }
        $conditions[] = sprintf($filter['sql'], $alias);
    }

    if(\count($conditions) === 0){
        return ['join' => '', 'where' => ''];
    }

    return [
        'join' => " INNER JOIN {$wpdb->wc_product_meta_lookup} AS {$alias} ON {$wpdb->posts}.ID = {$alias}.product_id ",
        'where' => ' AND '.implode(' AND ', $conditions),
    ];
}

add_filter('posts_clauses', static function(array $clauses, \WP_Query $query): array {
    if(!$query->is_main_query() || is_admin()){
        return $clauses;
    }
    if(!\function_exists('is_shop') || !(is_shop() || is_product_taxonomy())){
        return $clauses;
    }

    //Alias tutto nostro: WooCommerce a volte innesta la stessa tabella per il filtro di prezzo, e
    //due JOIN con lo stesso alias sono un errore SQL
    $status = getStatusFilterSql('waboot_status_lookup');
    if($status['where'] === ''){
        return $clauses;
    }

    $clauses['join'] .= $status['join'];
    $clauses['where'] .= $status['where'];

    return $clauses;
//999 e non 10: un JOIN anticipato su wc_product_meta_lookup convince
//WC_Query::append_product_sorting_table_join() di averla già innestata, così salta il proprio
//LEFT JOIN e ordina per un alias inesistente -> SQL rotto e catalogo vuoto.
}, 999, 2);

function getStatusFilterCounts(): array
{
    global $wpdb;

    $counts = [];

    foreach(STATUS_FILTERS as $key => $filter){
        //Se stesso escluso dal proprio contesto: altrimenti, una volta attivo, il numero accanto
        //alla casella non farebbe che ripetere il totale dei risultati
        $context = getContextClauses([$key]);
        $condition = sprintf($filter['sql'], 'waboot_count_lookup');

        $counts[$key] = (int) $wpdb->get_var("SELECT COUNT(DISTINCT {$wpdb->posts}.ID)
            FROM {$wpdb->posts}
            INNER JOIN {$wpdb->wc_product_meta_lookup} AS waboot_count_lookup ON {$wpdb->posts}.ID = waboot_count_lookup.product_id
            {$context['join']}
            WHERE {$wpdb->posts}.post_type = 'product'
            AND {$wpdb->posts}.post_status = 'publish'
            AND {$condition}
            {$context['where']}"); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    return $counts;
}

function getContextClauses(array $skipStatus = []): array
{
    global $wpdb;

    $taxQuery = class_exists('\\WC_Query') ? \WC_Query::get_main_tax_query() : [];
    $metaQuery = class_exists('\\WC_Query') ? \WC_Query::get_main_meta_query() : [];

    $metaSql = (new \WP_Meta_Query($metaQuery))->get_sql('post', $wpdb->posts, 'ID');
    $taxSql = (new \WP_Tax_Query($taxQuery))->get_sql($wpdb->posts, 'ID');
    $searchSql = class_exists('\\WC_Query') ? \WC_Query::get_main_search_query_sql() : '';
    $status = getStatusFilterSql('waboot_context_lookup', $skipStatus);

    return [
        'join' => $taxSql['join'].$metaSql['join'].$status['join'],
        'where' => $taxSql['where'].$metaSql['where'].$status['where']
            .($searchSql ? ' AND '.$searchSql : ''),
    ];
}

//Conteggi nel contesto corrente e non $term->count, che è il totale sull'intero catalogo. Le
//clausole della tassonomia che si sta contando sono escluse: senza, scelto "Verde", tutti gli
//altri colori direbbero zero e non si potrebbe più allargare la scelta.
function getFilteredTermCounts(string $taxonomy, array $termIds): array
{
    global $wpdb;

    if(\count($termIds) === 0 || !class_exists('\\WC_Query')){
        return [];
    }

    $taxQuery = \WC_Query::get_main_tax_query();
    $metaQuery = \WC_Query::get_main_meta_query();

    foreach($taxQuery as $key => $clause){
        if(\is_array($clause) && ($clause['taxonomy'] ?? '') === $taxonomy){
            unset($taxQuery[$key]);
        }
    }

    $metaSql = (new \WP_Meta_Query($metaQuery))->get_sql('post', $wpdb->posts, 'ID');
    $taxSql = (new \WP_Tax_Query($taxQuery))->get_sql($wpdb->posts, 'ID');
    $searchSql = \WC_Query::get_main_search_query_sql();
    $status = getStatusFilterSql('waboot_count_status');

    $ids = implode(',', array_map('absint', $termIds));

    $sql = "SELECT COUNT(DISTINCT {$wpdb->posts}.ID) AS term_count, terms.term_id AS term_count_id
        FROM {$wpdb->posts}
        INNER JOIN {$wpdb->term_relationships} AS term_relationships ON {$wpdb->posts}.ID = term_relationships.object_id
        INNER JOIN {$wpdb->term_taxonomy} AS term_taxonomy USING(term_taxonomy_id)
        INNER JOIN {$wpdb->terms} AS terms USING(term_id)
        {$taxSql['join']} {$metaSql['join']} {$status['join']}
        WHERE {$wpdb->posts}.post_type = 'product'
        AND {$wpdb->posts}.post_status = 'publish'
        {$taxSql['where']} {$metaSql['where']} {$status['where']}
        ".($searchSql ? ' AND '.$searchSql : '')."
        AND terms.term_id IN ({$ids})
        GROUP BY terms.term_id";

    $cacheKey = 'waboot_filter_counts_'.sanitize_key($taxonomy);
    $hash = md5($sql);
    //Attenzione al cast: (array) false vale [0 => false], non [], e quella voce fasulla finirebbe
    //salvata nel transient e conteggiata nel tetto qui sotto
    $cached = get_transient($cacheKey);
    if(!\is_array($cached)){
        $cached = [];
    }
    if(!isset($cached[$hash])){
        $rows = $wpdb->get_results($sql, ARRAY_A); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $cached[$hash] = array_map('absint', wp_list_pluck($rows, 'term_count', 'term_count_id'));
        if(\count($cached) > 30){
            $cached = \array_slice($cached, -30, null, true);
        }
        set_transient($cacheKey, $cached, DAY_IN_SECONDS);
    }

    return $cached[$hash];
}

//Il filtro di prezzo è escluso dal proprio calcolo: altrimenti lo slider si richiuderebbe ogni
//volta sull'intervallo scelto e non si potrebbe più allargare.
function getFilteredPriceBounds(): array
{
    global $wpdb;

    static $cached = null;
    if($cached !== null){
        return $cached;
    }

    if(!\function_exists('WC') || !WC()->query || !WC()->query->get_main_query()){
        return $cached = getPriceBounds();
    }

    $args = WC()->query->get_main_query()->query_vars;
    $taxQuery = $args['tax_query'] ?? [];
    $metaQuery = $args['meta_query'] ?? [];

    if(!is_post_type_archive('product') && !empty($args['taxonomy']) && !empty($args['term'])){
        $taxQuery[] = \WC_Query::get_main_tax_query();
    }

    foreach($metaQuery + $taxQuery as $key => $clause){
        if(!empty($clause['price_filter']) || !empty($clause['rating_filter'])){
            unset($metaQuery[$key]);
        }
    }

    $metaSql = (new \WP_Meta_Query($metaQuery))->get_sql('post', $wpdb->posts, 'ID');
    $taxSql = (new \WP_Tax_Query($taxQuery))->get_sql($wpdb->posts, 'ID');
    $searchSql = \WC_Query::get_main_search_query_sql();
    $status = getStatusFilterSql('waboot_price_status');

    $row = $wpdb->get_row("SELECT MIN(min_price) AS min_price, MAX(max_price) AS max_price
        FROM {$wpdb->wc_product_meta_lookup}
        WHERE product_id IN (
            SELECT ID FROM {$wpdb->posts}
            {$taxSql['join']} {$metaSql['join']} {$status['join']}
            WHERE {$wpdb->posts}.post_type = 'product'
            AND {$wpdb->posts}.post_status = 'publish'
            {$taxSql['where']} {$metaSql['where']} {$status['where']}
            ".($searchSql ? ' AND '.$searchSql : '')."
        )"); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

    if(!isset($row->min_price) || $row->min_price === null){
        return $cached = getPriceBounds();
    }

    $min = (int) floor((float) $row->min_price);
    $max = (int) ceil((float) $row->max_price);
    if($max <= $min){
        $max = $min + 1;
    }

    return $cached = apply_filters('waboot/woocommerce/filters/filtered_price_bounds', [$min, $max]);
}

//I nostri transient hanno un nome che WooCommerce non conosce: vanno svuotati con i suoi.
add_action('woocommerce_delete_product_transients', static function(): void {
    delete_transient('waboot_filter_counts_product_cat');
    foreach(getFilterableAttributes() as $taxonomy => $attribute){
        delete_transient('waboot_filter_counts_'.sanitize_key($taxonomy));
    }
});

//Somma anche i discendenti: le categorie sono gerarchiche e i prodotti stanno sulle foglie,
//quindi un ramo senza questa somma direbbe zero.
function getContextualTermCounts(string $taxonomy, array $terms): array
{
    $hierarchical = is_taxonomy_hierarchical($taxonomy);
    $descendants = [];
    $needed = [];

    foreach($terms as $term){
        $needed[$term->term_id] = $term->term_id;
        if(!$hierarchical){
            continue;
        }
        $children = get_term_children($term->term_id, $taxonomy);
        $descendants[$term->term_id] = is_wp_error($children) ? [] : $children;
        foreach($descendants[$term->term_id] as $childId){
            $needed[$childId] = (int) $childId;
        }
    }

    $direct = getFilteredTermCounts($taxonomy, array_values($needed));
    $counts = [];

    foreach($terms as $term){
        $total = $direct[$term->term_id] ?? 0;
        foreach($descendants[$term->term_id] ?? [] as $childId){
            $total += $direct[(int) $childId] ?? 0;
        }
        $counts[$term->term_id] = $total;
    }

    return $counts;
}

//Conteggio dai termini rated-1...rated-5 di product_visibility, gli stessi con cui WooCommerce
//filtra davvero: arrotondando la media si mostrerebbe "3" accanto a una casella che ne dà due.
function getRatingCounts(): array
{
    global $wpdb;

    if(!\function_exists('wc_get_product_visibility_term_ids')){
        return [];
    }

    $visibility = wc_get_product_visibility_term_ids();
    $ratedIds = [];
    for($rating = 1; $rating <= 5; $rating++){
        if(!empty($visibility['rated-'.$rating])){
            $ratedIds[(int) $visibility['rated-'.$rating]] = $rating;
        }
    }
    if(\count($ratedIds) === 0){
        return [];
    }

    $taxQuery = \WC_Query::get_main_tax_query();
    foreach($taxQuery as $key => $clause){
        if(!empty($clause['rating_filter'])){
            unset($taxQuery[$key]);
        }
    }

    $metaSql = (new \WP_Meta_Query(\WC_Query::get_main_meta_query()))->get_sql('post', $wpdb->posts, 'ID');
    $taxSql = (new \WP_Tax_Query($taxQuery))->get_sql($wpdb->posts, 'ID');
    $searchSql = \WC_Query::get_main_search_query_sql();
    $status = getStatusFilterSql('waboot_rating_status');
    $ids = implode(',', array_map('absint', array_keys($ratedIds)));

    $rows = $wpdb->get_results("SELECT waboot_rating.term_taxonomy_id AS ttid, COUNT(DISTINCT {$wpdb->posts}.ID) AS n
        FROM {$wpdb->posts}
        INNER JOIN {$wpdb->term_relationships} AS waboot_rating
            ON {$wpdb->posts}.ID = waboot_rating.object_id AND waboot_rating.term_taxonomy_id IN ({$ids})
        {$taxSql['join']} {$metaSql['join']} {$status['join']}
        WHERE {$wpdb->posts}.post_type = 'product'
        AND {$wpdb->posts}.post_status = 'publish'
        {$taxSql['where']} {$metaSql['where']} {$status['where']}
        ".($searchSql ? ' AND '.$searchSql : '')."
        GROUP BY waboot_rating.term_taxonomy_id", ARRAY_A); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

    $counts = [];
    foreach($rows ?: [] as $row){
        $rating = $ratedIds[(int) $row['ttid']] ?? null;
        if($rating !== null){
            $counts[$rating] = (int) $row['n'];
        }
    }

    return $counts;
}

function getSwatchTaxonomies(): array
{
    $taxonomies = [];
    foreach(wc_get_attribute_taxonomies() as $attribute){
        if(!\in_array(strtolower($attribute->attribute_name), ['color', 'colour', 'colore'], true)){
            continue;
        }
        $taxonomies[] = wc_attribute_taxonomy_name($attribute->attribute_name);
    }

    return apply_filters('waboot/woocommerce/filters/swatch_taxonomies', $taxonomies);
}

//Mappa esplicita e non i nomi CSS nativi: il "green" del CSS è un verde scurissimo.
function getSwatchColorNames(): array
{
    return apply_filters('waboot/woocommerce/filters/swatch_color_names', [
        'white' => '#FFFFFF',   'bianco' => '#FFFFFF',
        'black' => '#111111',   'nero' => '#111111',
        'grey' => '#8A8A8A',    'gray' => '#8A8A8A',    'grigio' => '#8A8A8A',
        'silver' => '#C0C0C0',  'argento' => '#C0C0C0',
        'red' => '#C62828',     'rosso' => '#C62828',
        'pink' => '#E91E8C',    'rosa' => '#E91E8C',
        'orange' => '#EF6C00',  'arancione' => '#EF6C00',
        'yellow' => '#F5C518',  'giallo' => '#F5C518',
        'gold' => '#C9A227',    'oro' => '#C9A227',
        'green' => '#2E7D32',   'verde' => '#2E7D32',
        'blue' => '#0057B8',    'blu' => '#0057B8',
        'navy' => '#12213F',
        'purple' => '#6A1B9A',  'viola' => '#6A1B9A',
        'brown' => '#795548',   'marrone' => '#795548',
        'beige' => '#E0D4BE',
        'cream' => '#F5F0E1',   'panna' => '#F5F0E1',
    ]);
}

function getSwatchColor(\WP_Term $term): ?string
{
    $color = null;

    foreach(['product_attribute_color', 'swatch_color', 'waboot_swatch_color'] as $metaKey){
        $stored = get_term_meta($term->term_id, $metaKey, true);
        if(\is_string($stored) && $stored !== ''){
            $color = $stored;
            break;
        }
    }

    if($color === null){
        $names = getSwatchColorNames();
        $key = strtolower(trim($term->name));
        $color = $names[$key] ?? $names[$term->slug] ?? null;
    }

    $color = apply_filters('waboot/woocommerce/filters/swatch_color', $color, $term);

    //Solo esadecimali: qualunque altra cosa non entra nello style inline
    if(!\is_string($color) || preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color) !== 1){
        return null;
    }

    return $color;
}

function renderTermsGroup(string $taxonomy, string $queryKey, string $legend, array $selected, bool $orQueryType = false): void
{
    $terms = get_terms([
        'taxonomy' => $taxonomy,
        'hide_empty' => true,
    ]);
    if(is_wp_error($terms) || \count($terms) === 0){
        return;
    }

    $counts = getContextualTermCounts($taxonomy, $terms);
    $isSwatchGroup = \in_array($taxonomy, getSwatchTaxonomies(), true);

    //I termini a zero spariscono; quelli già scelti restano sempre, anche a zero: sono l'unico modo
    //per tornare indietro.
    $terms = array_values(array_filter(
        $terms,
        static fn(\WP_Term $term): bool => ($counts[$term->term_id] ?? 0) > 0
            || \in_array($term->slug, $selected, true)
    ));
    if(\count($terms) === 0){
        return;
    }
    ?>
    <details class="catalog-filters__group" open>
        <summary class="catalog-filters__summary"><?php echo esc_html($legend); ?></summary>
        <fieldset class="catalog-filters__fieldset">
            <legend class="screen-reader-text"><?php echo esc_html($legend); ?></legend>
            <?php if($orQueryType): ?>
                <?php //query_type=or: il default di WooCommerce è "and" ?>
                <input type="hidden" name="query_type_<?php echo esc_attr(str_replace('filter_', '', $queryKey)); ?>" value="or">
            <?php endif; ?>
            <ul class="catalog-filters__list">
                <?php foreach($terms as $term): ?>
                    <?php $swatch = $isSwatchGroup ? getSwatchColor($term) : null; ?>
                    <li class="catalog-filters__item<?php echo $swatch !== null ? ' catalog-filters__item--swatch' : ''; ?>">
                        <label>
                            <?php
                            //Il colore da solo non può distinguere una scelta: il nome resta
                            //scritto (WCAG 1.4.1)
                            ?>
                            <input
                                type="checkbox"
                                name="<?php echo esc_attr($queryKey); ?>[]"
                                value="<?php echo esc_attr($term->slug); ?>"
                                <?php if($swatch !== null): ?>style="--swatch-color: <?php echo esc_attr($swatch); ?>"<?php endif; ?>
                                <?php checked(\in_array($term->slug, $selected, true)); ?>
                            >
                            <span class="catalog-filters__label"><?php echo esc_html($term->name); ?></span>
                            <?php $count = (int) ($counts[$term->term_id] ?? 0); ?>
                            <span class="catalog-filters__count" aria-hidden="true"><?php echo $count; ?></span>
                            <span class="screen-reader-text">
                                <?php
                                /* translators: %d: number of products */
                                printf(esc_html(_n('%d prodotto', '%d prodotti', $count, LANG_TEXTDOMAIN)), $count);
                                ?>
                            </span>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>
        </fieldset>
    </details>
    <?php
}

//Caselle sul negozio, link alle sottocategorie dentro un archivio: lì l'unico URL che WordPress
//riconosce è il permalink del termine, e delle caselle manderebbero product_cat= verso
//l'archivio corrente. I filtri già attivi viaggiano con il link.
function renderCategoryGroup(array $active): void
{
    if(is_shop()){
        renderTermsGroup('product_cat', 'product_cat', __('Categoria', LANG_TEXTDOMAIN), $active['product_cat'] ?? []);
        return;
    }

    if(!is_product_category()){
        return;
    }

    $current = get_queried_object();
    if(!$current instanceof \WP_Term){
        return;
    }

    $children = get_terms([
        'taxonomy' => 'product_cat',
        'parent' => $current->term_id,
        'hide_empty' => true,
    ]);
    if(is_wp_error($children) || \count($children) === 0){
        return;
    }

    $counts = getContextualTermCounts('product_cat', $children);
    $children = array_values(array_filter(
        $children,
        static fn(\WP_Term $term): bool => ($counts[$term->term_id] ?? 0) > 0
    ));
    if(\count($children) === 0){
        return;
    }

    $carried = getActiveFilterArgs(['product_cat']);
    ?>
    <details class="catalog-filters__group" open>
        <summary class="catalog-filters__summary"><?php esc_html_e('Sottocategorie', LANG_TEXTDOMAIN); ?></summary>
        <ul class="catalog-filters__list">
            <?php foreach($children as $child): ?>
                <?php
                $count = (int) ($counts[$child->term_id] ?? 0);
                $link = get_term_link($child);
                if(is_wp_error($link)){
                    continue;
                }
                if(\count($carried) > 0){
                    $link = add_query_arg($carried, $link);
                }
                ?>
                <li class="catalog-filters__item">
                    <a class="catalog-filters__link" href="<?php echo esc_url($link); ?>">
                        <span class="catalog-filters__label"><?php echo esc_html($child->name); ?></span>
                        <span class="catalog-filters__count" aria-hidden="true"><?php echo $count; ?></span>
                        <span class="screen-reader-text">
                            <?php
                            /* translators: %d: number of products */
                            printf(esc_html(_n('%d prodotto', '%d prodotti', $count, LANG_TEXTDOMAIN)), $count);
                            ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php
}

function renderCatalogFilters(): void
{
    if(!is_shop() && !is_product_taxonomy()){
        return;
    }
    $active = getActiveFilters();
    $attributes = getFilterableAttributes();
    $activeCount = array_sum(array_map('\count', $active));
    ?>
    <?php //Comando e pulsante di chiusura sono stampati hidden e li scopre il JS: senza JavaScript
          //il pannello resta nel flusso, aperto, invece che chiuso dietro un comando inerte ?>
    <button type="button" class="catalog-filters__toggle button" aria-expanded="false" aria-controls="catalog-filters" hidden>
        <?php esc_html_e('Filtra i prodotti', LANG_TEXTDOMAIN); ?>
        <?php if($activeCount > 0): ?>
            <span class="catalog-filters__toggle-count" aria-hidden="true">(<?php echo (int) $activeCount; ?>)</span>
            <span class="screen-reader-text">
                <?php
                /* translators: %d: number of active filters */
                printf(esc_html(_n('%d filtro attivo', '%d filtri attivi', $activeCount, LANG_TEXTDOMAIN)), (int) $activeCount);
                ?>
            </span>
        <?php endif; ?>
    </button>
    <div class="catalog-filters__overlay" data-catalog-filters-close hidden></div>

    <?php //tabindex="0": da $large in su il pannello è un'area scorrevole, senza non è scorribile
          //da tastiera (WCAG 2.1.1) ?>
    <section id="catalog-filters" class="catalog-filters" tabindex="0" aria-labelledby="catalog-filters-title">
        <button type="button" class="catalog-filters__close" data-catalog-filters-close hidden>
            <span aria-hidden="true">&times;</span>
            <span class="screen-reader-text"><?php esc_html_e('Chiudi i filtri', LANG_TEXTDOMAIN); ?></span>
        </button>
        <h2 id="catalog-filters-title" class="catalog-filters__title"><?php esc_html_e('Filtra i prodotti', LANG_TEXTDOMAIN); ?></h2>

        <?php if(\count($active) > 0): ?>
            <div class="catalog-filters__active">
                <h3 class="screen-reader-text"><?php esc_html_e('Filtri attivi', LANG_TEXTDOMAIN); ?></h3>
                <ul class="catalog-filters__chips">
                    <?php foreach($active as $key => $values): ?>
                        <?php foreach($values as $value): ?>
                            <li>
                                <a class="catalog-filters__chip" href="<?php echo esc_url(getRemoveFilterUrl($key, $value)); ?>">
                                    <span aria-hidden="true">&times;</span>
                                    <?php echo esc_html(getFilterLabel($key, $value)); ?>
                                    <span class="screen-reader-text">
                                        <?php
                                        /* translators: %s: filter label */
                                        printf(esc_html__('Rimuovi il filtro %s', LANG_TEXTDOMAIN), esc_html(getFilterLabel($key, $value)));
                                        ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
                <a class="catalog-filters__reset" href="<?php echo esc_url(getFilterBaseUrl()); ?>">
                    <?php esc_html_e('Rimuovi tutti i filtri', LANG_TEXTDOMAIN); ?>
                </a>
            </div>
        <?php endif; ?>

        <form class="catalog-filters__form" method="get" action="<?php echo esc_url(getFilterBaseUrl()); ?>">
            <?php if(isProductSearch()): ?>
                <?php
                //Un form GET butta via la query string della propria action: senza questi due campi
                //la ricerca sparirebbe all'invio, per quanto corretto sia l'indirizzo qui sopra
                ?>
                <input type="hidden" name="s" value="<?php echo esc_attr(get_search_query()); ?>">
                <input type="hidden" name="post_type" value="product">
            <?php endif; ?>

            <?php if(!empty($_GET['orderby'])): ?>
                <?php //L'ordinamento scelto non deve andare perso quando si applicano i filtri ?>
                <input type="hidden" name="orderby" value="<?php echo esc_attr(wc_clean(wp_unslash($_GET['orderby']))); ?>">
            <?php endif; ?>

            <div class="catalog-filters__groups">
                <?php renderCategoryGroup($active); ?>

                <?php foreach($attributes as $taxonomy => $attribute): ?>
                    <?php renderTermsGroup(
                        $taxonomy,
                        'filter_'.$attribute->attribute_name,
                        $attribute->attribute_label ?: $attribute->attribute_name,
                        $active['filter_'.$attribute->attribute_name] ?? [],
                        true
                    ); ?>
                <?php endforeach; ?>

                <?php [$priceMin, $priceMax] = getFilteredPriceBounds(); ?>
                <details class="catalog-filters__group" open>
                    <summary class="catalog-filters__summary"><?php esc_html_e('Prezzo', LANG_TEXTDOMAIN); ?></summary>
                    <fieldset class="catalog-filters__fieldset catalog-filters__price"
                              data-price-min="<?php echo esc_attr($priceMin); ?>"
                              data-price-max="<?php echo esc_attr($priceMax); ?>"
                              data-price-decimals="<?php echo esc_attr(wc_get_price_decimals()); ?>"
                              data-decimal-separator="<?php echo esc_attr(wc_get_price_decimal_separator()); ?>"
                              data-thousand-separator="<?php echo esc_attr(wc_get_price_thousand_separator()); ?>">
                        <legend class="screen-reader-text"><?php esc_html_e('Intervallo di prezzo', LANG_TEXTDOMAIN); ?></legend>
                        <?php
                        //Due controlli distinti, uno per estremo: ognuno è uno slider nativo, quindi
                        //già utilizzabile da tastiera e annunciato con il proprio valore. Un unico
                        //controllo a due maniglie andrebbe ricostruito da zero con ARIA.
                        ?>
                        <div class="price-range">
                            <div class="price-range__track" aria-hidden="true">
                                <span class="price-range__connect"></span>
                            </div>
                            <label class="screen-reader-text" for="catalog-filter-min-price"><?php esc_html_e('Prezzo minimo', LANG_TEXTDOMAIN); ?></label>
                            <input type="range"
                                   class="price-range__input price-range__input--min"
                                   id="catalog-filter-min-price" name="min_price"
                                   min="<?php echo esc_attr($priceMin); ?>" max="<?php echo esc_attr($priceMax); ?>" step="1"
                                   value="<?php echo esc_attr($active['min_price'][0] ?? $priceMin); ?>"
                                   data-output="catalog-filter-min-price-output">
                            <label class="screen-reader-text" for="catalog-filter-max-price"><?php esc_html_e('Prezzo massimo', LANG_TEXTDOMAIN); ?></label>
                            <input type="range"
                                   class="price-range__input price-range__input--max"
                                   id="catalog-filter-max-price" name="max_price"
                                   min="<?php echo esc_attr($priceMin); ?>" max="<?php echo esc_attr($priceMax); ?>" step="1"
                                   value="<?php echo esc_attr($active['max_price'][0] ?? $priceMax); ?>"
                                   data-output="catalog-filter-max-price-output">
                        </div>
                        <p class="price-range__values">
                            <output id="catalog-filter-min-price-output" for="catalog-filter-min-price">
                                <?php echo wp_kses_post(wc_price((float) ($active['min_price'][0] ?? $priceMin))); ?>
                            </output>
                            <output id="catalog-filter-max-price-output" for="catalog-filter-max-price">
                                <?php echo wp_kses_post(wc_price((float) ($active['max_price'][0] ?? $priceMax))); ?>
                            </output>
                        </p>
                    </fieldset>
                </details>

                <?php
                $ratingCounts = getRatingCounts();
                $visibleRatings = array_filter(
                    [5, 4, 3, 2, 1],
                    static fn(int $rating): bool => ($ratingCounts[$rating] ?? 0) > 0
                        || \in_array((string) $rating, $active['rating_filter'] ?? [], true)
                );
                ?>
                <?php if(\count($visibleRatings) > 0): ?>
                    <details class="catalog-filters__group" open>
                        <summary class="catalog-filters__summary"><?php esc_html_e('Valutazione', LANG_TEXTDOMAIN); ?></summary>
                        <fieldset class="catalog-filters__fieldset">
                            <legend class="screen-reader-text"><?php esc_html_e('Valutazione', LANG_TEXTDOMAIN); ?></legend>
                            <ul class="catalog-filters__list">
                                <?php foreach($visibleRatings as $rating): ?>
                                    <?php $count = (int) ($ratingCounts[$rating] ?? 0); ?>
                                    <li class="catalog-filters__item">
                                        <label>
                                            <input
                                                type="checkbox"
                                                name="rating_filter[]"
                                                value="<?php echo (int) $rating; ?>"
                                                <?php checked(\in_array((string) $rating, $active['rating_filter'] ?? [], true)); ?>
                                            >
                                            <span class="catalog-filters__label">
                                                <?php
                                                /* translators: %d: rating in stars */
                                                printf(esc_html(_n('%d stella', '%d stelle', $rating, LANG_TEXTDOMAIN)), (int) $rating);
                                                ?>
                                            </span>
                                            <span class="catalog-filters__count" aria-hidden="true"><?php echo $count; ?></span>
                                            <span class="screen-reader-text">
                                                <?php
                                                /* translators: %d: number of products */
                                                printf(esc_html(_n('%d prodotto', '%d prodotti', $count, LANG_TEXTDOMAIN)), $count);
                                                ?>
                                            </span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </fieldset>
                    </details>
                <?php endif; ?>

                <?php
                $statusLabels = getStatusFilterLabels();
                $statusCounts = getStatusFilterCounts();
                $visibleStatus = array_filter(
                    array_keys(STATUS_FILTERS),
                    static fn(string $key): bool => ($statusCounts[$key] ?? 0) > 0 || !empty($active[$key])
                );
                ?>
                <?php if(\count($visibleStatus) > 0): ?>
                    <details class="catalog-filters__group" open>
                        <summary class="catalog-filters__summary"><?php esc_html_e('Offerte e disponibilità', LANG_TEXTDOMAIN); ?></summary>
                        <fieldset class="catalog-filters__fieldset">
                            <legend class="screen-reader-text"><?php esc_html_e('Offerte e disponibilità', LANG_TEXTDOMAIN); ?></legend>
                            <ul class="catalog-filters__list">
                                <?php foreach($visibleStatus as $key): ?>
                                    <?php $count = (int) ($statusCounts[$key] ?? 0); ?>
                                    <li class="catalog-filters__item">
                                        <label>
                                            <?php //Nome semplice, non name[]: è un interruttore, non un elenco di valori ?>
                                            <input
                                                type="checkbox"
                                                name="<?php echo esc_attr($key); ?>"
                                                value="1"
                                                <?php checked(!empty($active[$key])); ?>
                                            >
                                            <span class="catalog-filters__label"><?php echo esc_html($statusLabels[$key]); ?></span>
                                            <span class="catalog-filters__count" aria-hidden="true"><?php echo $count; ?></span>
                                            <span class="screen-reader-text">
                                                <?php
                                                /* translators: %d: number of products */
                                                printf(esc_html(_n('%d prodotto', '%d prodotti', $count, LANG_TEXTDOMAIN)), $count);
                                                ?>
                                            </span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </fieldset>
                    </details>
                <?php endif; ?>
            </div>

            <div class="catalog-filters__actions">
                <button type="submit" class="catalog-filters__submit button"><?php esc_html_e('Applica filtri', LANG_TEXTDOMAIN); ?></button>
            </div>
        </form>
    </section>
    <?php
}
//Il pannello serve anche quando la ricerca non dà risultati: è l'unico modo per allentare il
//filtro che ha svuotato il catalogo. 'woocommerce_before_shop_loop' non scatta in quel caso.
add_action('woocommerce_before_shop_loop', __NAMESPACE__.'\\renderCatalogFilters', 5);
add_action('woocommerce_no_products_found', __NAMESPACE__.'\\renderCatalogFilters', 5);

//Senza questo wrapper i fratelli del loop finiscono uno per riga della griglia, sotto al pannello
//invece che accanto.
function openCatalogMain(): void
{
    if(!is_shop() && !is_product_taxonomy()){
        return;
    }
    echo '<div class="catalog-main">';
}
function closeCatalogMain(): void
{
    if(!is_shop() && !is_product_taxonomy()){
        return;
    }
    echo '</div>';
}
add_action('woocommerce_before_shop_loop', __NAMESPACE__.'\\openCatalogMain', 6);
add_action('woocommerce_after_shop_loop', __NAMESPACE__.'\\closeCatalogMain', 999);
add_action('woocommerce_no_products_found', __NAMESPACE__.'\\openCatalogMain', 6);
add_action('woocommerce_no_products_found', __NAMESPACE__.'\\closeCatalogMain', 999);

//noindex,follow sulle pagine filtrate/ordinate: ogni combinazione è un URL diverso sullo stesso
//contenuto. follow perchè una scheda è spesso raggiungibile solo passando da un filtro.
add_filter('wp_robots', static function(array $robots): array {
    if(is_admin() || !\function_exists('is_shop')){
        return $robots;
    }
    if(!is_shop() && !is_product_taxonomy()){
        return $robots;
    }
    //getActiveFilters() e non i parametri grezzi: uno slider lasciato agli estremi è nell'URL ma non
    //filtra niente, e quella pagina è il catalogo, non un suo sottoinsieme
    if(\count(getActiveFilters()) === 0 && empty($_GET['orderby'])){
        return $robots;
    }

    unset($robots['index']);

    return wp_robots_no_robots($robots);
});

add_filter('body_class', static function(array $classes): array {
    if(is_shop() || is_product_taxonomy()){
        $classes[] = 'has-catalog-filters';
    }
    return $classes;
});
