# 🔍 Audit Accessibilità — Tema Waboot (branch `v4.x.x-ecommerce--a11y`)

**Standard di riferimento:** WCAG 2.1 / 2.2 livello AA · **Tipo:** analisi statica del codice · **Data:** 2026-06-30

## Premessa — verdetto generale

La branch è **già in uno stato avanzato di conformità**. Il lavoro a11y è evidente e di buona qualità: skip-link funzionante, landmark corretti, focus-trap completi con `inert`, gestione `Escape`, ripristino del focus, `focus-ring` centralizzato e classi screen-reader robuste. **Non sono emersi blocker totali per tastiera/screen reader** nel codice statico rivisto. Le criticità restanti sono prevalentemente di livello **medio** (struttura/landmark) e **polish**.

### ✅ Punti di forza già implementati (da mantenere)

- **Skip-link** presente e funzionante: `header.php:14` → target `#main` in `templates/wrapper-start.php:1`.
- **Landmark** corretti e con etichetta: `<header>` (`header.php:12`), `<main role="main" id="main">` (`templates/wrapper-start.php:1`), `<footer>` (`footer.php:1`), `<nav aria-label>` (`templates/view-parts/main-header.php:19`).
- **Focus trap completo** con `inert` + `aria-hidden` + `Escape` + restore-focus su tutti i pannelli: `assets/src/js/frontend/slidein.js:66`, `assets/src/js/frontend/modal.js:45`, `assets/src/js/frontend/minicart.js:85`.
- **`focus-ring` centralizzato** (`outline: 3px solid #005FCC; offset 3px`) con gestione `:focus-visible` applicata in modo diffuso: `assets/src/sass/frontend/_variables.scss:26`, `assets/src/sass/frontend/components/_buttons.scss:26`, `assets/src/sass/frontend/_typography.scss:148`.
- **Classi SR** `.sr-only` / `.screen-reader-text` / `.skip-link` ben definite: `assets/src/sass/frontend/_utilities.scss:38`.
- **Toggle header** con `aria-haspopup`, `aria-expanded`, `aria-controls`: `templates/view-parts/main-header.php:15-60`.
- **`aria-live="polite"`** sul contatore carrello: `templates/view-parts/main-header.php:57`.
- **Palette colori AA-friendly**: testo `#000`, `$colorPrimary #4F2E80` (~9.5:1), `$colorFocus #005FCC` (~5.6:1), `$colorGrey #595959` (~7:1) — `assets/src/sass/frontend/_variables.scss:13`.
- **Form di ricerca** con `<label for="s">` associata e `role="search"`: `templates/view-parts/sidesearch.php:10`.
- **Comment form** con label, `required`, `aria-required`, `aria-describedby`, `autocomplete`: `templates/comments.php:58`.
- **Galleria prodotto** con `role="region"`, `aria-label`, `aria-current` sui dot e keyboard sulla lightbox: `addons/packages/product_gallery/templates/productGallery.php:8`, `assets/src/js/frontend/productGallery.js:85`.

---

## 🚨 CRITICITÀ GRAVI

*(Elementi che bloccano la navigazione a screen reader o tastiera)*

### 🚨-1 · Markup degli opener delle modali non rintracciabile nei template — ✅ RISOLTO (SOLVED)

- **Dove:** opener `.sizeguide__toggle` e `#open-support`, gestiti da `assets/src/js/frontend/modal.js:8-9`. Il loro markup HTML **non è presente** in nessun file del tema (`grep` globale su `addons/`, `templates/`, `inc/` e plugin negativo): è **content-managed**, ovvero scritto dagli editor nel contenuto WooCommerce/editoriale. Il tema lo stila (`_sizeguide.scss:25`) e ne gestisce il comportamento, ma non lo emette.
- **Categoria:** Tastiera / ARIA.
- **Impatto:** se l'editor inserisse l'opener come `<a href="#">` o `<div>` senza `role="button"`/`type="button"`, **non sarebbe operabile da tastiera** → blocker per chi non usa il mouse; inoltre mancavano stato iniziale e `aria-haspopup`.
- **WCAG:** 2.1.1 Keyboard (A), 4.1.2 Name, Role, Value (A).
- **Fix applicato (nota tecnica):** poiché il markup non vive nel codebase, la correzione è stata applicata **a runtime in `assets/src/js/frontend/modal.js`**, l'unico punto che conosce entrambi i selettori e gira sempre. Alla init la funzione `modal()` intercetta l'elemento opener qualunque sia il suo tag e: (a) se non è un `<button>` nativo gli inietta `role="button"` + `tabindex="0"`; (b) imposta lo stato ARIA iniziale `aria-haspopup="dialog"` e `aria-expanded="false"`; (c) aggiunge un listener da tastiera per l'attivazione con `Enter`/`Space` (saltato sui `<button>` nativi per evitare doppio trigger). Aggiunta inoltre una guardia anti-rientro in `open()` per evitare la registrazione multipla del focus-trap. Risultato: ogni opener editoriale è reso accessibile e conforme indipendentemente dal markup usato.
- **Raccomandazione residua (editoriale):** quando si inseriscono gli opener nel contenuto, preferire comunque `<button type="button">` nativo; la logica JS copre ora anche i casi non conformi.

