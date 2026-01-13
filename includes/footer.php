</main> <!-- Fin du container-fluid qui est ouvert dans header.php -->

<footer class="footer mt-auto bg-light" role="contentinfo" aria-label="Pied de page du site" style="padding: 8px 0; position: fixed; bottom: 0; left: 0; right: 0; z-index: 999; border-top: 1px solid #dee2e6; background: linear-gradient(135deg, #f8f9fa 0%, #ecf0f1 100%); box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);">
    <div class="container-fluid d-flex justify-content-between align-items-center" style="padding: 0 1rem;">
        <div class="text-center flex-grow-1">
            <span class="text-muted" style="font-size: 0.75rem; line-height: 1.5; display: block;">© <?php echo date('Y'); ?> SUPPORT GMC</span>
        </div>
        <div>
            <button id="backButton" class="btn btn-sm btn-outline-primary rounded-pill" style="font-size: 0.75rem; padding: 0.35rem 0.75rem; border: 1px solid #003366; color: #003366; font-weight: 500; transition: all 0.3s ease;" 
                    onmouseover="this.style.background='linear-gradient(135deg, #003366 0%, #4D6F8F 100%)'; this.style.color='white'; this.style.borderColor='#003366';" 
                    onmouseout="this.style.background='transparent'; this.style.color='#003366'; this.style.borderColor='#003366';">
                <i class="fas fa-arrow-left me-1"></i>Retour
            </button>
        </div>
    </div>
</footer>

<!-- Ajuster le padding du body pour compenser le footer fixe -->
<style>
    body {
        padding-bottom: 50px !important;
    }
</style>

<script>
// Bouton retour professionnel
// ========================================
// OPTIMISATION SCROLL TABLEAU MOBILE
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    const tableResponsive = document.querySelector('.table-responsive');
    
    if (tableResponsive && window.innerWidth <= 991) {
        
        // 1. Détecter quand l'utilisateur a scrollé
        let scrollTimeout;
        tableResponsive.addEventListener('scroll', function() {
            // Ajouter classe "scrolled" après scroll
            this.classList.add('scrolled');
            
            // Retirer la classe après 2 secondes d'inactivité
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                this.classList.remove('scrolled');
            }, 2000);
        });
        
        // 2. Auto-scroll au centre au premier chargement (optionnel)
        setTimeout(() => {
            if (tableResponsive.scrollLeft === 0) {
                tableResponsive.scrollLeft = 150; // Scroll léger pour montrer qu'on peut scroller
                setTimeout(() => {
                    tableResponsive.scrollLeft = 0; // Retour à la position initiale
                }, 300);
            }
        }, 500);
        
        // 3. Indicateur visuel de position de scroll
        function updateScrollIndicator() {
            const scrollLeft = tableResponsive.scrollLeft;
            const scrollWidth = tableResponsive.scrollWidth;
            const clientWidth = tableResponsive.clientWidth;
            const scrollPercentage = (scrollLeft / (scrollWidth - clientWidth)) * 100;
            
            // Vous pouvez utiliser scrollPercentage pour afficher un indicateur
            // console.log('Scroll: ' + scrollPercentage.toFixed(0) + '%');
        }
        
        tableResponsive.addEventListener('scroll', updateScrollIndicator);
        
        // 4. Support du swipe tactile amélioré (momentum scrolling)
        let isDown = false;
        let startX;
        let scrollLeftStart;
        
        tableResponsive.addEventListener('mousedown', (e) => {
            isDown = true;
            startX = e.pageX - tableResponsive.offsetLeft;
            scrollLeftStart = tableResponsive.scrollLeft;
            tableResponsive.style.cursor = 'grabbing';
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
            const walk = (x - startX) * 2; // Vitesse de scroll
            tableResponsive.scrollLeft = scrollLeftStart - walk;
        });
        
        // 5. Afficher un indicateur de scroll disponible
        const showScrollHint = () => {
            const scrollWidth = tableResponsive.scrollWidth;
            const clientWidth = tableResponsive.clientWidth;
            
            if (scrollWidth > clientWidth) {
                // Le tableau est scrollable
                tableResponsive.style.cursor = 'grab';
                
                // Ajouter un attribut pour le CSS
                tableResponsive.setAttribute('data-scrollable', 'true');
            } else {
                tableResponsive.setAttribute('data-scrollable', 'false');
            }
        };
        
        showScrollHint();
        window.addEventListener('resize', showScrollHint);
    }
});

