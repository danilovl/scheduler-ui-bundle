const path = require('path');
const Encore = require('@symfony/webpack-encore');

if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
}

Encore
    .setOutputPath('src/Resources/public/build/')
    .setPublicPath('/bundles/schedulerui/build/')
    .setManifestKeyPrefix('build/')
    .addEntry('scheduler_ui', './assets/main.ts')
    .enableVueLoader(() => {}, { version: 3 })
    .enableTypeScriptLoader((options) => {
        options.transpileOnly = true;
    })
    .addAliases({
        '@': path.resolve(__dirname, 'assets')
    })
    .disableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableSourceMaps(!Encore.isProduction())
    .enableVersioning(Encore.isProduction());

module.exports = Encore.getWebpackConfig();
