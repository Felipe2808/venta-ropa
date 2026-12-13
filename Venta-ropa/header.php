<?php $navLinks = $navLinks ?? []; ?>
<header class="top">
  <a class="brand" href="index.php">
    <span class="brand-ico">
      <em>GRUPO</em>
      <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true">
        <circle cx="15" cy="15" r="14" fill="#d75f88"/>
        <g fill="#fff">
          <rect x="8" y="8" width="6" height="6" rx="1"/>
          <rect x="16" y="8" width="6" height="6" rx="1"/>
          <rect x="8" y="16" width="6" height="6" rx="1"/>
          <rect x="16" y="16" width="2" height="2"/>
          <rect x="20" y="16" width="2" height="2"/>
          <rect x="16" y="20" width="2" height="2"/>
          <rect x="20" y="20" width="2" height="2"/>
        </g>
        <g fill="#d75f88">
          <rect x="10" y="10" width="2" height="2"/>
          <rect x="18" y="10" width="2" height="2"/>
          <rect x="10" y="18" width="2" height="2"/>
        </g>
      </svg>
    </span>
    <b>QROPA</b>
  </a>
  <nav class="nav">
    <?php foreach ($navLinks as $href => $texto): ?><a href="<?= htmlspecialchars($href, ENT_QUOTES) ?>"><?= htmlspecialchars($texto, ENT_QUOTES) ?></a><?php endforeach; ?>
    <a href="logout.php">Salir</a>
  </nav>
</header>
