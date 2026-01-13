#!/bin/bash

echo "╔════════════════════════════════════════════════════════════════╗"
echo "║          🔍 VÉRIFICATION RAPIDE - RESPONSIVE MOBILE            ║"
echo "╚════════════════════════════════════════════════════════════════╝"
echo ""

echo "📁 Vérification des fichiers créés..."
echo "───────────────────────────────────────────────────────────────"

if [ -f "css/table-responsive-mobile.css" ]; then
    echo "✅ css/table-responsive-mobile.css existe"
    SIZE=$(du -h css/table-responsive-mobile.css | cut -f1)
    echo "   Taille: $SIZE"
else
    echo "❌ css/table-responsive-mobile.css MANQUANT"
fi

if [ -f "scripts/table-responsive-mobile.js" ]; then
    echo "✅ scripts/table-responsive-mobile.js existe"
    SIZE=$(du -h scripts/table-responsive-mobile.js | cut -f1)
    echo "   Taille: $SIZE"
else
    echo "❌ scripts/table-responsive-mobile.js MANQUANT"
fi

echo ""
echo "📝 Vérification des inclusions globales..."
echo "───────────────────────────────────────────────────────────────"

if grep -q "table-responsive-mobile.css" includes/header.php; then
    echo "✅ CSS inclus dans header.php"
else
    echo "❌ CSS NON inclus dans header.php"
fi

if grep -q "table-responsive-mobile.js" includes/footer.php; then
    echo "✅ JS inclus dans footer.php"
else
    echo "❌ JS NON inclus dans footer.php"
fi

echo ""
echo "📋 Vérification des pages modifiées..."
echo "───────────────────────────────────────────────────────────────"

PAGES=$(grep -l "table-responsive-wrapper" public/*.php 2>/dev/null | wc -l)
echo "✅ Pages avec table-responsive-wrapper: $PAGES/9"

PAGES_LIST=$(grep -l "table-responsive-wrapper" public/*.php 2>/dev/null | xargs -n1 basename | sort)
echo ""
echo "Pages optimisées:"
while read -r page; do
    echo "   ✅ $page"
done <<< "$PAGES_LIST"

echo ""
echo "📚 Vérification de la documentation..."
echo "───────────────────────────────────────────────────────────────"

if [ -f "TABLE_RESPONSIVE_MOBILE_DOCUMENTATION.md" ]; then
    echo "✅ TABLE_RESPONSIVE_MOBILE_DOCUMENTATION.md"
fi

if [ -f "CHANGELOG_RESPONSIVE_MOBILE.md" ]; then
    echo "✅ CHANGELOG_RESPONSIVE_MOBILE.md"
fi

if [ -f "TESTING_GUIDE_RESPONSIVE_MOBILE.md" ]; then
    echo "✅ TESTING_GUIDE_RESPONSIVE_MOBILE.md"
fi

echo ""
echo "🔍 Vérification du contenu CSS..."
echo "───────────────────────────────────────────────────────────────"

CSS_CHECKS=(
    "table-responsive {" 
    "table-responsive-wrapper"
    "swipe-indicator"
    "@media"
    "lazy-loading"
)

for check in "${CSS_CHECKS[@]}"; do
    if grep -q "$check" css/table-responsive-mobile.css; then
        echo "✅ CSS contient: $check"
    else
        echo "❌ CSS manque: $check"
    fi
done

echo ""
echo "🔍 Vérification du contenu JS..."
echo "───────────────────────────────────────────────────────────────"

JS_CHECKS=(
    "initTableMobileOptimizations"
    "initTableLazyLoading"
    "initTableTooltips"
    "IntersectionObserver"
)

for check in "${JS_CHECKS[@]}"; do
    if grep -q "$check" scripts/table-responsive-mobile.js; then
        echo "✅ JS contient: $check"
    else
        echo "❌ JS manque: $check"
    fi
done

echo ""
echo "═════════════════════════════════════════════════════════════════"
echo "                   ✨ VÉRIFICATION TERMINÉE ✨"
echo "═════════════════════════════════════════════════════════════════"
