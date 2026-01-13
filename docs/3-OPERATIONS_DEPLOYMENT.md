# 🚀 OPÉRATIONS & DÉPLOIEMENT

---

## 🌐 DÉPLOIEMENT OVH

### Prérequis
- Serveur OVH (VPS/Dédié)
- SSH accès
- PHP 7.4+
- MySQL 5.7+
- Apache 2.4+

### 1. Préparation Serveur

```bash
# Connexion SSH
ssh user@your-ovh-server

# Mise à jour système
sudo apt update && apt upgrade -y

# Installation dépendances
sudo apt install -y \
    apache2 \
    mysql-server \
    php7.4 \
    php7.4-mysql \
    php7.4-xml \
    php7.4-gd \
    php7.4-curl \
    php7.4-json \
    php7.4-mbstring \
    libapache2-mod-php7.4 \
    composer \
    git
```

### 2. Configuration Apache

```bash
# Activer modules requis
sudo a2enmod rewrite
sudo a2enmod php7.4
sudo systemctl restart apache2

# Virtual Host
sudo nano /etc/apache2/sites-available/supportgmc.conf
```

**Contenu VirtualHost**:
```apache
<VirtualHost *:80>
    ServerName supportgmc.youromain.com
    DocumentRoot /var/www/supportgmc/public

    <Directory /var/www/supportgmc/public>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
        
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
        </IfModule>
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/supportgmc-error.log
    CustomLog ${APACHE_LOG_DIR}/supportgmc-access.log combined
</VirtualHost>
```

```bash
# Activer site
sudo a2ensite supportgmc.conf
sudo systemctl reload apache2
```

### 3. Déploiement Code

```bash
# Cloner repo (ou scp)
cd /var/www
sudo git clone your-repo supportgmc
cd supportgmc

# Permissions
sudo chown -R www-data:www-data /var/www/supportgmc
sudo chmod 755 uploads/
sudo chmod 755 scripts/
```

### 4. Configuration Base de Données

```bash
# Connexion MySQL
mysql -u root

# Créer base
CREATE DATABASE palladvticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'support_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON palladvticket.* TO 'support_user'@'localhost';
FLUSH PRIVILEGES;
```

```bash
# Charger schéma
mysql -u support_user -p palladvticket < palladvticket_mysql_db.sql
```

### 5. Créer Indexes (Performance)

```bash
# Via SSH
php create_missing_indexes.php

# Résultat attendu: ✅ 50+ indexes créés
```

### 6. Configuration OPCache

```bash
# Activer OPCache
sudo nano /etc/php/7.4/mods-available/opcache.ini
```

**Paramètres OPCache**:
```ini
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.max_wasted_percentage=5
opcache.validate_timestamps=0
opcache.revalidate_freq=0
```

```bash
# Redémarrer PHP-FPM
sudo systemctl restart php7.4-fpm
```

### 7. Configuration HTTPS (SSL)

```bash
# Installer Certbot
sudo apt install certbot python3-certbot-apache -y

# Générer certificat
sudo certbot certonly --apache -d supportgmc.yourdomain.com

# Auto-renouvellement
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
```

**Mise à jour VirtualHost** (port 443):
```apache
<VirtualHost *:443>
    ServerName supportgmc.yourdomain.com
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/supportgmc.yourdomain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/supportgmc.yourdomain.com/privkey.pem
    # ... reste configuration
</VirtualHost>
```

### 8. Sécurisation Configuration

```bash
# Fichier config/app_config.php
HTTPS=true
ENVIRONMENT=production

# Fichier config/database.php
$db_user = 'support_user'
$db_pass = 'secure_password'  # NON: actual password
```

---

## 🔍 MONITORING & MAINTENANCE

### Monitoring Performance

**Vérification OPCache**:
```bash
# Créer script info_opcache.php
php opcache_get_status();
```

**Memory & CPU**:
```bash
# Affichage temps réel
top
# ou
htop

# Mémoire PHP
grep memory_usage /var/log/apache2/access.log
```

**Database Performance**:
```sql
-- Logs lents queries
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;

-- Vérifier indexes
EXPLAIN SELECT * FROM tickets WHERE status = 'open';
```

### Health Check Automatisé

```bash
#!/bin/bash
# /usr/local/bin/supportgmc-health-check.sh

# Vérifier Apache
systemctl is-active --quiet apache2 && echo "✅ Apache" || echo "❌ Apache"

# Vérifier MySQL
mysqladmin -u root ping > /dev/null && echo "✅ MySQL" || echo "❌ MySQL"

# Vérifier Disk
DISK=$(df / | awk 'NR==2 {print $5}' | sed 's/%//')
[[ $DISK -lt 90 ]] && echo "✅ Disk" || echo "❌ Disk $DISK%"

# Vérifier PHP errors
tail -5 /var/log/apache2/error.log
```

### Logs à Monitorer

```bash
# Apache access logs
tail -f /var/log/apache2/access.log

# Apache errors
tail -f /var/log/apache2/error.log

# MySQL errors
tail -f /var/log/mysql/error.log

# Application audit logs
# Via Admin Panel → Audit Logs
```

---

## 🛠️ MAINTENANCE RÉGULIÈRE

### Sauvegardes

```bash
#!/bin/bash
# /usr/local/bin/backup-supportgmc.sh

DATE=$(date +%Y%m%d_%H%M%S)

# Backup base de données
mysqldump -u support_user -p palladvticket > /backups/db_$DATE.sql

# Backup fichiers
tar -czf /backups/files_$DATE.tar.gz /var/www/supportgmc/

# Garder 30 jours
find /backups -mtime +30 -delete

echo "✅ Backup $DATE complété"
```

