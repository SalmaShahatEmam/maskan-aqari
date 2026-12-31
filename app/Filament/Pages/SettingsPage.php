<?php

namespace App\Filament\Pages;

use App\Helpers\Setting as SettingHelper;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'content';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.settings');
    }

    public function getTitle(): string
    {
        return __('filament.nav.settings');
    }

    public function getSubheading(): ?string
    {
        return app()->getLocale() === 'ar'
            ? 'إدارة بيانات المنصة، قنوات الدعم، وإعدادات التشغيل العامة'
            : 'Manage platform identity, support channels, and general settings';
    }

    public function mount(): void
    {
        $general = Setting::query()->where('key', 'general')->first()?->value ?? [];
        $contact = Setting::query()->where('key', 'contact')->first()?->value ?? [];
        $app = Setting::query()->where('key', 'app')->first()?->value ?? [];
        $terms = Setting::query()->where('key', 'terms-and-conditions')->first()?->value ?? [];

        $this->form->fill([
            'app_name_ar' => $general['app_name_ar'] ?? 'مسكن',
            'app_name_en' => $general['app_name_en'] ?? 'MASKAN',
            'tagline_ar' => $general['tagline_ar'] ?? '',
            'tagline_en' => $general['tagline_en'] ?? '',
            'default_currency' => $general['default_currency'] ?? 'EGP',

            'support_email' => $contact['email'] ?? '',
            'support_phone' => $contact['phone'] ?? '',
            'support_whatsapp' => $contact['whatsapp'] ?? '',
            'facebook' => $contact['facebook'] ?? '',
            'instagram' => $contact['instagram'] ?? '',

            'android_url' => $app['android_url'] ?? '',
            'ios_url' => $app['ios_url'] ?? '',
            'min_app_version' => $app['min_app_version'] ?? '1.0.0',
            'maintenance_mode' => (bool) ($app['maintenance_mode'] ?? false),

            'terms_ar' => is_array($terms) ? ($terms['ar'] ?? '') : '',
            'terms_en' => is_array($terms) ? ($terms['en'] ?? '') : '',
        ]);
    }

    public function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Tabs::make('settings_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make($isAr ? 'الهوية والمنصة' : 'Brand & General')
                            ->icon('heroicon-o-building-library')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Forms\Components\TextInput::make('app_name_ar')
                                    ->label($isAr ? 'اسم المنصة (عربي)' : 'Platform Name (AR)')
                                    ->required()
                                    ->maxLength(120),
                                Forms\Components\TextInput::make('app_name_en')
                                    ->label($isAr ? 'اسم المنصة (إنجليزي)' : 'Platform Name (EN)')
                                    ->required()
                                    ->maxLength(120),
                                Forms\Components\TextInput::make('tagline_ar')
                                    ->label($isAr ? 'الوصف المختصر (عربي)' : 'Tagline (AR)')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('tagline_en')
                                    ->label($isAr ? 'الوصف المختصر (إنجليزي)' : 'Tagline (EN)')
                                    ->maxLength(255),
                                Forms\Components\Select::make('default_currency')
                                    ->label($isAr ? 'العملة الافتراضية' : 'Default Currency')
                                    ->options([
                                        'EGP' => $isAr ? 'جنيه مصري (EGP)' : 'Egyptian Pound (EGP)',
                                        'SAR' => $isAr ? 'ريال سعودي (SAR)' : 'Saudi Riyal (SAR)',
                                        'AED' => $isAr ? 'درهم إماراتي (AED)' : 'UAE Dirham (AED)',
                                        'USD' => $isAr ? 'دولار أمريكي (USD)' : 'US Dollar (USD)',
                                    ])
                                    ->default('EGP')
                                    ->native(false),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'التواصل والدعم' : 'Support & Contact')
                            ->icon('heroicon-o-phone')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Forms\Components\TextInput::make('support_email')
                                    ->label($isAr ? 'بريد الدعم الفني' : 'Support Email')
                                    ->email()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('support_phone')
                                    ->label($isAr ? 'هاتف الدعم' : 'Support Phone')
                                    ->tel()
                                    ->maxLength(30),
                                Forms\Components\TextInput::make('support_whatsapp')
                                    ->label($isAr ? 'واتساب الدعم' : 'Support WhatsApp')
                                    ->tel()
                                    ->maxLength(30),
                                Forms\Components\TextInput::make('facebook')
                                    ->label('Facebook URL')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('instagram')
                                    ->label('Instagram URL')
                                    ->url()
                                    ->maxLength(255),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'التطبيق والصيانة' : 'App & Maintenance')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Forms\Components\TextInput::make('android_url')
                                    ->label($isAr ? 'رابط Google Play' : 'Google Play URL')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('ios_url')
                                    ->label($isAr ? 'رابط App Store' : 'App Store URL')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('min_app_version')
                                    ->label($isAr ? 'أقل إصدار مطلوب' : 'Minimum App Version')
                                    ->placeholder('1.0.0')
                                    ->maxLength(20),
                                Forms\Components\Toggle::make('maintenance_mode')
                                    ->label($isAr ? 'وضع الصيانة' : 'Maintenance Mode')
                                    ->helperText($isAr ? 'تنبيه المستخدمين بأن التطبيق تحت الصيانة المؤقتة.' : 'Flag the app as temporarily under maintenance.')
                                    ->inline(false),
                            ]),
                        Forms\Components\Tabs\Tab::make($isAr ? 'الشروط والأحكام' : 'Terms & Conditions')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\Textarea::make('terms_ar')
                                    ->label($isAr ? 'الشروط والأحكام (عربي)' : 'Terms & Conditions (Arabic)')
                                    ->rows(8),
                                Forms\Components\Textarea::make('terms_en')
                                    ->label($isAr ? 'الشروط والأحكام (إنجليزي)' : 'Terms & Conditions (English)')
                                    ->rows(8),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        Setting::query()->updateOrCreate(
            ['key' => 'general'],
            [
                'name' => 'general',
                'value' => [
                    'app_name_ar' => $state['app_name_ar'] ?? '',
                    'app_name_en' => $state['app_name_en'] ?? '',
                    'tagline_ar' => $state['tagline_ar'] ?? '',
                    'tagline_en' => $state['tagline_en'] ?? '',
                    'default_currency' => $state['default_currency'] ?? 'EGP',
                ],
            ],
        );

        Setting::query()->updateOrCreate(
            ['key' => 'contact'],
            [
                'name' => 'contact',
                'value' => [
                    'email' => $state['support_email'] ?? '',
                    'phone' => $state['support_phone'] ?? '',
                    'whatsapp' => $state['support_whatsapp'] ?? '',
                    'facebook' => $state['facebook'] ?? '',
                    'instagram' => $state['instagram'] ?? '',
                ],
            ],
        );

        Setting::query()->updateOrCreate(
            ['key' => 'app'],
            [
                'name' => 'app',
                'value' => [
                    'android_url' => $state['android_url'] ?? '',
                    'ios_url' => $state['ios_url'] ?? '',
                    'min_app_version' => $state['min_app_version'] ?? '1.0.0',
                    'maintenance_mode' => (bool) ($state['maintenance_mode'] ?? false),
                ],
            ],
        );

        Setting::query()->updateOrCreate(
            ['key' => 'terms-and-conditions'],
            [
                'name' => 'terms-and-conditions',
                'value' => [
                    'ar' => $state['terms_ar'] ?? '',
                    'en' => $state['terms_en'] ?? '',
                ],
            ],
        );

        cache()->forget(SettingHelper::CACHE_KEY);

        Notification::make()
            ->title(app()->getLocale() === 'ar' ? 'تم حفظ الإعدادات بنجاح' : 'Settings saved successfully')
            ->success()
            ->send();
    }
}
