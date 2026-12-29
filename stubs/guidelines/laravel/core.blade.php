## Do Things the Laravel Way

- Use `php artisan make:` commands to create migrations, controllers, models, etc. Check `php artisan list` for available commands and the command's `--help` for options.
- If you're creating a generic PHP class, use `artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries
- Prefer `Model::query()` for ordinary queries. Use `DB::transaction()` for atomic changes and `lockForUpdate()` inside the transaction when concurrent updates must be serialized.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Check `php artisan make:model --help` for generation options.

### APIs
- If the optional `laravel-data-api` guideline is installed, follow its API request and response DTO conventions. Use `spatie/laravel-query-builder` for GET endpoints with public query parameters; mutations do not require it.
- Otherwise, follow the project's API conventions. For new APIs without an established convention, use versioned routes, and answer with Spatie Laravel Data response DTOs if the project uses that package, otherwise with Eloquent API Resources.

### Controllers & Validation
- In projects using Spatie Laravel Data, validate input with request DTOs rather than inline controller validation. Add custom rules and messages when the inferred defaults are insufficient.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] <name>` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.
