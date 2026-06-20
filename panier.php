<?php
session_start();

// Initialiser le panier en session si pas encore fait
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

// Actions POST (ajouter, supprimer, modifier quantité)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $id    = intval($_POST['id']);
        $nom   = htmlspecialchars($_POST['nom']);
        $prix  = floatval($_POST['prix']);
        $image = htmlspecialchars($_POST['image'] ?? '');

        if (isset($_SESSION['panier'][$id])) {
            $_SESSION['panier'][$id]['quantite']++;
        } else {
            $_SESSION['panier'][$id] = [
                'id'       => $id,
                'nom'      => $nom,
                'prix'     => $prix,
                'image'    => $image,
                'quantite' => 1,
            ];
        }
        // Réponse JSON pour les appels AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => array_sum(array_column($_SESSION['panier'], 'quantite'))]);
            exit;
        }
    }

    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        unset($_SESSION['panier'][$id]);
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
    }

    if ($action === 'modifier') {
        $id  = intval($_POST['id']);
        $qty = intval($_POST['quantite']);
        if ($qty <= 0) {
            unset($_SESSION['panier'][$id]);
        } elseif (isset($_SESSION['panier'][$id])) {
            $_SESSION['panier'][$id]['quantite'] = $qty;
        }
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
    }

    if ($action === 'vider') {
        $_SESSION['panier'] = [];
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
    }

    header('Location: panier.php');
    exit;
}

