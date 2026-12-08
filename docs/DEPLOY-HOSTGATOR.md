# Deploy na HostGator (hospedagem compartilhada com cPanel)

O projeto foi pensado para rodar **sem Node, Redis, Supervisor ou websocket** no servidor:

| Recurso              | Como funciona em produção                                                            |
| -------------------- | ------------------------------------------------------------------------------------ |
| Front-end            | Compilado no seu computador (`npm run build`) e enviado pronto em `public/build`     |
| Sessão, cache e fila | Tabelas do MySQL (`SESSION_DRIVER`, `CACHE_STORE` e `QUEUE_CONNECTION` = `database`) |
| Fila e agendamentos  | Um único cron do cPanel → `schedule:run` → `queue:work --stop-when-empty`            |
| HTTPS                | AutoSSL do cPanel + redirecionamento automático (middleware `ForceHttps`)            |
| PWA                  | Manifest via rota Laravel e `public/sw.js` estático (cache só de assets)             |

---

## 1. Antes do primeiro deploy (uma vez por cliente)

No cPanel:

1. **Versão do PHP**: _Select PHP Version_ (ou _MultiPHP Manager_) → **PHP 8.3 ou superior** para o domínio.
2. **Extensões PHP** (em _Select PHP Version → Extensions_), confirme que estão ativas:
   `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`,
   `session`, `soap` (NF-e), `tokenizer`, `xml`, `zip`, além de `bcmath` e `intl` (recomendadas).
3. **Banco de dados**: _MySQL Databases_ → crie o banco e o usuário, e dê **todos os privilégios** ao usuário.
   O cPanel adiciona o prefixo da conta (ex.: `usuario_hubmarketplaces`).
4. **SSL**: _SSL/TLS Status_ → AutoSSL ativo para o domínio (e para o `www`).
5. **E-mail** (se o sistema envia e-mails): crie uma conta (ex.: `nao-responda@dominio.com.br`).

### Onde colocar os arquivos: escolha UMA opção

**Opção A (recomendada): subdomínio ou domínio apontando para `public/`**

1. Envie o projeto para uma pasta **fora** do `public_html`, por exemplo `/home/USUARIO/hub-marketplaces`.
2. Em _Domains_ (ou _Subdomains_), crie/edite o domínio e defina o **Document Root** como
   `/home/USUARIO/hub-marketplaces/public`.

Assim, só a pasta `public/` fica acessível pela web.

**Opção B: não é possível mudar o document root (ex.: domínio principal em `public_html`)**

1. Envie o projeto inteiro **para dentro** do document root (ex.: `public_html/`).
2. O `.htaccess` da raiz do projeto encaminha todas as requisições para `public/` e bloqueia
   arquivos ocultos (`.env`, `.git`). Ele já está no pacote.
3. Confira, depois do deploy, que `https://dominio.com.br/.env` e
   `https://dominio.com.br/composer.json` **não** são acessíveis (devem dar 403/404).

---

## 2. Gerar o pacote

No seu computador (no container de desenvolvimento, que tem PHP 8.3, Composer, Node e zip):

```bash
git commit ...                                  # o pacote usa o último commit
docker compose exec app scripts/deploy-package.sh
```

O script:

1. exporta o último commit para `dist/build` (o seu `vendor/` e `node_modules/` locais não são tocados);
2. roda `composer install --no-dev --optimize-autoloader`;
3. roda `npm ci && npm run build` (gera `public/build` e `public/sw.js`);
4. gera `dist/<projeto>-<versão>.zip` **sem** `node_modules`, `.git`, `tests`, `.env`, Docker e
   fontes do front (`resources/js`, `resources/css`).

---

## 3. Upload

1. cPanel → _File Manager_ → pasta de destino (Opção A ou B acima) → **Upload** do `.zip`.
2. Clique com o botão direito no `.zip` → **Extract**.
3. Em atualizações, extraia por cima. O `.env` e o `storage/` existentes não vêm no pacote e são preservados.
   Exceção: `storage/` vem com a estrutura de pastas vazia, então nada do que já existe é apagado.

---

## 4. Pós-upload

Use o **Terminal** do cPanel (ou SSH). Se não houver terminal, veja a seção 7.

