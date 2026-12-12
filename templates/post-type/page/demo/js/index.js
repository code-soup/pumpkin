import hmrHelper from '@/config/util/hmr-helper.js';

hmrHelper(() => {
	document.documentElement.classList.add('pumpkin-demo-ready');
});