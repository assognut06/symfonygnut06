const Encore = require('@symfony/webpack-encore');
const webpack = require('webpack');

// Manually configure the runtime environment if not already configured yet by the "encore" command.
// It's useful when you use tools that rely on webpack.config.js file.
if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
}


Encore
// directory where compiled assets will be stored
.setOutputPath('public/build/')
// public path used by the web server to access the output path
.setPublicPath('/build')
// only needed for CDN's or subdirectory deploy
    //.setManifestKeyPrefix('build/')
    .copyFiles({
      from: './assets/styles/images',
      to: 'images/[path][name].[ext]',
      pattern: /\.(png|jpg|jpeg)$/
      
    })
    /*
    * ENTRY CONFIG
    *
    * Each entry will result in one JavaScript file (e.g. app.js)
    * and one CSS file (e.g. app.css) if your JavaScript imports CSS.
    */
   .addEntry('app', './assets/app.js')
   .addEntry('profil', './assets/profil.js')
   .addEntry('tih_search', './assets/tih_search.js')
   .addEntry('presse_index', './assets/styles/presse/index.css')
   .addEntry('metavers_index', './assets/styles/metavers/index.css')
  .addEntry('agent_handicap_index', './assets/styles/agent_handicap/index.css')
   .addEntry('contact_index', './assets/styles/contact/index.css')
   .addEntry('newsletter_confirmation', './assets/styles/newsletter/confirmation.css')
   .addEntry('tooltip_index', './assets/styles/tooltip/index.css')
   .addEntry('innova_index', './assets/styles/innova/index.css')
   .addEntry('don_casque_list', './assets/styles/don_casque/list.css')
   .addEntry('gnut06_participe_ala_journee_nationale_des_aidants_index', './assets/styles/gnut06_participe_ala_journee_nationale_des_aidants/index.css')
   .addEntry('benevole_jna_index', './assets/styles/benevole_jna/index.css')
   .addEntry('digital_consulting_index', './assets/styles/digital_consulting/index.css')
   .addEntry('a_propos_index', './assets/styles/a_propos/index.css')
   .addEntry('hand_3d_viewer', './assets/styles/hand_3d/viewer.css')
   .addEntry('home_index', './assets/styles/home/index.css')
   .addEntry('nice_fete_sa_rentree_index', './assets/styles/nice_fete_sa_rentree/index.css')
   .addEntry('hand_3d_gallery', './assets/styles/hand_3d/gallery.css')
   .addEntry('hand_3d_index', './assets/styles/hand_3d/index.css')
   .addEntry('asso_recommander_index', './assets/styles/asso_recommander/index.css')
   .addEntry('admin_entreprise_new', './assets/styles/admin_entreprise/new.css')
   .addEntry('profil_edit_picture', './assets/styles/profil/edit_picture.css')
   .addEntry('admin_admin_tih_index', './assets/styles/admin/admin_tih/index.css')
   .addEntry('admin_benevole_form', './assets/styles/admin_benevole/form.css')
   .addEntry('admin_donateur_donateurs', './assets/styles/admin_donateur/donateurs.css')
   .enableVersioning() // Active le versionnement
   
   // enables the Symfony UX Stimulus bridge (used in assets/bootstrap.js)
   .enableStimulusBridge('./assets/controllers.json')
   
   // When enabled, Webpack "splits" your files into smaller pieces for greater optimization.
   .splitEntryChunks()
   
   // will require an extra script tag for runtime.js
   // but, you probably want this, unless you're building a single-page app
   .enableSingleRuntimeChunk()
   
   /*
   * FEATURE CONFIG
   *
   * Enable & configure other features below. For a full
   * list of features, see:
   * https://symfony.com/doc/current/frontend.html#adding-more-features
   */
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    // .enablePostCssLoader() // Minification CSS avec PostCSS
    .enableSourceMaps(!Encore.isProduction())
    // enables hashed filenames (e.g. app.abc123.css)
    .enableVersioning(Encore.isProduction())
    
    // configure Babel
    // .configureBabel((config) => {
    //   config.plugins.push('@babel/plugin-proposal-optional-chaining');
    // })
      
      // enables and configure @babel/preset-env polyfills
      // .configureBabelPresetEnv((config) => {
      //   config.useBuiltIns = 'usage';
      //   config.corejs = '3.23';
      // })
      
      // enables Sass/SCSS support
      // .enableSassLoader()
    .enableSassLoader((options) => {
          options.sassOptions = {
              quietDeps: true, // Ignore les avertissements des dépendances
          };
      })
      // uncomment if you use TypeScript
      //.enableTypeScriptLoader()
      
      // uncomment if you use React
      // .enableReactPreset()
      
      // uncomment to get integrity="..." attributes on your script & link tags
      // requires WebpackEncoreBundle 1.4 or higher
      //.enableIntegrityHashes(Encore.isProduction())
      
      // uncomment if you're having problems with a jQuery plugin
      .autoProvidejQuery()
      .addPlugin(new webpack.ProvidePlugin({
        'util': 'util',
  
      }))
  
  ;
  
  module.exports = Encore.getWebpackConfig();