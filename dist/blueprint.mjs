export function buildBlueprint(plugin, assets, coreLanguage, pluginLanguage, recommender) {
return {
        landingPage: '/',
        preferredVersions: { php: '8.4', wp: '7.1' },
        features: { networking: true },
        login: false,
        steps: [
          { step: 'unzip', zipFile: { resource: 'literal', name: 'nam-studio-assets.zip', contents: assets }, extractToPath: '/tmp/nam-studio' },
          { step: 'mkdir', path: '/wordpress/wp-content/themes/nam-studio' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/footer.php', toPath: '/wordpress/wp-content/themes/nam-studio/footer.php' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/front-page.php', toPath: '/wordpress/wp-content/themes/nam-studio/front-page.php' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/functions.php', toPath: '/wordpress/wp-content/themes/nam-studio/functions.php' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/header.php', toPath: '/wordpress/wp-content/themes/nam-studio/header.php' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/index.php', toPath: '/wordpress/wp-content/themes/nam-studio/index.php' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio/style.css', toPath: '/wordpress/wp-content/themes/nam-studio/style.css' },
          { step: 'installPlugin', pluginData: { resource: 'literal', name: 'woocommerce.zip', contents: plugin }, options: { activate: true } },
          { step: 'unzip', zipFile: { resource: 'literal', name: 'wordpress-vi.zip', contents: coreLanguage }, extractToPath: '/wordpress/wp-content/languages' },
          { step: 'unzip', zipFile: { resource: 'literal', name: 'woocommerce-vi.zip', contents: pluginLanguage }, extractToPath: '/wordpress/wp-content/languages/plugins' },
          { step: 'runPHP', code: "<?php require '/tmp/nam-studio/seed-online.php';" },
          { step: 'installPlugin', pluginData: { resource: 'literal', name: 'nam-view-recommender.zip', contents: recommender }, options: { activate: true } },
        ],
};
}