---

## ⚠️ ERRORI MEDI

*(Salti di gerarchia, landmark mancanti, attributi ARIA assenti)*

### ⚠️-1 · `<h1>` errato nella navigazione commenti — ✅ RISOLTO

- **Dove:** `templates/comments.php:40` — `<h1 class="screen-reader-text">Comment navigation</h1>`.
- **Categoria:** Semantica HTML / gerarchia heading.
- **Impatto:** su un articolo singolo l'`<h1>` è già il titolo del post (`templates/view-parts/main-title.php:3`). Questo secondo `<h1>` crea **un secondo H1** e una gerarchia incoerente. La nav "sopra" usa correttamente uno `<span class="screen-reader-text">` (`templates/comments.php:21`), quella "sotto" un `<h1>`.
- **WCAG:** 1.3.1 Info and Relationships (A), 2.4.6 Headings and Labels (AA).
- **Fix applicato:** convertito in `<h2 class="screen-reader-text">` per coerenza con la gerarchia heading della pagina.

### ⚠️-2 · Doppio `<h1>` potenziale nei post "audio" — ✅ RISOLTO

- **Dove:** `templates/parts/content-audio.php:2` emetteva `<h1>` in vista `is_singular()`, mentre il titolo di pagina è già reso come `<h1>` da `templates/view-parts/main-title.php:3`.
- **Categoria:** Gerarchia heading.
- **Impatto:** sui singoli post in formato audio si rischiavano **due H1** nella stessa pagina.
- **WCAG:** 1.3.1 (A), 2.4.6 (AA).
- **Fix applicato:** convertito in `<h2>`.

### ⚠️-3 · Menu di navigazione duplicato → ID duplicati nel DOM — ✅ RISOLTO

- **Dove:** stesso `theme_location => 'main'` renderizzato due volte: desktop in `templates/view-parts/main-header.php:20` e mobile in `templates/view-parts/navigation-mobile.php:16`.
- **Categoria:** Robustezza / Semantica.
- **Impatto:** `wp_nav_menu()` genera `id="menu-item-N"` su ogni `<li>`; rendendo lo stesso menu due volte si producevano **ID duplicati** in pagina (HTML non valido).
- **WCAG:** 4.1.1 (era A in 2.1, rimosso in 2.2; resta difetto di conformità HTML).
- **Fix applicato:** in `templates/view-parts/navigation-mobile.php` l'istanza mobile del menu è ora racchiusa da un filtro `nav_menu_item_id` (rimosso subito dopo il render) che prefissa gli ID con `mobile-`, più `menu_id => 'mobile-main-menu'` sull'`<ul>`. Gli ID dell'istanza desktop restano invariati → nessun duplicato nel DOM.

### ⚠️-4 · Paginazione priva di landmark `<nav>` — ✅ RISOLTO

- **Dove:** `templates/view-parts/pagination.php:1` — `<div class="pagination"><ul>…` senza `<nav aria-label>`.
- **Categoria:** Landmark / Semantica.
- **Impatto:** la paginazione non era esposta come regione di navigazione né aveva un nome accessibile.
- **WCAG:** 1.3.1 (A), 2.4.1 Bypass Blocks / landmark (A).
- **Fix applicato:** wrapper convertito in `<nav class="pagination" aria-label="Pagination">`.

### ⚠️-5 · Menu footer senza `<nav>` né etichetta — ✅ RISOLTO

- **Dove:** `templates/view-parts/main-footer.php:5` — `wp_nav_menu(['theme_location' => 'bottom', 'container' => false …])`.
- **Categoria:** Landmark.
- **Impatto:** il menu footer non era un landmark di navigazione e non aveva nome accessibile.
- **WCAG:** 1.3.1 (A), 2.4.6 (AA — più nav devono avere etichette univoche).
- **Fix applicato:** `'container' => 'nav'` + `'container_aria_label' => 'Footer menu'`.

---

## 💡 SUGGERIMENTI

*(Best practice per codice più pulito e robusto)*

### 💡-1 · Manca completamente `prefers-reduced-motion` — ✅ RISOLTO

