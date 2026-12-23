/* Gestüt Elstertal: dezente Animationen. Respektiert "Bewegung reduzieren" im Betriebssystem. */
(function () {
	var ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var body = document.body;
	body.classList.add('ge-js');

	/* Mitlaufendes Menü: wird beim Scrollen weiß und kleiner */
	var header = document.getElementById('masthead');
	var transparent = body.classList.contains('transparent-header');
	function onScroll() {
		var y = window.scrollY || window.pageYOffset;
		var an = y > 60;
		if (an !== body.classList.contains('ge-scrolled')) {
			body.classList.toggle('ge-scrolled', an);
			if (!transparent && header) body.style.paddingTop = an ? header.offsetHeight + 'px' : '';
		}
		parallax();
	}

	/* Einblenden beim Scrollen */
	var ziele = document.querySelectorAll(
		'.entry-content > .wp-block-heading, .entry-content > p, .entry-content > .wp-block-buttons, .entry-content > .wp-block-table, ' +
		'.entry-content > .wp-block-group, .entry-content > .wp-block-separator, .entry-content .wp-block-column, .entry-content > .wp-block-list, ' +
		'.entry-content > .wp-block-image, .pferd-steckbrief, .tribe-events-calendar-list__event-row, .ge-thema > *:not(.wp-block-columns):not(.ge-zeitleiste):not(.wp-block-image), .ge-thema .wp-block-column > *:not(.ge-bild):not(.ge-collage):not(.ge-galerie)'
	);
	if (!ruhig && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (eintraege) {
			eintraege.forEach(function (e) {
				if (e.isIntersecting) { e.target.classList.add('ge-sichtbar'); io.unobserve(e.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		ziele.forEach(function (el) {
			if (el.closest('.wp-block-cover') || el.classList.contains('ge-wisch') || el.classList.contains('ge-zeitleiste') || el.classList.contains('ge-stapel') || el.classList.contains('ge-thema')) return;
			el.classList.add('ge-reveal');
			var spalten = el.parentElement && el.parentElement.classList.contains('wp-block-columns') ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
			el.style.transitionDelay = (spalten * 0.12) + 's';
			io.observe(el);
		});
	}

	/* Zahlen hochzählen */
	var zahlen = document.querySelectorAll('.kennzahl');
	if (!ruhig && 'IntersectionObserver' in window) {
		var io2 = new IntersectionObserver(function (eintraege) {
			eintraege.forEach(function (e) {
				if (!e.isIntersecting) return;
				var el = e.target; io2.unobserve(el); if (!/^\s*\d+\s*$/.test(el.textContent)) return; var ziel = parseInt(el.textContent, 10);
				if (isNaN(ziel)) return;
				var start = null, dauer = 1400;
				function schritt(t) { if (!start) start = t; var p = Math.min((t - start) / dauer, 1); el.textContent = Math.round(ziel * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(schritt); }
				el.textContent = '0'; requestAnimationFrame(schritt);
			});
		}, { threshold: 0.6 });
		zahlen.forEach(function (z) { io2.observe(z); });
	}

	/* Parallax für große Bildflächen */
	var parallaxBilder = ruhig ? [] : document.querySelectorAll('.wp-block-cover.alignfull:not(.is-style-bogen) .wp-block-cover__image-background');
	function parallax() {
		parallaxBilder.forEach(function (img) {
			var r = img.parentElement.getBoundingClientRect();
			if (r.bottom < 0 || r.top > window.innerHeight) return;
			var v = (r.top + r.height / 2 - window.innerHeight / 2) * -0.15;
			img.style.transform = 'translate3d(0,' + v.toFixed(1) + 'px,0) scale(1.18)';
		});
	}


	/* Vollbild-Abschnitte: Text einblenden, Video leicht zoomen, Videos nur abspielen wenn sichtbar */
	var voll = document.querySelectorAll('.ge-vollbild');
	if ('IntersectionObserver' in window) {
		var io3 = new IntersectionObserver(function (eintraege) {
			eintraege.forEach(function (e) {
				var v = e.target.querySelector('video');
				if (e.isIntersecting) { e.target.classList.add('ge-im-bild'); if (v && !ruhig) { var pr = v.play(); if (pr && pr.catch) pr.catch(function () {}); } }
				else if (v) { v.pause(); }
			});
		}, { threshold: 0.25 });
		voll.forEach(function (el) { io3.observe(el); var v = el.querySelector('video'); if (v && ruhig) { v.removeAttribute('autoplay'); v.pause(); } });
	} else { voll.forEach(function (el) { el.classList.add('ge-im-bild'); }); }
	function vollZoom() {
		if (ruhig) return;
		voll.forEach(function (el) {
			var r = el.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight) return;
			var p = Math.min(Math.max(1 - r.top / window.innerHeight, 0), 2);
			var v = el.querySelector('.wp-block-cover__video-background'); if (v) v.style.transform = 'scale(' + (1.12 - Math.min(p, 1) * 0.12).toFixed(3) + ')';
		});
	}



	/* Überschriften Wort für Wort einblenden */
	if (!ruhig && 'IntersectionObserver' in window) {
		var kopf = document.querySelectorAll('.ge-thema h2, .ge-thema h3.has-text-align-center, .entry-content > h2, .wp-block-cover h1');
		var io4 = new IntersectionObserver(function (eintraege) { eintraege.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('ge-woerter-an'); io4.unobserve(e.target); } }); }, { threshold: 0.3 });
		kopf.forEach(function (h) {
			var i = 0;
			(function teile(knoten) {
				Array.prototype.slice.call(knoten.childNodes).forEach(function (k) {
					if (k.nodeType === 3) {
						var frag = document.createDocumentFragment();
						k.textContent.split(/(\s+)/).forEach(function (w) {
							if (!w) return; if (/^\s+$/.test(w)) { frag.appendChild(document.createTextNode(' ')); return; }
							var a = document.createElement('span'); a.className = 'ge-wort'; var b = document.createElement('span'); b.textContent = w; b.style.transitionDelay = (i++ * 0.07) + 's'; a.appendChild(b); frag.appendChild(a);
						});
						k.parentNode.replaceChild(frag, k);
					} else if (k.nodeType === 1 && k.tagName !== 'BR') { teile(k); }
				});
			})(h);
			h.classList.remove('ge-reveal'); h.style.opacity = ''; h.style.transform = '';
			io4.observe(h);
		});
	}

	/* Laufband: Text verdoppeln für nahtlose Schleife */
	document.querySelectorAll('.ge-laufband-text').forEach(function (t) { t.innerHTML = t.innerHTML + t.innerHTML; });

	/* Bild-Wischeffekt, Zeitleiste, Route */
	if ('IntersectionObserver' in window) {
		var io5 = new IntersectionObserver(function (eintraege) { eintraege.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add(e.target.classList.contains('ge-route') ? 'ge-gezeichnet' : 'ge-sichtbar'); io5.unobserve(e.target); } }); }, { threshold: 0.2 });
		document.querySelectorAll('.ge-wisch, .ge-zeitleiste, .ge-route').forEach(function (el) { io5.observe(el); });
	}
	var linie = document.querySelector('.ge-route-linie');
	if (linie && !ruhig) {
		var laenge = linie.getTotalLength();
		linie.style.strokeDasharray = laenge; linie.style.strokeDashoffset = laenge;
		linie.style.transition = 'stroke-dashoffset 2.6s cubic-bezier(.65,0,.35,1)';
		var routeEl = linie.closest('.ge-route');
		new MutationObserver(function () { if (routeEl.classList.contains('ge-gezeichnet')) linie.style.strokeDashoffset = 0; }).observe(routeEl, { attributes: true });
	}

	/* Parallax-Ebenen: Bilder bewegen sich unterschiedlich schnell */
	var ebenen = ruhig ? [] : document.querySelectorAll('.ge-ebene-langsam, .ge-ebene-schnell');
	function ebenenBewegen() {
		ebenen.forEach(function (el) {
			var r = el.getBoundingClientRect(); if (r.bottom < -200 || r.top > window.innerHeight + 200) return;
			var f = el.classList.contains('ge-ebene-schnell') ? -0.14 : -0.05;
			el.style.translate = '0 ' + ((r.top + r.height / 2 - window.innerHeight / 2) * f).toFixed(1) + 'px';
		});
	}

	/* Fortschrittsbalken */
	var balken = document.createElement('div'); balken.className = 'ge-fortschritt'; body.appendChild(balken);
	function fortschritt() { var max = document.documentElement.scrollHeight - window.innerHeight; balken.style.transform = 'scaleX(' + (max > 0 ? (window.scrollY / max) : 0) + ')'; }
	window.addEventListener('scroll', function () { ebenenBewegen(); fortschritt(); }, { passive: true });
	ebenenBewegen(); fortschritt();

	/* Fließender Farbwechsel: Der Abschnitt in der Bildschirmmitte bestimmt die Hintergrundfarbe */
	var themen = Array.prototype.slice.call(document.querySelectorAll('.ge-thema'));
	function farbe() {
		if (!themen.length) return;
		var mitte = window.innerHeight / 2, aktiv = null;
		themen.forEach(function (el) { var r = el.getBoundingClientRect(); if (r.top <= mitte && r.bottom >= mitte) aktiv = el; });
		var f = aktiv ? getComputedStyle(aktiv).getPropertyValue('--ge-thema-farbe').trim() : '#ffffff';
		body.style.setProperty('--ge-flaeche', f || '#ffffff');
		body.classList.toggle('ge-dunkel', !!(aktiv && getComputedStyle(aktiv).getPropertyValue('--ge-thema-dunkel').trim() === '1'));
	}
	window.addEventListener('scroll', farbe, { passive: true });
	window.addEventListener('resize', farbe);
	farbe();

	window.addEventListener('scroll', function () { vollZoom(); }, { passive: true });
	window.addEventListener('scroll', onScroll, { passive: true });
	vollZoom();
	onScroll();
	requestAnimationFrame(function () { body.classList.add('ge-geladen'); });
})();

