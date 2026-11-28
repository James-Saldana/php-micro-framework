.PHONY: test serve migrate routes clean

test:
	php tests/smoke.php

serve:
	php -S localhost:8000 -t public

migrate:
	php glow migrate

rollback:
	php glow migrate:rollback

status:
	php glow migrate:status

routes:
	php glow routes

clean:
	rm -rf storage/logs/* storage/cache/* database/*.sqlite
