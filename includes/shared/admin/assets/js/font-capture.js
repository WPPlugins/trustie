(function() {
	window.addEventListener('load', function() {
		setTimeout(function() {
			var body = document.body;
			var computedStyle = window.getComputedStyle(body);
			var fontFamily = computedStyle.fontFamily;
			var fontSize = computedStyle.fontSize;

			var h1 = document.querySelector('h1, h2, h3');
			var headingFont = h1 ? window.getComputedStyle(h1).fontFamily : fontFamily;

			// Capture font stylesheet URLs (Google Fonts, Bunny Fonts, Typekit, local font stylesheets).
			var fontUrls = [];
			var links = document.querySelectorAll('link[rel="stylesheet"]');
			for (var i = 0; i < links.length; i++) {
				var href = links[i].href;
				if (href && (
					href.indexOf('fonts.googleapis.com') !== -1 ||
					href.indexOf('fonts.bunny.net') !== -1 ||
					href.indexOf('use.typekit.net') !== -1 ||
					href.indexOf('fonts.adobe.com') !== -1 ||
					href.indexOf('/bricks/fonts/') !== -1 ||
					href.indexOf('/bricks/css/') !== -1
				)) {
					fontUrls.push(href);
				}
			}

			// Capture inline @font-face CSS (for Bricks and similar builders).
			var fontFaceCSS = '';
			var styles = document.querySelectorAll('style');
			for (var j = 0; j < styles.length; j++) {
				var css = styles[j].textContent || '';
				if (css.indexOf('@font-face') !== -1) {
					var matches = css.match(/@font-face\s*\{[^}]+\}/g);
					if (matches) {
						fontFaceCSS += matches.join('\n');
					}
				}
			}

			var xhr = new XMLHttpRequest();
			xhr.open('POST', tracksiesFontCapture.ajaxUrl, true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

			var isRefresh = window.location.search.indexOf('tracksies_refresh_fonts=1') !== -1;
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4 && xhr.status === 200 && isRefresh) {
					var bodyName = fontFamily.split(',')[0].replace(/["']/g, '').trim();
					var headingName = headingFont.split(',')[0].replace(/["']/g, '').trim();
					var notice = document.createElement('div');
					notice.style.cssText = 'position:fixed;top:40px;right:20px;background:#1e3a5f;color:#fff;padding:16px 20px;border-radius:8px;z-index:999999;font-family:system-ui,sans-serif;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,0.15);max-width:320px;';
					var strong = document.createElement('strong');
					strong.style.cssText = 'display:block;margin-bottom:8px;';
					strong.textContent = 'Fonts Captured';
					var bodyDiv = document.createElement('div');
					bodyDiv.style.opacity = '0.9';
					bodyDiv.textContent = 'Body: ' + bodyName;
					var headingDiv = document.createElement('div');
					headingDiv.style.opacity = '0.9';
					headingDiv.textContent = 'Headings: ' + headingName;
					notice.appendChild(strong);
					notice.appendChild(bodyDiv);
					notice.appendChild(headingDiv);
					document.body.appendChild(notice);
					setTimeout(function() {
						notice.style.transition = 'opacity 0.3s';
						notice.style.opacity = '0';
						setTimeout(function() { notice.remove(); }, 300);
					}, 5000);
				}
			};

			xhr.send(
				'action=tracksies_capture_theme_fonts' +
				'&nonce=' + tracksiesFontCapture.nonce +
				'&body_font=' + encodeURIComponent(fontFamily) +
				'&body_size=' + encodeURIComponent(fontSize) +
				'&heading_font=' + encodeURIComponent(headingFont) +
				'&font_urls=' + encodeURIComponent(JSON.stringify(fontUrls)) +
				'&font_face_css=' + encodeURIComponent(fontFaceCSS)
			);
		}, 500);
	});
})();
