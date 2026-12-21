# Project Rules & Engineering Guidelines

Consolidated reference combining all rules and conventions from `AGENTS.md`, `rules.md`, `SKILLS.md`, `README.md`, and `skills/retal-laravel-conventions/SKILL.md`.

> **Authority & Overrides**: The live repository codebase is the source of truth. When rules conflict or a requirement is ambiguous, stop and ask for approval before proceeding. Per `AGENTS.md`, the **Testing Policy — No Tests Required** section overrides any general instruction asking the agent to write, update, or run tests.

---

## 1. Tech Stack & Project Context

- **Framework / Runtime**: Laravel 12 / PHP 8.2+ (Moltaqa / Retal backend codebase).
- **Coding Standard**: Follow **PSR-12**.
- **Built-in Modules & Helpers** (from `README.md` — reuse instead of reimplementing):
  - **Roles & Permissions**: Spatie Permission (`api` guard).
  - **Wallet**: Fluent builder (`auth('admin')->user()->walletType(...)->walletSteps(...)->walletTransactionReason(...)->walletCreate()`).
  - **Payments**: `myFatoorahTransaction(array $data, float|int $amount)`.
  - **Notifications**: `prepareNotification(...)` + `BaseNotification` mediums (`mail`, `sms`, `firebase`, `pusher`, `database`), and `(new SendFCM(User::class))`.
  - **Settings**: `setting(key: '...', default: '...')` / `setting(key: '...', value: '...')`.
  - **Media Uploads**: Spatie MediaLibrary via `uploadImage($collectionName, $file, $model)`.
- **Developer Commands** (run only locally when appropriate; verify environment first):
  - API Docs (Scribe): `php artisan scribe:generate` (or `--force`)
  - Coding Style: `./vendor/bin/php-cs-fixer fix app` or `vendor/bin/pint --test`
  - Static Analysis: `./vendor/bin/phpstan analyse app --level=5` (`--memory-limit=2G`)
  - Routes Inspection: `php artisan route:list` / `php artisan route:list --path=api`
  - Module Generator: `php artisan app:generate-module {modelName} {namespace}`

---

## 2. General Architecture (MVC + Repository Pattern)

Standard CRUD modules follow the customized Moltaqa/Retal Laravel architecture:

```text
API route
  -> Controller extends BaseApiController
      -> Form Request ($request->validated())
      -> Repository Contract (app/Repositories/Contracts)
          -> Repository Concrete extends BaseConcrete (app/Repositories/Concretes)
              -> Eloquent Model (uses ModelTrait)
      -> API Resource (ApiResponseTrait response helpers)
```

### Architecture Rules
- Bindings between `app/Repositories/Contracts/{Model}Contract` and `app/Repositories/Concretes/{Model}Concrete` are handled via `RepositoryServiceProvider`.
- Follow the existing architecture; do **not** replace it with standard Laravel CRUD controllers or introduce new abstraction layers without explicit approval.
- Do **not** force CRUD architecture onto unrelated flows (custom workflows, imports, reports, calculations, dashboards, integrations, or multi-step domain operations).
- Put substantial or reusable business operations in `app/Actions` or `app/Services` instead of bloating controllers, models, or repositories.
- Do **not** introduce a Service or Action for every simple CRUD operation.
- Use dependency injection instead of unnecessary direct instantiation.

---

## 3. Controller Rules

For API Dashboard CRUD controllers:
- Extend `App\Http\Controllers\Api\BaseApiController`.
- Inject the matching repository Contract and pass `(repository, APIResource::class, modelName)` to `parent::__construct(...)`.
- Reuse inherited `BaseApiController` behavior (`index()`, repository search, `page`/`limit` pagination, `order`/`orderBy` sorting, `loadRelations`).
- Do **not** duplicate pagination, filtering, sorting, or generic CRUD listing logic inside controllers.
- Keep controllers thin: coordinate HTTP requests and responses only; never put complex business logic or raw query construction in controllers.
- Always return API Resources using `ApiResponseTrait` response helpers — **never** return raw Eloquent models.

### `BaseApiController` Implementation Cautions (from `SKILLS.md`)
- Inspect `BaseApiController` before relying on or modifying a method:
  - `respond()` references `$data['message']` and `$data['errors']` — verify against `ApiResponseTrait` runtime behavior.
  - Constructor defaults `$model = null` while calling `ctype_lower($model)` — guard null/non-string values when needed.
  - Constructor middleware checks `auth('api')` — verify middleware timing and route guard before refactoring.

---

## 4. Repository Pattern & Dynamic Filtering

