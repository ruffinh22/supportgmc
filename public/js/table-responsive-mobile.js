// ========================================
// OPTIMISATIONS TABLEAU MOBILE RÉUTILISABLE
// Lazy loading, tooltips, drag-scroll, animations
// ========================================

/**
 * Initialiser tous les optimisations pour les tableaux responsive
 */
function initTableMobileOptimizations() {
    initTableLazyLoading();
    initTableTooltips();
    initTableScrollIndicator();
    initAutoScrollDemo();
    initDragScroll();

    // Réinitialiser les tooltips après 1 seconde (chargement lazy)
    setTimeout(() => {
        initTableTooltips();
    }, 1000);
}

/**
 * 1. LAZY LOADING - Charger les lignes si > 20 lignes
 */
function initTableLazyLoading() {
    const tables = document.querySelectorAll('.table');
    
    tables.forEach(table => {
        const tableRows = table.querySelectorAll('tbody tr');
        const THRESHOLD = 20;
        
        if (tableRows.length > THRESHOLD) {
            // Masquer les lignes au-delà du seuil
            tableRows.forEach((row, index) => {
                if (index >= THRESHOLD) {
                    row.style.display = 'none';
                    row.classList.add('table-lazy-loading');
                }
            });

            // Observer pour charger à l'approche
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.display = '';
                        observer.unobserve(entry.target);
                    }
                });
            });

            // Observer les dernières lignes
            tableRows.slice(-5).forEach(row => {
                observer.observe(row);
            });
        }
    });
}

/**
 * 2. TOOLTIPS - Initialiser les tooltips Bootstrap
 */
function initTableTooltips() {
    const tableCells = document.querySelectorAll('.table-responsive tbody td');
    
    tableCells.forEach(cell => {
        // Vérifier si le texte est tronqué
        if (cell.scrollWidth > cell.clientWidth) {
            const title = cell.textContent.trim();
            cell.setAttribute('data-bs-toggle', 'tooltip');
            cell.setAttribute('data-bs-placement', 'top');
            cell.setAttribute('data-bs-title', title);
            
            // Initialiser le tooltip Bootstrap si disponible
            if (typeof bootstrap !== 'undefined') {
                try {
                    new bootstrap.Tooltip(cell);
                } catch (e) {
                    // Ignore si Bootstrap n'est pas disponible
                }
            }
        }
    });
}

/**
 * 3. ÉVÉNEMENTS TABLE-RESPONSIVE - Ajouter classe au scroll
 */
function initTableScrollIndicator() {
    const tableResponsives = document.querySelectorAll('.table-responsive');
    
    tableResponsives.forEach(tableResponsive => {
        if (!tableResponsive) return;

        // Ajouter classe quand on scrolle
        tableResponsive.addEventListener('scroll', function() {
            if (this.scrollLeft > 0) {
                this.classList.add('is-scrolled');
            } else {
                this.classList.remove('is-scrolled');
            }
        });

        // Vérifier si on peut scroller
        if (tableResponsive.scrollWidth > tableResponsive.clientWidth) {
            tableResponsive.style.overflowX = 'auto';
        }
    });
}

/**
 * 4. ANIMATION - Auto-scroll démo
 */
function initAutoScrollDemo() {
    const tableResponsives = document.querySelectorAll('.table-responsive');
    
    tableResponsives.forEach(tableResponsive => {
        if (!tableResponsive || window.innerWidth >= 992) return;

        // Attendre 2 secondes, puis scroller
        setTimeout(() => {
            // Scroll smooth à droite
            tableResponsive.scrollLeft = 100;
            
            // Revenir après 2 secondes
            setTimeout(() => {
                tableResponsive.scrollLeft = 0;
            }, 2000);
        }, 2000);
    });
}

/**
 * 5. CURSEUR GRAB - Ajouter drag pour desktop
 */
function initDragScroll() {
    const tableResponsives = document.querySelectorAll('.table-responsive');
    
    tableResponsives.forEach(tableResponsive => {
        if (!tableResponsive || window.innerWidth < 992) return;

        let isDown = false;
        let startX;
        let scrollLeft;

        tableResponsive.addEventListener('mousedown', (e) => {
            isDown = true;
            tableResponsive.style.cursor = 'grabbing';
            startX = e.pageX - tableResponsive.offsetLeft;
            scrollLeft = tableResponsive.scrollLeft;
        });

        tableResponsive.addEventListener('mouseleave', () => {
            isDown = false;
            tableResponsive.style.cursor = 'grab';
        });

        tableResponsive.addEventListener('mouseup', () => {
            isDown = false;
            tableResponsive.style.cursor = 'grab';
        });

        tableResponsive.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - tableResponsive.offsetLeft;
            const walk = (x - startX) * 1;
            tableResponsive.scrollLeft = scrollLeft - walk;
        });
    });
}

// Initialiser au chargement du DOM
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTableMobileOptimizations);
} else {
    initTableMobileOptimizations();
}
