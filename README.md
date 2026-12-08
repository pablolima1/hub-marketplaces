# Hub Marketplaces

Sistema Laravel **mobile-first**, em **pt_BR**, fortemente
tipado e pronto para **hospedagem compartilhada (HostGator/cPanel)**, sem Node, Redis ou Supervisor
no servidor.

## Stack

| Camada        | Tecnologia                                                                                 |
| ------------- | ------------------------------------------------------------------------------------------ |
| Back-end      | Laravel 13 (PHP 8.3+), Fortify (login, cadastro, 2FA, passkeys), MySQL                     |
| Front-end     | Inertia 3 + React 19 + TypeScript (client-side, **sem SSR**)                               |
| UI            | Tailwind CSS v4, shadcn/ui, ícones Lucide, gráficos com Recharts                           |
| Rotas tipadas | Laravel Wayfinder (`@/actions/...`, `@/routes/...`)                                        |
| DTOs e tipos  | spatie/laravel-data + laravel-typescript-transformer → `resources/js/types/generated.d.ts` |
| Qualidade     | Pest 4, Larastan (nível **max**), Pint, Vite+ (oxlint + oxfmt), `tsc`, Vitest              |
| IA            | Laravel Boost (MCP + guidelines + skills) e `CLAUDE.md`                                    |
| PWA           | vite-plugin-pwa (service worker) + manifest via `config/pwa.php`                           |

Recursos prontos:

- **Brasil**: locale/timezone pt_BR, traduções do Laravel e das telas, regras `Cpf`, `Cnpj` (inclusive o
  **CNPJ alfanumérico**), `CpfCnpj`, `Telefone` e `Cep`, além de helpers em PHP (`App\Support`) e TS (`@/lib/formatters`).
- **Inputs com máscara**: `CpfInput`, `CnpjInput`, `CpfCnpjInput`, `TelefoneInput`, `CepInput` e `MoneyInput`
  (dinheiro em centavos), com o teclado certo no celular.
- **Componentes**: `PageHeader`, `DataTable` (tabela no desktop, cards no mobile), `EmptyState`,
  `ConfirmDialog` (Dialog no desktop, Drawer no mobile), `FormField`, `StatCard`, `PaginationNav`.
- **Recurso de exemplo `Clientes`**: CRUD completo com Service, DTOs, Policy, busca de CEP (ViaCEP),
  filtros, ordenação e paginação no servidor, além de testes.

## Requisitos

- Docker + Docker Compose (o ambiente de desenvolvimento roda em container: PHP 8.3, Composer, Node 24 e MySQL 8)
- Git

Não é preciso ter PHP nem Node instalados na máquina.

## Setup local

```bash
git clone <repo> hub-marketplaces && cd hub-marketplaces
cp .env.example .env

docker compose up -d mysql
docker compose run --rm --no-deps app bash -c "composer install && npm ci && php artisan key:generate"
docker compose up -d                          # sobe o app (composer run dev: servidor + Vite + fila + logs)
docker compose exec app php artisan migrate --seed
```

- App: http://localhost:8091
- Login de desenvolvimento: `teste@exemplo.com.br` / `password`
- MySQL no host: `localhost:33071` (usuário `root`, senha `root`)

Para abrir um shell no container: `docker compose exec app bash`.

## Comandos principais

Rode dentro do container (`docker compose exec app <comando>`):

| Comando                             | O que faz                                                                              |
| ----------------------------------- | -------------------------------------------------------------------------------------- |
| `composer check`                    | Pint (`--test`), Larastan e Pest. **Rode antes de concluir qualquer tarefa.**          |
| `composer fix`                      | Corrige o estilo PHP (Pint) e regenera os tipos TS                                     |
| `composer types`                    | Regenera `resources/js/types/generated.d.ts` (DTOs e enums)                            |
| `npm run check`                     | `tsc`, oxlint, oxfmt (`--check`) e Vitest. **Rode antes de concluir qualquer tarefa.** |
| `npm run fix`                       | Corrige lint e formatação do front                                                     |
| `npm run build`                     | Build de produção (assets, rotas do Wayfinder e service worker)                        |
| `php artisan test --filter=Cliente` | Roda só parte dos testes                                                               |
| `scripts/deploy-package.sh`         | Gera o `.zip` de deploy em `dist/`                                                     |

O GitHub Actions (`.github/workflows/ci.yml`) roda tudo isso, mais o build, em todo push e PR.

## Arquitetura

Estrutura **padrão do Laravel** (sem pastas por módulo/domínio) com camadas de **Services** e **Repositories**:

