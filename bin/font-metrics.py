#!/usr/bin/env python3
"""
Calcola il blocco @font-face di ripiego con le metriche allineate a un font self-hosted.

Serve a evitare il salto di layout (CLS) durante il `font-display: swap`: finche' il font vero non
e' arrivato il browser disegna il testo con un font di sistema, e se quello occupa uno spazio
diverso la pagina si ridisegna. Un @font-face di ripiego con size-adjust e gli override delle
metriche fa si' che il testo pre-swap occupi lo stesso spazio del testo definitivo.

I valori NON sono riutilizzabili fra font diversi: dipendono dalla larghezza media dei glifi della
famiglia specifica. Cambiare font e lasciare gli override del font precedente e' peggio che non
avere alcun ripiego, perche' il testo provvisorio viene dimensionato male di proposito.

Perche' non basta OS/2.xAvgCharWidth: quel campo e' calcolato con formule diverse a seconda della
versione della tabella, e confrontando due font puo' sbagliare di parecchio. Su Montserrat/Arial
dava 141% invece del 104.86% reale. Qui la larghezza media si misura sugli avanzamenti veri di un
insieme fisso di caratteri, identico per entrambi i font.

Uso:
    python3 bin/font-metrics.py assets/src/fonts/montserrat-latin.woff2
    python3 bin/font-metrics.py <font.woff2> --fallback /percorso/Arial.ttf --name 'Nome Fallback'

Dipendenze: fonttools e brotli (per leggere i .woff2)
    pip3 install fonttools brotli
"""

import argparse
import os
import string
import sys

try:
    from fontTools.ttLib import TTFont
except ImportError:
    sys.exit("Manca fonttools. Installa con: pip3 install fonttools brotli")

# Lettere, cifre e punteggiatura: l'insieme su cui si misura la larghezza media. Deve restare lo
# stesso per il font vero e per il ripiego, altrimenti il rapporto non significa niente.
SAMPLE = string.ascii_letters + string.digits + " .,;:!?'\"()-–—"

# Percorsi in cui cercare il font di ripiego, in ordine di preferenza.
FALLBACK_CANDIDATES = [
    "/System/Library/Fonts/Supplemental/Arial.ttf",
    "/Library/Fonts/Arial.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf",
    "/usr/share/fonts/truetype/msttcorefonts/Arial.ttf",
]


def load(path):
    try:
        return TTFont(path, lazy=True, fontNumber=0)
    except Exception as e:
        sys.exit(f"Non riesco a leggere {path}: {e}")


def measure(path):
    font = load(path)
    upm = font["head"].unitsPerEm
    cmap = font.getBestCmap()
    hmtx = font["hmtx"]
    hhea = font["hhea"]

    widths = []
    missing = []
    for ch in SAMPLE:
        glyph = cmap.get(ord(ch))
        if glyph and glyph in hmtx.metrics:
            widths.append(hmtx[glyph][0])
        else:
            missing.append(ch)

    if not widths:
        sys.exit(f"{path}: nessun glifo dell'insieme di riferimento trovato")

    axes = []
    if "fvar" in font:
        for axis in font["fvar"].axes:
            axes.append((axis.axisTag, axis.minValue, axis.defaultValue, axis.maxValue))

    return {
        "path": path,
        "upm": upm,
        "avg": sum(widths) / len(widths) / upm,
        "measured": len(widths),
        "missing": missing,
        "ascent": hhea.ascender / upm,
        "descent": abs(hhea.descender) / upm,
        "linegap": hhea.lineGap / upm,
        "axes": axes,
        "family": family_name(font, path),
    }


