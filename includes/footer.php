<?php // includes/footer.php ?>
    </div><!-- /.page-body -->
</main><!-- /.main-content -->

<!-- ═══ MODALE DE CONFIRMATION ══════════════════════════════════ -->
<div class="modal-overlay" id="confirm-modal">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <h3 class="modal-title" id="modal-title">Confirmer la suppression</h3>
        <p class="modal-text" id="modal-text">Cette action est irréversible. Continuer ?</p>
        <div class="modal-actions">
            <button class="btn btn-outline" id="modal-cancel">Annuler</button>
            <a href="#" class="btn btn-danger" id="modal-confirm">Supprimer</a>
        </div>
    </div>
</div>

<script>
// ── Hamburger sidebar ──────────────────────────────────────────
const sidebar  = document.getElementById('sidebar');
const overlay  = document.getElementById('sidebar-overlay');
const ham      = document.getElementById('hamburger');
const closeBtn = document.getElementById('sidebar-close');

function openSidebar()  { sidebar?.classList.add('open'); overlay?.classList.add('show'); }
function closeSidebar() { sidebar?.classList.remove('open'); overlay?.classList.remove('show'); }

ham?.addEventListener('click', openSidebar);
closeBtn?.addEventListener('click', closeSidebar);
overlay?.addEventListener('click', closeSidebar);

// ── Auto-dismiss flash ─────────────────────────────────────────
const flash = document.getElementById('flash-msg');
if (flash) {
    setTimeout(() => { flash.style.opacity = '0'; flash.style.transform = 'translateY(-8px)'; }, 3500);
    setTimeout(() => flash.remove(), 4000);
}

// ── Modale de confirmation personnalisée ───────────────────────
const modal        = document.getElementById('confirm-modal');
const modalConfirm = document.getElementById('modal-confirm');
const modalCancel  = document.getElementById('modal-cancel');
const modalText    = document.getElementById('modal-text');
const modalTitle   = document.getElementById('modal-title');

document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
        e.preventDefault();
        const msg  = btn.dataset.confirm  || 'Confirmer cette action ?';
        const href = btn.href || btn.dataset.href || '#';
        modalText.textContent = msg;
        if (btn.dataset.confirmTitle) modalTitle.textContent = btn.dataset.confirmTitle;
        modalConfirm.href = href;
        modal.classList.add('show');
    });
});

modalCancel?.addEventListener('click', () => modal.classList.remove('show'));
modal?.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('show'); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') modal.classList.remove('show'); });

// ── Recherche rapide dans les tables ──────────────────────────
const searchInput = document.getElementById('table-search');
if (searchInput) {
    searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// ── Prévisualisation photo ────────────────────────────────────
const photoInput = document.getElementById('photo-input');
const photoPreview = document.getElementById('photo-preview');
if (photoInput && photoPreview) {
    photoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => { photoPreview.src = e.target.result; photoPreview.style.display = 'block'; };
            reader.readAsDataURL(this.files[0]);
        }
    });
}
</script>
</body>
</html>
<?php if (ob_get_level() > 0) ob_end_flush(); ?>