// ========================================
// TOOLTIP POUR TEXTES TRONQUÉS
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth <= 991) {
        // Ajouter des tooltips pour les textes tronqués
        const tableCells = document.querySelectorAll('.table tbody td:nth-child(3)');
        
        tableCells.forEach(cell => {
            if (cell.scrollWidth > cell.clientWidth) {
                cell.setAttribute('title', cell.textContent.trim());
                cell.style.cursor = 'help';
            }
        });
    }
});

// ========================================
// STICKY HEADER AU SCROLL VERTICAL
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('.table-responsive .table');
    const thead = table?.querySelector('thead');
    
    if (thead && window.innerWidth <= 991) {
        window.addEventListener('scroll', function() {
            const tableTop = table.getBoundingClientRect().top;
            
            if (tableTop <= 60) { // 60px = hauteur navbar
                thead.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.15)';
            } else {
                thead.style.boxShadow = 'none';
            }
        });
    }
});

// ========================================
// PERFORMANCE: Lazy load des lignes
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth <= 991) {
        const table = document.querySelector('.table-responsive .table tbody');
        const rows = table?.querySelectorAll('tr');
        
        if (rows && rows.length > 20) {
            // Si plus de 20 lignes, charger progressivement
            rows.forEach((row, index) => {
                if (index > 15) {
                    row.style.display = 'none';
                }
            });
            
            // Ajouter bouton "Voir plus"
            const btnContainer = document.createElement('div');
            btnContainer.className = 'text-center my-3';
            btnContainer.innerHTML = '<button class="btn btn-outline-primary btn-sm" id="loadMoreRows"><i class="fas fa-chevron-down me-2"></i>Afficher plus</button>';
            
            document.querySelector('.table-responsive').after(btnContainer);
            
            document.getElementById('loadMoreRows')?.addEventListener('click', function() {
                rows.forEach(row => row.style.display = '');
                btnContainer.remove();
            });
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const backButton = document.getElementById('backButton');
    if (backButton) {
        backButton.addEventListener('click', function(e) {
            e.preventDefault();
            if (document.referrer) {
                window.location.href = document.referrer;
            } else {
                window.history.back();
            }
        });
    }
});
</script>

<!-- jQuery doit être chargé AVANT DataTables -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap Bundle with Popper (local) -->
<script src="<?php echo $base_url; ?>/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="<?php echo $base_url; ?>/vendor/chart.js/chart.umd.min.js"></script>
<!-- DataTables Core JS -->
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
<!-- DataTables Bootstrap 5 Integration -->
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

<!-- Floating Back Button -->
<script src="<?php echo $base_url; ?>/js/floating-back-button.js"></script>

<!-- JS Responsive Mobile pour Tableaux -->
<script src="<?php echo $base_url; ?>/js/table-responsive-mobile.js"></script>

</body>
</html>
<?php
// Fermer la connexion à la base de données si elle existe et est ouverte.
// C'est la meilleure pratique de le faire dans un fichier commun de pied de page.
// Fermer la connexion uniquement si elle est ouverte et valide
if (isset($link) && $link instanceof mysqli) {
    try {
        if (!is_null($link->thread_id) && $link->thread_id > 0) {
            mysqli_close($link);
        }
    } catch (Throwable $e) {
        // Connexion déjà fermée, ignorer l'erreur
        error_log('Tentative de fermeture d\'une connexion MySQL déjà fermée: ' . $e->getMessage());
    }
}
?>