// Calcul du total
$total = 0;
foreach ($_SESSION['panier'] as $item) {
    $total += $item['prix'] * $item['quantite'];
}
$nbArticles = array_sum(array_column($_SESSION['panier'], 'quantite'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Panier – CaseUniverse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Site.css">
    <style>
        /* ── PAGE PANIER ── */
        .panier-page {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .panier-page h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2.8rem;
            color: var(--text, #fff);
            margin-bottom: 8px;
        }
        .panier-page .subtitle {
            color: #888;
            margin-bottom: 40px;
            font-size: 0.95rem;
        }
        .panier-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 30px;
            align-items: start;
        }
        @media (max-width: 768px) {
            .panier-layout { grid-template-columns: 1fr; }
        }

        /* Items */
        .panier-items {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .panier-item {
            display: flex;
            align-items: center;
            gap: 20px;
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 16px;
            padding: 18px 22px;
            transition: border-color .2s;
        }
        .panier-item:hover { border-color: #e94560; }
        .panier-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
            background: #1a1a2e;
            flex-shrink: 0;
        }
        .panier-item-info { flex: 1; }
        .panier-item-info h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 4px;
        }
        .panier-item-info .item-prix {
            font-size: 0.9rem;
            color: #e94560;
            font-weight: 600;
        }
        .qty-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        .qty-btn {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid #374151;
            background: #1f2937;
            color: #fff;
            font-size: 1.1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .15s;
        }
        .qty-btn:hover { background: #e94560; border-color: #e94560; }
        .qty-display {
            min-width: 28px;
            text-align: center;
            font-weight: 600;
            color: #fff;
            font-size: 1rem;
        }
        .item-subtotal {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.3rem;
            color: #fff;
            min-width: 80px;
            text-align: right;
        }
        .btn-supprimer {
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
            transition: color .15s, background .15s;
            line-height: 1;
        }
        .btn-supprimer:hover { color: #e94560; background: rgba(233,69,96,.1); }

        /* Résumé */
        .panier-resume {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 20px;
            padding: 28px;
            position: sticky;
            top: 100px;
        }
        .panier-resume h3 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.6rem;
            color: #fff;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 1px solid #1f2937;
        }
        .resume-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.93rem;
            color: #9ca3af;
        }
        .resume-line.total {
            color: #fff;
            font-weight: 700;
            font-size: 1.15rem;
            padding-top: 14px;
            margin-top: 6px;
            border-top: 1px solid #1f2937;
        }
        .resume-line.total span:last-child { color: #e94560; font-family:'Bebas Neue',sans-serif; font-size:1.5rem; }
        .btn-commander {
            display: block;
            width: 100%;
            padding: 15px;
            background: #e94560;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            margin-top: 22px;
            letter-spacing: .5px;
            transition: background .2s, transform .15s;
        }
        .btn-commander:hover { background: #c73652; transform: translateY(-1px); }
        .btn-vider {
            display: block;
            width: 100%;
            padding: 11px;
            background: transparent;
            color: #6b7280;
            border: 1px solid #374151;
            border-radius: 12px;
            font-size: 0.88rem;
            cursor: pointer;
            text-align: center;
            margin-top: 10px;
            transition: color .2s, border-color .2s;
        }
        .btn-vider:hover { color: #e94560; border-color: #e94560; }

        .panier-vide {
            text-align: center;
            padding: 80px 20px;
            color: #6b7280;
        }
        .panier-vide svg { opacity: .3; margin-bottom: 20px; }
        .panier-vide h2 { font-size: 1.5rem; color: #9ca3af; margin-bottom: 12px; }
        .panier-vide a {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 28px;
            background: #e94560;
            color: #fff;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }

        .livraison-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.82rem;
            color: #4ade80;
            margin-top: 18px;
            padding: 10px 14px;
            background: rgba(74,222,128,.07);
            border-radius: 10px;
        }

        /* Toast */
        #toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #1f2937;
            color: #fff;
            padding: 14px 22px;
            border-radius: 12px;
            border-left: 4px solid #e94560;
            font-size: .9rem;
            transform: translateY(80px);
            opacity: 0;
            transition: all .3s;
            z-index: 9999;
        }
        #toast.show { transform: translateY(0); opacity: 1; }
    </style>
</head>
<body>

<!-- HEADER -->
<header class="top-header">
    <div class="logo"><a href="index.php" style="text-decoration:none;color:inherit">CASE<span>UNIVERSE</span></a></div>
    <div class="search-bar">
        <input type="text" placeholder="Rechercher une coque..." autocomplete="off">
        <button aria-label="Rechercher">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
        </button>
    </div>
    <div class="icons">
        <a href="compte.php" class="icon-link">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
            <span>Compte</span>
        </a>
        <a href="panier.php" class="icon-link cart-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <span>Panier</span>
            <span class="cart-badge"><?= $nbArticles > 0 ? $nbArticles : '' ?></span>
        </a>
    </div>
</header>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php">Accueil</a>
    <a href="index.php?categorie=iphone">iPhone</a>
    <a href="index.php?categorie=samsung">Samsung</a>
    <a href="index.php?categorie=promo">Promotions</a>
    <a href="index.php?categorie=nouveautes">Nouveautés</a>
</nav>

<!-- CONTENU PANIER -->
<div class="panier-page">
    <h1>Mon Panier</h1>
    <p class="subtitle">
        <?= $nbArticles > 0 ? "$nbArticles article" . ($nbArticles > 1 ? 's' : '') . " dans votre panier" : "Votre panier est vide" ?>
    </p>

    <?php if (empty($_SESSION['panier'])): ?>
    <div class="panier-vide">
        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        <h2>Votre panier est vide</h2>
        <p>Parcourez notre catalogue et trouvez votre coque idéale !</p>
        <a href="index.php">Voir les produits</a>
    </div>

    <?php else: ?>
    <div class="panier-layout">

        <!-- Liste des articles -->
        <div class="panier-items" id="panier-items">
            <?php foreach ($_SESSION['panier'] as $item): ?>
            <div class="panier-item" id="item-<?= $item['id'] ?>">
                <img src="<?= htmlspecialchars($item['image']) ?>"
                     alt="<?= htmlspecialchars($item['nom']) ?>"
                     onerror="this.src='https://placehold.co/80x80/1a1a2e/e94560?text=CU'">
                <div class="panier-item-info">
                    <h3><?= htmlspecialchars($item['nom']) ?></h3>
                    <p class="item-prix"><?= number_format($item['prix'], 2, ',', ' ') ?> € / unité</p>
                    <div class="qty-controls">
                        <button class="qty-btn" onclick="changerQty(<?= $item['id'] ?>, -1)">−</button>
                        <span class="qty-display" id="qty-<?= $item['id'] ?>"><?= $item['quantite'] ?></span>
                        <button class="qty-btn" onclick="changerQty(<?= $item['id'] ?>, 1)">+</button>
                    </div>
                </div>
                <div class="item-subtotal" id="sub-<?= $item['id'] ?>">
                    <?= number_format($item['prix'] * $item['quantite'], 2, ',', ' ') ?> €
                </div>
                <button class="btn-supprimer" onclick="supprimerItem(<?= $item['id'] ?>)" title="Supprimer">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6M14 11v6"/>
                        <path d="M9 6V4h6v2"/>
                    </svg>
                </button>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Résumé commande -->
        <div class="panier-resume">
            <h3>Résumé</h3>
            <div class="resume-line">
                <span>Sous-total (<?= $nbArticles ?> article<?= $nbArticles > 1 ? 's' : '' ?>)</span>
                <span id="resume-sous-total"><?= number_format($total, 2, ',', ' ') ?> €</span>
            </div>
            <div class="resume-line">
                <span>Livraison</span>
                <span><?= $total >= 30 ? '<span style="color:#4ade80">Gratuite</span>' : '4,99 €' ?></span>
            </div>
            <div class="resume-line total">
                <span>Total TTC</span>
                <span id="resume-total"><?= number_format($total >= 30 ? $total : $total + 4.99, 2, ',', ' ') ?> €</span>
            </div>

            <?php if ($total < 30): ?>
            <div class="livraison-info">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                Plus que <?= number_format(30 - $total, 2, ',', ' ') ?> € pour la livraison gratuite !
            </div>
            <?php else: ?>
            <div class="livraison-info">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Vous bénéficiez de la livraison gratuite !
            </div>
            <?php endif; ?>

            <a href="#" class="btn-commander" onclick="commander()">
                Passer la commande →
            </a>

            <form method="POST" style="margin:0">
                <input type="hidden" name="action" value="vider">
                <button type="submit" class="btn-vider">Vider le panier</button>
            </form>

            <p style="font-size:.78rem;color:#4b5563;text-align:center;margin-top:16px;">
                🔒 Paiement sécurisé · Retour 30 jours
            </p>
        </div>
    </div>
    <?php endif; ?>
</div>

<div id="toast"></div>

<script>
// Changer quantité via AJAX
function changerQty(id, delta) {
    const qtyEl = document.getElementById('qty-' + id);
    let qty = parseInt(qtyEl.textContent) + delta;
    if (qty < 1) { supprimerItem(id); return; }

    fetch('panier.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: `action=modifier&id=${id}&quantite=${qty}`
    }).then(r => r.json()).then(() => {
        qtyEl.textContent = qty;
        // Recalcul du sous-total ligne (prix unitaire depuis l'affichage)
        location.reload(); // reload simple pour recalcul PHP
    });
}

// Supprimer un article via AJAX
function supprimerItem(id) {
    fetch('panier.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: `action=supprimer&id=${id}`
    }).then(r => r.json()).then(() => {
        const el = document.getElementById('item-' + id);
        el.style.opacity = '0';
        el.style.transform = 'translateX(30px)';
        el.style.transition = 'all .3s';
        setTimeout(() => location.reload(), 300);
    });
}

function commander() {
    showToast('Fonctionnalité de paiement à intégrer 🚀');
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}
</script>
</body>
</html>