# Project Guidelines

## Context and references
- This is a Laravel 12 / PHP 8.2 application. Follow the architecture and conventions already used in the relevant feature; inspect neighboring files before changing code.
- See `README.md` for project setup, module generation, API documentation, and analysis commands; see `rules.md` for the existing workflow and security requirements; see `SKILLS.md` for CRUD-generation notes.
- Treat existing examples as project-specific guidance, not proof that every module follows one uniform pattern.
- Read the relevant skill under `skills/` when its description matches the task. Skills supplement, but do not override, repository code or these project rules.

## Architecture
- CRUD API modules commonly use a controller, Form Request, API Resource, model, repository Contract, and repository Concrete. Contracts and Concretes live under `app/Repositories/Contracts` and `app/Repositories/Concretes`; `RepositoryServiceProvider` binds them.
- Controllers commonly extend `App\Http\Controllers\Api\BaseApiController`, inject the matching repository Contract, and pass the Resource class to the parent constructor. Use this pattern for matching CRUD endpoints; do not force it onto unrelated flows.
- Keep endpoint-specific validation in Form Requests and response shaping in API Resources. Use the existing API response helpers and localized message conventions.
- Put substantial or reusable business operations in the existing `app/Actions` or `app/Services` patterns rather than growing controllers or repositories with unrelated responsibilities.
- For a suitable CRUD module, inspect `CreateConcreteModuleCommand` and its stubs, then use `php artisan app:generate-module {modelName} {namespace}` where appropriate. Check what it generates and changes before running it; it may create a migration and update permission-related data.

## Domain and API conventions
- Preserve established route/version namespaces and file organization under `routes/` and `app/Http`.
- Many user-facing fields are bilingual (`en` and `ar`) and use Spatie Translatable. Check the model, request rules, resources, and language files before changing localized data.
- Follow the existing authentication guards, authorization/permission middleware, API response shape, and resource serialization for the endpoint being changed. Do not trust client-supplied ownership, prices, or other sensitive values.
- Use migrations for schema changes. Preserve existing data, use appropriate constraints and indexes, and use transactions when a multi-step database operation must succeed or fail as a unit.

## Implementation workflow
1. Inspect the related route, controller, request, resource, model, repository, and tests before editing.
2. Make the smallest complete change that fits the existing design. Avoid unrelated cleanup and new abstractions unless the feature needs them.
3. Add or update focused tests for behavior changes; run the narrowest relevant tests, then report commands and results.
4. Ask before destructive data changes or significant architecture changes. Never expose secrets or bypass validation and authorization.

## Laravel API conventions from the existing base code
- Use `App\Http\Controllers\Api\BaseApiController` for matching CRUD endpoints, not automatically for custom workflows, reports, imports, dashboards, or multi-step domain operations.
- The base controller currently provides repository-driven listing/search, pagination, sorting, relation inclusion through `loadRelations`, and response helpers. Inspect its current implementation and the target child controller before relying on a method.
- Reuse `ModelTrait`, model-specific traits, scopes, casts, and relationship conventions only after inspecting their implementations and the target model.
- Use the `api` guard for Spatie permissions only where the existing endpoint/module uses it. Do not assume every authentication flow uses the same guard.
- Keep API Resources explicit. Use conditional relationship serialization such as `whenLoaded()` when consistent with neighboring resources.
- `Route::apiResource()` maps `GET collection -> index`, `POST collection -> store`, `GET item -> show`, `PUT/PATCH item -> update`, and `DELETE item -> destroy`. `create` and `edit` are not API resource actions.
- The current base-code examples use legacy permission ability names such as `index`, `create`, `edit`, and `delete`, while Laravel controller actions use `index`, `store`, `show`, `update`, and `destroy`. Preserve the existing mapping for the target module. Any permission redesign must update middleware, generation, role assignments, translations, and tests together.

## Generator workflow
Before executing `app:generate-module`:
1. Read `CreateConcreteModuleCommand` and every relevant file under `ConcreteModulesStubs`.
2. Confirm the requested model and namespace, and check whether target files already exist.
3. Understand all side effects, including migration creation, generated PHP files, role/permission changes, and language-file updates.
4. Confirm whether routes are generated or must be registered manually.
5. Run locally, inspect all generated output, complete the migration schema, and add tests.
- Do not run the generator against production.
- Do not overwrite a customized model or module without explicit approval.

## Safety and completion
- Never edit `.env`, credentials, production data, or deployment settings unless explicitly requested.
- Never run `migrate:fresh`, `db:wipe`, `migrate:refresh`, destructive SQL, force-push, or production deployment without explicit approval.
- Do not silently rename routes, permissions, database columns, API fields, enum values, or response keys.
- Do not add dependencies before checking whether an existing package/helper already solves the problem.
- In the final report, state changed files, behavior, route/permission impact, migration impact, tests/commands run, and any remaining manual steps.


