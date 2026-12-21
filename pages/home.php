<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
  http_response_code(404);
  exit;
}
?>
<main>
  <section class="hero-grid relative isolate overflow-hidden">
    <div class="absolute inset-y-0 right-0 -z-10 w-[58%] bg-[radial-gradient(circle_at_top_right,rgba(21,128,61,0.18),transparent_58%)]"></div>
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.08fr_0.92fr] lg:px-8 lg:py-28">
      <div class="max-w-3xl">
        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-green-700/15 bg-white/85 px-4 py-2 text-xs font-bold uppercase tracking-[0.16em] text-hamdark shadow-sm">
          <span class="h-2 w-2 rounded-full bg-hamamber"></span>
          Motor parts &amp; repair operations
        </div>
        <h1 class="text-4xl font-extrabold leading-[1.08] tracking-tight text-hamdark sm:text-5xl lg:text-6xl">
          Herb &amp; Angel <span class="text-hamgreen">Motorshop</span>
        </h1>
        <p class="mt-5 text-xl font-bold leading-snug text-slate-700 sm:text-2xl">
          Multi-Branch Inventory and Service Management System
        </p>
        <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
          Manage branches, motorcycle parts, sales, repairs, and job orders in one organized system built for the day-to-day operations of Herb &amp; Angel Motorshop.
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
          <a href="<?= e(BASE_URL) ?>/login.php" class="inline-flex items-center justify-center gap-2 rounded-xl bg-hamgreen px-6 py-3.5 text-sm font-extrabold text-white shadow-xl shadow-green-800/20 transition hover:-translate-y-1 hover:bg-hamdark focus:outline-none focus:ring-2 focus:ring-hamgreen focus:ring-offset-2">
            <i data-lucide="log-in" class="h-5 w-5" aria-hidden="true"></i>
            Login to continue
          </a>
          <a href="#features" class="inline-flex items-center justify-center gap-2 rounded-xl border border-green-800/15 bg-white px-6 py-3.5 text-sm font-extrabold text-hamdark shadow-sm transition hover:-translate-y-1 hover:border-hamgreen/40 focus:outline-none focus:ring-2 focus:ring-hamgreen focus:ring-offset-2">
            Explore features
            <i data-lucide="arrow-down" class="h-5 w-5" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <div class="relative mx-auto w-full max-w-lg">
        <div class="float-slow absolute -left-5 top-16 z-10 rounded-2xl border border-green-900/10 bg-white p-4 shadow-xl">
          <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-hamlight text-hamgreen">
              <i data-lucide="package-check" class="h-5 w-5" aria-hidden="true"></i>
            </span>
            <div>
              <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Operations</p>
              <p class="text-sm font-extrabold text-hamdark">Branch-ready</p>
            </div>
          </div>
        </div>
        <div class="rounded-[2rem] border border-green-900/10 bg-hamdark p-3 shadow-2xl shadow-green-950/20 sm:p-4">
          <div class="relative overflow-hidden rounded-[1.35rem] border border-white/10 bg-[linear-gradient(145deg,#14532D_0%,#15803D_70%,#166534_100%)] px-6 py-10 sm:px-10 sm:py-12">
            <div class="absolute right-[-18%] top-[-20%] h-52 w-52 rounded-full border-[28px] border-white/5"></div>
            <div class="absolute bottom-[-35%] left-[-12%] h-48 w-48 rounded-full border-[24px] border-hamamber/10"></div>
            <div class="relative flex min-h-72 flex-col justify-between">
              <div class="flex items-start justify-between">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/12 text-white ring-1 ring-white/15">
                  <i data-lucide="bike" class="h-8 w-8" aria-hidden="true"></i>
                </span>
                <span class="rounded-full bg-hamamber px-3 py-1.5 text-xs font-extrabold text-white">HAM</span>
              </div>
              <div>
                <p class="text-sm font-bold text-green-100/75">Herb &amp; Angel Motorshop</p>
                <p class="mt-2 max-w-sm text-3xl font-extrabold leading-tight text-white">
                  Parts, service, and every branch.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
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
        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-hamgreen/30 hover:shadow-xl">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white shadow-lg shadow-green-800/15 transition group-hover:bg-hamdark">
            <i data-lucide="warehouse" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">Multi-Branch Inventory</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Monitor parts and stock levels across every shop branch.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-hamgreen/30 hover:shadow-xl">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white shadow-lg shadow-green-800/15 transition group-hover:bg-hamdark">
            <i data-lucide="shopping-cart" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">POS and Billing</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Handle branch sales, payments, discounts, and receipts.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-hamgreen/30 hover:shadow-xl">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white shadow-lg shadow-green-800/15 transition group-hover:bg-hamdark">
            <i data-lucide="wrench" class="h-6 w-6" aria-hidden="true"></i>
          </span>
          <h3 class="mt-5 text-lg font-extrabold text-hamdark">Service and Job Orders</h3>
          <p class="mt-2 text-sm leading-6 text-slate-600">Coordinate repairs, mechanics, services, schedules, and parts.</p>
        </article>

        <article class="group rounded-2xl border border-green-900/10 bg-hamlight/60 p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-hamgreen/30 hover:shadow-xl">
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-hamgreen text-white shadow-lg shadow-green-800/15 transition group-hover:bg-hamdark">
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
      <div class="flex h-52 items-center justify-center rounded-[2rem] bg-[linear-gradient(135deg,#14532D,#15803D)] text-white shadow-2xl shadow-green-900/15 sm:h-64">
        <div class="text-center">
          <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/20">
            <i data-lucide="map-pin" class="h-8 w-8" aria-hidden="true"></i>
          </span>
          <p class="mt-4 text-sm font-extrabold uppercase tracking-[0.18em] text-green-100">Dalig, Binangonan</p>
          <p class="mt-1 text-xs font-bold text-green-100/75">Rizal</p>
        </div>
      </div>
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