```
app/
  Data/           DTOs laravel-data (geram tipos TS)
  Enums/          enums (#[TypeScript] → tipos TS)
  Http/
    Controllers/  finos: Form Request → Policy → Service → Inertia
    Requests/     toda validação (e limpeza de máscaras) aqui
  Models/  Policies/  Rules/
  Repositories/
    Contracts/    interfaces (#[Bind] → implementação)
    Eloquent/     queries e persistência
  Services/       regras de negócio (um por recurso), usam os repositórios
  Support/        helpers (Documento, Money, Telefone, Cep)
resources/js/
  pages/<recurso>/   index.tsx, create.tsx, edit.tsx
  components/ui/     shadcn/ui
  components/        componentes do projeto
  hooks/  lib/  types/
```

Veja o recurso `Clientes` como referência e o [`CLAUDE.md`](CLAUDE.md) com todas as convenções.

## Deploy na HostGator

Resumo (passo a passo completo em **[docs/DEPLOY-HOSTGATOR.md](docs/DEPLOY-HOSTGATOR.md)**):

1. `docker compose exec app scripts/deploy-package.sh` → gera `dist/<projeto>-<versão>.zip`.
2. Upload e extração pelo File Manager, com o document root em `public/` (ou usando o `.htaccess` da raiz).
3. No servidor: `.env`, `php artisan key:generate` (só na primeira vez), `migrate --force`, `storage:link`,
   `config:cache`, `route:cache` e `view:cache`.
4. Cron do cPanel a cada minuto:
   `* * * * * cd /home/USUARIO/hub-marketplaces && php artisan schedule:run >> /dev/null 2>&1`

## Personalização inicial

### 1. Tema e identidade visual

- **Cores**: monte o tema no [tweakcn](https://tweakcn.com), exporte (Tailwind v4, oklch) e substitua os
  blocos `:root` e `.dark` em **`resources/css/theme.css`** (único arquivo de tema). Ajuste
  `PWA_THEME_COLOR` e as cores de fundo inline de `resources/views/app.blade.php`.
- **Logo**: `resources/js/components/app-logo-icon.tsx`.
- **Ícones e favicon**: substitua `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-512.png`
  (ícone com margem de segurança de ~20%), `public/favicon.ico`, `public/favicon.svg` e
  `public/apple-touch-icon.png`.
- **Fonte**: `vite.config.ts` (bunny) e `--font-sans` em `resources/css/app.css`.

### 2. Remover o recurso de exemplo `Clientes`

```bash
rm app/Data/Cliente*.php app/Enums/Cliente*.php \
   app/Http/Controllers/ClienteController.php app/Http/Requests/ClienteRequest.php \
   app/Http/Requests/ListClientesRequest.php app/Models/Cliente.php \
   app/Policies/ClientePolicy.php app/Services/ClienteService.php \
   app/Repositories/Contracts/ClienteRepositoryInterface.php app/Repositories/Eloquent/ClienteRepository.php \
   database/factories/ClienteFactory.php database/migrations/*_create_clientes_table.php \
   database/seeders/ClienteSeeder.php \
   tests/Feature/ClienteTest.php tests/Unit/Services/ClienteServiceTest.php \
   tests/Unit/Repositories/ClienteRepositoryTest.php
rm -r resources/js/pages/clientes resources/js/components/clientes
```

Depois, remova as referências:

- `routes/web.php`: a linha `Route::resource('clientes', ...)` e o `use`;
- `database/seeders/DatabaseSeeder.php`: `$this->call(ClienteSeeder::class)`;
- `resources/js/components/app-sidebar.tsx`: o item "Clientes";
- `resources/js/pages/dashboard.tsx`: o botão "Ver clientes".

Por fim: `composer types && composer check && npm run check`.

Mantenha os genéricos `App\Enums\Uf`, `App\Enums\SortDirection`, os componentes e os helpers.

### 3. Conferir

```bash
docker compose up -d --build
docker compose exec app bash -c "php artisan migrate:fresh --seed && composer check && npm run check"
```

## Estrutura do ambiente Docker

- `docker/Dockerfile`: imagem de **desenvolvimento** (PHP 8.3 + extensões, Composer, Node 24). Não é usada em produção.
- `compose.yaml`: serviços `app` (porta 8091 → 8000 e Vite em 5174) e `mysql` (porta 33071).
- O Laravel Boost (MCP) roda via `docker exec -i hub-marketplaces-app php artisan boost:mcp` (veja `.mcp.json`).
