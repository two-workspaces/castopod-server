# Castopod's official image with a thin wrapper for Railway: the database is installed and the
# owner's account created before the site opens, the web installer is removed, everything
# worth keeping lives on one volume, and a wrong setting shows a page instead of a crash loop.
FROM castopod/castopod:1.15.8

USER root

COPY railway/RailwayPrepare.php /var/www/html/modules/Install/Commands/RailwayPrepare.php
COPY railway/railway-proxy.caddyfile /etc/frankenphp/trusted-proxy/railway.caddyfile
COPY railway/railway-server.caddyfile /etc/frankenphp/caddyfile-server.d/railway.caddyfile
COPY railway/db.php railway/env.php railway/notice.php /usr/local/share/railway/
COPY --chmod=0755 railway/railway-notice railway/railway-start railway/ffmpeg /usr/local/bin/

RUN set -eux; \
	cd /var/www/html; \
	# railway-start does the install and creates the owner, so the web installer's routes go.
	grep -q InstallController modules/Install/Config/Routes.php; \
	printf '<?php\n\n// Removed by the Railway template: railway-start installs Castopod.\n' >modules/Install/Config/Routes.php; \
	# Castopod's own log goes to the deploy logs instead of files inside the container.
	sed -i 's/^        FileHandler::class => \[/        \\CodeIgniter\\Log\\Handlers\\ErrorlogHandler::class => [/' app/Config/Logger.php; \
	grep -q ErrorlogHandler::class app/Config/Logger.php; \
	php -l app/Config/Logger.php; \
	php -l modules/Install/Commands/RailwayPrepare.php; \
	# Media and sessions live on the volume (/data); the image's folders seed a new one.
	mkdir -p /usr/local/share/castopod; \
	mv public/media /usr/local/share/castopod/media; \
	mv writable/session /usr/local/share/castopod/session; \
	ln -s /data/media public/media; \
	ln -s /data/session writable/session; \
	chown -h www-data:www-data public/media writable/session modules/Install/Config/Routes.php modules/Install/Commands/RailwayPrepare.php app/Config/Logger.php; \
	chmod 0440 modules/Install/Config/Routes.php modules/Install/Commands/RailwayPrepare.php app/Config/Logger.php

ENV TRUSTED_PROXY=railway \
    PHP_EXPOSE_PHP=Off

ENTRYPOINT ["/usr/local/bin/railway-start"]
CMD []
