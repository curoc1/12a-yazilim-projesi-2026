# 1. Tasarım

ThirdVersion’ın ilk arayüzü ve backend kopyası bu klasörde birlikte çalışır.

## Yerel önizleme

```bash
export STS_RUNTIME="$(mktemp -d /tmp/sts-design1-preview.XXXXXX)"
./bin/php bin/console.php seed-demo
./bin/php -S 127.0.0.1:8081 -t public public/router.php
```

Demo giriş bilgileri `$STS_RUNTIME/demo-credentials.json` dosyasındadır. PHP ve HTTP testlerini `./bin/test` çalıştırır.


## Public repository snapshot
Runtime databases, sessions, backups, production configuration and SMTP credentials are excluded. The SMTP account is a placeholder; configure your own sender and private password file before mail deployment. Do not run this snapshot over the live installation.