## Mandatory AI Agent Instructions

These instructions are mandatory for every coding task in this repository.

### Instruction discovery

1. Read this root `AGENTS.md` before making changes.
2. Read `SKILLS.md` to discover the project's available skills.
3. Identify and read the relevant skill files under `.github/skills/`.
4. Read `README.md` and `rules.md` whenever relevant to the task.
5. Inspect existing implementation examples before introducing a new pattern.

### Skill usage

- Use `retal-laravel-conventions` for Laravel backend tasks, API CRUD modules, models, repositories, Form Requests, API Resources, migrations, permissions, and module generation.
- Load the skill when relevant; do not assume that listing it in `SKILLS.md` automatically loads its contents.
- If a task needs a skill that does not exist, report that instead of pretending one was used.

### Before implementation

- Identify the relevant instructions and skills.
- Inspect related routes, controllers, requests, resources, models, repositories, migrations, and tests.
- Summarize the implementation plan before making substantial changes.
- Do not guess missing business requirements or database relationships.

### Before completion

- Review the complete diff against these instructions.
- Run relevant tests and code-quality checks.
- Report modified files, commands executed, test results, and any unresolved issues.

### Safety

- Never run destructive database operations or production deployment commands without explicit approval.
- Never expose secrets or modify environment credentials.
- Do not make unrelated changes.
- If instructions conflict or a requirement is ambiguous, ask before proceeding.

## Testing Policy — No Tests Required

Testing is not required in this project workflow.

The AI agent must follow these rules:

- Do NOT create unit tests, feature tests, integration tests, or any other test files.
- Do NOT modify existing test files.
- Do NOT run PHPUnit, Pest, or any testing commands.
- Do NOT generate test cases or test-related documentation.
- Do NOT spend time on test coverage or test reports.
- Focus only on implementing the requested functionality according to the project architecture and instructions.
- Before completing a task, review the code changes for consistency with the existing project conventions, but do not perform test-related activities.

This policy overrides any general instruction that asks the agent to write, update, or run tests.


# Laravel Base Code – Architecture & Development Rules

## 1. General Architecture

This project uses a customized Laravel MVC architecture based on:

- BaseApiController
- BaseConcrete
- Repository Contracts
- Concrete Repositories
- Eloquent Models
- ModelTrait
- Laravel Form Requests
- Laravel API Resources

You MUST follow the existing project architecture.

Do not replace the current architecture with standard Laravel CRUD controllers or introduce a new architecture without explicit approval.

Before implementing any feature, inspect the existing implementation of similar features and follow the same conventions.

## 2. Controller Rules

Controllers must extend the appropriate existing base controller.

For API Dashboard controllers:

- Extend BaseApiController.
- Inject the corresponding Repository Contract.
- Initialize the parent constructor with the repository, API Resource class, and model name.
- Reuse inherited index functionality whenever possible.
- Do not duplicate pagination, filtering, sorting, or generic listing logic.
- Keep controllers responsible for coordinating HTTP requests and responses.
- Use the existing ApiResponseTrait response methods.
- Return API Resources instead of exposing Eloquent models directly.

Avoid putting complex business logic or database query construction inside controllers.

## 3. Repository Pattern

Every repository must follow the existing structure:

- Repository Contracts define custom repository operations.
- Concrete Repositories extend BaseConcrete.
- Concrete Repositories implement their corresponding Contracts.
- Inject Eloquent Models through constructors.
- Use BaseConcrete for existing generic CRUD and search operations.
- Add model-specific database operations to the appropriate Concrete Repository.

Do not duplicate functionality already implemented in BaseConcrete.

Do not create additional repositories or abstraction layers unless they provide a real architectural benefit.

## 4. Model Rules

Models must define:

- $fillable
- $casts
- $with when automatic eager loading is genuinely required
- $appends when computed attributes are required
- $filters for the existing dynamic filtering system
- $translatable for translated attributes when applicable
- Eloquent relationships
- Relevant query scopes

Use ModelTrait where appropriate.

Keep models focused on persistence, relationships, attributes, and reusable query scopes.

Avoid putting complex workflows and unrelated business operations inside models.

Do not load large relationships automatically without considering performance.

Prevent N+1 queries and unnecessary database queries.

## 5. Dynamic Filtering System

The existing dynamic filtering system is mandatory.

- Define supported filters in the Model $filters property.
- Implement corresponding scopes using the existing naming conventions.
- Follow BaseConcrete::baseSearch behavior.
- Support multiple values where the existing system allows them.
- Use nested conditions when combining OR statements to prevent incorrect query logic.
- Never bypass the dynamic filtering system with duplicated controller queries for ordinary listing operations.

