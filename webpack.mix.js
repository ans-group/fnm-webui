const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/js/app.js', 'public/js')
   .sass('resources/sass/app.scss', 'public/css')
   .options({
       uglify: {
           minify(file, sourceMap) {
               const options = { output: { comments: false } };

               if (sourceMap) {
                   options.sourceMap = { content: sourceMap };
               }

               return require('uglify-js').minify(file, options);
           }
       }
   });