/* Goldene Linien entlang des Schwungs am Headerbild */
(function () {
	var NS = 'http://www.w3.org/2000/svg';
	function kurve(dy) { return 'M0 ' + (40 + dy) + 'C90 ' + (70 + dy) + ' 200 ' + (96 + dy) + ' 340 ' + (104 + dy) + 'C560 ' + (116 + dy) + ' 760 ' + (74 + dy) + ' 960 ' + (38 + dy) + 'C1140 ' + (6 + dy) + ' 1300 ' + (20 + dy) + ' 1440 ' + (70 + dy); }
	function linien() {
		document.querySelectorAll('.wp-block-cover.is-style-bogen').forEach(function (c) {
			if (c.nextElementSibling && c.nextElementSibling.classList.contains('ge-schwung-linien')) return;
			var d = document.createElement('div'); d.className = 'ge-schwung-linien'; d.setAttribute('aria-hidden', 'true');
			var s = document.createElementNS(NS, 'svg'); s.setAttribute('viewBox', '0 0 1440 150'); s.setAttribute('preserveAspectRatio', 'none');
			[['l3', -16], ['l1', 12], ['l2', 24]].forEach(function (l) { var p = document.createElementNS(NS, 'path'); p.setAttribute('class', l[0]); p.setAttribute('d', kurve(l[1])); s.appendChild(p); });
			d.appendChild(s); c.parentNode.insertBefore(d, c.nextSibling); var r = s.getBoundingClientRect(), sx = r.width / 1440, sy = r.height / 150, p1 = s.querySelector('.l1'), L = p1.getTotalLength(), len = 0, alt = null; for (var i = 0; i <= 80; i++) { var pt = p1.getPointAtLength(L * i / 80); if (alt) len += Math.hypot((pt.x - alt.x) * sx, (pt.y - alt.y) * sy); alt = pt; } d.style.setProperty('--len', Math.ceil(len + 12) + 'px');
			var luecke = d.getBoundingClientRect().top - c.getBoundingClientRect().bottom; if (Math.abs(luecke) > 0.5) d.style.top = (-luecke) + 'px';
			var an = function () { d.classList.add('ge-an'); }; if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (e) { if (e[0].isIntersecting) { setTimeout(an, 150); io.disconnect(); } }, { threshold: 0.6 }); io.observe(s); } else { setTimeout(an, 400); }
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', linien); else linien();
})();

/* Schwung-Trenner: Block "Trenner" mit Stil "Schwung (animiert)" */
(function () {
	var NS = 'http://www.w3.org/2000/svg';
	function kurve(dy) { return 'M0 ' + (40 + dy) + 'C90 ' + (70 + dy) + ' 200 ' + (96 + dy) + ' 340 ' + (104 + dy) + 'C560 ' + (116 + dy) + ' 760 ' + (74 + dy) + ' 960 ' + (38 + dy) + 'C1140 ' + (6 + dy) + ' 1300 ' + (20 + dy) + ' 1440 ' + (70 + dy); }
	function laenge(s, p) { var r = s.getBoundingClientRect(), sx = r.width / 1440, sy = r.height / 130, L = p.getTotalLength(), len = 0, alt = null; for (var i = 0; i <= 80; i++) { var pt = p.getPointAtLength(L * i / 80); if (alt) len += Math.hypot((pt.x - alt.x) * sx, (pt.y - alt.y) * sy); alt = pt; } return Math.ceil(len + 12); }
	function trenner() {
		document.querySelectorAll('hr.wp-block-separator.is-style-schwung:not(.ge-ersetzt)').forEach(function (hr) {
			var d = document.createElement('div'); d.className = 'ge-trenner' + (hr.classList.contains('alignfull') ? ' alignfull' : ''); d.setAttribute('aria-hidden', 'true');
			var s = document.createElementNS(NS, 'svg'); s.setAttribute('viewBox', '0 0 1440 130'); s.setAttribute('preserveAspectRatio', 'none');
			[['t2', -7], ['t1', 5], ['t3', 17]].forEach(function (l) { var p = document.createElementNS(NS, 'path'); p.setAttribute('class', l[0]); p.setAttribute('d', kurve(l[1])); s.appendChild(p); });
			d.appendChild(s); hr.parentNode.insertBefore(d, hr.nextSibling); hr.classList.add('ge-ersetzt');
			d.style.setProperty('--len', laenge(s, s.querySelector('.t1')) + 'px');
			var an = function () { d.classList.add('ge-an'); };
			if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (e) { if (e[0].isIntersecting) { setTimeout(an, 150); io.disconnect(); } }, { threshold: 0.6 }); io.observe(d); } else { an(); }
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', trenner); else trenner();
})();

/* Videos und ihre Vorschaubilder erst laden, wenn sie fast im Bild sind (siehe mu-plugins/ge-tempo.php) */
(function () {
	var ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function laden(v) {
		if (v.dataset.gePoster) { v.poster = v.dataset.gePoster; v.removeAttribute('data-ge-poster'); }
		if (v.dataset.geSrc && !ruhig) {
			v.src = v.dataset.geSrc; v.removeAttribute('data-ge-src');
			v.muted = true; var p = v.play(); if (p && p.catch) p.catch(function () {});
		}
	}
	var videos = document.querySelectorAll('video[data-ge-src], video[data-ge-poster]');
	if (!('IntersectionObserver' in window)) { videos.forEach(laden); return; }
	// Alle Videos auf dieser Höhe laden, auch die seitlich herausgeschobenen in der Wischleiste
	function nahe() {
		videos.forEach(function (v) {
			var r = v.getBoundingClientRect();
			if (r.top < window.innerHeight + 600 && r.bottom > -600) { io.unobserve(v); laden(v); }
		});
	}
	var io = new IntersectionObserver(function (e) { e.forEach(function (x) { if (x.isIntersecting) nahe(); }); }, { rootMargin: '600px 0px' });
	videos.forEach(function (v) { io.observe(v); });
})();
