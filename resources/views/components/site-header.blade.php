@props(['brand' => null])
<header class="masthead">
  <div class="shell">
    <a class="wordmark" href="/">
      <span class="glyph" aria-hidden="true">eS</span>
      <span data-brand>{{ $brand ?? config('portal.brand_name') }}</span>
    </a>
    <nav aria-label="Main">
      <a href="/pricing" class="hide-sm">Pricing</a>
      <a href="/docs" class="hide-sm">API</a>
      <a href="/#faq" class="hide-sm">FAQ</a>
      <a href="/login">Sign in</a>
      <a href="/register" class="btn btn-sm">Create account</a>
    </nav>
  </div>
</header>
