<?php
session_start();

// ── Connexion BDD (optionnelle, fallback fichier JSON) ──
$pdo = null;
try {
    $pdo = new PDO("mysql:host=localhost;dbname=caseuniverse;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Créer table users si elle n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prenom VARCHAR(80) NOT NULL,
        nom VARCHAR(80) NOT NULL,
        email VARCHAR(180) NOT NULL UNIQUE,
        mot_de_passe VARCHAR(255) NOT NULL,
        date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    $pdo = null;
}

// ── Fallback : stockage JSON si pas de BDD ──
$usersFile = __DIR__ . '/users.json';
function loadUsers($file) {
    if (!file_exists($file)) return [];
    $data = file_get_contents($file);
    return json_decode($data, true) ?: [];
}
function saveUsers($file, $users) {
    file_put_contents($file, json_encode(array_values($users), JSON_PRETTY_PRINT));
}

$erreur  = '';
$succes  = '';
$mode    = $_GET['mode'] ?? 'connexion'; // connexion | inscription

// ── TRAITEMENT FORMULAIRES ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── INSCRIPTION ──
    if ($action === 'inscription') {
        $prenom = trim($_POST['prenom'] ?? '');
        $nom    = trim($_POST['nom'] ?? '');
        $email  = trim(strtolower($_POST['email'] ?? ''));
        $mdp    = $_POST['mot_de_passe'] ?? '';
        $mdp2   = $_POST['mot_de_passe2'] ?? '';

        if (!$prenom || !$nom || !$email || !$mdp) {
            $erreur = 'Tous les champs sont obligatoires.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Adresse email invalide.';
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $mdp)) {
    $erreur = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';
        } elseif ($mdp !== $mdp2) {
            $erreur = 'Les mots de passe ne correspondent pas.';
        } else {
            $hash = password_hash($mdp, PASSWORD_DEFAULT);

            if ($pdo) {
                // Vérifier doublon email
                $st = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $st->execute([$email]);
                if ($st->fetch()) {
                    $erreur = 'Cet email est déjà utilisé.';
                } else {
                    $st = $pdo->prepare("INSERT INTO users (prenom, nom, email, mot_de_passe) VALUES (?,?,?,?)");
                    $st->execute([$prenom, $nom, $email, $hash]);
                    $userId = $pdo->lastInsertId();
                    $_SESSION['user'] = [
                        'id'     => $userId,
                        'prenom' => $prenom,
                        'nom'    => $nom,
                        'email'  => $email,
                        'date'   => date('d/m/Y'),
                    ];
                    $succes = 'Compte créé avec succès ! Bienvenue, ' . htmlspecialchars($prenom) . ' !';
                    $mode = 'profil';
                }
            } else {
                // Fallback JSON
                $users = loadUsers($usersFile);
                foreach ($users as $u) {
                    if ($u['email'] === $email) { $erreur = 'Cet email est déjà utilisé.'; break; }
                }
                if (!$erreur) {
                    $newUser = [
                        'id'     => time(),
                        'prenom' => $prenom,
                        'nom'    => $nom,
                        'email'  => $email,
                        'hash'   => $hash,
                        'date'   => date('d/m/Y H:i'),
                    ];
                    $users[] = $newUser;
                    saveUsers($usersFile, $users);
                    $_SESSION['user'] = [
                        'id'     => $newUser['id'],
                        'prenom' => $prenom,
                        'nom'    => $nom,
                        'email'  => $email,
                        'date'   => date('d/m/Y'),
                    ];
                    $succes = 'Compte créé avec succès ! Bienvenue, ' . htmlspecialchars($prenom) . ' !';
                    $mode = 'profil';
                }
            }
        }
    }

    // ── CONNEXION ──
    if ($action === 'connexion') {
        $email = trim(strtolower($_POST['email'] ?? ''));
        $mdp   = $_POST['mot_de_passe'] ?? '';

        if (!$email || !$mdp) {
            $erreur = 'Remplissez tous les champs.';
        } else {
            $found = false;
            if ($pdo) {
                $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $st->execute([$email]);
                $u = $st->fetch(PDO::FETCH_ASSOC);
                if ($u && password_verify($mdp, $u['mot_de_passe'])) {
                    $found = true;
                    $_SESSION['user'] = [
                        'id'     => $u['id'],
                        'prenom' => $u['prenom'],
                        'nom'    => $u['nom'],
                        'email'  => $u['email'],
                        'date'   => date('d/m/Y', strtotime($u['date_inscription'])),
                    ];
                }
            } else {
                $users = loadUsers($usersFile);
                foreach ($users as $u) {
                    if ($u['email'] === $email && password_verify($mdp, $u['hash'])) {
                        $found = true;
                        $_SESSION['user'] = [
                            'id'     => $u['id'],
                            'prenom' => $u['prenom'],
                            'nom'    => $u['nom'],
                            'email'  => $u['email'],
                            'date'   => $u['date'],
                        ];
                        break;
                    }
                }
            }

            if ($found) {
                $succes = 'Connexion réussie ! Bon retour, ' . htmlspecialchars($_SESSION['user']['prenom']) . ' !';
                $mode = 'profil';
            } else {
                $erreur = 'Email ou mot de passe incorrect.';
            }
        }
    }

    // ── DÉCONNEXION ──
    if ($action === 'deconnexion') {
        unset($_SESSION['user']);
        header('Location: compte.php');
        exit;
    }
}
if (isset($_SESSION['user'])) $mode = 'profil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte – CaseUniverse</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Site.css">
    <style>
       
        .compte-page {
            min-height: calc(100vh - 130px);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 60px 20px;
        }

        
        .auth-card {
            width: 100%;
            max-width: 460px;
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 24px;
            padding: 44px 40px;
            box-shadow: 0 25px 60px rgba(0,0,0,.5);
        }
        .auth-card .brand {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.4rem;
            color: #e94560;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }
        .auth-card h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2.4rem;
            color: #fff;
            margin-bottom: 6px;
        }
        .auth-card .tagline {
            color: #6b7280;
            font-size: .88rem;
            margin-bottom: 32px;
        }

        .tabs {
            display: flex;
            gap: 0;
            background: #0f172a;
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 28px;
        }
        .tab-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 9px;
            background: transparent;
            color: #6b7280;
            font-size: .93rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
            font-family: 'Outfit', sans-serif;
        }
        .tab-btn.active { background: #e94560; color: #fff; }

        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            color: #9ca3af;
            margin-bottom: 7px;
            letter-spacing: .5px;
            text-transform: uppercase;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group input {
            width: 100%;
            padding: 13px 16px;
            background: #0f172a;
            border: 1px solid #1f2937;
            border-radius: 11px;
            color: #fff;
            font-size: .95rem;
            font-family: 'Outfit', sans-serif;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            box-sizing: border-box;
        }
        .form-group input:focus {
            border-color: #e94560;
            box-shadow: 0 0 0 3px rgba(233,69,96,.15);
        }
        .form-group input::placeholder { color: #374151; }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #e94560;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            letter-spacing: .5px;
            transition: background .2s, transform .15s;
            margin-top: 6px;
        }
        .btn-submit:hover { background: #c73652; transform: translateY(-1px); }

        .alert {
            padding: 13px 16px;
            border-radius: 11px;
            font-size: .88rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error { background: rgba(233,69,96,.1); border: 1px solid rgba(233,69,96,.3); color: #f87171; }
        .alert-success { background: rgba(74,222,128,.1); border: 1px solid rgba(74,222,128,.3); color: #4ade80; }

        .divider {
            text-align: center;
            font-size: .8rem;
            color: #4b5563;
            margin: 16px 0;
            position: relative;
        }
        .divider::before, .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #1f2937;
        }
        .divider::before { left: 0; }
        .divider::after { right: 0; }

       
        .profil-layout {
            width: 100%;
            max-width: 900px;
        }
        .profil-hero {
            background: linear-gradient(135deg, #111827 0%, #1a1a2e 100%);
            border: 1px solid #1f2937;
            border-radius: 24px;
            padding: 40px;
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .profil-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(233,69,96,.15) 0%, transparent 70%);
        }
        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e94560, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2rem;
            color: #fff;
            flex-shrink: 0;
            box-shadow: 0 8px 20px rgba(233,69,96,.3);
        }
        .profil-text h2 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2rem;
            color: #fff;
            margin-bottom: 4px;
        }
        .profil-text .email-badge {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(233,69,96,.1);
            border: 1px solid rgba(233,69,96,.2);
            border-radius: 20px;
            color: #e94560;
            font-size: .82rem;
            margin-bottom: 8px;
        }
        .profil-text .membre-since {
            color: #6b7280;
            font-size: .82rem;
        }

        .profil-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .profil-card {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 18px;
            padding: 24px;
            transition: border-color .2s;
        }
        .profil-card:hover { border-color: #374151; }
        .profil-card h4 {
            font-size: .78rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .profil-card .big-value {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2.4rem;
            color: #fff;
        }
        .profil-card .label-value {
            font-size: .9rem;
            color: #d1d5db;
        }

        .profil-info-block {
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 18px;
            padding: 28px;
            margin-bottom: 18px;
        }
        .profil-info-block h3 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.3rem;
            color: #fff;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #1f2937;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #111827;
        }
        .info-row:last-child { border-bottom: none; }
        .info-row .info-label { font-size: .83rem; color: #6b7280; }
        .info-row .info-val { font-size: .93rem; color: #e5e7eb; font-weight: 500; }

        .btn-deconnexion {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 22px;
            background: transparent;
            border: 1px solid #374151;
            border-radius: 11px;
            color: #9ca3af;
            font-size: .88rem;
            font-family: 'Outfit', sans-serif;
            cursor: pointer;
            transition: all .2s;
        }
        .btn-deconnexion:hover { border-color: #e94560; color: #e94560; }

        .panier-count-badge {
            background: #e94560;
            color: #fff;
            border-radius: 20px;
            padding: 2px 10px;
            font-size: .78rem;
            font-weight: 700;
            margin-left: 8px;
        }
    </style>
</head>
<style>
.pwd-rules {
    margin-top: 8px;
    padding: 12px 14px;
    background: #0f172a;
    border: 1px solid #1f2937;
    border-radius: 10px;
    list-style: none;
    display: none;
    gap: 6px;
    flex-direction: column;
}
.pwd-rules.visible { display: flex; }
.pwd-rules li {
    font-size: .78rem;
    display: flex;
    align-items: center;
    gap: 7px;
    color: #6b7280;
    transition: color .2s;
}
.pwd-rules li.ok { color: #4ade80; }
.pwd-rules li::before { content: '✗'; font-weight: 700; color: #e94560; }
.pwd-rules li.ok::before { content: '✓'; color: #4ade80; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.querySelector('input[name="mot_de_passe"]');
    if (!input) return;

    // Injecter la liste de règles après le champ
    const rules = document.createElement('ul');
    rules.className = 'pwd-rules';
    rules.innerHTML = `
        <li id="r-len">8 caractères minimum</li>
        <li id="r-maj">Une lettre majuscule</li>
        <li id="r-min">Une lettre minuscule</li>
        <li id="r-num">Un chiffre</li>
        <li id="r-spe">Un caractère spécial (!@#$…)</li>
    `;
    input.parentNode.appendChild(rules);

    input.addEventListener('focus', () => rules.classList.add('visible'));
    input.addEventListener('blur',  () => { if (!input.value) rules.classList.remove('visible'); });

    input.addEventListener('input', function () {
        const v = this.value;
        toggle('r-len', v.length >= 8);
        toggle('r-maj', /[A-Z]/.test(v));
        toggle('r-min', /[a-z]/.test(v));
        toggle('r-num', /\d/.test(v));
        toggle('r-spe', /[\W_]/.test(v));
    });

    function toggle(id, ok) {
        document.getElementById(id).classList.toggle('ok', ok);
    }
});
</script>
<body>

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
        <a href="compte.php" class="icon-link" style="color:#e94560">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
            <span><?= isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['prenom']) : 'Compte' ?></span>
        </a>
        <a href="panier.php" class="icon-link cart-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <span>Panier</span>
            <?php
            $nbPanier = isset($_SESSION['panier']) ? array_sum(array_column($_SESSION['panier'], 'quantite')) : 0;
            if ($nbPanier > 0) echo "<span class='cart-badge'>$nbPanier</span>";
            ?>
        </a>
    </div>
</header>


<nav class="navbar">
    <a href="index.php">Accueil</a>
    <a href="index.php?categorie=iphone">iPhone</a>
    <a href="index.php?categorie=samsung">Samsung</a>
    <a href="index.php?categorie=promo">Promotions</a>
    <a href="index.php?categorie=nouveautes">Nouveautés</a>
</nav>

<div class="compte-page">

<?php if ($mode === 'profil' && isset($_SESSION['user'])): ?>
<div class="profil-layout">

    <?php if ($succes): ?>
    <div class="alert alert-success" style="margin-bottom:20px">
        ✅ <?= htmlspecialchars($succes) ?>
    </div>
    <?php endif; ?>

   
    <div class="profil-hero">
        <div class="avatar">
            <?= strtoupper(mb_substr($_SESSION['user']['prenom'], 0, 1) . mb_substr($_SESSION['user']['nom'], 0, 1)) ?>
        </div>
        <div class="profil-text">
            <h2><?= htmlspecialchars($_SESSION['user']['prenom'] . ' ' . strtoupper($_SESSION['user']['nom'])) ?></h2>
            <div class="email-badge">✉ <?= htmlspecialchars($_SESSION['user']['email']) ?></div>
            <p class="membre-since">Membre depuis le <?= htmlspecialchars($_SESSION['user']['date']) ?></p>
        </div>
    </div>

  
    <div class="profil-grid">
        <div class="profil-card">
            <h4>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                Panier actuel
            </h4>
            <div class="big-value"><?= $nbPanier ?></div>
            <div class="label-value">article<?= $nbPanier > 1 ? 's' : '' ?> en attente
                <?php if ($nbPanier > 0): ?>
                    <a href="panier.php" style="color:#e94560;text-decoration:none;font-size:.82rem;margin-left:8px">→ Voir le panier</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="profil-card">
            <h4>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
                Statut du compte
            </h4>
            <div class="big-value" style="color:#4ade80;font-size:1.6rem">✓ Actif</div>
            <div class="label-value">Compte vérifié</div>
        </div>

        <div class="profil-card">
            <h4>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                Niveau fidélité
            </h4>
            <div class="big-value" style="color:#fbbf24">Bronze</div>
            <div class="label-value">0 commandes passées</div>
        </div>
    </div>

    
    <div class="profil-info-block">
        <h3>Informations personnelles</h3>
        <div class="info-row">
            <span class="info-label">Prénom</span>
            <span class="info-val"><?= htmlspecialchars($_SESSION['user']['prenom']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Nom</span>
            <span class="info-val"><?= htmlspecialchars(strtoupper($_SESSION['user']['nom'])) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Email</span>
            <span class="info-val"><?= htmlspecialchars($_SESSION['user']['email']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Identifiant</span>
            <span class="info-val" style="color:#6b7280">#<?= htmlspecialchars($_SESSION['user']['id']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Mot de passe</span>
            <span class="info-val">••••••••</span>
        </div>
    </div>

    
    <form method="POST" style="margin:0">
        <input type="hidden" name="action" value="deconnexion">
        <button type="submit" class="btn-deconnexion">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Se déconnecter
        </button>
    </form>
</div>

<?php else: ?>

<div class="auth-card">
    <div class="brand">CASEUNIVERSE</div>
    <h1><?= $mode === 'inscription' ? 'Créer un compte' : 'Connexion' ?></h1>
    <p class="tagline">
        <?= $mode === 'inscription'
            ? 'Rejoignez la communauté CaseUniverse'
            : 'Content de vous revoir !' ?>
    </p>

    <div class="tabs">
        <button class="tab-btn <?= $mode === 'connexion' ? 'active' : '' ?>"
                onclick="window.location='compte.php?mode=connexion'">
            Connexion
        </button>
        <button class="tab-btn <?= $mode === 'inscription' ? 'active' : '' ?>"
                onclick="window.location='compte.php?mode=inscription'">
            Inscription
        </button>
    </div>

    <?php if ($erreur): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if ($mode === 'connexion'): ?>
    
    <form method="POST">
        <input type="hidden" name="action" value="connexion">
        <div class="form-group">
            <label>Adresse email</label>
            <input type="email" name="email" placeholder="votre@email.com" required
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="mot_de_passe" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-submit">Se connecter →</button>
    </form>

    <div class="divider">ou</div>
    <p style="text-align:center;font-size:.85rem;color:#6b7280">
        Pas encore de compte ?
        <a href="compte.php?mode=inscription" style="color:#e94560;text-decoration:none;font-weight:600">
            Créer un compte
        </a>
    </p>

    <?php else: ?>
    
    <form method="POST">
        <input type="hidden" name="action" value="inscription">
        <div class="form-row">
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" placeholder="Jean" required
                       value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" placeholder="Dupont" required
                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Adresse email</label>
            <input type="email" name="email" placeholder="votre@email.com" required
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Mot de passe <span style="color:#6b7280;font-weight:400">(min. 6 caractères)</span></label>
            <input type="password" name="mot_de_passe" placeholder="••••••••" required>
        </div>
        <div class="form-group">
            <label>Confirmer le mot de passe</label>
            <input type="password" name="mot_de_passe2" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-submit">Créer mon compte →</button>
    </form>

    <div class="divider">ou</div>
    <p style="text-align:center;font-size:.85rem;color:#6b7280">
        Déjà un compte ?
        <a href="compte.php?mode=connexion" style="color:#e94560;text-decoration:none;font-weight:600">
            Se connecter
        </a>
    </p>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>


<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <div class="logo">CASE<span>UNIVERSE</span></div>
            <p>Des coques qui vous ressemblent.</p>
        </div>
        <div class="footer-links">
            <h4>Navigation</h4>
            <a href="index.php">Accueil</a>
            <a href="index.php?categorie=iphone">iPhone</a>
            <a href="index.php?categorie=samsung">Samsung</a>
        </div>
        <div class="footer-links">
            <h4>Aide</h4>
            <a href="#">Livraison</a>
            <a href="#">Retours</a>
            <a href="#">Contact</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© 2026 CaseUniverse – PPE BTS SIO SLAM</p>
    </div>
</footer>

</body>
</html>