- **Dove:** nessuna occorrenza in `assets/src/sass/**` né in `assets/src/js/**`. Animazioni presenti: carosello slick (`assets/src/js/frontend/productGallery.js:22`), `fadeIn/fadeOut` overlay (`assets/src/js/frontend/slidein.js:134`, `assets/src/js/frontend/minicart.js:124`), transizioni e comportamento scroll header.
- **WCAG:** 2.3.3 Animation from Interactions (AAA) — best practice raccomandata anche per AA.
- **Fix applicato:** aggiunto in fondo a `assets/src/sass/frontend/_utilities.scss` un blocco `@media (prefers-reduced-motion: reduce)` che azzera durate/ritardi di `animation` e `transition` e forza `scroll-behavior: auto` su `*, ::before, ::after`. **Compilazione confermata negli asset distribuiti:** la media query è presente in `assets/dist/css/main.min.css` (verificato con `grep` dopo `gulp compile_css`). Il carosello non ha autoplay (`infinite:false`), quindi **2.2.2 non è violato**.

### 💡-2 · `searchform.php` custom assente

- **Dove:** `get_search_form()` usato in `templates/404.php:9` e `templates/parts/content-none.php:3`; nessun `searchform.php` nel tema.
- **Impatto:** si ricade sul form di ricerca di default del core WP (accessibile, ma non controllato dal tema). La ricerca laterale custom (`templates/view-parts/sidesearch.php`) è esemplare.
- **Raccomandazione:** valutare un `searchform.php` coerente con `sidesearch.php`.

### 💡-3 · `role` ridondanti sugli elementi semantici

- **Dove:** `role="article"` su `<article>` (`templates/parts/content.php:1`, `templates/parts/content-search.php:1`); `role="navigation"` su `<nav>` (`templates/comments.php:20`); `role="main"` su `<main>` (`templates/wrapper-start.php:1`).
- **Impatto:** nessun danno, ma ridondanti. Pulizia.
- **Raccomandazione:** rimuovere i `role` impliciti.

### 💡-4 · Classe `sr-only-focusable` usata ma non definita

- **Dove:** `header.php:14` usa `class="skip-link sr-only sr-only-focusable"`, ma in `assets/src/sass/frontend/_utilities.scss` esiste solo la regola `.skip-link:focus`. `.sr-only-focusable` è una classe "morta".
- **Impatto:** funzionalmente OK, ma la classe è fuorviante.
- **Raccomandazione:** rimuovere `sr-only-focusable` oppure definirne la regola.

### 💡-5 · Stato iniziale ARIA degli opener modali — ✅ RISOLTO

- **Dove:** `assets/src/js/frontend/modal.js` impostava `aria-expanded` solo al toggle, senza stato iniziale né `aria-haspopup="dialog"`.
- **Fix applicato:** risolto contestualmente a 🚨-1 — alla init `modal()` imposta ora `aria-haspopup="dialog"` e `aria-expanded="false"` iniziale su ogni opener.

### 💡-6 · Colore placeholder non gestito

- **Dove:** input ricerca `templates/view-parts/sidesearch.php:15`; nessuna regola `::placeholder` nei SCSS.
- **Impatto:** il placeholder usa il grigio di default del browser (~#757575), spesso sotto i 4.5:1.
- **Raccomandazione:** definire un colore placeholder ≥ 4.5:1 (es. `$colorGrey #595959`).

---

## 📊 Copertura per pilastro

| Pilastro | Stato | Note |
|---|---|---|
| **1. Semantica & ARIA** | 🟢 Ottimo | Landmark e toggle header ottimi; risolti H1 commenti (⚠️-1), doppio H1 audio (⚠️-2), nav footer/paginazione (⚠️-4/5) e menu duplicato (⚠️-3). |
| **2. Tastiera & Focus** | 🟢 Ottimo | Focus-trap, `inert`, Escape, restore-focus e `focus-ring` esemplari. Opener modali resi accessibili a runtime (🚨-1). `prefers-reduced-motion` implementato (💡-1). |
| **3. Form & Input** | 🟢 Buono | `sidesearch` e comment form con label esplicite e `autocomplete`. `searchform.php` core (💡-2), placeholder (💡-6). |
| **4. Classi WRE/WABA (SR)** | 🟢 Ottimo | `.sr-only`/`.screen-reader-text`/`.skip-link` ben implementate. Solo `sr-only-focusable` non definita (💡-4). |

---

**Riepilogo conteggio iniziale:** 🚨 1 · ⚠️ 5 · 💡 6.

**Conteggio finale (post-correzioni):** 🚨 0 · ⚠️ 0 · 💡 4 (rimaste come polish / best practice editoriali).

**Stato correzioni:** risolti 🚨-1, ⚠️-1, ⚠️-2, ⚠️-3, ⚠️-4, ⚠️-5, 💡-1, 💡-5. Rimangono aperti come polish/best practice: 💡-2 (`searchform.php`), 💡-3 (`role` ridondanti), 💡-4 (`sr-only-focusable`), 💡-6 (colore placeholder).
