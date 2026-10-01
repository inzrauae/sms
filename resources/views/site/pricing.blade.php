<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@use('App\Services\SiteContent')
@php
  $rate = SiteContent::rs($p['rate']);
  $cost = fn (int $segments) => SiteContent::rs($p['rate'] * $segments);
  $cheapest = collect($faqs)->first(fn ($f) => str_contains($f['q'], 'cheapest'));
@endphp
<x-seo
  title="Bulk SMS Rates Sri Lanka — Cheap SMS API Pricing | {{ $p['brand'] }}"
  description="Bulk SMS pricing in Sri Lanka: a flat {{ $rate }} per SMS segment, no monthly fee, no expiry. See cost per 1,000 messages and how to compare SMS API prices."
  keywords="bulk sms price sri lanka, bulk sms rates sri lanka, cheap sms api sri lanka, cheapest sms api, sms api pricing, sms cost per message sri lanka, sinhala sms price"
  region="LK"
  :site-name="$p['brand']"
/>
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/site.css') }}">
<link rel="stylesheet" href="{{ asset('css/home-gold.css') }}">
<x-json-ld :data="$schema" />
</head>
<body class="home-gold">

<x-site-header :brand="$p['brand']" />

<main>
  <section class="page-head">
    <div class="shell">
      <p class="crumbs"><a href="/">Home</a> / Pricing</p>
      <h1>Bulk SMS rates in Sri Lanka</h1>
      <p class="lede">
        {{ $p['brand'] }} charges <strong>{{ $rate }} per SMS segment</strong>, flat. That is
        {{ $cost(1000) }} for 1,000 messages and {{ $cost(10000) }} for 10,000, with no monthly fee,
        no plans, no volume tiers and no credit expiry. A segment holds up to 160 characters of
        English text, or 70 of Sinhala or Tamil.
      </p>
      <div class="actions">
        <a class="btn" href="/register">Create a free account</a>
        <a class="btn btn-line" href="/docs">Read the SMS API docs</a>
      </div>
    </div>
  </section>

  <section class="band alt">
    <div class="shell">
      <h2>Everything you pay for</h2>
      <p class="sub">The full rate card. If a cost is not on this list, {{ $p['brand'] }} does not charge it.</p>

      <div class="table-wrap">
        <table class="data-table">
          <caption class="sr-only">{{ $p['brand'] }} bulk SMS rate card</caption>
          <thead>
            <tr><th scope="col">Item</th><th scope="col">Cost</th></tr>
          </thead>
          <tbody>
            <tr><th scope="row">SMS to Dialog, Mobitel, Hutch or Airtel</th><td>{{ $rate }} per segment</td></tr>
            <tr><th scope="row">Monthly fee</th><td>{{ SiteContent::rs(0) }}</td></tr>
            <tr><th scope="row">Setup fee</th><td>{{ SiteContent::rs(0) }}</td></tr>
            <tr><th scope="row">Volume tiers</th><td>None. The same rate at any volume</td></tr>
            <tr><th scope="row">Credit expiry</th><td>Never</td></tr>
            <tr><th scope="row">Sender name registration</th><td>{{ SiteContent::rs($p['sender_fee']) }} once, refunded if the name is rejected</td></tr>
            <tr><th scope="row">Smallest credit request</th><td>100 credits ({{ $cost(100) }})</td></tr>
            <tr><th scope="row">Sign-up bonus</th><td>{{ $p['bonus'] }} free credits</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <section class="band">
    <div class="shell">
      <h2>What a bulk SMS campaign costs</h2>
      <p class="sub">Cost of a campaign by number of recipients, for messages that fit in one, two or three segments.</p>

      <div class="table-wrap">
        <table class="data-table">
          <caption class="sr-only">Bulk SMS campaign cost by recipients and message length, at {{ $rate }} per segment</caption>
          <thead>
            <tr>
              <th scope="col">Recipients</th>
              <th scope="col">1 segment</th>
              <th scope="col">2 segments</th>
              <th scope="col">3 segments</th>
            </tr>
          </thead>
          <tbody>
            @foreach ([1000, 5000, 10000, 50000, 100000] as $n)
            <tr>
              <th scope="row">{{ number_format($n) }}</th>
              <td>{{ SiteContent::rs($p['rate'] * $n) }}</td>
              <td>{{ SiteContent::rs($p['rate'] * $n * 2) }}</td>
              <td>{{ SiteContent::rs($p['rate'] * $n * 3) }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="sub table-note">
        Example: an OTP or order update under 160 characters sent to 10,000 customers is 10,000 segments,
        or {{ $cost(10000) }}.
      </p>
    </div>
  </section>

  <section class="band alt">
    <div class="shell">
      <h2>How message length sets the price</h2>
      <p class="sub">
        You are billed per segment, not per message. Latin text (GSM-7) holds 160 characters in a
        single segment and 153 in each segment once a message is split. Sinhala, Tamil and emoji switch
        the message to Unicode, which holds 70 and 67.
      </p>

      <div class="table-wrap">
        <table class="data-table">
          <caption class="sr-only">Characters per segment for English and Sinhala or Tamil messages, with cost per recipient</caption>
          <thead>
            <tr>
              <th scope="col">Segments</th>
              <th scope="col">English (GSM-7) characters</th>
              <th scope="col">Sinhala / Tamil (Unicode) characters</th>
              <th scope="col">Cost per recipient</th>
            </tr>
          </thead>
          <tbody>
            @foreach ([1, 2, 3, 4] as $n)
            <tr>
              <th scope="row">{{ $n }}</th>
              <td>{{ SiteContent::capacity($n - 1, false) + 1 }}–{{ SiteContent::capacity($n, false) }}</td>
              <td>{{ SiteContent::capacity($n - 1, true) + 1 }}–{{ SiteContent::capacity($n, true) }}</td>
              <td>{{ $cost($n) }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="sub table-note">
        The composer and the <code>/api/v3/sms/estimate</code> endpoint show the segment count and the
        exact cost before anything is sent.
      </p>
    </div>
  </section>

  <section class="band" id="compare">
    <div class="shell">
      <h2>How to compare SMS API prices in Sri Lanka</h2>
      <p class="sub">
        A low per-message figure on a rate card is not the same as a low bill. Compare these six costs
        across any bulk SMS provider before you choose.
      </p>

      <div class="capabilities">
        <div>
          <h3>Per segment or per message?</h3>
          <p>A 200-character English message is 2 segments. Ask whether the quoted price is per segment or per message. At {{ $rate }} a segment it costs {{ $cost(2) }} per recipient here.</p>
        </div>
        <div>
          <h3>Monthly fees and minimums</h3>
          <p>A plan fee or minimum spend raises the real cost of a small campaign. {{ $p['brand'] }} has neither.</p>
        </div>
        <div>
          <h3>Credit expiry</h3>
          <p>Credits that lapse are money lost. {{ $p['brand'] }} credits stay on your account until used.</p>
        </div>
        <div>
          <h3>Sinhala, Tamil and emoji billing</h3>
          <p>Unicode holds 70 characters per segment, not 160, so the same text can cost more. Look for a price shown before you send.</p>
        </div>
        <div>
          <h3>Sender name fees</h3>
          <p>Registering a brand sender name may carry a one-time charge. Here it is {{ SiteContent::rs($p['sender_fee']) }}, refunded if the name is rejected.</p>
        </div>
        <div>
          <h3>Failed sends</h3>
          <p>Check whether you pay for messages that never leave. Credits for a send the gateway rejects are returned to your balance automatically.</p>
        </div>
      </div>

      <h3 class="table-title" id="cheapest">Is {{ $p['brand'] }} the cheapest SMS API in Sri Lanka?</h3>
      <p class="sub table-note">{{ $cheapest['a'] }}</p>
    </div>
  </section>

  <section class="band alt" id="faq" aria-label="Frequently asked questions about pricing">
    <div class="shell">
      <h2>Bulk SMS pricing FAQ</h2>
      <div class="faq-list">
        @foreach ($faqs as $faq)
        <details>
          <summary>{{ $faq['q'] }}</summary>
          <p>{{ $faq['a'] }}</p>
        </details>
        @endforeach
      </div>
    </div>
  </section>

  <section class="closer">
    <div class="shell">
      <h2>Test it with {{ $p['bonus'] }} free credits</h2>
      <p>No card needed. Send a message to your own phone, check the cost it reports, and see the delivery receipt come back.</p>
      <a class="btn" href="/register">Create an account</a>
    </div>
  </section>
</main>

<x-site-footer :brand="$p['brand']" :email="$p['email']" />

<script>
fetch('/config').then(function (r) { return r.json(); }).then(function (payload) {
  if (payload.status !== 'success') return;
  Array.prototype.forEach.call(document.querySelectorAll('[data-brand]'), function (el) {
    el.textContent = payload.data.brand_name;
  });
}).catch(function () {});
</script>
</body>
</html>
