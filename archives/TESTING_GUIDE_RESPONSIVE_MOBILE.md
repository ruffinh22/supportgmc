# 🧪 Guide de Test - Optimisation Responsive Mobile

## 📋 Checklist de Test

### 1️⃣ Tests Mobile (< 992px)

#### 🔄 Scroll Horizontal
- [ ] **Momentum Scroll**
  - iPhone/iPad: Momentum scroll fonctionne (flick & scroll continu)
  - Android: Momentum scroll activé avec `-webkit-overflow-scrolling: touch`
  - Test: Faire un mouvement rapide dans le tableau, vérifier que ça continue

- [ ] **Ombre Visuelle**
  - Vérifier que l'ombre gradient apparaît à droite du tableau
  - L'ombre indique qu'on peut scroller davantage

#### 📌 Sticky Header
- [ ] L'en-tête (thead) reste visible au scroll vertical
- [ ] Fond noir avec bordure bleue (couleur #64c8ff)
- [ ] Z-index correct (ne pas masquer le contenu)
- [ ] Test sur tous les tableaux

#### 🎯 Indicateur "← Swipe →"
- [ ] Message visible au chargement (3 secondes)
- [ ] Animation fade-out progressive
- [ ] Apparaît au-dessus du tableau
- [ ] Couleur bleue #64c8ff sur fond foncé

#### 📏 Tailles de Police
- [ ] Vérifier font-size 0.75rem sur mobile
- [ ] Badges: 0.65rem
- [ ] Boutons: 0.65rem
- [ ] Texte lisible malgré la réduction

#### 📌 Tooltips
- [ ] Texte tronqué (max-width: 120px) affiche un tooltip
- [ ] Tooltip au survol/tap
- [ ] Bootstrap tooltip styling
- [ ] Fond noir #003366, texte blanc

#### ⚡ Lazy Loading (> 20 lignes)
- [ ] Page avec > 20 lignes chargement progressif
- [ ] Fade-in animation à l'apparition
- [ ] IntersectionObserver fonctionne
- [ ] Performance améliorée (DOM réduit)

---

### 2️⃣ Tests Desktop (≥ 992px)

#### 🖱️ Drag-Scroll
- [ ] Curseur change en "grab" au survol
- [ ] Click + drag scroll le tableau
- [ ] Curseur devient "grabbing" pendant drag
- [ ] Scroll fluide et responsive

#### 🎬 Auto-Scroll Démo
- [ ] Au chargement: scroll automatique à droite
- [ ] Démo pendant ~2 secondes
- [ ] Puis revient à la position initiale
- [ ] Montre la fonctionnalité aux utilisateurs

#### 🎨 Visual States
- [ ] Classe `.is-scrolled` appliquée après scroll
- [ ] Ombre inset visible après scroll
- [ ] Transition smooth

---

### 3️⃣ Tests Pages Spécifiques

#### admin_dashboard.php
- [ ] Tableau "Gestion des Demandes"
- [ ] 12 colonnes: Délai, ID, Titre, Statut, Priorité, Service, Type, Pays, Demandeur, Responsable, Date, Actions
- [ ] Responsive sur tous les appareils

#### dashboard.php
- [ ] Tableau "Projets Modifiés"
- [ ] Styling gouvernemental
- [ ] Scroll horizontal correct

#### specifications.php
- [ ] DataTables integration
- [ ] Lazy loading avec pagination
- [ ] Tooltips sur colonnes longues

#### tasks.php & tasks_dashboard.php
- [ ] Tableaux tâches complets
- [ ] Boutons d'action compacts

#### view_ticket.php
- [ ] Table détails demande
- [ ] Scroll horizontal si nécessaire

---

### 4️⃣ Tests Responsive Breakpoints

#### < 576px (Très petits écrans)
- [ ] Font: 0.7rem (très réduite)
- [ ] Padding: 0.4rem 0.3rem
- [ ] Badges: 0.6rem
- [ ] Toujours lisible et accessible

#### 576px - 768px
- [ ] Font: 0.75rem
- [ ] Layout adapté
- [ ] Scroll bien fonctionnel

#### 768px - 992px (Tablettes)
- [ ] Font: 0.75rem (mobile)
- [ ] Sticky header activé
- [ ] Momentum scroll activé

#### ≥ 992px (Desktop)
- [ ] Font: normal (0.875rem)
- [ ] Drag-scroll activé
- [ ] Curseur grab visible
- [ ] Sticky header désactivé

---

### 5️⃣ Tests Cross-Browser

#### Navigateurs (Desktop)
- [ ] Chrome (versions récentes)
- [ ] Firefox (versions récentes)
- [ ] Safari (versions récentes)
- [ ] Edge (versions récentes)

#### Navigateurs (Mobile)
- [ ] Chrome Android
- [ ] Firefox Android
- [ ] Safari iOS
- [ ] Samsung Internet

#### Devices Testés
- [ ] iPhone SE (petit écran)
- [ ] iPhone 12/13/14 (standard)
- [ ] iPad (tablets)
- [ ] Android phones (petit/normal/grand)

---

### 6️⃣ Tests de Performance

#### Chargement CSS
```bash
# Vérifier que le CSS est chargé
# Network tab > css/table-responsive-mobile.css
# Status: 200 OK
# Size: ~9.1 KB
```

#### Chargement JS
```bash
# Vérifier que le JS est chargé
# Network tab > scripts/table-responsive-mobile.js
# Status: 200 OK
# Size: ~5.4 KB
```

#### Lazy Loading Impact
- [ ] Avec lazy loading (> 20 lignes): performance améliorée
- [ ] DOM réduit au démarrage
- [ ] Chargement progressif à l'approche

---

### 7️⃣ Tests d'Accessibilité

#### Clavier
- [ ] Tab navigation fonctionne
- [ ] Scrolling au clavier possible
- [ ] Focus visible sur éléments interactifs

#### Lecteurs d'écran (NVDA, JAWS, VoiceOver)
- [ ] Tableau annoncé correctement
- [ ] En-têtes associés aux colonnes
- [ ] Buttons annoncés

#### Couleurs
- [ ] Contraste suffisant (WCAG AA)
- [ ] Pas de dépendance à la couleur seule

---

### 8️⃣ Tests de Régression

#### Vérifier que les changements n'ont pas cassé:
- [ ] DataTables pagination
- [ ] Bootstrap styling
- [ ] Form inputs
- [ ] Buttons actions
- [ ] Links navigation
- [ ] Modals/overlays
- [ ] Print stylesheet

---

### 9️⃣ Test Script Simplifié

```bash
# Vérifier les fichiers
ls -lh css/table-responsive-mobile.css
ls -lh scripts/table-responsive-mobile.js

# Vérifier les inclusions
grep "table-responsive-mobile" includes/header.php
grep "table-responsive-mobile" includes/footer.php

# Vérifier les pages
grep -l "table-responsive-wrapper" public/*.php | wc -l
```

---

### 🔟 Rapport de Test

#### Template Rapport
```
PAGE: [nom_page.php]
DEVICE: [iPhone 12 / Desktop Chrome / etc]
RESOLUTION: [375x667 / 1920x1080 / etc]
DATE: [date test]

✅ Scroll Horizontal: [OK/FAIL]
✅ Sticky Header: [OK/FAIL]
✅ Indicateur Swipe: [OK/FAIL]
✅ Ombre Visuelle: [OK/FAIL]
✅ Font Size: [OK/FAIL]
✅ Tooltips: [OK/FAIL]
✅ Lazy Loading: [OK/FAIL - si applicable]
✅ Drag Scroll: [OK/FAIL - desktop]

NOTES: [observations, bugs, améliorations]
```

---

## 🐛 Troubleshooting

### Indicateur "← Swipe →" ne disparaît pas
- Vérifier que `animation: swipe-indicator 3s ease-in-out forwards;` est dans le CSS
- Vérifier que le navigateur supporte les keyframes

### Sticky header ne reste pas
- Vérifier `position: sticky !important;` sur `.table thead`
- Vérifier que le parent `.table-responsive` a `overflow: auto`

### Lazy loading ne fonctionne pas
- Vérifier que IntersectionObserver est supporté (IE11 ❌)
- Vérifier console pour erreurs JavaScript

### Momentum scroll ne marche pas sur Android
- Vérifier `-webkit-overflow-scrolling: touch` est appliqué
- Peut nécessiter un refresh du navigateur

### Drag-scroll glitchy
- Vérifier que `user-select: none` est appliqué au `<thead>`
- Peut nécessiter amélioration du calcul du drag

---

## ✅ Checklist Final

- [ ] Tous les breakpoints testés
- [ ] Tous les navigateurs testés
- [ ] Performance acceptable
- [ ] Pas de régression
- [ ] Accessibilité WCAG AA
- [ ] Documentation à jour
- [ ] Ready for production

---

**Statut**: 🚀 PRÊT AU TEST  
**Date Création**: 13 janvier 2026  
**Durée Test Estimée**: 2-3 heures
