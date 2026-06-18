name: Validate
on:
  push:
    branches: [ main ]
  pull_request:
    branches: [ main ]
jobs:
  validate:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: curl
      - run: php -l index.php && php -l redirect.php
      - run: test -f assets/style.css && test -f assets/script.js && echo "✅ Assets OK"
