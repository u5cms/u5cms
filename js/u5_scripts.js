if(window.name=='fu5prvldd')setTimeout("location.href=location.href",2222);

//Script for [?:][:?] and [??:][:??]
oldsbthis=false;
function showblockscript(sbthis) {
if (sbthis.className=='showblockinactivetab') {
	sbthis.className='showblockactivetab';
	sbthis.nextSibling.style.display='block';
	if (oldsbthis && oldsbthis!=sbthis) {
	oldsbthis.className='showblockinactivetab';
    oldsbthis.nextSibling.style.display='none';
	}
}
else {
	sbthis.className='showblockinactivetab';
	sbthis.nextSibling.style.display='none';	
}
oldsbthis=sbthis;
}

function showblock2script(sbthis2) {
if (sbthis2.className=='showblock2inactivetab') {
	sbthis2.className='showblock2activetab';
	sbthis2.nextSibling.style.display='block';
}
else {
	sbthis2.className='showblock2inactivetab';
	sbthis2.nextSibling.style.display='none';	
}
}

function u5fancyboxunescape(text) {
text=text.replace(/%80/g,'%u20AC');
text=text.replace(/%82/g,'%u201A');
text=text.replace(/%83/g,'%u0192');
text=text.replace(/%84/g,'%u201E');
text=text.replace(/%85/g,'%u2026');
text=text.replace(/%86/g,'%u2020');
text=text.replace(/%87/g,'%u2021');
text=text.replace(/%88/g,'%u02C6');
text=text.replace(/%89/g,'%u2030');
text=text.replace(/%8A/g,'%u0160');
text=text.replace(/%8B/g,'%u2039');
text=text.replace(/%8C/g,'%u0152');
text=text.replace(/%8E/g,'%u017D');
text=text.replace(/%91/g,'%u2018');
text=text.replace(/%92/g,'%u2019');
text=text.replace(/%93/g,'%u201C');
text=text.replace(/%94/g,'%u201D');
text=text.replace(/%95/g,'%u2022');
text=text.replace(/%96/g,'%u2013');
text=text.replace(/%97/g,'%u2014');
text=text.replace(/%98/g,'%u02DC');
text=text.replace(/%99/g,'%u2122');
text=text.replace(/%9A/g,'%u0161');
text=text.replace(/%9B/g,'%u203A');
text=text.replace(/%9C/g,'%u0153');
text=text.replace(/%9E/g,'%u017E');
text=text.replace(/%9F/g,'%u0178');
return unescape(text);
}

function resizeIframe(obj) {
obj.style.height = (obj.contentWindow.document.body.scrollHeight-0+20) + 'px';
}

