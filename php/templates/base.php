<?php $styleVersion = is_file(STATIC_DIR . '/css/style.css') ? (string)filemtime(STATIC_DIR . '/css/style.css') : '1'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title ?? 'Kahuta Knights Armwrestling') ?></title>
  <meta name="description" content="Kahuta Knights is an arm wrestling club in Kahuta, Punjab, Pakistan for tournaments, rankings, trials, and athlete development.">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Kahuta Knights">
  <meta property="og:title" content="<?= h($og_title ?? 'Kahuta Knights Armwrestling') ?>">
  <meta property="og:description" content="<?= h($og_description ?? 'Strength, honor, victory. Follow tournaments, rankings, and the Kahuta Knights arm wrestling community.') ?>">
  <meta property="og:image" content="<?= h($site_url) ?>/static/images/KahutaKnights.png">
  <meta name="theme-color" content="#08080a">
  <link rel="manifest" href="/manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/static/css/style.css?v=<?= h($styleVersion) ?>">
  <link rel="icon" type="image/png" href="/static/images/KahutaKnights.png">
</head>
<body>
  <div class="page-bg"></div>
  <header class="site-header">
    <a href="/" class="brand">
      <img src="/static/images/logo.jpg" alt="Kahuta Knights Crest" class="brand-crest">
      <span class="brand-name">KAHUTA <em>KNIGHTS</em></span>
    </a>
    <input type="checkbox" id="nav-toggle" class="nav-toggle">
    <label for="nav-toggle" class="nav-burger" aria-label="Menu"><span></span><span></span><span></span></label>
    <nav class="site-nav">
      <a href="/" class="<?= $active === 'home' ? 'active' : '' ?>">Home</a>
      <a href="/events" class="<?= $active === 'events' ? 'active' : '' ?>">Events</a>
      <a href="/rankings" class="<?= $active === 'rankings' ? 'active' : '' ?>">Rankings</a>
      <a href="/team" class="<?= $active === 'team' ? 'active' : '' ?>">Team Members</a>
      <a href="<?= isAthleteAuthenticated() ? '/athlete/edit' : '/athlete/access' ?>" class="<?= $active === 'athlete' ? 'active' : '' ?>"><?= isAthleteAuthenticated() ? 'My Profile' : 'Athlete Portal' ?></a>
      <a href="/contact" class="<?= $active === 'contact' ? 'active' : '' ?>">Contact</a>
    </nav>
  </header>

  <main><?= $content ?></main>

  <footer class="site-footer reveal">
    <div class="footer-crest"><img src="/static/images/logo.jpg" alt="Kahuta Knights"></div>
    <div class="footer-text">
      <p class="footer-motto">STRENGTH &nbsp;·&nbsp; HONOR &nbsp;·&nbsp; VICTORY</p>
      <p>&copy; <?= $current_year ?> Kahuta Knights Armwrestling Group. For inquiries:
        <a class="footer-whatsapp" href="https://wa.me/923448583226" target="_blank" rel="noopener noreferrer">0344 8583226</a>
      </p>
    </div>
  </footer>

  <a class="whatsapp-float" href="https://wa.me/923448583226" target="_blank" rel="noopener noreferrer" aria-label="Chat with Kahuta Knights on WhatsApp">
    <span aria-hidden="true">WA</span><span class="whatsapp-float-text">WhatsApp</span>
  </a>

  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
  </script>
</body>
</html>
