export function buildBlueprint(plugin, assets, coreLanguage, pluginLanguage) {
return {
        landingPage: '/',
        preferredVersions: { php: '8.4', wp: '7.1' },
        features: { networking: true },
        login: false,
        steps: [
          { step: 'unzip', zipFile: { resource: 'literal', name: 'nam-studio-assets.zip', contents: assets }, extractToPath: '/tmp/nam-studio' },
          { step: 'cp', fromPath: '/tmp/nam-studio/nam-studio', toPath: '/wordpress/wp-content/themes/nam-studio' },
          { step: 'installPlugin', pluginData: { resource: 'literal', name: 'woocommerce.zip', contents: plugin }, options: { activate: true } },
          { step: 'unzip', zipFile: { resource: 'literal', name: 'wordpress-vi.zip', contents: coreLanguage }, extractToPath: '/wordpress/wp-content/languages' },
          { step: 'unzip', zipFile: { resource: 'literal', name: 'woocommerce-vi.zip', contents: pluginLanguage }, extractToPath: '/wordpress/wp-content/languages/plugins' },
          { step: 'runPHP', code: "<?php require '/tmp/nam-studio/seed-online.php';" },
        ],
};
}
