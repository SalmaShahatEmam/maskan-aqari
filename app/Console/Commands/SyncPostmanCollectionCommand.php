<?php

namespace App\Console\Commands;

use App\Support\Postman\OpenApiToPostmanConverter;
use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SyncPostmanCollectionCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'postman:sync
        {--api=default : The Scramble API configuration name}
        {--collection=postman/postman_collection.json : Output path for the Postman Collection v2.1 JSON}
        {--environment=postman/postman_environment.json : Output path for the Postman Environment JSON}
        {--export-openapi= : Optional path to also write the OpenAPI JSON spec}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and non-destructively synchronize the Postman collection and environment from Scramble OpenAPI specification';

    public function handle(Generator $generator, OpenApiToPostmanConverter $converter): int
    {
        $api = (string) $this->option('api');
        $config = Scramble::getGeneratorConfig($api);
        $openApi = $generator($config);

        $collectionPath = $this->resolvePath((string) $this->option('collection'));
        $environmentPath = $this->resolvePath((string) $this->option('environment'));

        $existingCollection = File::exists($collectionPath)
            ? json_decode((string) File::get($collectionPath), true)
            : null;

        $existingEnvironment = File::exists($environmentPath)
            ? json_decode((string) File::get($environmentPath), true)
            : null;

        $collection = $converter->convert($openApi, is_array($existingCollection) ? $existingCollection : null);
        $environment = $converter->buildEnvironment(is_array($existingEnvironment) ? $existingEnvironment : null);

        File::ensureDirectoryExists(dirname($collectionPath));
        File::ensureDirectoryExists(dirname($environmentPath));

        File::put($collectionPath, json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);
        File::put($environmentPath, json_encode($environment, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);

        if ($openApiPathOption = $this->option('export-openapi')) {
            $openApiPath = $this->resolvePath((string) $openApiPathOption);
            File::ensureDirectoryExists(dirname($openApiPath));
            File::put($openApiPath, json_encode($openApi, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);
            $this->info("Exported OpenAPI spec to: {$openApiPath}");
        }

        $pathCount = count($openApi['paths'] ?? []);
        $this->info("Synchronized Postman collection ({$pathCount} paths) -> {$collectionPath}");
        $this->info("Synchronized Postman environment -> {$environmentPath}");

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }
}
