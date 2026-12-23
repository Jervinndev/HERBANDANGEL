<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
  http_response_code(404);
  exit;
}
?>
<main>
  <section class="relative isolate overflow-hidden bg-slate-950">
    <img src="<?= e(BASE_URL) ?>/assets/img/474793251_122222891078025404_6616974252422068011_n.jpg" alt="" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover object-center">
    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/95 via-slate-950/80 to-slate-950/35"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/55 via-transparent to-slate-950/20"></div>
    <div class="relative mx-auto grid min-h-[640px] max-w-7xl items-center gap-12 px-5 py-16 sm:px-6 sm:py-20 md:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:py-24">
      <div class="max-w-2xl">
        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/20 bg-black/20 px-4 py-2 text-xs font-extrabold uppercase tracking-[0.16em] text-green-100 backdrop-blur-sm">
          <span class="h-2 w-2 rounded-full bg-lime-400"></span>
          Herb &amp; Angel Motorshop · Dalig, Rizal
        </div>
        <h1 class="text-4xl font-extrabold leading-[1.08] tracking-tight text-white sm:text-5xl lg:text-6xl">
          Parts, service, <span class="text-lime-300">&amp; smoother shop days.</span>
        </h1>
        <p class="mt-6 max-w-xl text-lg font-semibold leading-8 text-white/90 sm:text-xl">
          A local motorshop, backed by one organized workspace for every branch.
        </p>
        <p class="mt-4 max-w-xl text-base leading-7 text-white/75 sm:text-lg">
          Keep motorcycle parts, sales, repairs, and job orders connected—so your team can spend less time chasing details and more time helping riders.
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
          <a href="<?= e(BASE_URL) ?>/login.php" class="inline-flex items-center justify-center gap-2 rounded-xl bg-hamgreen px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-black/20 transition hover:bg-lime-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            <i data-lucide="log-in" class="h-5 w-5" aria-hidden="true"></i>
            Staff login
          </a>
          <a href="#features" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-6 py-3.5 text-sm font-extrabold text-white backdrop-blur-sm transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Explore the workspace
            <i data-lucide="arrow-down" class="h-5 w-5" aria-hidden="true"></i>
          </a>
        </div>
        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-white/20 pt-5 text-sm font-semibold text-white/80">
          <span class="inline-flex items-center gap-2"><i data-lucide="map-pin" class="h-4 w-4 text-lime-300" aria-hidden="true"></i>Dalig, Binangonan, Rizal</span>
          <span class="inline-flex items-center gap-2"><i data-lucide="settings-2" class="h-4 w-4 text-lime-300" aria-hidden="true"></i>Parts · Sales · Repairs</span>
        </div>
      </div>

      <figure class="group relative mx-auto min-h-[340px] w-full max-w-xl overflow-hidden rounded-[1.75rem] border border-white/20 shadow-2xl shadow-black/40 sm:min-h-[430px]">
        <img src="<?= e(BASE_URL) ?>/assets/img/476902479_122225488694025404_640967221879125569_n.jpg" alt="Herb &amp; Angel Motorshop storefront in the evening" loading="lazy" class="absolute inset-0 h-full w-full object-cover object-center transition duration-700 group-hover:scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/10 to-transparent"></div>
        <figcaption class="absolute inset-x-0 bottom-0 p-6 sm:p-8">
          <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.14em] text-white backdrop-blur-sm">The shop behind the system</span>
          <p class="mt-4 max-w-sm text-2xl font-extrabold leading-tight text-white sm:text-3xl">Local roots. Ready for every ride.</p>
        </figcaption>
      </figure>
    </div>
  </section>

  <section id="features" class="bg-white py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
      <div class="mx-auto max-w-2xl text-center">
        <p class="text-sm font-extrabold uppercase tracking-[0.18em] text-hamamber">Core capabilities</p>
        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-hamdark sm:text-4xl">Built for motorshop operations</h2>
        <p class="mt-4 text-base leading-7 text-slate-600">One organized workspace for your inventory, sales, repairs, and business reports.</p>
      </div>

      <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 transition duration-300 hover:border-hamgreen/30">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white transition group-hover:bg-hamdark">
            <i data-lucide="warehouse" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">Multi-Branch Inventory</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Monitor parts and stock levels across every shop branch.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 transition duration-300 hover:border-hamgreen/30">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white transition group-hover:bg-hamdark">
            <i data-lucide="shopping-cart" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">POS and Billing</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Handle branch sales, payments, discounts, and receipts.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 transition duration-300 hover:border-hamgreen/30">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white transition group-hover:bg-hamdark">
            <i data-lucide="wrench" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">Service and Job Orders</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Coordinate repairs, mechanics, services, schedules, and parts.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 transition duration-300 hover:border-hamgreen/30">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white transition group-hover:bg-hamdark">
            <i data-lucide="chart-no-axes-combined" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">Reports and Analytics</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Review sales, stock, jobs, and branch performance clearly.</p>
        </article>
      </div>
    </div>
  </section>

  <section id="about" class="bg-hamlight py-16 sm:py-20">
    <div class="mx-auto grid max-w-7xl items-center gap-8 px-5 sm:px-6 lg:grid-cols-[0.42fr_0.58fr] lg:px-8">
      <figure class="relative h-52 overflow-hidden rounded-[2rem] border border-green-900/10 shadow-lg sm:h-64">
        <img src="<?= e(BASE_URL) ?>/assets/img/476902479_122225488694025404_640967221879125569_n.jpg" alt="Herb &amp; Angel Motorshop in Dalig, Binangonan" loading="lazy" class="h-full w-full object-cover object-center">
        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/85 to-transparent px-5 pb-5 pt-12 text-sm font-extrabold text-white">Proudly serving Dalig, Binangonan</figcaption>
      </figure>
      <div>
        <p class="text-sm font-extrabold uppercase tracking-[0.18em] text-hamamber">About the shop</p>
        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-hamdark sm:text-4xl">A neighborhood motorcycle parts and repair shop</h2>
        <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
          Located in Barangay Dalig, Binangonan, Rizal, Herb &amp; Angel Motorshop serves customers across its branches with motorcycle parts and repair services.
        </p>
      </div>
    </div>
  </section>
</main>