<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#14532D">
  <title><?= e($title ?? 'Welcome') ?> | Herb &amp; Angel Motorshop</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            hamgreen: '#15803D',
            hamdark: '#14532D',
            hamlight: '#F0FDF4',
            hamamber: '#CA8A04'
          },
          fontFamily: {
            sans: ['Manrope', 'ui-sans-serif', 'system-ui', 'sans-serif']
          }
        }
      }
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
  <style>
    html { scroll-behavior: smooth; }
    body { font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif; }
    .hero-grid {
      background-image:
        linear-gradient(rgba(20, 83, 45, 0.055) 1px, transparent 1px),
        linear-gradient(90deg, rgba(20, 83, 45, 0.055) 1px, transparent 1px);
      background-size: 32px 32px;
    }
    .float-slow { animation: float-slow 6s ease-in-out infinite; }
    @keyframes float-slow {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-8px); }
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      .float-slow { animation: none; }
    }
  </style>
</head>
<body class="min-h-screen bg-hamlight text-slate-800 antialiased">
  <header class="sticky top-0 z-50 border-b border-green-900/10 bg-white/90 backdrop-blur-xl">
    <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-6 lg:px-8" aria-label="Primary navigation">
      <a href="<?= e(BASE_URL) ?>/index.php" class="flex items-center gap-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-hamgreen focus:ring-offset-2" aria-label="Herb and Angel Motorshop home">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-hamdark text-white shadow-lg shadow-green-900/15">
          <i data-lucide="wrench" class="h-6 w-6" aria-hidden="true"></i>
        </span>
        <span>
          <span class="block text-sm font-extrabold leading-tight text-hamdark sm:text-base">Herb &amp; Angel</span>
          <span class="block text-[10px] font-bold uppercase tracking-[0.22em] text-hamamber sm:text-xs">Motorshop</span>
        </span>
      </a>
      <a href="<?= e(BASE_URL) ?>/login.php" class="inline-flex items-center gap-2 rounded-xl bg-hamgreen px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-green-800/20 transition hover:-translate-y-0.5 hover:bg-hamdark focus:outline-none focus:ring-2 focus:ring-hamgreen focus:ring-offset-2 sm:px-5">
        <i data-lucide="log-in" class="h-4 w-4" aria-hidden="true"></i>
        Login
      </a>
    </nav>
  </header>

  <?php require BASE_PATH . '/pages/home.php'; ?>

  <footer class="border-t border-green-900/10 bg-hamdark text-green-50">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-8 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
      <div>
        <p class="font-extrabold text-white">Herb &amp; Angel Motorshop</p>
        <p class="mt-1 text-sm text-green-100/80">Barangay Dalig, Binangonan, Rizal</p>
      </div>
      <p class="text-sm font-semibold text-green-100/75">Authorized staff only</p>
    </div>
  </footer>

  <script>
    if (window.lucide) {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
