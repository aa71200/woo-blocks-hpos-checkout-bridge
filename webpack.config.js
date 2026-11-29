const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const DependencyExtractionWebpackPlugin = require( '@wordpress/dependency-extraction-webpack-plugin' );

const wooCommerceScripts = {
	'@woocommerce/blocks-checkout': {
		global: [ 'wc', 'blocksCheckout' ],
		handle: 'wc-blocks-checkout',
	},
	'@woocommerce/settings': {
		global: [ 'wc', 'wcSettings' ],
		handle: 'wc-settings',
	},
};

module.exports = {
	...defaultConfig,
	plugins: [
		...defaultConfig.plugins.filter(
			( plugin ) => plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new DependencyExtractionWebpackPlugin( {
			requestToExternal: ( request ) => wooCommerceScripts[ request ]?.global,
			requestToHandle: ( request ) => wooCommerceScripts[ request ]?.handle,
		} ),
	],
};
