<?php

namespace App\Filament\Pages;

use App\Modules\ModuleManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnitEnum;

/** The modules in the folder modules/: switch on, switch off, add one from a zip. Owner only. */
class Modules extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected string $view = 'admin.modules';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function getModulesProperty(): array
    {
        return app(ModuleManager::class)->all();
    }

    public function enable(string $slug): void
    {
        $this->run(fn () => app(ModuleManager::class)->enable($slug), 'Switched on');
        \App\Support\Audit::log('Module switched on', ['module' => $slug]);
    }

    public function disable(string $slug): void
    {
        $this->run(fn () => app(ModuleManager::class)->disable($slug), 'Switched off. Its data is kept.');
        \App\Support\Audit::log('Module switched off', ['module' => $slug]);
    }

    private function run(callable $what, string $done): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $what();
            Notification::make()->title($done)->success()->send();
            $this->redirect(static::getUrl());   // menus and admin pages are built at the start of a request
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Add a module')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('A .zip with the module\'s folder (module.json inside). A module is program code that runs with the site\'s rights: add only modules from people you trust.')
                ->schema([FileUpload::make('zip')->label('Module (.zip)')->disk('local')->directory('uploads')->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])->maxSize(51200)->required()])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['zip']);
                    try {
                        $module = app(ModuleManager::class)->installZip($path);
                        \App\Support\Audit::log('Module added from an archive', ['module' => $module->slug, 'version' => $module->version]);
                        Notification::make()->title($module->name.' '.$module->version.' was added. Switch it on below.')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    } finally {
                        @unlink($path);
                    }
                }),
        ];
    }
}
