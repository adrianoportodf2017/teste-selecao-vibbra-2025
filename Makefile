instalação:
	cd api && 
	composer install  
	php artisan migrate:fresh --seed
	php artisan key:generate 


	cd web
	npm install

up:
	docker compose up -d --build

	docker exec -it api php artisan migrate:fresh --seed

down:
	docker compose down -v

 
	