function abbroracro(that) {
that.name=that.innerHTML.replace(/</g,'&lt;').replace(/>/g,'&gt;');that.innerHTML=that.title.replace(/</g,'&lt;').replace(/>/g,'&gt;');that.title=that.name.replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

if(location.href.indexOf('&amp;amp;amp;')>0)location.href=location.href.replace(/&amp;amp;amp;/g,'&');

/* Single-image navigation and the standard image keyboard controls. */
(function installImageControls(readyEvent) {
    'use strict';
    var $ = window.jQuery;
    if (!$ || !$.fn || !$.fn.on) {
        // Deferred scripts run before DOMContentLoaded, even when the document is already interactive.
        if (!readyEvent && document.readyState !== 'complete') {
            document.addEventListener('DOMContentLoaded', installImageControls, {once: true});
        }
        return;
    }
    var labels = {
        de: ['Schliessen', 'Zoom'],
        fr: ['Fermer', 'Zoom'],
        it: ['Chiudi', 'Zoom'],
        rm: ['Serrar', 'Zoom'],
        en: ['Close', 'Zoom']
    };

    function panViewport(viewer, height) {
        var top = viewer.$refs.toolbar.outerHeight() || 0;
        var bottom = viewer.$caption ? viewer.$caption.outerHeight() : 0;
        return {top: top, height: Math.max(1, height - top - bottom)};
    }

    function constrainGestures(viewer, slide) {
        // Fancybox 3 names this per-viewer component "Guestures". It uses the
        // entire slide for both the drag and the final position after momentum.
        var gestures = viewer.Guestures;
        if (!gestures || !gestures.limitMovement || !gestures.limitPosition) return;
        var move = gestures.limitMovement;
        var settle = gestures.limitPosition;

        // Keep the library's resistance, centring and horizontal limits. Work
        // in the unobscured part of the slide without moving the slide itself
        // or changing the original coordinates used for pinch and click zoom.
        gestures.limitMovement = function () {
            if (viewer.current !== slide) return move.call(this);
            var area = panViewport(viewer, this.canvasHeight);
            var local = Object.create(this);
            local.canvasHeight = area.height;
            local.contentStartPos = Object.create(this.contentStartPos);
            local.contentStartPos.top -= area.top;
            var position = move.call(local);
            position.top += area.top;
            return position;
        };
        gestures.limitPosition = function (x, y, width, height) {
            if (viewer.current !== slide) return settle.apply(this, arguments);
            var area = panViewport(viewer, this.canvasHeight);
            var local = Object.create(this);
            local.canvasHeight = area.height;
            var position = settle.call(local, x, y - area.top, width, height);
            position.top += area.top;
            return position;
        };
    }

    function pan(event, viewer, slide) {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ||
            viewer.isAnimating || viewer.isClosing || !viewer.canPan()) return;
        var dx = 0, dy = 0;
        switch (event.key) {
            case 'ArrowLeft': dx = 48; break;
            case 'ArrowRight': dx = -48; break;
            case 'ArrowUp': dy = 48; break;
            case 'ArrowDown': dy = -48; break;
            default: return;
        }
        // Keep both ends of the image reachable behind the toolbar and caption.
        var frame = $.fancybox.getTranslate(slide.$slide);
        var image = $.fancybox.getTranslate(slide.$content);
        var position = {left: image.left - frame.left, top: image.top - frame.top};
        var area = panViewport(viewer, frame.height);
        if (dx && image.width > frame.width) {
            position.left = Math.max(frame.width - image.width, Math.min(0, position.left + dx));
        }
        if (dy && image.height > area.height) {
            position.top = Math.max(area.top + area.height - image.height, Math.min(area.top, position.top + dy));
        }
        event.preventDefault();
        event.stopPropagation();
        $.fancybox.setTranslate(slide.$content, position);
    }

    $(document).off('.u5StandardImage').on('beforeLoad.fb.u5StandardImage', function (event, viewer, slide) {
        if (!slide || slide.type !== 'image' || !viewer || !viewer.group ||
            viewer.group.length !== 1 || !viewer.$refs || !viewer.$refs.container) return;
        // Also apply this to separately opened single pictures. An album can
        // still reveal its navigation if a second slide is added later.
        viewer.$refs.container.addClass('u5-single-picture');
        var origin = slide.opts && slide.opts.$orig;
        if (!origin || typeof origin.is !== 'function' ||
            !origin.is('button.u5-image-zoom[data-fancybox]')) return;

        var lang = (document.documentElement.lang || '').toLowerCase().split('-')[0];
        var aliases = {d: 'de', f: 'fr', i: 'it', r: 'rm', e: 'en'};
        var text = labels[aliases[lang] || lang] || labels.en;
        var image = origin.find('img').first();
        constrainGestures(viewer, slide);
        var toolbar = viewer.$refs.toolbar;
        var close = toolbar.find('[data-fancybox-close]');
        viewer.$refs.container.addClass('u5-image-dialog').attr({
            'aria-modal': 'true',
            'aria-label': image.attr('alt') || image.attr('title') || text[1]
        });
        close.attr('aria-label', text[0]);
        toolbar.find('[data-fancybox-zoom]').attr('aria-label', text[1]);
        toolbar.on('keydown.u5StandardImage', function (key) { pan(key, viewer, slide); });
        if (slide.opts.autoFocus && close.is(':visible')) close.trigger('focus');
    });

    if (!document.getElementById('u5-image-focus-style')) {
        var style = document.createElement('style');
        style.id = 'u5-image-focus-style';
        // The classic view switch has a fixed stacking order of 9999999.
        style.textContent = '.fancybox-container.u5-image-dialog{z-index:10000000}' +
            '.u5-single-picture:not(.fancybox-show-nav) .fancybox-navigation{display:none}' +
            'button.u5-image-zoom:focus-visible{outline:3px solid #1565c0;outline-offset:2px;box-shadow:0 0 0 2px white}' +
            '.u5-image-dialog .fancybox-toolbar button:focus-visible{outline:3px solid white;outline-offset:-4px;box-shadow:inset 0 0 0 5px #111}';
        (document.head || document.documentElement).appendChild(style);
    }
}());

