# 📦 Archives - Fichiers Anciens

Ce dossier contient les fichiers archivés du projet qui ne sont plus utilisés dans la production.

## 📋 Contenu

### Documentation Ancienne (25 fichiers .md)
- Fichiers de documentation consolidés dans `/docs/`
- Rapports Phase 5 (non essentiels)
- Guides d'optimisation redondants
- Guides de déploiement anciens

**Voir plutôt**: 
- `/docs/0-INDEX_COMPLET.md` - Index principal
- `/docs/1-GUIDE_RAPIDE.md` - Démarrage rapide
- `/docs/2-DOCUMENTATION_TECHNIQUE.md` - Architecture complète
- `/docs/3-OPERATIONS_DEPLOYMENT.md` - Déploiement en production

### Fichiers Temporaires (7 fichiers)
- `test.php` - Test basique (obsolète)
- `test_123.php` - Test général (obsolète)
- `test_db.php` - Test BD (obsolète)
- `login_page.html` - Page HTML ancienne
- `response.html` - Réponse API ancienne
- `cookies.txt` - Cookies de test
- `wget-log` - Log de téléchargement

## ✅ Fichiers à Utiliser Actuellement

### Documentation
- `README.md` - Documentation principale
- `QUICK_START_PHASE5.md` - Guide rapide

### Tests Actifs
- `test_optimizations.php` - Tests performance ✅
- `test_phase5_security.php` - Tests sécurité ✅

### Scripts
- `ACTIVATION_GUIDE.sh` - Activation système
- `QUICK_VERIFICATION.sh` - Vérification rapide
- `create_missing_indexes.php` - Création indexes BD
- `verify_indexes.php` - Vérification indexes
- `enable_opcache.sh` - Activation OPCache
- `deploy_optimizations.sh` - Déploiement optimisations
- `show_optimization_summary.sh` - Résumé optimisations

## 🗂️ Structure Nettoyée

```
/supportgmc/
├── README.md (Documentation principale)
├── QUICK_START_PHASE5.md (Guide rapide)
├── docs/ (Documentation consolidée)
│   ├── 0-INDEX_COMPLET.md
│   ├── 1-GUIDE_RAPIDE.md
│   ├── 2-DOCUMENTATION_TECHNIQUE.md
│   └── 3-OPERATIONS_DEPLOYMENT.md
├── archives/ (Fichiers anciens - CE DOSSIER)
├── config/
├── public/
├── includes/
└── ...
```

## 📊 Réduction

- **Avant**: 27 fichiers .md à la racine
- **Après**: 2 fichiers .md à la racine + 25 en archives
- **Réduction**: -92% de fichiers à la racine ✅

## 🔄 Restauration

Pour restaurer un fichier depuis archives:
```bash
mv archives/FILENAME .
```

**Date d'archivage**: 13 janvier 2026  
**Status**: ✅ Consolidation complète
