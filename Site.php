<?php
$host = 'localhost';
$dbname = 'caseuniverse';
$user = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
 $pdo = null;
}


if ($pdo) {
    $stmt = $pdo->query("SELECT * FROM produits ORDER BY est_bestseller DESC, date_ajout DESC");
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
   
    $produits = [
        ['id' => 1, 'nom' => 'Coque iPhone Transparente', 'prix' => 19.99, 'image' => 'Images/images1.jpeg', 'marque' => 'iPhone', 'est_nouveaute' => 0, 'est_promo' => 0, 'est_bestseller' => 1, 'stock' => 15],
        ['id' => 2, 'nom' => 'Coque Samsung Silicone', 'prix' => 24.99, 'image' => 'Images/image2.webp', 'marque' => 'Samsung', 'est_nouveaute' => 0, 'est_promo' => 0, 'est_bestseller' => 1, 'stock' => 10],
        ['id' => 3, 'nom' => 'Coque Luxe iPhone', 'prix' => 29.99, 'image' => 'Images/imageluxe.webp', 'marque' => 'iPhone', 'est_nouveaute' => 1, 'est_promo' => 0, 'est_bestseller' => 0, 'stock' => 5],
        ['id' => 4, 'nom' => 'Coque Antichoc Samsung', 'prix' => 22.99, 'image' => 'Images/antichoc.jpeg', 'marque' => 'Samsung', 'est_nouveaute' => 0, 'est_promo' => 1, 'est_bestseller' => 0, 'stock' => 8],
        ['id' => 5, 'nom' => 'Coque Silicone iPhone', 'prix' => 18.99, 'image' => 'Images/sili.jpeg', 'marque' => 'iPhone', 'est_nouveaute' => 0, 'est_promo' => 1, 'est_bestseller' => 1, 'stock' => 20],
        ['id' => 6, 'nom' => 'Coque Marbre iPhone', 'prix' => 21.99, 'image' => 'Images/marbre.jpeg', 'marque' => 'iPhone', 'est_nouveaute' => 1, 'est_promo' => 0, 'est_bestseller' => 0, 'stock' => 7],
        ['id' => 7, 'nom' => 'Coque Gaming LED', 'prix' => 34.99, 'image' => 'Images/game.jpeg', 'marque' => 'Samsung', 'est_nouveaute' => 1, 'est_promo' => 0, 'est_bestseller' => 0, 'stock' => 3],
    ];
}

$today = new DateTime();
$year = $today->format('Y');


$soldes_hiver_start = new DateTime("$year-11-01");
$soldes_hiver_end   = new DateTime("$year-12-13");
$soldes_ete_start   = new DateTime("$year-03-23");
$soldes_ete_end     = new DateTime("$year-04-20");

$periode_solde = null;
$reduction = 0;

if ($today >= $soldes_hiver_start && $today <= $soldes_hiver_end) {
    $periode_solde = "hiver";
    $reduction = 0.5;
} elseif ($today >= $soldes_ete_start && $today <= $soldes_ete_end) {
    $periode_solde = "été";
    $reduction = 0.4; 
}


if ($periode_solde) {
    foreach ($produits as &$p) {
       
        $p['prix_original'] = $p['prix'];
        $p['prix'] = round($p['prix'] * (1 - $reduction), 2);
        $p['est_solde'] = 1;
    }
}


