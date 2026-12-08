# CLAUDE.md: regras do projeto

Estas regras têm prioridade sobre as guidelines genéricas do Laravel Boost (bloco no fim do arquivo).

## Stack e versões

- **Laravel 13** (PHP **8.3**: não use recursos do PHP 8.4+; `config.platform.php` = 8.3.2), Fortify, MySQL.
- **Inertia 3 + React 19 + TypeScript**, client-side. **Inertia SSR está desativado** e não deve ser ligado.
- **Tailwind CSS v4 + shadcn/ui** (`resources/js/components/ui`), ícones **lucide-react**, gráficos **recharts** (via `components/ui/chart`).
- **Wayfinder** para rotas no front: importe de `@/actions/...` ou `@/routes/...`. Nunca escreva URLs à mão.
- **spatie/laravel-data** para DTOs + **laravel-typescript-transformer** (gera `resources/js/types/generated.d.ts`).
- Testes: **Pest 4** (PHP) e **Vitest** via `vp test` (TS). Lint/format do front: **Vite+** (oxlint + oxfmt), não ESLint/Prettier.
- Ambiente: Docker. Rode comandos com `docker compose exec app <comando>` (o host não tem PHP).
- Produção: **HostGator compartilhada (cPanel)**. Ignore sugestões de Laravel Cloud, Forge, Vapor ou Octane.
  Veja `docs/DEPLOY-HOSTGATOR.md`.

## O que NÃO usar

- Alpine.js, jQuery, Livewire, Blade para telas (só `app.blade.php`), Bootstrap.
- Outra biblioteca de componentes além do shadcn/ui (MUI, Chakra, Mantine, Ant etc.). Novo componente shadcn:
  `npx shadcn@latest add <nome>` e troque `import { cn } from "cn"` por `@/lib/utils`.
- Inertia SSR, ou qualquer coisa que exija **Node, Redis, Supervisor, websocket ou processo persistente em produção**.
  Fila, cache e sessão usam o driver `database`, e jobs rodam pelo scheduler (`routes/console.php`).
- Pacotes novos sem necessidade: prefira o nativo do Laravel/shadcn. Antes de instalar, confirme a compatibilidade
  com Laravel 13 e PHP 8.3.

## Arquitetura (estrutura padrão do Laravel + Services + Repositories)

- **Não** crie pastas por domínio/módulo em `app/` (nada de `app/Domain/Clientes`). Use as pastas padrão:
  `Data`, `Enums`, `Http/Controllers`, `Http/Requests`, `Models`, `Policies`, `Repositories`, `Rules`, `Services`,
  `Support`.
- **Controllers finos**: Form Request valida → `Gate::authorize()` (Policy) → chama o Service → retorna
  `Inertia::render()` ou redirect com `Inertia::flash('toast', [...])`. Sem regra de negócio no controller.
- **Validação sempre em Form Request** (nunca `$request->validate()` no controller). Limpeza de máscaras
  (CPF, telefone, CEP) em `prepareForValidation()`. O Request expõe `toData()` retornando o DTO.
- **Services** (`app/Services/<Recurso>Service.php`), injetados no construtor do controller:
  - recebem DTOs (`Data`) ou tipos primitivos, **nunca `Request`**;
  - retornam Models, DTOs ou coleções, **nunca** respostas HTTP/Inertia;
  - operações que alteram **mais de uma tabela** ficam dentro de `DB::transaction()`;
  - passou de ~300 linhas ou acumulou responsabilidades distintas? Divida (ex.: `ClienteImportacaoService`);
  - **não acessam o banco diretamente** (nada de `Model::query()`, `->save()`, `DB::table()` no Service): usam o
    Repository. `DB::transaction()` continua no Service, envolvendo as chamadas aos repositórios.
- **Repositories** concentram queries e persistência Eloquent, sem regra de negócio:
  - interface em `app/Repositories/Contracts/<Recurso>RepositoryInterface.php`, com `#[Bind(...)]` apontando
    para a implementação (sem ServiceProvider de bindings);
  - implementação em `app/Repositories/Eloquent/<Recurso>Repository.php` (`final`);
  - o Service injeta a **interface**, nunca a implementação; métodos com nomes em inglês
    (`paginateByUser`, `createForUser`, `update`, `delete`) e PHPDoc com generics.