```bash
cd /home/USUARIO/hub-marketplaces

# 1) .env: SOMENTE no primeiro deploy
cp .env.example .env
nano .env        # ou edite pelo File Manager (veja o checklist abaixo)

# 2) Chave da aplicação: SOMENTE no primeiro deploy (trocar invalida sessões e dados criptografados)
php artisan key:generate

# 3) Banco de dados (todo deploy)
php artisan migrate --force

# 4) Link público do storage (uma vez)
php artisan storage:link

# 5) Caches de produção (todo deploy)
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Se o comando `php` do terminal não for a versão 8.3, use o binário completo, por exemplo
> `/opt/cpanel/ea-php83/root/usr/bin/php artisan ...` (o caminho aparece no _MultiPHP Manager_).

### `storage:link` bloqueado (symlink desativado)

Algumas contas compartilhadas não permitem symlink. Nesse caso:

1. no `.env`, defina `STORAGE_PUBLIC_DIRECT=true`;
2. crie a pasta `public/storage` (pelo File Manager ou `mkdir public/storage`);
3. rode `php artisan config:cache` de novo.

Os uploads do disco `public` passam a ser gravados direto em `public/storage`, sem link simbólico.
Inclua `public/storage` no seu backup, porque ela deixa de estar dentro de `storage/`.

### Quando atualizar (deploys seguintes)

```bash
php artisan down                      # opcional: modo manutenção
# ... extrair o novo .zip ...
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

---

## 5. Cron (fila e agendamentos)

cPanel → **Cron Jobs** → _Add New Cron Job_ → **Once Per Minute** (`* * * * *`):

```bash
* * * * * cd /home/USUARIO/hub-marketplaces && php artisan schedule:run >> /dev/null 2>&1
```

(Se necessário, troque `php` pelo caminho do PHP 8.3, como na seção 4.)

O scheduler (`routes/console.php`) roda a cada minuto:

```php
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5);
```

Ou seja, processa os jobs pendentes e **encerra** quando a fila esvazia (ou após 50s). Nada fica
rodando continuamente, o que a hospedagem compartilhada não permite. Novos agendamentos vão
no mesmo arquivo, sem precisar de outro cron.

---

## 6. Checklist de produção

- [ ] PHP do domínio **≥ 8.3** e extensões da seção 1 ativas
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` (**nunca** `true` em produção: expõe senhas em páginas de erro)
- [ ] `APP_URL=https://dominio.com.br` (com `https://`, sem barra no final)
- [ ] `APP_KEY` gerada (`php artisan key:generate`, só no primeiro deploy)
- [ ] `LOG_LEVEL=error` e `LOG_STACK=daily`
- [ ] `DB_HOST=localhost` e `DB_DATABASE`/`DB_USERNAME` **com o prefixo** do cPanel
- [ ] `MAIL_*` configurado com a conta de e-mail do cPanel (`MAIL_MAILER=smtp`)
- [ ] `PWA_*` com o nome e a cor do cliente
- [ ] HTTPS funcionando: acessar `http://` deve redirecionar para `https://`.
      Atrás de Cloudflare, defina `TRUSTED_PROXIES=*`.
- [ ] `https://dominio.com.br/.env` **não** acessível
- [ ] `php artisan migrate --force` executado
- [ ] Caches gerados (`config:cache`, `route:cache`, `view:cache`)
- [ ] Cron do `schedule:run` cadastrado e rodando (veja em `storage/logs` se há erros)
- [ ] `storage/` e `bootstrap/cache/` com permissão de escrita (755 nas pastas costuma bastar no cPanel)
- [ ] Usuário de teste do seeder **não** existe em produção (não rode `db:seed` em produção)
- [ ] Backup automático do banco configurado (cPanel → _Backup_ / JetBackup)

---

## 7. Sem acesso a terminal

Se o plano não oferece Terminal nem SSH:

- **migrations, caches e `storage:link`**: crie temporariamente um cron "Once Per Minute" com o comando
  desejado, aguarde a execução e **apague o cron**. Exemplo:
  `cd /home/USUARIO/hub-marketplaces && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache`
- **`.env`**: copie o `.env.example` e edite pelo _File Manager_.
- **`APP_KEY`**: gere localmente com `docker compose exec app php artisan key:generate --show`
  e cole no `.env` do servidor.
