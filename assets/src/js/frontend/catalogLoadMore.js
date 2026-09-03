/**
 * Catalog "load more".
 *
 * PHP stampa la paginazione e un pulsante hidden (woocommerce-listing.php): solo quando questo
 * modulo gira il pulsante compare e la paginazione sparisce, così senza JavaScript il catalogo
 * resta navigabile.
 *
 * L'URL della pagina successiva non si calcola mai qui: si legge dal link "next" della
 * paginazione, che viene sostituita a ogni caricamento. Così ordinamento e filtri continuano a
 * funzionare senza che questo modulo ne sappia nulla.
 *
 * Il focus si sposta sul primo prodotto aggiunto e una live region educata dice quanti ne sono
 * arrivati: i prodotti accodati non si annunciano da soli.
 */

const SELECTORS = {
    wrapper: '.catalog-loadmore',
    button: '.catalog-loadmore__button',
    status: '.catalog-loadmore__status',
    pagination: '.woocommerce-pagination',
    nextLink: '.woocommerce-pagination .next.page-numbers',
    products: 'ul.products',
    product: 'li.product',
    resultCount: '.woocommerce-result-count',
};

const storageKey = () => `waboot:loadmore:${window.location.pathname}${window.location.search}`;

function format(template, ...values) {
    let index = 0;
    return String(template).replace(/%(\d+\$)?s/g, (match, position) => {
        const value = position ? values[parseInt(position, 10) - 1] : values[index++];
        return value === undefined ? match : value;
    });
}

//sessionStorage non è sempre disponibile: è una comodità, non deve impedire il funzionamento
function readStore(key) {
    try {
        return window.sessionStorage.getItem(key);
    } catch (e) {
        return null;
    }
}

function writeStore(key, value) {
    try {
        window.sessionStorage.setItem(key, value);
    } catch (e) {
        /* niente da fare: si perde solo il ripristino */
    }
}

