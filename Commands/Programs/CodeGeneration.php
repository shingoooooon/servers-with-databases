<?php

namespace Commands\Programs;

use Commands\AbstractCommand;
use Commands\Argument;

class CodeGeneration extends AbstractCommand
{
    protected static ?string $alias = 'code-gen';
    protected static bool $requiredCommandValue = true;

    public static function getArguments(): array
    {
        return [
            (new Argument('name'))
                ->description('Name of the file that is to be generated.')
                ->required(false)
                ->allowAsShort(true),
        ];
    }

    public function execute(): int
    {
        $codeGenType = $this->getCommandValue();
        $this->log('Generating code for.......' . $codeGenType);

        $name = $this->getArgumentValue('name');

        if ($codeGenType === 'command') {
            return $this->generateCommandFile($name);
        }

        if ($codeGenType === 'migration') {
            return $this->generateMigrationFile($name);
        }

        if ($codeGenType === 'seeder') {
            return $this->generateSeederFile($name);
        }

        $this->log("Unsupported code-gen type: {$codeGenType}");
        return 1;
    }

    private function generateCommandFile(bool|string $name): int
    {
        if (!is_string($name) || !preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            $this->log('--name must be a PascalCase identifier (e.g., SendEmail).');
            return 1;
        }

        $className = $name;
        $alias = $this->toKebabCase($className);
        $filePath = __DIR__ . "/{$className}.php";

        if (file_exists($filePath)) {
            $this->log("File already exists: {$filePath}");
            return 1;
        }

        $content = $this->getCommandContent($className, $alias);

        if (file_put_contents($filePath, $content) === false) {
            $this->log("Failed to write file: {$filePath}");
            return 1;
        }
        $this->log("Command file {$className}.php has been generated!");

        if (!$this->addToRegistry($className)) {
            return 1;
        }
        $this->log("Added to registry: Commands\\Programs\\{$className}");

        return 0;
    }

    private function generateMigrationFile(bool|string $name): int
    {
        if (!is_string($name) || $name === '') {
            $this->log('--name is required for migration generation.');
            return 1;
        }

        $filename = sprintf(
            '%s_%s_%s.php',
            date('Y-m-d'),
            time(),
            $this->pascalCase($name)
        );

        $migrationContent = $this->getMigrationContent($name);

        $path = sprintf("%s/../../Database/Migrations/%s", __DIR__, $filename);

        if (file_put_contents($path, $migrationContent) === false) {
            $this->log("Failed to write file: {$path}");
            return 1;
        }
        $this->log("Migration file {$filename} has been generated!");

        return 0;
    }

    private function generateSeederFile(bool|string $name): int
    {
        if (!is_string($name) || $name === '') {
            $this->log('--name is required for seeder generation.');
            return 1;
        }

        $className = $this->pascalCase($name);
        if (!str_ends_with($className, 'Seeder')) {
            $className .= 'Seeder';
        }
        $tableName = $this->deriveTableName($className);
        $path = sprintf('%s/../../Database/Seeds/%s.php', __DIR__, $className);

        if (file_exists($path)) {
            $this->log("File already exists: {$path}");
            return 1;
        }

        $content = $this->getSeederContent($className, $tableName);

        if (file_put_contents($path, $content) === false) {
            $this->log("Failed to write file: {$path}");
            return 1;
        }
        $this->log("Seeder file {$className}.php has been generated!");

        return 0;
    }

    private function getCommandContent(string $className, string $alias): string
    {
        $template = <<<'EOT'
            <?php

            namespace Commands\Programs;

            use Commands\AbstractCommand;
            use Commands\Argument;

            class {CLASS_NAME} extends AbstractCommand
            {
                protected static ?string $alias = '{ALIAS}';

                public static function getArguments(): array
                {
                    return [];
                }

                public function execute(): int
                {
                    return 0;
                }
            }

            EOT;

        return strtr($template, [
            '{CLASS_NAME}' => $className,
            '{ALIAS}' => $alias,
        ]);
    }

    private function getMigrationContent(string $migrationName): string
    {
        $className = $this->pascalCase($migrationName);

        return <<<MIGRATION
<?php
namespace Database\Migrations;

use Database\SchemaMigration;

class {$className} implements SchemaMigration
{
    public function up(): array
    {
        return [];
    }

    public function down(): array
    {
        return [];
    }
}
MIGRATION;
    }

    private function getSeederContent(string $className, string $tableName): string
    {
        return <<<SEEDER
<?php

namespace Database\Seeds;

require_once 'vendor/autoload.php';

use Database\AbstractSeeder;

class {$className} extends AbstractSeeder
{
    protected ?string \$tableName = '{$tableName}';

    protected array \$tableColumns = [];

    public function createRowData(): array
    {
        return [];
    }
}
SEEDER;
    }

    private function toKebabCase(string $pascalCase): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $pascalCase));
    }

    private function pascalCase(string $string): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $string)));
    }

    private function deriveTableName(string $className): string
    {
        $base = preg_replace('/Seeder$/', '', $className);
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $base));
        if ($snake !== '' && !str_ends_with($snake, 's')) {
            $snake .= 's';
        }
        return $snake;
    }

    private function addToRegistry(string $className): bool
    {
        $registryPath = __DIR__ . '/../registry.php';
        $content = file_get_contents($registryPath);

        if ($content === false) {
            $this->log("Failed to read registry: {$registryPath}");
            return false;
        }

        $fqcn = "Commands\\Programs\\{$className}";
        if (str_contains($content, "{$fqcn}::class")) {
            $this->log("Already registered: {$fqcn}");
            return true;
        }

        $newEntry = "    {$fqcn}::class,\n";
        $updated = preg_replace('/\n];/', "\n{$newEntry}];", $content, 1);

        if ($updated === null || $updated === $content) {
            $this->log('Failed to update registry pattern.');
            return false;
        }

        return file_put_contents($registryPath, $updated) !== false;
    }
}
