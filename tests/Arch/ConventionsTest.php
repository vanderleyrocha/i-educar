<?php

declare(strict_types=1);

/*
 * Fase 0 do plano de modernização (docs/modernizacao/plano-de-modernizacao.md):
 * regras para todo código novo de app/ e src/.
 */

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

// Controllers que ainda consultam o banco direto. A lista só pode diminuir: o
// segundo teste abaixo falha quando um deles deixa de usar DB, para que ele
// saia daqui.
const CONTROLLERS_WITH_DB = [
    'App\Http\Controllers\AnnouncementPublishController',
    'App\Http\Controllers\AnnouncementUserController',
    'App\Http\Controllers\BatchExemptionController',
    'App\Http\Controllers\BlockEnrollmentController',
    'App\Http\Controllers\ComponentBatchManagerController',
    'App\Http\Controllers\EnrollmentController',
    'App\Http\Controllers\EnrollmentsPromotionController',
    'App\Http\Controllers\ReleasePeriodController',
    'App\Http\Controllers\SchoolClassController',
    'App\Http\Controllers\StageController',
    'App\Http\Controllers\UpdateRegistrationDateController',
    'App\Http\Controllers\UpdateRegistrationStatusController',
    'App\Http\Controllers\UpdateSchoolClassReportCardController',
];

// Classes que ainda leem env() fora de config/ (o valor vira null com
// config:cache). Mesma regra: a lista só diminui.
const CLASSES_WITH_ENV = [
    'App\Console\Commands\DatabaseRestoreCommand',
    'App\Providers\AppServiceProvider',
    'App\Services\AssetService',
];

// app/helpers.php também lê env(), mas não tem classe, e o Pest só confere a
// lista inversa para classes. Tire daqui quando ele deixar de ler.
const FILES_WITH_ENV = ['app/helpers.php'];

arch('não deixa funções de depuração no código')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump', 'print_r', 'debug_zval_dump'])
    ->not->toBeUsedIn(['App', 'iEducar']);

arch('não encerra a requisição com die ou exit')
    ->expect(['die', 'exit'])
    ->not->toBeUsedIn(['App', 'iEducar']);

arch('lê variáveis de ambiente só em config/')
    ->expect('env')
    ->not->toBeUsedIn(['App', 'iEducar'])
    ->ignoring([...CLASSES_WITH_ENV, ...FILES_WITH_ENV]);

arch('classes da lista de exceções ainda leem env() (senão, tire da lista)')
    ->expect('env')
    ->toBeUsedIn(CLASSES_WITH_ENV);

arch('controllers não consultam o banco direto')
    ->expect('App\Http\Controllers')
    ->not->toUse(DB::class)
    ->ignoring(CONTROLLERS_WITH_DB);

arch('controllers da lista de exceções ainda consultam o banco direto (senão, tire da lista)')
    ->expect(CONTROLLERS_WITH_DB)
    ->toUse(DB::class);

arch('controllers terminam em Controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toHaveSuffix('Controller');

arch('Form Requests estendem FormRequest')
    ->expect('App\Http\Requests')
    ->classes()
    ->toExtend(FormRequest::class);

arch('Policies terminam em Policy')
    ->expect('App\Policies')
    ->classes()
    ->toHaveSuffix('Policy');

arch('jobs vão para a fila')
    ->expect('App\Jobs')
    ->classes()
    ->toImplement(ShouldQueue::class);

arch('componentes Livewire estendem Component e são classes finais')
    ->expect('App\Livewire')
    ->classes()
    ->toExtend(Component::class)
    ->toBeFinal()
    ->toUseStrictTypes();

arch('App\Models\Enums só tem enums')
    ->expect('App\Models\Enums')
    ->toBeEnums();

/**
 * Namespaces de uma subpasta dos contextos de src/Modules (Actions, Data...).
 *
 * O Pest não aceita curinga para uma pasta que ainda não existe, nem ignora
 * subpastas quando o alvo tem curinga; por isso a lista é montada aqui.
 *
 * @param  list<string>  $except  contextos que usam a pasta para outra coisa
 * @return list<string>
 */
function moduleNamespaces(string $folder, array $except = []): array
{
    $namespaces = [];

    foreach (glob(dirname(__DIR__, 2) . "/src/Modules/*/{$folder}", GLOB_ONLYDIR) ?: [] as $directory) {
        $module = basename(dirname($directory));

        if (!in_array($module, $except, true)) {
            $namespaces[] = "iEducar\\Modules\\{$module}\\{$folder}";
        }
    }

    return $namespaces;
}

// Destino da Fase 2: um caso de uso por classe, em src/Modules/<Contexto>/Actions.
$actions = moduleNamespaces('Actions');

arch('Actions são classes finais, readonly, invocáveis e com strict_types')
    ->skip($actions === [], 'Nenhum contexto de src/Modules tem Actions ainda.')
    ->expect($actions)
    ->toBeClasses()
    ->toBeFinal()
    ->toBeReadonly()
    ->toBeInvokable()
    ->toUseStrictTypes();

// DTOs em src/Modules/<Contexto>/Data. A pasta do Educacenso já existia com os
// registros de exportação, que não são DTOs.
$dtos = moduleNamespaces('Data', except: ['Educacenso']);

arch('DTOs são classes finais, readonly e com strict_types')
    ->skip($dtos === [], 'Nenhum contexto de src/Modules tem DTOs em Data ainda.')
    ->expect($dtos)
    ->toBeClasses()
    ->toBeFinal()
    ->toBeReadonly()
    ->toUseStrictTypes();