### Repository Rules
- Contracts define model-specific repository method signatures; Concretes extend `BaseConcrete`, implement the Contract, and inject the Eloquent Model via constructor.
- Reuse `BaseConcrete` (`baseSearch`, `create`, `update`, `remove`, etc.); do **not** duplicate `BaseConcrete` functionality.
- Keep simple persistence operations in the Concrete Repository.
- Never bypass the repository layer with direct Model queries in CRUD controllers.

### Dynamic Filtering System (Mandatory)
- Define allow-listed filter keys in the Model's `$filters` property.
- Implement matching query scopes following the project's naming convention (`scopeOfField_name(...)`) and `BaseConcrete::baseSearch()` behavior.
- Support multiple values where the existing system allows them.
- Wrap combined `OR` conditions in nested query closures to prevent broken boolean precedence.
- Validate sorting/pagination inputs; **never** interpolate client-controlled column names into raw SQL.

---

## 5. Eloquent Models & Relationships

### Model Rules
Models must explicitly define as applicable:
- `$fillable` (never leave sensitive fields exposed)
- `$casts` (only for real columns, using project enum/translatable conventions)
- `$with` (only when automatic eager loading is genuinely required; avoid loading large relationships unconditionally)
- `$appends` (when computed attributes are required)
- `$filters` (for the dynamic filtering system)
- `$translatable` (for bilingual fields using Spatie Translatable)
- Typed Eloquent relationships and reusable query scopes
- Use `ModelTrait` where appropriate after inspecting it.
- Keep models focused on persistence, relationships, attributes (`Attribute` accessors), and query scopes — avoid putting complex workflows inside models.
- Do **not** put request-specific filtering or authorization inside model accessors.

### Relationships & Eager Loading
- Use explicit return types (`BelongsTo`, `HasMany`, `HasOne`, `HasOneThrough`, `BelongsToMany`, `HasManyThrough`).
- Prevent N+1 and unnecessary database queries; use `with()`, `load()`, or `loadMissing()` intentionally.
- **Model Cautions (from `SKILLS.md`)**:
  - `Wallet` uses `morphTo()` for `wallettable` alongside a separate `belongsTo` on `wallettable_id` — never assume every wallet owner is a `User`; inspect `wallettable_type`/`wallettable_id` first.
  - `User` has both `'hashed'` cast and a `password()` mutator using `Hash::make()` — avoid double hashing in new code.

---

## 6. Validation (Form Requests)

- Every create and update operation must use a dedicated Laravel `FormRequest`.
- Always use `$request->validated()` for persistence — **never** use `$request->all()`.
- Keep validation rules aligned with DB constraints, foreign keys (`exists:...`), enums (`Rule::enum(...)`), and business rules.
- Use separate Request classes (or separate `postRules`/`putPatchRules`) when create and update differ; use `sometimes` / `nullable` and `Rule::unique(...)->ignore(...)` carefully on updates.
- Keep business side effects out of validation rules.
- Derive ownership, user/creator IDs, tenant/site scopes, prices, and privileged statuses from authenticated/server context — **never** trust client-supplied ownership, user IDs, prices, or privileged status values.

---

## 7. API Resources, Response Shape & Localization

- Every endpoint returning model data must return the matching `JsonResource` (`Resource::make()` / `Resource::collection()`).
- Define nested relationships explicitly using `whenLoaded()` / `whenCounted()` / `whenHas()` consistent with neighboring resources; avoid triggering lazy loads inside Resources.
- Preserve existing API response envelopes (`status`, `message`, `data`, `errors` via `ApiResponseTrait`), key names, and localized success/error messages.
- Never expose passwords, OTP tokens, secrets, or sensitive internal metadata.
- Many user-facing fields are bilingual (`en` and `ar`) via Spatie Translatable: inspect `$translatable`, request validation, Resource output, and `lang/` files together so localized JSON shapes stay intact.

---

## 8. Routes, Permissions & Security

### Routing Conventions
- Preserve established route namespaces/versions (`routes/` and `app/Http`, e.g. `dashboard-api/v1`).
- `Route::apiResource()` maps:
  - `GET /items` -> `index`
  - `POST /items` -> `store`
  - `GET /items/{item}` -> `show`
  - `PUT|PATCH /items/{item}` -> `update`
  - `DELETE /items/{item}` -> `destroy`
  (`create` and `edit` are not API resource actions.)
- Inspect `php artisan route:list` and route files before changing routes.

### Permissions & Authentication
- Follow Spatie Permission (`$guard_name = 'api'`) and `UserTypeEnum` conventions.
- Legacy CRUD permission ability names (`index`, `create`, `edit`, `delete`, `show`, `activate`) map alongside Laravel controller actions (`index`, `store`, `show`, `update`, `destroy`) — preserve the target module's mapping.
- Any permission redesign must update middleware, generator stubs, role assignments/seeders, translations, and verification together.
- Ensure middleware protects actual HTTP action methods.
- Do **not** add `ignorePermissionCheck` or permission/auth bypasses to production routes.

