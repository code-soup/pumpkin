import hmrHelper from '@/config/util/hmr-helper.js';

hmrHelper(() => {
	const blocks = document.querySelectorAll('.entry-content');
	blocks.forEach((block) => block.classList.add('wysiwyg--hydrated'));
});