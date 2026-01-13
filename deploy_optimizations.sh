#!/bin/bash

# ========================================
# SCRIPT DE DÉPLOIEMENT DES OPTIMISATIONS
# Support GMC - Performance & Security
# Version: 1.0 - 12 Janvier 2026
# ========================================

set -e  # Arrêter le script en cas d'erreur

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction d'affichage des messages
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Vérification des prérequis
check_prerequisites() {
    log_info "Vérification des prérequis..."

    # Vérifier si on est root ou sudo
    if [[ $EUID -eq 0 ]]; then
        log_warning "Le script est exécuté en tant que root. C'est acceptable pour le déploiement."
    fi

    # Vérifier les outils nécessaires
    local tools=("mysql" "php" "apache2ctl" "systemctl")
    for tool in "${tools[@]}"; do
        if ! command -v "$tool" &> /dev/null; then
            log_error "Outil requis manquant: $tool"
            exit 1
        fi
    done

    log_success "Prérequis vérifiés avec succès."
}

# Configuration de la base de données
setup_database() {
    log_info "Configuration de la base de données..."

    # Demander les informations de connexion
    read -p "Host de la base de données [localhost]: " DB_HOST
    DB_HOST=${DB_HOST:-localhost}

    read -p "Nom de la base de données: " DB_NAME
    if [[ -z "$DB_NAME" ]]; then
        log_error "Le nom de la base de données est requis."
        exit 1
    fi

    read -p "Utilisateur de la base de données: " DB_USER
    if [[ -z "$DB_USER" ]]; then
        log_error "L'utilisateur de la base de données est requis."
        exit 1
    fi

    read -s -p "Mot de passe de la base de données: " DB_PASS
    echo

    # Tester la connexion
    if ! mysql -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASS" -e "USE $DB_NAME; SELECT 1;" &> /dev/null; then
        log_error "Impossible de se connecter à la base de données."
        exit 1
    fi

    log_success "Connexion à la base de données réussie."

    # Exécuter le script d'optimisation de la base de données
    log_info "Exécution des optimisations de base de données..."
    mysql -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" < scripts/advanced_db_optimization.sql

    log_success "Optimisations de base de données appliquées."
}

