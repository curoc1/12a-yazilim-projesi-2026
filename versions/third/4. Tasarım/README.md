# 4. Tasarım

Önizleme: https://tasarim4.stajtakipsistemi.com

Çalışma veritabanı ayrı bir servis dizinindedir. Test: `./bin/test`.

Öğrenci profil fotoğraflarını işlemek için bu klasörde Python 3.11 veya üstü ve Pillow kullanılır.

```bash
uv venv .photo-venv
uv pip install --python .photo-venv/bin/python Pillow==13.0.0
```


## Public repository snapshot
Runtime databases, sessions, backups, production configuration and SMTP credentials are excluded. The SMTP account is a placeholder; configure your own sender and private password file before mail deployment. Do not run this snapshot over the live installation.
