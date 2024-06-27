<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MakeCrudComponents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:crud {name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a controller, repository, and service for a model';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $name = $this->argument('name');
        Artisan::call('make:model', ['name' => $name]);
        Artisan::call('make:controller', ['name' => $name . 'Controller', '--model' => $name, '--api' => true]);
        Artisan::call('make:repository', ['name' => $name, '--model' => $name]);
        Artisan::call('make:service', ['name' => $name, '--repository' => $name]);
        Artisan::call('make:resource', ['name' => $name . 'Resource']);

        if (!file_exists(base_path('routes/api/'.Str::camel($name).'.php'))) {
            file_put_contents(base_path('routes/api/'.Str::camel($name).'.php'), "<?php\n\nuse Illuminate\Support\Facades\Route;\nuse App\Http\Controllers\\".$name."Controller;\n\nRoute::apiResource('".Str::of($name)->lower()->plural()."', ".$name."Controller::class);");
        }

        if (!file_exists(app_path('Validations/'.Str::lower(Str::snake($name, '-')).'.php'))) {
            file_put_contents(app_path('Validations/'.Str::lower(Str::snake($name, '-')).'.php'), "<?php\n\nreturn[];");
        }

        $this->info('CRUD components created successfully.');
    }
}
