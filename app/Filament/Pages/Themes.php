<?php

namespace App\Filament\Pages;

use App\Themes\ThemeManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnitEnum;

/** The themes in the folder themes/: choose one, add one from a zip. Owner only. */
class Themes extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 3;

    protected string $view = 'admin.themes';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function getThemesProperty(): array
    {
        return app(ThemeManager::class)->all();
    }

    public function getActiveProperty(): ?string
    {
        return app(ThemeManager::class)->active()?->slug;
    }

    public function activate(string $slug): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            app(ThemeManager::class)->activate($slug);
            Notification::make()->title('The site now uses this theme')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Add a theme')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('A .zip with the theme\'s folder (theme.json inside). A theme\'s views are program code: add only themes from people you trust.')
                ->schema([FileUpload::make('zip')->label('Theme (.zip)')->disk('local')->directory('uploads')->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])->maxSize(51200)->required()])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['zip']);
                    try {
                        $theme = app(ThemeManager::class)->installZip($path);
                        \App\Support\Audit::log('Theme added from an archive', ['theme' => $theme->slug, 'version' => $theme->version]);
                        Notification::make()->title($theme->name.' '.$theme->version.' was added.')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    } finally {
                        @unlink($path);
                    }
                }),
        ];
    }
}