/* u5CMS classic page tools: BEGIN (v1) */
(function () {
    'use strict';
    if (window.u5ClassicPageTools) return;
    window.u5ClassicPageTools = true;
    // Supersede the earlier three-control addendum in migrated mobile objects.
    window.u5MobileToolsInstalled = true;

    var styleId = 'u5-mobile-tools-enhancement-style';
    var svgNS = 'http://www.w3.org/2000/svg';
    var selector = '#webapp_monafloat, #webapp_monadesktop';
    var captions = {
        de: ['Seitenwerkzeuge', 'Navigation schliessen', 'Desktop-Ansicht anzeigen', 'Website durchsuchen', 'Mobile Ansicht anzeigen'],
        fr: ['Outils de la page', 'Fermer la navigation', 'Afficher la version pour ordinateur', 'Rechercher sur le site', 'Afficher la version mobile'],
        it: ['Strumenti della pagina', 'Chiudi la navigazione', 'Mostra la versione desktop', 'Cerca nel sito', 'Mostra la versione mobile'],
        rm: ['Utensils da la pagina', 'Serrar la navigaziun', 'Mussar la versiun desktop', 'Tschertgar sin la pagina', 'Mussar la vista mobila'],
        en: ['Page tools', 'Close navigation', 'Show desktop view', 'Search website', 'Show mobile view']
    };

    function excluded() {
        return !!(document.getElementById('nevermobile') ||
            document.querySelector('script[src*="/design2026/"], body.u5-responsive, body[data-u5-layout="responsive"]'));
    }

    function labels() {
        var language = (document.documentElement.lang || '').toLowerCase().split('-')[0];
        var aliases = {d: 'de', f: 'fr', i: 'it', e: 'en'};
        language = aliases[language] || language;
        return captions[language] || captions.en;
    }

    function styles() {
        var style = document.getElementById(styleId);
        if (style && style.getAttribute('data-u5-classic-tools') === '1') return;
        if (!style) {
            style = document.createElement('style');
            style.id = styleId;
            (document.head || document.documentElement).appendChild(style);
        }
        style.setAttribute('data-u5-classic-tools', '1');
        style.textContent = [
            '#webapp_mona.u5-mobile-tools-menu{padding-left:44px!important}',
            '#webapp_monafloat.u5-mobile-tools{left:0!important;left:env(safe-area-inset-left,0px)!important;width:44px!important;display:flex!important;flex-direction:column!important;align-items:flex-start!important;gap:8px!important}',
            '#webapp_monafloat .u5-mobile-tool-wrap{width:44px!important;height:44px!important;margin:0!important;padding:0!important}',
            '#webapp_monafloat .u5-mobile-tool,.u5-mobile-return{box-sizing:border-box!important;width:44px!important;height:44px!important;min-width:44px!important;min-height:44px!important;margin:0!important;padding:0!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;overflow:visible!important;border:1px solid var(--u5-tool-border,#d7d7d7)!important;border-radius:var(--u5-tool-radius,9px)!important;background:var(--u5-tool-background,#fff)!important;color:var(--u5-tool-color,#222)!important;box-shadow:0 1px 3px rgba(0,0,0,.12)!important;text-decoration:none!important;font-size:0!important;line-height:1!important;cursor:pointer!important;touch-action:manipulation;-webkit-tap-highlight-color:transparent}',
            '.u5-mobile-return{background:var(--u5-tool-color,#222)!important;color:var(--u5-tool-background,#fff)!important;border-color:var(--u5-tool-color,#222)!important}',
            '#webapp_monafloat .u5-mobile-tool:hover{background:var(--u5-tool-hover,#f4f4f4)!important}',
            '.u5-mobile-return:hover{background:var(--u5-tool-return-hover,#383838)!important}',
            '#webapp_monafloat .u5-mobile-tool:focus-visible,.u5-mobile-return:focus-visible{outline:3px solid var(--u5-tool-focus,#1a73e8)!important;outline-offset:2px!important}',
            '#webapp_monafloat #webapp_monaclose.u5-mobile-tool{background:var(--u5-tool-close-background,#e63320)!important;border-color:var(--u5-tool-close-background,#e63320)!important;color:var(--u5-tool-close-color,#fff)!important;margin-bottom:0!important}',
            '#webapp_monafloat #webapp_monaclose.u5-mobile-tool:hover{background:var(--u5-tool-close-hover,#c92c1c)!important;border-color:var(--u5-tool-close-hover,#c92c1c)!important}',
            '#webapp_monafloat .u5-mobile-tool svg,.u5-mobile-return svg{display:block!important;width:22px!important;height:22px!important;pointer-events:none}',
            '#webapp_monafloat .u5-mobile-tool,.u5-mobile-return-left{border-left-width:0!important;border-top-left-radius:0!important;border-bottom-left-radius:0!important}',
            '.u5-mobile-return-left{left:0!important;left:env(safe-area-inset-left,0px)!important}',
            '.u5-mobile-return-right{right:0!important;right:env(safe-area-inset-right,0px)!important;border-right-width:0!important;border-top-right-radius:0!important;border-bottom-right-radius:0!important}'
        ].join('\n');
    }

    function icon(kind) {
        var svg = document.createElementNS(svgNS, 'svg');
        var attributes = {viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false', fill: 'none', stroke: 'currentColor', 'stroke-width': '1.8', 'stroke-linecap': 'round', 'stroke-linejoin': 'round'};
        Object.keys(attributes).forEach(function (name) { svg.setAttribute(name, attributes[name]); });
        function shape(name, values) {
            var node = document.createElementNS(svgNS, name);
            Object.keys(values).forEach(function (key) { node.setAttribute(key, values[key]); });
            svg.appendChild(node);
        }
        if (kind === 'close') {
            shape('path', {d: 'M6 6l12 12M18 6L6 18'});
        } else if (kind === 'desktop') {
            shape('rect', {x: '3', y: '4', width: '18', height: '13', rx: '1.5'});
            shape('path', {d: 'M8 21h8M12 17v4'});
        } else if (kind === 'search') {
            shape('circle', {cx: '10.5', cy: '10.5', r: '6.5'});
            shape('path', {d: 'M15.5 15.5L21 21'});
        } else {
            shape('rect', {x: '6.5', y: '2', width: '11', height: '20', rx: '2'});
            shape('path', {d: 'M10 5h4M11.5 19h1'});
        }
        return svg;
    }

    // Legacy mobile objects supply both the cookie assignment and the navigation.
    // Replace only the standard navigation tail to retain each site's cookie scope.
    function fixViewSwitch(control, forcedParameter) {
        var handler = control.getAttribute('onclick') || '';
        var tail = "location.href=location.href.replace(/" + forcedParameter + "/,'')";
        if (handler.indexOf('u5cmsfrcthsvw=') < 0 || !handler.endsWith(tail)) return;
        control.setAttribute('onclick', handler.slice(0, -tail.length) +
            "window.u5NavigateClassicView('" + forcedParameter + "')");
    }

    var sectionKey = 'u5ClassicViewSection';

    // A reload can restore the toolbar's old scroll offset after the layout changes.
    window.addEventListener('pageshow', function () {
        try {
            var destination = sessionStorage.getItem(sectionKey);
            if (!destination) return;
            sessionStorage.removeItem(sectionKey);
            if (destination !== location.href || !location.hash) return;
            var name = decodeURIComponent(location.hash.slice(1));
            var section = document.getElementById(name) || document.getElementsByName(name)[0];
            if (section) requestAnimationFrame(function () { section.scrollIntoView(); });
        } catch (ignored) {
            // Native navigation still works when storage is unavailable.
        }
    });

    window.u5NavigateClassicView = function (forcedParameter) {
        var address = new URL(window.location.href);
        var fields = address.search.slice(1).split('&');
        if (fields.indexOf(forcedParameter) !== -1) {
            address.search = fields.filter(function (field) { return field !== forcedParameter; }).join('&');
        }
        if (address.hash) {
            try { sessionStorage.setItem(sectionKey, address.href); } catch (ignored) {}
        }
        if (address.href === window.location.href) window.location.reload();
        else window.location.assign(address.href);
    };

    function decorate(control, kind, label) {
        if (!control) return;
        if (kind === 'desktop') fixViewSwitch(control, 'mobile=on');
        if (kind === 'mobile') fixViewSwitch(control, 'mobile=off');
        control.classList.add(kind === 'mobile' ? 'u5-mobile-return' : 'u5-mobile-tool');
        control.setAttribute('aria-label', label);
        control.setAttribute('title', label);
        if (control.tagName !== 'A' && control.tagName !== 'BUTTON') {
            control.setAttribute('role', 'button');
            control.setAttribute('tabindex', '0');
        }
        if (control.getAttribute('data-u5-mobile-icon') !== kind ||
            control.childNodes.length !== 1 || !control.querySelector('svg')) {
            while (control.firstChild) control.removeChild(control.firstChild);
            control.appendChild(icon(kind));
            control.setAttribute('data-u5-mobile-icon', kind);
        }
    }

    function enhance() {
        if (excluded()) return;
        var bar = document.getElementById('webapp_monafloat');
        var controls = document.querySelectorAll('#webapp_monadesktop');
        if (!bar && !controls.length) return;
        styles();
        var text = labels();
        if (bar) {
            var menu = document.getElementById('webapp_mona');
            if (menu) menu.classList.add('u5-mobile-tools-menu');
            bar.classList.add('u5-mobile-tools');
            bar.setAttribute('role', 'group');
            bar.setAttribute('aria-label', text[0]);
            var close = bar.querySelector('#webapp_monaclose');
            if (close && !close.getAttribute('data-u5-mobile-icon') && close.style.backgroundColor) {
                bar.style.setProperty('--u5-tool-close-background', close.style.backgroundColor);
            }
            decorate(close, 'close', text[1]);
            if (close) close.setAttribute('aria-controls', 'webapp_mona');
            decorate(bar.querySelector('#webapp_monadesktop'), 'desktop', text[2]);
            var search = bar.querySelector('a[href*="c=_search"]');
            decorate(search, 'search', text[3]);
            if (search && search.parentElement !== bar) search.parentElement.classList.add('u5-mobile-tool-wrap');
        }
        for (var i = 0; i < controls.length; i++) {
            var control = controls[i];
            if (bar && bar.contains(control)) continue;
            // Some older templates reuse the desktop ID for the return switch.
            if ((control.getAttribute('onclick') || '').indexOf('u5cmsfrcthsvw=mobile') < 0) continue;
            var right = !!(control.style.right && (!control.style.left || control.style.left === 'auto'));
            control.classList.toggle('u5-mobile-return-left', !right);
            control.classList.toggle('u5-mobile-return-right', right);
            decorate(control, 'mobile', text[4]);
        }
    }

    function start() {
        if (excluded()) return;
        enhance();
        if (typeof MutationObserver === 'undefined') return;
        new MutationObserver(function (mutations) {
            if (excluded()) return;
            for (var i = 0; i < mutations.length; i++) {
                var target = mutations[i].target;
                if (target.nodeType === 1 && target.closest && target.closest(selector)) {
                    enhance();
                    return;
                }
                var added = mutations[i].addedNodes;
                for (var j = 0; j < added.length; j++) {
                    var node = added[j];
                    if (node.nodeType === 1 && ((node.matches && node.matches(selector)) || node.querySelector(selector))) {
                        enhance();
                        return;
                    }
                }
            }
        }).observe(document.documentElement, {childList: true, subtree: true});
    }

    document.addEventListener('keydown', function (event) {
        var control = event.target;
        if (excluded() || !control || !control.classList || event.defaultPrevented || event.repeat || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (!control.classList.contains('u5-mobile-tool') && !control.classList.contains('u5-mobile-return')) return;
        if (control.tagName === 'A' || control.tagName === 'BUTTON') return;
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        control.click();
    }, false);

    document.addEventListener('click', function (event) {
        if (excluded() || !event.target.closest || !event.target.closest('#webapp_monafloat #webapp_monaclose')) return;
        window.setTimeout(function () {
            var opener = document.getElementById('webapp_monalinka');
            if (opener) opener.focus();
        }, 0);
    }, false);

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
}());
/* u5CMS classic page tools: END */