**Schedule**:
```bash
# Cron tous les jours à 3h du matin
0 3 * * * /usr/local/bin/backup-supportgmc.sh >> /var/log/backup.log 2>&1
```

### Mises à Jour

```bash
# Système
sudo apt update && apt upgrade -y

# PHP
sudo apt upgrade php7.4 -y
sudo systemctl restart php7.4-fpm

# MySQL
sudo apt upgrade mysql-server -y
sudo systemctl restart mysql

# Composer (PHP dependencies)
cd /var/www/supportgmc
sudo composer update
```

### Nettoyage Régulier

```bash
# Vider OPCache tous les mois
sudo rm -rf /var/run/php/*/opcache

# Nettoyer uploads temporaires (>30 jours)
find /var/www/supportgmc/uploads -mtime +30 -delete

# Nettoyer logs apache (>90 jours)
find /var/log/apache2 -mtime +90 -delete
```

---

## ⚠️ TROUBLESHOOTING PRODUCTION

### "White Page" / 500 Error

```bash
# 1. Vérifier PHP errors
tail -20 /var/log/apache2/error.log

# 2. Vérifier permissions
sudo chown -R www-data:www-data /var/www/supportgmc

# 3. Vérifier config.php
php -l config/database.php

# 4. Redémarrer Apache
sudo systemctl restart apache2
```

### "Database Connection Failed"

```bash
# 1. Vérifier MySQL running
sudo systemctl status mysql

# 2. Vérifier credentials
mysql -u support_user -p -h localhost

# 3. Vérifier table existe
SHOW DATABASES;
USE palladvticket;
SHOW TABLES;
```

### "Slow Performance"

```bash
# 1. Vérifier OPCache
php opcache_get_status()

# 2. Vérifier indexes
php verify_indexes.php

# 3. Vérifier memory Apache
free -h
ps aux | grep apache

# 4. Optimiser queries (voir logs lents)
SHOW ENGINE INNODB STATUS;
```

### "Disk Full"

```bash
# 1. Vérifier espace
df -h

# 2. Trouver gros fichiers
du -sh /* | sort -rh

# 3. Nettoyer logs
sudo truncate -s 0 /var/log/apache2/*.log

# 4. Nettoyer cache
sudo rm -rf /var/run/php/*
```

---

## 🧪 TESTING COMPLET

### Tests Avant Production

```bash
# 1. Tests performance
php test_optimizations.php

# 2. Tests sécurité
php test_phase5_security.php

# 3. Tests base de données
php test_db.php

# 4. Tests généraux
php test_123.php
```

**Résultat attendu**: ✅ Tous les tests passent

### Tests de Charge

```bash
# Installation Apache Bench
sudo apt install apache2-utils

# Test simple (100 req, 10 concurrentes)
ab -n 100 -c 10 http://supportgmc.yourdomain.com/public/dashboard.php

# Test réaliste (1000 req)
ab -n 1000 -c 50 http://supportgmc.yourdomain.com/public/dashboard.php
```

### Monitoring des Tests

```bash
# Pendant test, afficher ressources
watch -n 1 'free -h && echo "---" && ps aux | grep apache | wc -l'
```

---

## ♿ ACCESSIBILITY

### Tests Accessibility

```bash
# Outils recommandés:
- WebAIM (WCAG 2.1 AA)
- Lighthouse (Chrome DevTools)
- axe DevTools (browser extension)
```

### Checklist Accessibility

✅ ARIA labels sur boutons
✅ Alt text sur images
✅ Contrast ratio ≥ 4.5:1
✅ Font size ≥ 12px mobile
✅ Touch targets ≥ 44x44px
✅ Keyboard navigation complète
✅ Form labels avec <label>

### Amélioration Mobile

```html
<!-- Viewport meta tag -->
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Touch icons -->
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<!-- Font sizing -->
body { font-size: 16px; } /* min pour mobile */
```

---

## 📋 CHECKLIST DÉPLOIEMENT

### Avant Déploiement
- ☐ Tous les tests passent ✅
- ☐ Indexes créés (50+)
- ☐ OPCache activé
- ☐ HTTPS configuré
- ☐ Backups automatiques en place
- ☐ Monitoring configuré
- ☐ Admin credentials changées
- ☐ Rate limiting activé
- ☐ Audit logging fonctionnel
- ☐ Documentation à jour

### Après Déploiement
- ☐ Test de connexion
- ☐ Vérifier tous les pages chargent
- ☐ Test création/édition ticket
- ☐ Vérifier uploads fonctionnent
- ☐ Audit logs enregistrent actions
- ☐ Monitor performance 24h
- ☐ Vérifier sauvegardes tournent

---

## 📞 SUPPORT & ESCALADE

### Contacts Techniques
- **Hosting**: OVH (support@ovh.com)
- **SSL**: Let's Encrypt (certificat gratuit)
- **PHP**: Official PHP docs
- **MySQL**: MySQL docs

### Ressources
- [OVH Documentation](https://docs.ovh.com)
- [PHP Security](https://www.php.net/manual/en/security.php)
- [MySQL Performance](https://dev.mysql.com/doc/refman/5.7/en/)
- [Apache Optimization](https://httpd.apache.org/docs/current/performance-tuning.html)

---

**Version**: 1.0 | **Date**: Jan 2026 | **Status**: ✅ Production Ready
