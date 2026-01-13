# ⚡ GUIDE RAPIDE - 10 MINUTES

---

## 🎯 INSTALLATION DE BASE

### 1️⃣ Configuration Base de Données (2 min)

```bash
# Charger le schéma
mysql -u root < palladvticket_mysql_db.sql
```

**Credentials par défaut** (À CHANGER IMMÉDIATEMENT):
- Utilisateur: `admin`
- Mot de passe: `admin123` 
- Base: `palladvticket`

### 2️⃣ Créer les Indexes (2 min)

```bash
# Créer les 50+ indexes pour optimisation
php create_missing_indexes.php
```

**Résultat attendu**: "✅ Indexes créés avec succès"

### 3️⃣ Vérifier l'Installation (3 min)

```bash
# Test complet
php test_optimizations.php

# Test sécurité
php test_phase5_security.php

# Test base de données
php test_db.php
```

### 4️⃣ Démarrer l'Application (3 min)

**Développement local:**
```bash
php -S localhost:8000
# Accès: http://localhost:8000/public/dashboard.php
```

**Accès par défaut:**
- URL: `http://localhost:8000/public/dashboard.php`
- User: `admin`
- Pass: `admin123`

---

## 📋 COMPTES PAR DÉFAUT

| Rôle | User | Pass | Accès |
|------|------|------|-------|
| Admin | admin | admin123 | /admin_panel.php |
| Agent | agent | agent123 | /dashboard.php |
| Client | client | client123 | /client_dashboard.php |

**⚠️ IMPORTANT**: Changer tous les mots de passe en production!

---

## 🔑 COMMANDES ESSENTIELLES

### Activation OPCache
```bash
source ACTIVATION_GUIDE.sh
# Ou manuellement:
php -c config/opcache.ini -S localhost:8000
```

### Vérifier les Indexes
```bash
php verify_indexes.php
```

### Afficher Résumé Optimisations
```bash
bash show_optimization_summary.sh
```

### Tests Complets
```bash
php test_123.php          # Test général
php test_phase5_security.php  # Tests sécurité
```

---

## ⚙️ CONFIGURATION FICHIERS

### `config/database.php`
```php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'palladvticket';
```

### `config/app_config.php`
```php
define('BASE_URL', 'http://localhost:8000');
define('APP_NAME', 'Support GMC');
define('ENVIRONMENT', 'development'); // 'production'
```

### `config/security_constants.php`
```php
// CSRF, Session timeout, Rate limiting
// À ajuster par environnement
```

---

## 🆘 TROUBLESHOOTING RAPIDE

### ❌ "Database connection failed"
```bash
# Vérifier MySQL
mysql -u root
# Si fail: installer MySQL
sudo apt install mysql-server
```

### ❌ "Indexes not found"
```bash
# Recréer les indexes
php create_missing_indexes.php
```

### ❌ "Permission denied" sur uploads/
```bash
# Corriger permissions
chmod 755 uploads/
chmod 755 scripts/
```

### ❌ "White page" ou erreurs
```bash
# Vérifier logs
tail -f /var/log/apache2/error.log
# Ou mode développement
error_reporting(E_ALL);
```

### ❌ "Session expired"
```php
// Vérifier session timeout dans config/security_constants.php
define('SESSION_TIMEOUT', 3600); // 1 heure
```

---

## 📊 PAGES PRINCIPALES

| Page | Accès | Description |
|------|-------|-------------|
| Dashboard | `/public/dashboard.php` | Vue générale tickets |
| Admin Panel | `/public/admin_panel.php` | Administration complète |
| Créer Ticket | `/public/create_ticket.php` | Formulaire nouveau ticket |
| Gestion Utilisateurs | `/public/admin_manage_users.php` | CRUD utilisateurs |
| Gestion Services | `/public/admin_manage_services.php` | Services disponibles |
| Audit Logs | `/public/admin_audit_logs.php` | Historique actions |

---

## 🔒 SÉCURITÉ DE BASE

1. **Changer Admin password**:
   - Login → Admin Panel → Manage Users → Edit admin
   - Nouveau password fort (min 12 chars)

2. **Configurer HTTPS** (Production):
   - Certif SSL requis
   - `config/app_config.php`: `HTTPS=true`

3. **Rate Limiting**:
   - Actif par défaut: 100 req/5 min
   - Fichier: `includes/rate_limiter.php`

4. **Audit Logs**:
   - Toutes les actions loggées
   - Admin Panel → Audit Logs

---

## 📈 VÉRIFICATION RAPIDE

```bash
# 1. Test tous les modules
php test_optimizations.php

# 2. Vérifier structure fichiers
QUICK_VERIFICATION.sh

# 3. Test base de données
php test_db.php

# 4. Status optimisations
bash show_optimization_summary.sh
```

**Résultat attendu**: ✅ Tous les tests passent

---

## 🎓 PROCHAINES ÉTAPES

1. **Après installation**: Lire `2-DOCUMENTATION_TECHNIQUE.md`
2. **Pour déployer**: Consulter `3-OPERATIONS_DEPLOYMENT.md`
3. **Questions détaillées**: Voir `0-INDEX_COMPLET.md`

---

**Version**: 1.0 | **Date**: Jan 2026 | **Statut**: ✅ Ready