- **Regra de negócio nunca no controller nem no Model.** Models têm relações, casts e scopes simples.
- Autorização em **Policies**.
- Referência completa: recurso `Clientes` (`ClienteController`, `ClienteService`, `ClienteRepository`, `ClienteRequest`,
  `ClienteData`/`ClienteFormData`/`ClienteFiltrosData`, `ClientePolicy`, `pages/clientes/*`).

## Tipagem

- PHP: `declare(strict_types=1)`, tipos de retorno e parâmetros sempre, PHPDoc com generics/array shapes.
  Larastan roda no nível **max**: corrija o código, não baixe o nível nem adicione `ignoreErrors` sem justificativa.
- TS: **nunca use `any`** (nem `as any`). Use `unknown` + narrowing quando necessário.
- Dados que vão do PHP para o React são **DTOs laravel-data** em `app/Data`, e enums com `#[TypeScript]` em `app/Enums`.
  No front, use os tipos gerados (`App.Data.ClienteData`, `App.Enums.ClienteStatus`). Não redeclare tipos à mão.
- Após criar ou alterar `Data`/enums: `composer types` e commite `resources/js/types/generated.d.ts` (o CI confere).
- Listagens paginadas: `Data::collect($paginator, PaginatedDataCollection::class)` e, no front, `Paginated<T>` de `@/types`.

## Convenções Brasil

- Dinheiro: **inteiro em centavos** (PHP `App\Support\Money`, TS `formatMoney`/`MoneyInput`).
- CPF, CNPJ, telefone e CEP: armazenados **sem máscara** (casts `DocumentoCast`/`DigitsOnlyCast`), validados com
  `App\Rules\{Cpf,Cnpj,CpfCnpj,Telefone,Cep}` e formatados com `App\Support\*` / `@/lib/formatters`.
  O CNPJ pode ser **alfanumérico**.
- Datas: timezone `America/Sao_Paulo`. Para o front, envie ISO 8601 e formate com `formatDate`/`formatDateTime`.

## Front-end, mobile-first

- A maioria dos usuários está no **celular**: todo componente/página novo deve funcionar em **360px de largura**,
  sem rolagem horizontal. Comece pelo layout mobile e expanda com `sm:`/`md:`/`lg:`.
- Áreas de toque de **no mínimo 44px** no mobile (os componentes `ui/button`, `ui/input` e `ui/select` já seguem isso).
- Use o `inputMode` correto (`numeric`, `tel`, `email`, `search`) e os inputs com máscara de `@/components/masked-input`.
- Reutilize: `PageHeader`, `DataTable` (tabela no desktop, cards no mobile), `EmptyState`, `ConfirmDialog`
  (Dialog/Drawer), `FormField`, `StatCard`, `PaginationNav`, `MoneyInput`.
- Formulários: `useForm` do Inertia tipado com o DTO (`useForm<App.Data.XFormData>`), erros por campo com
  `FormField` e toast (`sonner`) em caso de erro. Sucesso: flash `toast` no backend.
- Listagens: busca, filtros, ordenação e paginação **no servidor**, com query string preservada (`withQueryString()`).
- Cores só via variáveis do tema (`bg-primary`, `text-muted-foreground`...). O tema fica em `resources/css/theme.css`.

## Idioma

- **Textos da interface em pt_BR** (labels, mensagens, toasts, validação, e-mails).
- **Código em inglês** (classes, métodos, variáveis), **exceto nomes de negócio** em português:
  `Cliente`, `ClienteService::listar()`, `cpf_cnpj`, `endereco`.
- Commits em **Conventional Commits em português brasileiro**: `feat: adiciona cadastro de produtos`,
  `fix: corrige cálculo do frete`.

## Antes de concluir qualquer tarefa

1. Toda feature nova vem **com testes Pest** (feature para HTTP/permissões, unit para Services/Repositories/helpers).
   Lógica TS pura (`lib/`) com Vitest (`*.test.ts`).
2. Rode e deixe verde:
   ```bash
   docker compose exec app composer check     # Pint, Larastan, Pest
   docker compose exec app npm run check      # tsc, oxlint, oxfmt, Vitest
   ```
   Use `composer fix` / `npm run fix` para corrigir estilo.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