$filtre = isset($_GET['categorie']) ? $_GET['categorie'] : 'tous';
if ($filtre !== 'tous' && $pdo) {
    if ($filtre === 'iphone') {
        $stmt = $pdo->query("SELECT * FROM produits WHERE marque = 'iPhone'");
    } elseif ($filtre === 'samsung') {
        $stmt = $pdo->query("SELECT * FROM produits WHERE marque = 'Samsung'");
    } elseif ($filtre === 'promo') {
        $stmt = $pdo->query("SELECT * FROM produits WHERE est_promo = 1");
    } elseif ($filtre === 'nouveautes') {
        $stmt = $pdo->query("SELECT * FROM produits WHERE est_nouveaute = 1");
    }
    if (isset($stmt)) {
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaseUniverse – Coques Téléphone</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Site.css"> 
</head>
<body>


<header class="top-header"> 
    <div class="logo">CASE<span>UNIVERSE</span></div>

    <div class="search-bar">
        <input type="text" id="search-input" placeholder="Rechercher une coque..." autocomplete="off">
        <button id="search-btn" aria-label="Rechercher">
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
        <a href="#" id="cart-btn" class="icon-link cart-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <span>Panier</span>
            <span class="cart-badge" id="cart-count">0</span>
        </a>
    </div>
</header>


<nav class="navbar">
    <a href="index.php" class="<?= $filtre === 'tous' ? 'active' : '' ?>">Accueil</a>
    <a href="index.php?categorie=iphone" class="<?= $filtre === 'iphone' ? 'active' : '' ?>">iPhone</a>
    <a href="index.php?categorie=samsung" class="<?= $filtre === 'samsung' ? 'active' : '' ?>">Samsung</a>
    <a href="index.php?categorie=promo" class="<?= $filtre === 'promo' ? 'active' : '' ?>">Promotions</a>
    <a href="index.php?categorie=nouveautes" class="<?= $filtre === 'nouveautes' ? 'active' : '' ?>">Nouveautés</a>
</nav>

<section class="hero">
    <div class="hero-content">
        <p class="hero-eyebrow">✦ Collection 2026</p>
        <h1>Protégez votre<br><span class="hero-highlight">téléphone</span><br>avec style</h1>
        <p class="hero-sub">Des coques tendances, solides et accessibles</p>
        <div class="hero-actions">
            <a href="#produits" class="cta">Découvrir la collection</a>
            <a href="index.php?categorie=promo" class="cta-secondary">Voir les promos</a>
        </div>
    </div>
    <div class="hero-decoration">
        <div class="circle c1"></div>
        <div class="circle c2"></div>
        <div class="circle c3"></div>
    </div>
</section>

<div class="stats-bar">
    <div class="stat"><strong>500+</strong><span>Modèles disponibles</span></div>
    <div class="stat"><strong>4.9★</strong><span>Note moyenne</span></div>
    <div class="stat"><strong>48h</strong><span>Livraison express</span></div>
    <div class="stat"><strong>30j</strong><span>Retour gratuit</span></div>
</div>

<section class="products" id="produits">
    <div class="section-header">
        <h2>
            <?php
            $titres = [
                'tous' => 'Nos meilleures ventes',
                'iphone' => 'Coques iPhone',
                'samsung' => 'Coques Samsung',
                'promo' => '🔥 Promotions en cours',
                'nouveautes' => '✨ Nouveautés',
            ];
            echo $titres[$filtre] ?? 'Nos produits';
            ?>
        </h2>
        <p class="section-count"><?= count($produits) ?> produit<?= count($produits) > 1 ? 's' : '' ?> trouvé<?= count($produits) > 1 ? 's' : '' ?></p>
    </div>

    <?php if (empty($produits)): ?>
        <div class="empty-state">
            <p>Aucun produit trouvé dans cette catégorie.</p>
            <a href="index.php" class="cta">Voir tous les produits</a>
        </div>
    <?php else: ?>
    <div class="product-grid" id="product-grid">
        <?php foreach ($produits as $p): ?>
        <div class="product-card" 
             data-name="<?= htmlspecialchars(strtolower($p['nom'])) ?>"
             data-id="<?= $p['id'] ?>"
             data-price="<?= $p['prix'] ?>"
             data-nom="<?= htmlspecialchars($p['nom']) ?>">

            <div class="product-img-wrapper">
                <img src="<?= htmlspecialchars($p['image']) ?>" 
                     alt="<?= htmlspecialchars($p['nom']) ?>"
                     loading="lazy"
                     onerror="this.src='https://placehold.co/300x300/1a1a2e/e94560?text=CaseUniverse'">

                <?php if (!empty($p['est_solde'])): ?>
    <span class="badge badge-promo">⭐ Soldes <?= htmlspecialchars(ucfirst($periode_solde)) ?> !</span>
<?php elseif ($p['est_nouveaute']): ?>
    <span class="badge badge-new">Nouveau</span>
<?php elseif ($p['est_promo']): ?>
    <span class="badge badge-promo">Promo</span>
<?php elseif ($p['est_bestseller']): ?>
    <span class="badge badge-best">Best-seller</span>
<?php endif; ?>

                <div class="product-overlay">
                    <button class="quick-view-btn" onclick="quickView(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nom']) ?>', <?= $p['prix'] ?>, '<?= htmlspecialchars($p['image']) ?>')">
                        Aperçu rapide
                    </button>
                </div>
            </div>

            <div class="product-info">
                <span class="product-brand"><?= htmlspecialchars($p['marque']) ?></span>
                <h3><?= htmlspecialchars($p['nom']) ?></h3>
                <div class="product-footer">
                    <p class="price">
    <?php if (!empty($p['prix_original'])): ?>
        <span style="text-decoration: line-through; color: var(--text-muted); font-size: 0.9rem;">
            <?= number_format($p['prix_original'], 2, ',', ' ') ?> €
        </span>
        <strong style="color: var(--accent); margin-left: 6px;">
            <?= number_format($p['prix'], 2, ',', ' ') ?> €
        </strong>
    <?php else: ?>
        <?= number_format($p['prix'], 2, ',', ' ') ?> €
    <?php endif; ?>
</p>

                    <button class="add-to-cart" 
                            onclick="addToCart(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nom']) ?>', <?= $p['prix'] ?>)"
                            <?= $p['stock'] == 0 ? 'disabled' : '' ?>>
                        <?= $p['stock'] > 0 ? '+ Panier' : 'Rupture' ?>
                    </button>
                </div>
                <?php if ($p['stock'] > 0 && $p['stock'] <= 5): ?>
                    <p class="low-stock">⚠ Plus que <?= $p['stock'] ?> en stock !</p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>


<div class="cart-overlay" id="cart-overlay" onclick="toggleCart()"></div>
<aside class="cart-sidebar" id="cart-sidebar">
    <div class="cart-header">
        <h3>Mon Panier</h3>
        <button class="close-cart" onclick="toggleCart()">✕</button>
    </div>
    <div class="cart-items" id="cart-items">
        <p class="cart-empty">Votre panier est vide.</p>
    </div>
    <div class="cart-footer">
        <div class="cart-total">
            <span>Total :</span>
            <strong id="cart-total">0,00 €</strong>
        </div>
        <a href="panier.php" class="cta full-width">Valider la commande</a>
    </div>
</aside>

<div class="modal-overlay" id="modal-overlay" onclick="closeModal()">
    <div class="modal" onclick="event.stopPropagation()">
        <button class="close-modal" onclick="closeModal()">✕</button>
        <div class="modal-content" id="modal-content"></div>
    </div>
</div>

<div class="toast" id="toast"></div>


<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <div class="logo">CASE<span>UNIVERSE</span></div>
            <p>Des coques qui vous ressemblent.</p>
        </div>
        <div class="footer-links">
            <h4>Navigation</h4>
            <a href="#">Accueil</a>
            <a href="index.php?categorie=iphone">iPhone</a>
            <a href="index.php?categorie=samsung">Samsung</a>
            <a href="index.php?categorie=promo">Promotions</a>
        </div>
        <div class="footer-links">
            <h4>Aide</h4>
            <a href="#">Livraison</a>
            <a href="#">Retours</a>
            <a href="#">Contact</a>
            <a href="#">FAQ</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© 2026 CaseUniverse – PPE BTS SIO SLAM</p>
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>

0