module.exports = {
  plugins: [
    require('autoprefixer'),
    require('postcss-preset-env')({
      browsers: 'last 2 versions',
      features: {
        // La trasformazione di :focus-visible emette anche .button:focus:not(.focus-visible){outline:none},
        // che presuppone il polyfill JS focus-visible. Senza polyfill la classe non viene mai
        // assegnata: la regola si applica a ogni focus da tastiera e batte per specificità l'anello
        // del tema, lasciando i bottoni senza indicatore. :focus-visible è nativo dal 2022.
        'focus-visible-pseudo-class': false,
      },
    }),
  ],
};