Before adding a new filter, inspect how existing models implement filtering.

## 6. Validation

Every create and update operation must use a dedicated Laravel Form Request.

Use:

$request->validated()

Never use $request->all() for persistence operations.

Keep validation rules consistent with database constraints and existing business rules.

Use separate Request classes when create and update have different validation requirements.

## 7. API Resources

Every API endpoint returning model data must use the corresponding Laravel API Resource.

- Use Resource::make() for a single model.
- Use Resource::collection() for collections.
- Define nested relationships explicitly.
- Avoid returning raw Eloquent models.
- Maintain consistent response structures using existing response methods.

## 8. Relationships and Eager Loading

Use typed Eloquent relationships:

- BelongsTo
- HasMany
- HasOne
- HasOneThrough
- BelongsToMany

Use explicit relationship return types.

Avoid loading unnecessary relationships.

Use load(), loadMissing(), or with() according to the situation.

## 9. Business Logic

Keep simple persistence operations in the Repository.

Use dedicated Actions for independent operations and workflows when appropriate.

Use Services for reusable business logic shared across multiple operations.

Do not introduce a Service or Action for every simple CRUD operation.

Use database transactions for operations that modify multiple related records.

## 10. Database and Data Integrity

- Use migrations for every database schema change.
- Add appropriate indexes.
- Add unique constraints when uniqueness is required.
- Never rely only on application-level checks for critical uniqueness.
- Consider concurrent requests when generating identifiers or sequence numbers.
- Preserve existing data and relationships.
- Use foreign keys where appropriate.
- Follow existing SoftDeletes conventions.

## 11. Naming Conventions

Follow existing project naming conventions.

- Controllers: SingularModelController
- Models: Singular PascalCase
- Contracts: ModelContract
- Concrete Repositories: ModelConcrete
- API Resources: ModelResource
- Form Requests: ModelRequest
- Enums: Descriptive PascalCase names ending with Enum

Use camelCase for methods and variables.

Use descriptive method names.

Do not rename existing classes, tables, columns, or API fields without approval.

## 12. Permissions and Authentication

Follow the existing Spatie Permission implementation and UserTypeEnum conventions.

Inspect existing permission middleware before adding permissions.

Ensure middleware protects the actual HTTP action methods.

Do not bypass authentication or authorization checks.

## 13. Feature Implementation Workflow

Before implementing a feature:

1. Inspect the relevant Model.
2. Inspect BaseApiController.
3. Inspect BaseConcrete and its Contract.
4. Inspect a similar existing Controller and Repository.
5. Inspect the existing Request and API Resource.
6. Inspect migrations and relationships.
7. Identify reusable existing functionality.

Then implement the feature following the established architecture.

## 14. Code Quality

- Avoid duplicated code.
- Avoid unnecessary abstractions.
- Avoid unnecessary database queries.
- Use eager loading appropriately.
- Use database transactions when necessary.
- Follow SOLID principles without overengineering.
- Preserve backward compatibility.
- Do not modify unrelated files.
- Do not introduce new dependencies without approval.

## 15. Testing

For every new feature:

- Test successful operations.
- Test validation failures.
- Test authorization.
- Test relationships.
- Test filtering and pagination.
- Test edge cases and database integrity.
- Test transaction rollback where applicable.

Run relevant tests and report any failures.

## 16. Important Restrictions

NEVER:

- Replace the existing Repository architecture with direct Model queries in controllers.
- Duplicate BaseConcrete functionality.
- Create generic CRUD implementations when BaseApiController already provides them.
- Return raw models instead of API Resources.
- Use request->all() for persistence.
- Introduce unnecessary design patterns.
- Change API response formats without approval.
- Change existing database structures without migrations.
- Assume how custom traits or base classes work without inspecting their source code.

The existing codebase is the source of truth.

When an implementation conflicts with these rules or requires an architectural change, explain the conflict and ask for approval before making that change.

## Admin Dashboard Policy — Always Use Filament

Whenever the user asks to add, edit, or manage anything in the **dashboard** (admin panel), they mean **Filament** (`/admin`, under `app/Filament/Resources/` and `app/Filament/Pages/`), **NOT** API endpoints under `routes/dashboard-v1.php` / `app/Http/Controllers/Api/V1/Dashboard/`.

- Create or update Filament Resources (with `List`, `Create`, and `Edit` pages) and auto-discovered pages under `app/Filament/`.
- Only add `dashboard-api/v1` API endpoints if the user explicitly asks for Dashboard API endpoints.
- Keep mobile/app-facing endpoints under `routes/v1.php` (`api/v1/*`) as requested.
