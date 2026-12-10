document.addEventListener('DOMContentLoaded', function() {
    // Menu toggle pour mobile
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', () => navMenu.classList.toggle('active'));
    }
    // Gestion des notifications
    const notifToggle = document.getElementById('notifToggle');
    const notifDropdown = document.getElementById('notifDropdown');
    if (notifToggle && notifDropdown) {
        notifToggle.addEventListener('click', function(e) {
            e.preventDefault();
            const isVisible = notifDropdown.style.display === 'block';
            notifDropdown.style.display = isVisible ? 'none' : 'block';
            if (!isVisible) {
                loadNotifications();
            }
        });
        // Fermer en cliquant ailleurs
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.notif-container')) {
                notifDropdown.style.display = 'none';
            }
        });
    }

    // Charger le nombre de notifications au démarrage et périodiquement
    updateNotifBadge();
    setInterval(updateNotifBadge, 10000); // toutes les 10 secondes

    // --- Gestion du thème (ajouté) ---
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        // Appliquer le thème sauvegardé (déjà fait par le script inline, mais on s'assure)
        const currentTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', currentTheme);
        updateThemeIcon(currentTheme);
        
        themeToggle.addEventListener('click', () => {
            const newTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }
});

function updateNotifBadge() {
    fetch('index.php?module=notifications&action=get_notif_count')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('notif-badge');
            const toggle = document.getElementById('notifToggle');
            if (badge && toggle) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline-block';
                    toggle.classList.add('has-notif');
                } else {
                    badge.style.display = 'none';
                    toggle.classList.remove('has-notif');
                }
            }
        })
        .catch(() => {});
}

function loadNotifications() {
    fetch('index.php?module=notifications&action=get_notifications')
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('notifList');
            if (list) {
                if (data.notifications && data.notifications.length > 0) {
                    let html = '';
                    data.notifications.forEach(notif => {
                        html += `<div style="padding:8px 0; border-bottom:1px solid #e2e8f0; font-size:0.9rem;">
                                    <div>${notif.message}</div>
                                    <div style="font-size:0.75rem; color:var(--text-muted);">${notif.created_at}</div>
                                </div>`;
                    });
                    list.innerHTML = html;
                } else {
                    list.innerHTML = '<div style="padding:10px; text-align:center; color:var(--text-muted);">Aucune notification</div>';
                }
            }
        })
        .catch(() => {});
}

function removeRow(btn) {
    const row = btn.closest('.diagnostic-row, .examen-row, .medicament-row');
    if (row && row.parentElement.children.length > 1) {
        row.remove();
    } else {
        alert('Vous devez conserver au moins une ligne.');
    }
}

// Fonction pour mettre à jour l'icône du thème
function updateThemeIcon(theme) {
    const icon = document.querySelector('#themeToggle i');
    if (icon) {
        icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
}