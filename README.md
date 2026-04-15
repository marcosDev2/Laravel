1 - git clone https://github.com/devAproms/api-laravel.git

2 - cd api-laravel

3 - cp .env.example .env

4 - docker run --rm -v "$(pwd):/app" -w /app composer/composer:latest install --ignore-platform-reqs

5 - echo "alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'" >> ~/.bashrc && source ~/.bashrc

6 - alias sail="./vendor/bin/sail"

7 - sail build --no-cache laravel.test pgsql

8 - sail up -d

9 - sail artisan key:generate

10 - sail artisan migrate

O runtime da aplicacao instala o `puppeteer` e o Chrome do PDF no build do container `laravel.test`, entao nao e necessario baixar o navegador manualmente em `storage/app/puppeteer`.

## 🧪 Como rodar os testes (ambiente local)

sail test tests/Unit/Action/Controladoria/PlanoDeContas
