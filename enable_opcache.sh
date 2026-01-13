#!/bin/bash

# ========================================
# ACTIVATION OPCACHE - Support GMC
# Script rapide pour activer OPcache
# ========================================

echo "🔧 ACTIVATION OPCACHE"
echo "===================="
echo ""

# Vérifier si en root
if [[ $EUID -ne 0 ]]; then
   echo "❌ Ce script doit être exécuté en tant que root (sudo)"
   echo ""
   echo "Utilisez: sudo bash enable_opcache.sh"
   exit 1
fi

# Trouver les fichiers php.ini
PHP_VERSIONS=$(find /etc/php -name "php.ini" -path "*/apache2/*" 2>/dev/null)

if [ -z "$PHP_VERSIONS" ]; then
    echo "⚠️  Aucun fichier php.ini trouvé pour Apache"
    echo "Essayez: find /etc/php -name 'php.ini'"
    exit 1
fi

echo "📍 Fichiers PHP.INI trouvés:"
echo "$PHP_VERSIONS"
echo ""

# Activer OPcache pour chaque version PHP
for php_ini in $PHP_VERSIONS; do
    echo "📝 Configuration de: $php_ini"

    # Vérifier si opcache.enable existe
    if grep -q "^opcache.enable\s*=" "$php_ini"; then
        # Remplacer la valeur existante
        sed -i 's/^opcache.enable\s*=.*/opcache.enable=1/' "$php_ini"
        echo "  ✅ opcache.enable = 1"
    else
        # Ajouter la ligne
        echo "opcache.enable=1" >> "$php_ini"
        echo "  ✅ opcache.enable ajouté = 1"
    fi

    # Ajouter/Mettre à jour les autres paramètres OPcache
    if ! grep -q "^opcache.memory_consumption" "$php_ini"; then
        echo "opcache.memory_consumption=256" >> "$php_ini"
    fi

    if ! grep -q "^opcache.max_accelerated_files" "$php_ini"; then
        echo "opcache.max_accelerated_files=7963" >> "$php_ini"
    fi

    if ! grep -q "^opcache.revalidate_freq" "$php_ini"; then
        echo "opcache.revalidate_freq=0" >> "$php_ini"
    fi

    echo ""
done

# Vérifier les modules PHP
echo "🔍 Vérification des modules PHP..."

PHP_BIN=$(which php)
if [ -z "$PHP_BIN" ]; then
    echo "⚠️  PHP n'a pas pu être trouvé"
else
    $PHP_BIN -m | grep -i opcache > /dev/null
    if [ $? -eq 0 ]; then
        echo "✅ OPcache module trouvé"
    else
        echo "⚠️  OPcache module non activé. Essayez:"
        echo "   sudo phpenmod opcache"
    fi
fi

# Redémarrer Apache
echo ""
echo "🔄 Redémarrage d'Apache..."
systemctl restart apache2

if [ $? -eq 0 ]; then
    echo "✅ Apache redémarré avec succès"
else
    echo "❌ Erreur lors du redémarrage d'Apache"
    exit 1
fi

echo ""
echo "✅ OPcache a été activé avec succès!"
echo ""
echo "Vérification:"
echo "  php -r \"var_dump(opcache_get_status());\" | head -20"
echo ""
