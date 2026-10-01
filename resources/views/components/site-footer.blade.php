@props(['brand' => null, 'email' => null])
@php
  $brand = $brand ?? config('portal.brand_name');
  $email = $email ?? config('portal.support_email');
@endphp
<footer class="foot">
  <div class="shell foot-grid">
    <div class="foot-brand">
      <strong data-brand>{{ $brand }}</strong>
      <p>Bulk SMS, OTPs and scheduled campaigns for Sri Lanka, delivered to Dialog, Mobitel, Hutch and Airtel, with a receipt for every number.</p>
      <a href="mailto:{{ $email }}">{{ $email }}</a>
    </div>
    <div class="foot-col">
      <h3>Product</h3>
      <a href="/">Bulk SMS Sri Lanka</a>
      <a href="/pricing">Pricing</a>
      <a href="/pricing#compare">Compare SMS prices</a>
      <a href="/#what">What you get</a>
      <a href="/#journey">How it works</a>
    </div>
    <div class="foot-col">
      <h3>Developers</h3>
      <a href="/docs">Bulk SMS API reference</a>
      <a href="/register">Create account</a>
      <a href="/login">Sign in</a>
    </div>
    <div class="foot-col">
      <h3>Company</h3>
      <a href="mailto:{{ $email }}">Support</a>
      <a href="/dashboard">Dashboard</a>
      <a href="/llms.txt">llms.txt</a>
      <a href="/sitemap.xml">Sitemap</a>
    </div>
  </div>
  <div class="shell foot-bottom">
    <span>&copy; <span id="year">{{ date('Y') }}</span> <span data-brand>{{ $brand }}</span>. Delivered over the Text.lk gateway.</span>
    <span>Dialog &middot; Mobitel &middot; Hutch &middot; Airtel</span>
  </div>
</footer>
