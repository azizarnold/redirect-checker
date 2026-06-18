<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Free redirect checker. Trace HTTP redirect chains, detect redirect types (301, 302, 307, 308), loops and final destinations instantly.">
  <meta name="keywords" content="redirect checker, 301 redirect, 302 redirect, redirect chain, http redirect, url redirect, hosting">
  <title>Redirect Checker — Hostking Open Source</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

  <header class="site-header">
    <div class="container">
      <div class="header-inner">
        <a href="https://www.hostking.host" class="brand" target="_blank" rel="noopener">
          <span class="brand-name">Hostking</span>
          <span class="brand-tag">Open Source</span>
        </a>
        <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">
          <span class="theme-icon">🌙</span>
        </button>
      </div>
    </div>
  </header>

  <main class="main">
    <div class="container">

      <section class="hero">
        <h1>Redirect Checker</h1>
        <p class="hero-sub">Trace the full redirect chain for any URL. Detect redirect types, loop detection, response times and the final destination.</p>
      </section>

      <div class="card">
        <div class="form-row">
          <div class="input-group">
            <label for="url" class="sr-only">URL to check</label>
            <input
              type="text"
              id="url"
              class="text-input"
              placeholder="e.g. http://hostking.host or https://example.com/old-page"
              autocomplete="off"
              autocapitalize="none"
              spellcheck="false"
              aria-required="true">
          </div>
          <button class="btn btn-primary" id="checkBtn">
            <span class="btn-text">Trace Redirects</span>
            <span class="btn-spinner" aria-hidden="true"></span>
          </button>
        </div>
        <div class="quick-examples">
          <span class="quick-label">Try:</span>
          <button class="quick-btn" data-url="http://hostking.host">http://hostking.host</button>
          <button class="quick-btn" data-url="http://www.hostking.co.za">http://www.hostking.co.za</button>
        </div>
      </div>

      <div id="resultsArea"></div>

      <div class="card info-card">
        <h2>HTTP Redirect Types</h2>
        <div class="redirect-types-grid">
          <div class="rtype">
            <span class="rtype-code s3xx">301</span>
            <div>
              <strong>Moved Permanently</strong>
              <p>The resource has permanently moved to a new URL. Search engines transfer link equity. Use for permanent URL changes.</p>
            </div>
          </div>
          <div class="rtype">
            <span class="rtype-code s3xx">302</span>
            <div>
              <strong>Found (Temporary)</strong>
              <p>Temporary redirect. Search engines keep indexing the original URL. Use for maintenance pages or A/B testing.</p>
            </div>
          </div>
          <div class="rtype">
            <span class="rtype-code s3xx">303</span>
            <div>
              <strong>See Other</strong>
              <p>Redirects to another resource using GET, typically after a POST form submission to prevent resubmission.</p>
            </div>
          </div>
          <div class="rtype">
            <span class="rtype-code s3xx">307</span>
            <div>
              <strong>Temporary Redirect</strong>
              <p>Like 302 but preserves the HTTP method (POST stays POST). Use when you need to temporarily redirect POST requests.</p>
            </div>
          </div>
          <div class="rtype">
            <span class="rtype-code s3xx">308</span>
            <div>
              <strong>Permanent Redirect</strong>
              <p>Like 301 but preserves the HTTP method. The modern equivalent of 301 for non-GET requests.</p>
            </div>
          </div>
          <div class="rtype">
            <span class="rtype-code warn">Loop</span>
            <div>
              <strong>Redirect Loop</strong>
              <p>A circular redirect where URLs redirect back to each other. This causes a browser error and must be fixed.</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      <p>Maintained by <strong>Hostking</strong> — open source web tools for developers and system administrators.</p>
      <div class="footer-links">
        <a href="https://www.hostking.host" target="_blank" rel="noopener">🌍 hostking.host</a>
        <a href="https://www.hostking.co.za" target="_blank" rel="noopener">🇿🇦 hostking.co.za</a>
        <a href="https://www.hostking.ae" target="_blank" rel="noopener">🇦🇪 hostking.ae</a>
        <a href="https://www.hostking.com.ng" target="_blank" rel="noopener">🇳🇬 hostking.com.ng</a>
      </div>
      <p class="footer-license">Released under the <a href="LICENSE">MIT License</a></p>
    </div>
  </footer>

  <script src="assets/script.js"></script>
</body>
</html>