def family_name(font, path):
    """Il nome della famiglia, senza il suffisso dell'istanza predefinita.

    ID 16 (typographic family) sarebbe la risposta diretta, ma i .woff2 di Google arrivano con la
    tabella name ridotta e spesso non ce l'hanno. Li' ID 1 e' il nome dell'istanza predefinita: su
    Montserrat il default e' wght 100, quindi "Montserrat Thin". Il suffisso va tolto.
    """
    name = font["name"]
    typographic = name.getDebugName(16)
    if typographic:
        return typographic

    full = name.getDebugName(1) or os.path.basename(path)
    if "fvar" in font:
        default = {a.axisTag: a.defaultValue for a in font["fvar"].axes}
        for inst in font["fvar"].instances:
            if inst.coordinates == default:
                sub = name.getDebugName(inst.subfamilyNameID)
                if sub and full.endswith(" " + sub):
                    return full[: -(len(sub) + 1)]
                break
    return full


def find_fallback(explicit):
    if explicit:
        if not os.path.exists(explicit):
            sys.exit(f"Font di ripiego non trovato: {explicit}")
        return explicit
    for path in FALLBACK_CANDIDATES:
        if os.path.exists(path):
            return path
    sys.exit(
        "Nessun font di ripiego trovato nei percorsi noti.\n"
        "Indicane uno con --fallback /percorso/del/font.ttf"
    )


def main():
    parser = argparse.ArgumentParser(
        description="Genera il @font-face di ripiego con metriche allineate.",
        formatter_class=argparse.RawDescriptionHelpFormatter,
    )
    parser.add_argument("font", help="il .woff2 (o .ttf/.otf) self-hosted")
    parser.add_argument("--fallback", help="font di sistema di riferimento (default: Arial)")
    parser.add_argument("--name", help="nome della famiglia di ripiego (default: '<Famiglia> Fallback')")
    args = parser.parse_args()

    if not os.path.exists(args.font):
        sys.exit(f"File non trovato: {args.font}")

    target = measure(args.font)
    fallback = measure(find_fallback(args.fallback))
    name = args.name or f"{target['family']} Fallback"

    size_adjust = target["avg"] / fallback["avg"]

    print(f"Font           {target['family']}  ({os.path.basename(target['path'])})")
    print(f"  unitsPerEm   {target['upm']}")
    if target["axes"]:
        assi = ", ".join(f"{t} {mn:g}-{mx:g} (default {df:g})" for t, mn, df, mx in target["axes"])
        print(f"  VARIABILE    {assi}")
        wght = next((a for a in target["axes"] if a[0] == "wght"), None)
        if wght:
            print(f"               -> in @font-face usa: font-weight: {wght[1]:g} {wght[3]:g};")
    else:
        print("  STATICO      nessun asse: serve un @font-face per ogni peso, e font-weight")
        print("               deve indicare il peso reale del file, non un intervallo")
    print(f"  avanzamento  {target['avg']:.4f}em medio su {target['measured']} glifi")
    if target["missing"]:
        print(f"  ATTENZIONE   {len(target['missing'])} caratteri del campione mancano: {''.join(target['missing'])}")
    print()
    print(f"Ripiego        {fallback['family']}  ({os.path.basename(fallback['path'])})")
    print(f"  avanzamento  {fallback['avg']:.4f}em medio su {fallback['measured']} glifi")
    print()
    print("Da incollare in assets/src/sass/frontend/_fonts.scss:")
    print()
    print("@font-face {")
    print(f"  font-family: '{name}';")
    print("  font-style: normal;")
    print("  src: local('Arial'), local('Liberation Sans'), local('Helvetica Neue'), local('Helvetica');")
    print(f"  size-adjust: {size_adjust * 100:.2f}%;")
    print(f"  ascent-override: {target['ascent'] / size_adjust * 100:.2f}%;")
    print(f"  descent-override: {target['descent'] / size_adjust * 100:.2f}%;")
    print(f"  line-gap-override: {target['linegap'] / size_adjust * 100:.2f}%;")
    print("}")
    print()
    print("E in _variables.scss:")
    print()
    print(f"$fontStack: '{target['family']}', '{name}', -apple-system, BlinkMacSystemFont,")
    print("            'Segoe UI', Roboto, Helvetica, Arial, sans-serif;")
    print()
    print("Ricordati anche il preload in inc/hooks/assets.php (solo il subset latin normale).")


if __name__ == "__main__":
    main()