# Configuration PHP
setup_php() {
    log_info "Configuration de PHP..."

    # Sauvegarder la configuration actuelle
    cp /etc/php/*/apache2/php.ini /etc/php/*/apache2/php.ini.backup 2>/dev/null || true

    # Appliquer les optimisations PHP
    local php_ini="/etc/php/*/apache2/php.ini"

    # Trouver le fichier php.ini correct
    php_ini=$(find /etc/php -name "php.ini" | grep apache2 | head -1)

    if [[ -f "$php_ini" ]]; then
        log_info "Configuration de $php_ini"

        # Optimisations de performance
        sed -i 's/max_execution_time = .*/max_execution_time = 30/' "$php_ini"
        sed -i 's/memory_limit = .*/memory_limit = 256M/' "$php_ini"
        sed -i 's/post_max_size = .*/post_max_size = 20M/' "$php_ini"
        sed -i 's/upload_max_filesize = .*/upload_max_filesize = 10M/' "$php_ini"

        # Optimisations de session
        sed -i 's/session.gc_probability = .*/session.gc_probability = 1/' "$php_ini"
        sed -i 's/session.gc_divisor = .*/session.gc_divisor = 100/' "$php_ini"
        sed -i 's/session.gc_maxlifetime = .*/session.gc_maxlifetime = 1440/' "$php_ini"

        log_success "Configuration PHP optimisée."
    else
        log_warning "Fichier php.ini non trouvé. Configuration manuelle requise."
    fi

    # Configuration OPcache
    if [[ -f "config/opcache.ini" ]]; then
        cp config/opcache.ini /etc/php/*/mods-available/opcache.ini 2>/dev/null || true
        phpenmod opcache 2>/dev/null || log_warning "OPcache pourrait nécessiter une configuration manuelle."
        log_success "OPcache configuré."
    fi
}

# Configuration Apache
setup_apache() {
    log_info "Configuration d'Apache..."

    # Sauvegarder la configuration actuelle
    cp /etc/apache2/apache2.conf /etc/apache2/apache2.conf.backup 2>/dev/null || true

    # Activer les modules nécessaires
    local modules=("deflate" "expires" "headers" "rewrite")
    for module in "${modules[@]}"; do
        a2enmod "$module" 2>/dev/null || log_warning "Module $module pourrait nécessiter une installation."
    done

    # Copier la configuration d'optimisation
    if [[ -f "config/apache_performance.conf" ]]; then
        cp config/apache_performance.conf /etc/apache2/conf-available/supportgmc-performance.conf
        a2enconf supportgmc-performance
        log_success "Configuration Apache appliquée."
    fi

    # Tester la configuration
    if apache2ctl configtest; then
        log_success "Configuration Apache valide."
    else
        log_error "Erreur dans la configuration Apache."
        exit 1
    fi
}

# Configuration des permissions
setup_permissions() {
    log_info "Configuration des permissions..."

    # Permissions pour les fichiers
    find . -type f -name "*.php" -exec chmod 644 {} \;
    find . -type f -name "*.css" -exec chmod 644 {} \;
    find . -type f -name "*.js" -exec chmod 644 {} \;

    # Permissions pour les répertoires
    find . -type d -exec chmod 755 {} \;

    # Permissions spéciales pour les uploads
    chmod 755 uploads/ 2>/dev/null || true
    chmod 755 scripts/ 2>/dev/null || true

    log_success "Permissions configurées."
}

# Création des répertoires de cache
setup_cache_directories() {
    log_info "Configuration des répertoires de cache..."

    # Créer les répertoires de cache
    mkdir -p /tmp/opcache
    mkdir -p /var/cache/apache2/mod_cache_disk
    mkdir -p /var/log/php

    # Permissions des répertoires de cache
    chmod 755 /tmp/opcache
    chmod 755 /var/cache/apache2/mod_cache_disk
    chmod 755 /var/log/php

    log_success "Répertoires de cache configurés."
}

# Redémarrage des services
restart_services() {
    log_info "Redémarrage des services..."

    # Redémarrer Apache
    systemctl restart apache2
    log_success "Apache redémarré."

    # Redémarrer PHP-FPM si présent
    if systemctl is-active --quiet php*-fpm 2>/dev/null; then
        systemctl restart php*-fpm
        log_success "PHP-FPM redémarré."
    fi

    # Redémarrer MySQL/MariaDB
    if systemctl is-active --quiet mysql 2>/dev/null; then
        systemctl restart mysql
        log_success "MySQL redémarré."
    elif systemctl is-active --quiet mariadb 2>/dev/null; then
        systemctl restart mariadb
        log_success "MariaDB redémarré."
    fi
}

# Tests post-déploiement
run_tests() {
    log_info "Exécution des tests post-déploiement..."

    # Tester la connectivité de la base de données
    if php -r "
        require_once 'config/database.php';
        \$db = getDBConnection();
        echo 'Connexion DB: OK\n';
    " 2>/dev/null; then
        log_success "Test de connexion à la base de données réussi."
    else
        log_warning "Test de connexion à la base de données échoué."
    fi

    # Tester le chargement d'une page
    local test_url="http://localhost/index.php"
    if curl -s --max-time 10 "$test_url" > /dev/null; then
        log_success "Test de chargement de page réussi."
    else
        log_warning "Test de chargement de page échoué."
    fi

    # Vérifier les modules Apache
    if apache2ctl -M | grep -q "deflate_module\|expires_module\|headers_module"; then
        log_success "Modules Apache requis activés."
    else
        log_warning "Certains modules Apache pourraient manquer."
    fi
}

# Fonction principale
main() {
    echo "==============================================="
    echo " DÉPLOIEMENT DES OPTIMISATIONS - Support GMC "
    echo "==============================================="

    check_prerequisites
    setup_database
    setup_php
    setup_apache
    setup_permissions
    setup_cache_directories
    restart_services
    run_tests

    echo
    log_success "Déploiement terminé avec succès !"
    echo
    echo "Prochaines étapes recommandées :"
    echo "1. Vérifier les logs pour d'éventuelles erreurs"
    echo "2. Tester l'application dans un navigateur"
    echo "3. Surveiller les performances avec le dashboard de monitoring"
    echo "4. Configurer une sauvegarde automatique des optimisations"
    echo
    echo "Commandes utiles :"
    echo "- Voir les métriques: php includes/performance_monitor.php"
    echo "- Redémarrer les services: systemctl restart apache2"
    echo "- Vérifier les logs: tail -f /var/log/apache2/error.log"
}

# Gestion des options
case "${1:-}" in
    --help|-h)
        echo "Usage: $0 [OPTIONS]"
        echo
        echo "Script de déploiement des optimisations Support GMC"
        echo
        echo "Options:"
        echo "  --help, -h          Afficher cette aide"
        echo "  --test              Exécuter seulement les tests"
        echo "  --database-only     Configurer seulement la base de données"
        echo "  --php-only          Configurer seulement PHP"
        echo "  --apache-only       Configurer seulement Apache"
        echo
        exit 0
        ;;
    --test)
        run_tests
        exit 0
        ;;
    --database-only)
        check_prerequisites
        setup_database
        exit 0
        ;;
    --php-only)
        check_prerequisites
        setup_php
        restart_services
        exit 0
        ;;
    --apache-only)
        check_prerequisites
        setup_apache
        restart_services
        exit 0
        ;;
    *)
        main
        ;;
esac