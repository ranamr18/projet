<?php
/**
 * sidebar.php — Composant sidebar partagé KanPro
 * À inclure dans toutes les pages après avoir défini :
 *   - $user         : tableau avec 'prenom'
 *   - $activePage   : 'liste' | 'tableau' | 'parametres' | 'profil'
 *   - $defaultProject : idProjet par défaut pour le lien tableau de bord
 */

?>
<aside class="sidebar">
  <div class="logo-block">
    <div class="logo">
      <svg viewBox="0 0 28 28" fill="none">
        <rect width="28" height="28" rx="8" fill="url(#grad)"/>
        <defs>
          <linearGradient id="grad" x1="0" y1="0" x2="28" y2="28" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#a370f7"/>
            <stop offset="100%" stop-color="#5b21b6"/>
          </linearGradient>
        </defs>
        <line x1="9" y1="7"  x2="9"  y2="21" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="9" y1="14" x2="19" y2="7"  stroke="white" stroke-width="2.4" stroke-linecap="round"/>
        <line x1="9" y1="14" x2="19" y2="21" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
      </svg>
    </div>
    <span class="logo-name">KanPro</span>
  </div>

  <a href="/kanpro/views/projet/profil.php" class="profile-link <?= ($activePage === 'profil') ? 'active' : '' ?>">
    <div class="avatar"><?= strtoupper(substr($user['prenom'] ?? 'U', 0, 1)) ?></div>
    <div class="avatar-name"><?= htmlspecialchars($user['prenom'] ?? 'Utilisateur') ?></div>
  </a>

  <nav class="nav-icons">
    <!-- Accueil -->
    <a href="/kanpro/views/projet/liste_clean.php"
       class="nav-btn <?= ($activePage === 'liste') ? 'active' : '' ?>"
       title="Accueil">
      <svg viewBox="0 0 24 24">
        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1V9.5z"/>
        <path d="M9 21V12h6v9"/>
      </svg>
    </a>

    <!-- Tableau de bord -->
    <a href="/kanpro/index.php?page=tableaudebord&idProjet=<?= $defaultProject ?>"
       class="nav-btn <?= ($activePage === 'tableau') ? 'active' : '' ?>"
       title="Tableau de bord">
      <svg viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/>
      </svg>
    </a>

    <!-- Paramètres -->
    <a href="/kanpro/views/projet/parametres.php"
       class="nav-btn <?= ($activePage === 'parametres') ? 'active' : '' ?>"
       title="Paramètres">
      <svg viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="3"/>
        <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0
                 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1
                 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0
                 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0
                 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65
                 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0
                 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0
                 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65
                 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0
                 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65
                 1.65 0 00-1.51 1z"/>
      </svg>
    </a>
  </nav>

  <button type="button" class="logout-btn" title="Déconnexion" onclick="openModal('confirmLogoutOverlay')">
    <svg viewBox="0 0 24 24">
      <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
      <polyline points="16 17 21 12 16 7"/>
      <line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
</button>
</aside>
