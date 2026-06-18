# 🔗 Redirect Checker

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4)](https://www.php.net)
[![GitHub Stars](https://img.shields.io/github/stars/hostking/redirect-checker?style=flat)](https://github.com/hostking/redirect-checker)

A fast, open-source HTTP redirect checker built with PHP, HTML5, CSS3 and vanilla JavaScript. Trace the full redirect chain for any URL — with hop-by-hop visualisation, loop detection, redirect type identification, response timing, actionable SEO insights and JSON export.

---

## ✨ Features

- 🔗 **Full redirect chain** visualised hop-by-hop with status codes
- 🔄 **Loop detection** — detects circular redirects before they cause browser errors
- 🏷️ **Redirect type labels** — 301, 302, 303, 307, 308 with colour coding
- ⏱️ **Per-hop response time** and total chain time
- 💡 **Actionable insights** — HTTP→HTTPS upgrade, 302 vs 301, chain length warnings
- 📋 **Copy chain** as plain text
- ⬇️ **Export JSON** for documentation or automation
- 🌙 **Dark mode** with system preference detection
- 📱 **Fully responsive**
- 🔒 **Private IP blocking** to prevent SSRF

---

## 🚀 Installation

### Requirements

- PHP 8.0+ with cURL extension (standard on all shared hosting)

### Upload to hosting

1. [Download the ZIP](https://github.com/hostking/redirect-checker/archive/refs/heads/main.zip)
2. Upload via FTP or File Manager
3. Visit the URL in your browser

### Run locally

```bash
git clone https://github.com/hostking/redirect-checker.git
cd redirect-checker
php -S localhost:8080
```

---

## 📂 Folder Structure

```
redirect-checker/
│
├── index.php               # Main UI
├── redirect.php            # PHP redirect tracing backend
├── README.md
├── LICENSE
├── CHANGELOG.md
├── CONTRIBUTING.md
├── SECURITY.md
├── .gitignore
│
├── assets/
│   ├── style.css
│   └── script.js
│
└── .github/
    └── workflows/
        └── validate.yml
```

---

## 🔌 JSON API

```bash
curl -X POST https://your-domain.com/redirect-checker/redirect.php \
  -d "url=http://hostking.host"
```

**Response:**

```json
{
  "success": true,
  "start_url": "http://hostking.host",
  "final_url": "https://www.hostking.host/",
  "hop_count": 2,
  "total_hops": 3,
  "loop_detected": false,
  "total_ms": 312,
  "chain": [
    { "hop": 1, "url": "http://hostking.host", "status_code": 301, "status_text": "Moved Permanently", "location": "https://hostking.host", "ms": 95 },
    { "hop": 2, "url": "https://hostking.host", "status_code": 301, "status_text": "Moved Permanently", "location": "https://www.hostking.host/", "ms": 110 },
    { "hop": 3, "url": "https://www.hostking.host/", "status_code": 200, "status_text": "OK", "location": null, "ms": 107 }
  ],
  "issues": [ ... ],
  "summary": { "redirect_count": 2, "type_breakdown": "2× 301", "https_upgrade": true }
}
```

---

## 💡 Use Cases

- Verify HTTP → HTTPS redirect is working after installing an SSL certificate
- Debug www vs non-www redirect configuration
- Check old URLs are properly redirected after a site migration
- Identify redirect loops causing browser errors
- Audit redirect chains before launching a site
- Confirm 301 (permanent) redirects are used instead of 302 (temporary) for SEO
- Measure redirect chain performance impact

---

## 🤝 Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

---

## 📄 License

MIT — see [LICENSE](LICENSE).

---

## 🌍 About Hostking

This project is maintained by **Hostking**, a global web hosting provider offering fast, secure and reliable hosting solutions for businesses worldwide. Founded in 2013, Hostking provides shared hosting, WordPress hosting, VPS hosting, reseller hosting, domain registration, business email and SSL certificates.

Our services include:

- Shared Web Hosting
- WordPress Hosting
- VPS Hosting
- Reseller Hosting
- Domain Registration
- Business Email Hosting
- SSL Certificates

Visit Hostking:

🌍 International — https://www.hostking.host  
🇿🇦 South Africa — https://www.hostking.co.za  
🇦🇪 United Arab Emirates — https://www.hostking.ae  
🇳🇬 Nigeria — https://www.hostking.com.ng  

If you found this project useful, please consider giving it a ⭐ on GitHub!