export function initCatalogLoadMore() {
    const i18n = window.wabootI18n || {};
    const wrapper = document.querySelector(SELECTORS.wrapper);
    const list = document.querySelector(SELECTORS.products);

    if (!wrapper || !list) {
        return;
    }

    if (wrapper.dataset.loadmoreReady === 'true') {
        //Già inizializzato: una seconda passata aggancerebbe un altro listener e ogni click
        //caricherebbe due pagine
        return;
    }
    wrapper.dataset.loadmoreReady = 'true';

    const button = wrapper.querySelector(SELECTORS.button);
    const status = wrapper.querySelector(SELECTORS.status);
    const pagination = document.querySelector(SELECTORS.pagination);
    const resultCount = document.querySelector(SELECTORS.resultCount);

    if (!button || !document.querySelector(SELECTORS.nextLink)) {
        return; //Nessuna pagina successiva: la paginazione resta quella che era
    }

    if (list.id) {
        button.setAttribute('aria-controls', list.id);
    }

    //Il conteggio è un role="status": aggiornandolo verrebbe letto insieme al messaggio del
    //pulsante, due volte la stessa notizia
    if (resultCount) {
        resultCount.setAttribute('aria-live', 'off');
        //Subito, senza aspettare una mutazione: WooCommerce ha già imposto role="alert" al
        //DOMContentLoaded e fino alla sua riscrittura (due secondi) nessuna mutazione arriverebbe
        resultCount.setAttribute('role', 'status');
        defendResultCount();
    }

    wrapper.removeAttribute('hidden');
    if (pagination) {
        pagination.hidden = true;
    }

    const shownProducts = () => list.querySelectorAll(SELECTORS.product).length;

    let expectedCountText = null;

    /**
     * Difende il conteggio da WooCommerce.
     *
     * refresh_sorted_by_live_region() (woocommerce.js), su qualunque URL con query string, impone
     * role="alert" al nostro <p> e due secondi dopo ne riscrive l'innerHTML con quello catturato
     * all'avvio. È agganciata a DOMContentLoaded e non si può sganciare: un MutationObserver è
     * l'unica risposta indipendente dai tempi.
     */
    function defendResultCount() {
        const observer = new MutationObserver(() => {
            if (resultCount.getAttribute('role') !== 'status') {
                resultCount.setAttribute('role', 'status');
            }
            if (expectedCountText !== null && visibleCountText() !== expectedCountText) {
                writeResultCount(expectedCountText);
            }
        });

        observer.observe(resultCount, {
            childList: true,
            characterData: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['role'],
        });
    }

    /**
     * Il confronto va fatto sulla sola frase visibile e non su textContent: writeResultCount()
     * rimette in fondo lo span per screen reader, quindi textContent contiene sempre qualcosa in
     * più di quanto scritto — l'osservatore trovava una differenza dopo ogni propria scrittura e
     * riscriveva all'infinito.
     */
    function visibleCountText() {
        return [...resultCount.childNodes]
            .filter((node) => node.nodeType === Node.TEXT_NODE)
            .map((node) => node.textContent)
            .join('')
            .trim();
    }

    function writeResultCount(text) {
        const orderedBy = resultCount.querySelector('.screen-reader-text');
        resultCount.textContent = text;
        if (orderedBy) {
            resultCount.appendChild(orderedBy);
        }
    }

    /**
     * Il totale arriva da data-total, stampato dall'override di woocommerce/loop/result-count.php.
     */
    function updateResultCount() {
        if (!resultCount || !resultCount.dataset.total) {
            return;
        }
        const total = parseInt(resultCount.dataset.total, 10);
        const shown = shownProducts();
        if (!total || !shown) {
            return;
        }
        expectedCountText = shown >= total
            ? format(i18n.resultCountAll || 'Visualizzazione di tutti i %s risultati', total)
            : format(i18n.resultCountRange || 'Visualizzazione di 1-%1$s di %2$s risultati', shown, total);
        writeResultCount(expectedCountText);
    }

    /**
     * @return {{added: Element[], stillMore: boolean}}
     */
    function appendFrom(doc) {
        const added = [...doc.querySelectorAll(`${SELECTORS.products} > ${SELECTORS.product}`)];

        if (!added.length) {
            throw new Error('nessun prodotto nella risposta');
        }

        added.forEach((item) => list.appendChild(document.importNode(item, true)));

        //Va ricercata nel DOM a ogni giro: dopo il primo replaceWith il riferimento iniziale
        //punta a un nodo staccato, e sostituirlo non cambierebbe più la pagina
        const currentPagination = document.querySelector(SELECTORS.pagination);
        const newPagination = doc.querySelector(SELECTORS.pagination);
        if (currentPagination) {
            if (newPagination) {
                newPagination.hidden = true;
                currentPagination.replaceWith(newPagination);
            } else {
                //Ultima pagina: WooCommerce non stampa più la paginazione
                currentPagination.remove();
            }
        }

        updateResultCount();

        return { added, stillMore: !!document.querySelector(SELECTORS.nextLink) };
    }

    function fetchPage(url) {
        return fetch(url, { credentials: 'same-origin' })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.text();
            })
            .then((html) => new DOMParser().parseFromString(html, 'text/html'));
    }

    let pagesLoaded = 1;

    button.addEventListener('click', () => {
        const next = document.querySelector(SELECTORS.nextLink);

        if (!next || button.disabled) {
            return;
        }

        const label = button.textContent;
        button.disabled = true;
        button.classList.add('is-loading');

        fetchPage(next.href)
            .then((doc) => {
                const { added, stillMore } = appendFrom(doc);
                const total = shownProducts();

                pagesLoaded += 1;
                writeStore(storageKey(), String(pagesLoaded));

                if (status) {
                    //Singolare e plurale hanno stringhe distinte: "1 prodotti aggiunti" è sciatto
                    //proprio dove la frase esiste solo per essere letta ad alta voce
                    const template = added.length === 1
                        ? (i18n.loadMoreOne || '1 prodotto aggiunto. %s prodotti mostrati.')
                        : (i18n.loadMoreMany || '%1$s prodotti aggiunti. %2$s prodotti mostrati.');
                    const message = added.length === 1
                        ? format(template, total)
                        : format(template, added.length, total);
                    status.textContent = stillMore
                        ? message
                        : `${message} ${i18n.loadMoreEnd || 'Sono tutti i prodotti disponibili.'}`;
                }

                if (!stillMore) {
                    wrapper.removeChild(button);
                } else {
                    button.disabled = false;
                    button.classList.remove('is-loading');
                    button.textContent = label;
                }

                //Il focus va sul primo prodotto appena inserito
                const target = list.querySelector(`${SELECTORS.product}:nth-child(${total - added.length + 1})`)
                    || added[0];
                const focusable = target.querySelector('a[href]') || target;
                focusable.setAttribute('tabindex', focusable.hasAttribute('href') ? '0' : '-1');
                focusable.focus({ preventScroll: false });
            })
            .catch(() => {
                //In caso di errore si torna alla paginazione, che funziona sempre
                button.disabled = false;
                button.classList.remove('is-loading');
                button.textContent = label;
                const fallbackPagination = document.querySelector(SELECTORS.pagination);
                if (fallbackPagination) {
                    fallbackPagination.hidden = false;
                }
                if (status) {
                    status.textContent = i18n.loadMoreError
                        || 'Caricamento non riuscito. Usa i numeri di pagina qui sotto.';
                }
            });
    });

    /**
     * Ricostruisce l'elenco dopo un "indietro" del browser.
     *
     * Le pagine caricate e lo scorrimento stanno in sessionStorage; le pagine si richiedono in
     * sequenza dal link "next" della precedente, così filtri e ordinamento restano quelli.
     * In silenzio: niente live region e niente spostamento del focus.
     */
    function restore() {
        const remembered = parseInt(readStore(storageKey()) || '1', 10);
        if (!remembered || remembered < 2) {
            return;
        }

        const scrollTo = parseInt(readStore(`${storageKey()}:scroll`) || '0', 10);
        button.disabled = true;

        //Il browser ripristina una posizione calcolata sulla pagina corta di prima: inutile
        //controllare scrollY, quello che conta è se a muoversi è stato l'utente
        let userScrolled = false;
        const markUserScroll = () => { userScrolled = true; };
        ['wheel', 'touchstart', 'keydown'].forEach((event) => {
            window.addEventListener(event, markUserScroll, { once: true, passive: true });
        });

        const step = () => {
            const next = document.querySelector(SELECTORS.nextLink);
            if (pagesLoaded >= remembered || !next) {
                button.disabled = false;
                if (!document.querySelector(SELECTORS.nextLink)) {
                    button.remove();
                }
                //Solo se l'utente non si è già mosso: sovrascrivere un suo movimento è peggio
                if (scrollTo && !userScrolled) {
                    window.scrollTo(0, scrollTo);
                }
                ['wheel', 'touchstart', 'keydown'].forEach((event) => {
                    window.removeEventListener(event, markUserScroll);
                });
                return;
            }
            fetchPage(next.href)
                .then((doc) => {
                    appendFrom(doc);
                    pagesLoaded += 1;
                    step();
                })
                .catch(() => {
                    button.disabled = false;
                });
        };

        step();
    }

    window.addEventListener('pagehide', () => {
        if (pagesLoaded > 1) {
            writeStore(`${storageKey()}:scroll`, String(Math.round(window.scrollY)));
        }
    });

    restore();
}
