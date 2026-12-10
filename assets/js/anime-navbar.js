document.addEventListener('DOMContentLoaded', function () {
    var iconFor = function (href) {
        href = (href || '').toLowerCase();
        if (href.indexOf('index') !== -1) return 'home';
        if (href.indexOf('voiture') !== -1) return 'directions_car';
        if (href.indexOf('service') !== -1) return 'build';
        if (href.indexOf('reservation') !== -1) return 'event';
        if (href.indexOf('contact') !== -1) return 'mail';
        if (href.indexOf('login') !== -1 || href.indexOf('profile') !== -1) return 'account_circle';
        return 'article';
    };

    document.querySelectorAll('.header').forEach(function (header) {
        var nav = header.querySelector('.nav, #navMenu, #nav-menu, #main-nav');
        if (!nav) return;

        nav.classList.add('anime-nav');
        var links = Array.prototype.slice.call(nav.querySelectorAll('.nav-item > a, a[href]'));
        links = links.filter(function (link) { return !link.closest('.user-info'); });
        if (!links.length) return;

        // Préfixer les icônes nécessaires si pas encore créées
        links.forEach(function (link) {
            if (!link.querySelector('.material-icons')) {
                var icon = document.createElement('i');
                icon.className = 'material-icons';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = iconFor(link.getAttribute('href'));
                link.prepend(icon);
            }
        });

        // Créer l'indicateur s'il n'existe pas déjà
        var indicator = nav.querySelector('.anime-nav-indicator');
        if (!indicator) {
            indicator = document.createElement('span');
            indicator.className = 'anime-nav-indicator';
            nav.prepend(indicator);
        }

        // Détection de la page active
        var path = window.location.pathname.toLowerCase().split('/').pop() || 'index.php';
        if (!path || path === '') path = 'index.php';
        if (path.indexOf('voituredetails') !== -1) path = 'voitures.php';
        if (path.indexOf('contact_confirmation') !== -1) path = 'contact.php';

        var activeLink = links.find(function (link) {
            var href = (link.getAttribute('href') || '').toLowerCase().split('?')[0];
            return href === path || (path === 'index.php' && (href === '' || href === 'index.php'));
        }) || null;

        var setPillState = function (targetLink) {
            links.forEach(function (l) {
                l.classList.remove('nav-pill-active');
            });
            if (targetLink) {
                targetLink.classList.add('nav-pill-active');
            }
        };

        var moveIndicator = function (link, immediate) {
            if (!link || window.innerWidth <= 992) {
                indicator.style.opacity = '0';
                setPillState(null);
                return;
            }

            var navRect = nav.getBoundingClientRect();
            var linkRect = link.getBoundingClientRect();

            // Coordonnées relatives précises par rapport au padding-box de .anime-nav
            var borderLeft = nav.clientLeft || 0;
            var borderTop = nav.clientTop || 0;
            var left = linkRect.left - navRect.left - borderLeft;
            var top = linkRect.top - navRect.top - borderTop;

            if (immediate) {
                var prevTransition = indicator.style.transition;
                indicator.style.transition = 'none';
                indicator.style.width = linkRect.width + 'px';
                indicator.style.height = linkRect.height + 'px';
                indicator.style.transform = 'translate3d(' + Math.round(left) + 'px, ' + Math.round(top) + 'px, 0)';
                indicator.style.opacity = '1';
                indicator.offsetHeight; // Forcer le reflow
                indicator.style.transition = prevTransition;
            } else {
                indicator.style.width = linkRect.width + 'px';
                indicator.style.height = linkRect.height + 'px';
                indicator.style.transform = 'translate3d(' + Math.round(left) + 'px, ' + Math.round(top) + 'px, 0)';
                indicator.style.opacity = '1';
            }

            setPillState(link);
        };

        // État initial
        if (activeLink) {
            activeLink.setAttribute('aria-current', 'page');
            moveIndicator(activeLink, true);
        } else {
            indicator.style.opacity = '0';
        }

        // Écouteurs de survol
        links.forEach(function (link) {
            link.addEventListener('mouseenter', function () {
                moveIndicator(link, false);
            });
            link.addEventListener('focus', function () {
                moveIndicator(link, false);
            });
        });

        nav.addEventListener('mouseleave', function () {
            if (activeLink) {
                moveIndicator(activeLink, false);
            } else {
                indicator.style.opacity = '0';
                setPillState(null);
            }
        });

        // GESTION UNIFIÉE DU MENU HAMBURGER MOBILE SUR TOUTES LES PAGES
        var rawHamburger = header.querySelector('.hamburger, #hamburger-btn, #hamburgerBtn, #hamburger, #mobile-menu');
        if (rawHamburger) {
            // Cloner et remplacer le bouton pour purger tout ancien écouteur résiduel et éviter les doubles clics
            var hamburger = rawHamburger.cloneNode(true);
            rawHamburger.parentNode.replaceChild(hamburger, rawHamburger);

            hamburger.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var isOpen = nav.classList.toggle('active');
                hamburger.classList.toggle('active', isOpen);
                hamburger.classList.toggle('is-active', isOpen);
                hamburger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            // Fermer si clic en dehors du header
            document.addEventListener('click', function (e) {
                if (!header.contains(e.target)) {
                    nav.classList.remove('active');
                    hamburger.classList.remove('active');
                    hamburger.classList.remove('is-active');
                    hamburger.setAttribute('aria-expanded', 'false');
                }
            });

            // Fermer si clic sur un lien du menu sur mobile
            links.forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth <= 992) {
                        nav.classList.remove('active');
                        hamburger.classList.remove('active');
                        hamburger.classList.remove('is-active');
                        hamburger.setAttribute('aria-expanded', 'false');
                    }
                });
            });
        }

        // Ajustement lors du redimensionnement
        window.addEventListener('resize', function () {
            if (window.innerWidth > 992) {
                nav.classList.remove('active');
                if (hamburger) {
                    hamburger.classList.remove('active');
                    hamburger.classList.remove('is-active');
                    hamburger.setAttribute('aria-expanded', 'false');
                }
                if (activeLink) {
                    moveIndicator(activeLink, true);
                } else {
                    indicator.style.opacity = '0';
                }
            } else {
                indicator.style.opacity = '0';
                setPillState(null);
            }
        });

        // Recalcul précis au chargement complet (images et polices Google Fonts)
        window.addEventListener('load', function () {
            if (activeLink) moveIndicator(activeLink, true);
        });

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                if (activeLink) moveIndicator(activeLink, true);
            });
        }
    });
});

