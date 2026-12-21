# Installing Athenaeum on Standard Linux (Ubuntu / Debian)

If you prefer not to use Docker, Athenaeum runs cleanly on any standard Linux distribution with **PHP 8.2+** and either **Nginx + PHP-FPM** or **Apache**.

---

## Requirements

- Ubuntu 22.04 / 24.04 or Debian 12 (or any Linux distro with PHP 8.2+)
- PHP extensions: `pdo_sqlite`, `sqlite3`, `mbstring`, `xml`, `fileinfo` (plus `pdo_mysql` or `pdo_pgsql` if migrating off SQLite)
- Nginx + `php-fpm` **or** Apache 2 with `mod_rewrite`

---

## Option A: Automated Ubuntu / Debian Install Script (Nginx + PHP-FPM)

```bash
git clone https://github.com/jdpena1975/athenaeum.git /opt/athenaeum
cd /opt/athenaeum
sudo bash scripts/install-ubuntu.sh your-archive-domain.org
```

Then enable HTTPS with Let's Encrypt:
```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d your-archive-domain.org
```

---

## Option B: Manual Setup (Nginx + PHP-FPM)

1. **Install packages:**
   ```bash
   sudo apt update
   sudo apt install -y nginx php-fpm php-sqlite3 php-mbstring php-xml git
   ```

2. **Clone and set permissions:**
   ```bash
   sudo git clone https://github.com/jdpena1975/athenaeum.git /var/www/athenaeum
   sudo mkdir -p /var/www/athenaeum/data /var/www/athenaeum/archive-map /var/www/athenaeum/public/uploads
   sudo chown -R www-data:www-data /var/www/athenaeum/data /var/www/athenaeum/archive-map /var/www/athenaeum/public/uploads
   ```

3. **Create `/etc/nginx/sites-available/athenaeum`** (adjust the PHP-FPM socket version if needed, e.g. `php8.2-fpm.sock` or `php8.3-fpm.sock`):
   ```nginx
   server {
       listen 80;
       server_name your-archive-domain.org;
       root /var/www/athenaeum/public;
       index index.php;

       client_max_body_size 15M;

       # Block direct access to hidden files
       location ~ /\. {
           deny all;
       }

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.2-fpm.sock;
       }
   }
   ```

4. **Enable and reload Nginx:**
   ```bash
   sudo ln -s /etc/nginx/sites-available/athenaeum /etc/nginx/sites-enabled/athenaeum
   sudo nginx -t && sudo systemctl reload nginx
   ```

5. **Open `https://your-archive-domain.org`** in your browser to complete the `/install` and `/setup` wizard.

---

## Option C: Apache 2 (Linux or Shared Hosting / cPanel)

1. Point your VirtualHost `DocumentRoot` to `/var/www/athenaeum/public` (never the repo root, so `data/` and `archive-map/` stay outside the web root).
2. Enable `mod_rewrite` and `AllowOverride All`:
   ```apache
   <VirtualHost *:80>
       ServerName your-archive-domain.org
       DocumentRoot /var/www/athenaeum/public

       <Directory /var/www/athenaeum/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
3. Ensure `data/`, `archive-map/`, and `public/uploads/` are writable by the web server user (`www-data` or `apache`).

---

## Scheduled Backups (Cron)

Add a nightly SQLite backup cron job (`sudo crontab -e`):

```cron
0 2 * * * mkdir -p /var/backups/athenaeum && sqlite3 /var/www/athenaeum/data/database.sqlite ".backup /var/backups/athenaeum/portal-$(date +\%F).sqlite" && sqlite3 /var/www/athenaeum/archive-map/archive_inventory.db ".backup /var/backups/athenaeum/archive-$(date +\%F).db"
```
