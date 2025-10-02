const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const WooCommerceDependencyExtractionWebpackPlugin = require('@woocommerce/dependency-extraction-webpack-plugin');
const path = require('path');

const wcDepMap = {
	'@woocommerce/blocks-registry': ['wc', 'wcBlocksRegistry'],
	'@woocommerce/settings': ['wc', 'wcSettings']
};

const wcHandleMap = {
	'@woocommerce/blocks-registry': 'wc-blocks-registry',
	'@woocommerce/settings': 'wc-settings'
};

const requestToExternal = (request) => wcDepMap[request] || undefined;
const requestToHandle = (request) => wcHandleMap[request] || undefined;

module.exports = {
	...defaultConfig,
	mode: process.env.NODE_ENV === 'production' ? 'production' : 'development',
	entry: {
		'frontend/blocks': path.resolve(__dirname, 'resources/js/frontend/index.js'),
	},
	output: {
		path: path.resolve(__dirname, 'assets'),
		filename: '[name].js',
	},
	plugins: [
		...defaultConfig.plugins.filter(
			(plugin) => plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new WooCommerceDependencyExtractionWebpackPlugin({
			requestToExternal,
			requestToHandle,
		}),
	],
};
