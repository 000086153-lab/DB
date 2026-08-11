#!/bin/sh
set -eu

php /var/www/html/scripts/init_db.php
exec apache2-foreground
