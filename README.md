1 - git clone https://github.com/devAproms/api-laravel.git

2 - cd api-laravel 

3 - cp .env.example .env 

4 - docker run --rm -v "$(pwd):/app" -w /app composer/composer:latest install --ignore-platform-reqs 

5 - echo "alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'" >> ~/.bashrc && source ~/.bashrc 

6 -alias sail="./vendor/bin/sail"

6 - sail build --no-cache pgsql 

7 - sail up -d 

8 - sail artisan key:generate 

9 - sail artisan migrate

## 🧪 Como rodar os testes (ambiente local)

sail test tests/Unit/Action/Controladoria/PlanoDeContas