# SiteWatcher

A PHP CLI application for a LAMP server that checks a list of homepages, confirms that each page contains an expected hidden input reference key, and sends Gmail API alerts when a site appears down.

## Expected page signature

Each monitored site should include a hidden input like this:

```html
<input type="hidden" ref="12345678-1234-1234-1234-123456789abc">
```

The checker also accepts `data-ref` as a fallback:

```html
<input type="hidden" data-ref="12345678-1234-1234-1234-123456789abc">
```

## Install

```bash
sudo apt update
sudo apt install php-cli php-curl php-mysql php-xml composer mysql-client

cd /opt
sudo mkdir sitewatcher
sudo chown "$USER":"$USER" sitewatcher
cd sitewatcher

# Copy these files into /opt/sitewatcher
composer install
cp config.example.php config.php
cp sites.example.csv sites.csv
```

Edit `config.php` and `sites.csv`.

## Database

```bash
mysql -u root -p < schema.sql
mysql -u root -p
```

Then create a limited user:

```sql
CREATE USER 'sitewatcher_user'@'localhost' IDENTIFIED BY 'CHANGE_ME_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON sitewatcher.* TO 'sitewatcher_user'@'localhost';
FLUSH PRIVILEGES;
```

## Gmail API setup

1. Create a Google Cloud project.
2. Enable the Gmail API.
3. Configure the OAuth consent screen.
4. Create an OAuth Client ID for a Desktop App.
5. Download the JSON file and save it as `/opt/sitewatcher/credentials.json`.
6. Run:

```bash
php /opt/sitewatcher/auth.php
```

The script will give you a browser URL. Sign in with the Gmail account that should send alerts, paste the code back into the terminal, and it will create `token.json`.

Protect the credential files:

```bash
chmod 600 /opt/sitewatcher/credentials.json /opt/sitewatcher/token.json /opt/sitewatcher/config.php
```

## Cron

Run every minute:

```bash
* * * * * /usr/bin/php /opt/sitewatcher/watch.php >> /var/log/sitewatcher.log 2>&1
```

Because the app retries failed checks with 20-second spacing, the lock file prevents overlapping cron runs.

## Alarm commands

List active alarms:

```bash
php /opt/sitewatcher/alarm.php list
```

Acknowledge one alarm:

```bash
php /opt/sitewatcher/alarm.php acknowledge "https://example.com"
```

Acknowledge all alarms:

```bash
php /opt/sitewatcher/alarm.php ack-all
```

## Recommendations

- Use a unique UUID per site.
- Prefer `data-ref` instead of `ref` long-term because `data-*` attributes are valid custom HTML attributes.
- Put the hidden tag near the end of the rendered page so this confirms more of the application loaded.
- Add a second external monitor later, because this script runs from the same server/network environment.
- Consider checking a dedicated `/health` endpoint as well as the homepage.