### Security Rules
- Never expose secrets, passwords, credentials, or API keys.
- Never edit `.env`, production data, or deployment settings without explicit approval.
- Validate and authorize every sensitive operation using middleware, workflow guards, policies, or gates.
- Protect payment webhooks against duplicate processing.

---

## 9. Database, Migrations & Data Integrity

- Use migrations for every database schema change; inspect existing schema/migrations before modifying models or queries.
- Never rewrite historical migrations already deployed — create new migrations for subsequent changes.
- Preserve existing data (backfill cleanly before adding `NOT NULL` constraints or dropping legacy columns).
- Drop composite/FK-backing indexes and foreign key constraints in proper order (drop foreign keys first, then indexes, then columns) and write rollback-safe `down()` methods.
- Add appropriate indexes and database-level `unique` constraints (consider `SoftDeletes` and existing records first; never rely only on app-level uniqueness checks).
- Wrap multi-step database operations that must succeed or fail together in `DB::transaction()`.
- Account for concurrency (e.g., `lockForUpdate()`) when generating identifiers or sequence numbers.
- Follow existing `SoftDeletes` conventions.
- **Destructive Actions Ban**: Never run `migrate:fresh`, `db:wipe`, `migrate:refresh`, destructive SQL, `git push --force`, or production deployments without explicit user approval.

---

## 10. Naming Conventions

- **Controllers**: `SingularModelController`
- **Models**: Singular `PascalCase`
- **Contracts**: `{Model}Contract`
- **Concrete Repositories**: `{Model}Concrete`
- **API Resources**: `{Model}Resource`
- **Form Requests**: `{Model}Request`
- **Enums**: Descriptive `PascalCase` ending in `Enum`
- **Methods & Variables**: descriptive `camelCase`
- **No Silent Renames**: Do not rename existing classes, tables, columns, routes, permissions, API fields, enum values, or response keys without approval.

---

## 11. Custom Module Generator (`app:generate-module`)

Before running `php artisan app:generate-module {modelName} {namespace}`:
1. Read `CreateConcreteModuleCommand` and all stubs under `ConcreteModulesStubs`.
2. Confirm the model name, namespace (`Api/V1` by default if omitted), and check for existing target files (never overwrite customized modules without explicit approval).
3. Account for side effects: model, migration, resource, request, contract, concrete, controller, role/permission updates, and `lang/` file edits.
4. Check whether routes must be registered manually.
5. Note known generator caveats (`generateModel()` ordering before existence check, `[modelName]`/`[namespace]` template replacement behavior, `Storage::disk('app')` requirement).
6. Run locally only (never on production), inspect all generated output, and complete the migration schema/routes manually.

---

## 12. AI Agent Execution Workflow & Code Quality

### Before Implementation
1. Read `AGENTS.md`, `SKILLS.md`, relevant `.github/skills/` / `skills/` files, and relevant `README.md` / `rules.md` sections.
2. Inspect the related route, controller (and `BaseApiController`), Form Request, API Resource, Model (and `ModelTrait`), Repository Contract/Concrete (and `BaseConcrete`), migrations, and relationships.
3. Summarize the implementation plan before making substantial changes.
4. Do not guess missing business requirements or database relationships; ask if requirements conflict or are ambiguous.

### During Implementation
- Make the smallest complete change fitting the existing design; avoid unrelated refactoring.
- Never duplicate logic; extract shared helpers cleanly.
- Do not add new dependencies or dev tools (e.g., Laravel Boost) without approval and checking existing packages/helpers first.
- Preserve backward compatibility.

### Before Completion & Reporting
- Review the complete diff against all project rules and run code-quality checks (`php -l`, etc.).
- Do not claim any command or check passed unless actually executed after the final edit.
- Report:
  - Changed/created files
  - Implemented behavior
  - Route & permission impact
  - Migration impact
  - Commands/checks executed
  - Any remaining manual steps or unresolved issues

---

## 13. Testing Policy — No Tests Required (Mandatory Override)

Per `AGENTS.md`:
- Do **NOT** create unit tests, feature tests, integration tests, or any other test files.
- Do **NOT** modify existing test files.
- Do **NOT** run PHPUnit, Pest, or any testing commands.
- Do **NOT** generate test cases or test-related documentation.
- Do **NOT** spend time on test coverage or test reports.
- Focus exclusively on implementing the requested functionality in accordance with project architecture and reviewing the diff for consistency.
