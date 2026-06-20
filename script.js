// ── PANIER (sync avec panier.php via POST) ──

let cart = {}; // état local pour le badge

// Mise à jour du badge panier dans le header
function updateCartBadge(count) {
    const badge = document.getElementById('cart-count');
    if (badge) {
        badge.textContent = count > 0 ? count : '';
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

// Ajouter un article au panier (envoie au serveur)
function addToCart(id, nom, prix, image = '') {
    fetch('panier.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `action=ajouter&id=${encodeURIComponent(id)}&nom=${encodeURIComponent(nom)}&prix=${encodeURIComponent(prix)}&image=${encodeURIComponent(image)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.count);
            showToast(`✓ ${nom} ajouté au panier`);
            // Animation bouton
            const btn = event && event.target ? event.target : null;
            if (btn) {
                const orig = btn.textContent;
                btn.textContent = '✓ Ajouté !';
                btn.style.background = '#4ade80';
                setTimeout(() => {
                    btn.textContent = orig;
                    btn.style.background = '';
                }, 1500);
            }
        }
    })
    .catch(() => {
        showToast('Erreur réseau, réessayez.');
    });
}

// Toggle panier slide (sidebar)
function toggleCart() {
    const sidebar = document.getElementById('cart-sidebar');
    const overlay = document.getElementById('cart-overlay');
    if (!sidebar) return;
    const isOpen = sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('open', isOpen);
    document.body.style.overflow = isOpen ? 'hidden' : '';
}

// Bouton panier header
document.addEventListener('DOMContentLoaded', () => {
    const cartBtn = document.getElementById('cart-btn');
    if (cartBtn) {
        cartBtn.addEventListener('click', (e) => {
            e.preventDefault();
            toggleCart();
        });
    }

    // Charger le nombre d'articles dans le badge au chargement
    fetch('panier.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'action=count'
    })
    .then(r => r.ok ? r.json() : null)
    .then(data => { if (data && data.count !== undefined) updateCartBadge(data.count); })
    .catch(() => {});
});

// ── RECHERCHE LIVE ──
const searchInput = document.getElementById('search-input');
const searchBtn   = document.getElementById('search-btn');

function doSearch() {
    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const cards = document.querySelectorAll('.product-card');
    let visible = 0;
    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const show = !q || name.includes(q);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    // Mettre à jour le compteur si présent
    const counter = document.querySelector('.section-count');
    if (counter) {
        counter.textContent = `${visible} produit${visible > 1 ? 's' : ''} trouvé${visible > 1 ? 's' : ''}`;
    }
}

if (searchInput) {
    searchInput.addEventListener('input', doSearch);
    searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') doSearch(); });
}
if (searchBtn) searchBtn.addEventListener('click', doSearch);

// ── TOAST NOTIFICATION ──
function showToast(msg) {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        document.body.appendChild(toast);
    }
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove('show'), 3000);
}

// ── APERÇU RAPIDE (modal) ──
function quickView(id, nom, prix, image) {
    const overlay = document.getElementById('modal-overlay');
    const content = document.getElementById('modal-content');
    if (!overlay || !content) return;

    content.innerHTML = `
        <div class="modal-img-wrap">
            <img src="${image}" alt="${nom}"
                 onerror="this.src='https://placehold.co/300x300/1a1a2e/e94560?text=CaseUniverse'"
                 style="width:240px;height:240px;object-fit:cover;border-radius:16px">
        </div>
        <div class="modal-details">
            <h2 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;margin-bottom:8px">${nom}</h2>
            <p style="font-size:1.6rem;color:#e94560;font-family:'Bebas Neue',sans-serif;margin-bottom:20px">
                ${prix.toLocaleString('fr-FR', {minimumFractionDigits:2})} €
            </p>
            <p style="color:#9ca3af;font-size:.9rem;margin-bottom:24px">
                Protection optimale avec un design soigné. Compatible avec votre modèle. Matériaux de qualité premium.
            </p>
            <button class="add-to-cart" style="padding:14px 28px;font-size:1rem"
                    onclick="addToCart(${id}, '${nom.replace(/'/g,"\\'")}', ${prix}, '${image.replace(/'/g,"\\'")}')">
                + Ajouter au panier
            </button>
        </div>
    `;
    overlay.style.display = 'flex';
    setTimeout(() => overlay.classList.add('active'), 10);
}

function closeModal() {
    const overlay = document.getElementById('modal-overlay');
    if (!overlay) return;
    overlay.classList.remove('active');
    setTimeout(() => overlay.style.display = 'none', 300);
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });