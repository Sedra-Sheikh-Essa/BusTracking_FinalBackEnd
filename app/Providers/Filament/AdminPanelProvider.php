<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Middleware\SetAdminLocale;
use Filament\Facades\Filament;
use Filament\Navigation\UserMenuItem;

class AdminPanelProvider extends PanelProvider
{

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin') 
            ->login()
            ->userMenuItems([
                UserMenuItem::make()
                ->label('nn')
                ->icon('heroicon-o-user')
            ])
            ->colors([
                'primary' => Color::Green,
                'gray' => Color::Blue,
            ])
            ->sidebarFullyCollapsibleOnDesktop()
            ->renderHook(
                'panels::styles.after',
                fn () => '<style>
                .fi-sidebar-group-label{
                    color: #ffffff !important; 
                }
0      
            /* لون النص للعناصر غير النشطة */
             .fi-sidebar-item:not(.fi-active) .fi-sidebar-item-label {
                background-color: white !important;
                color: white !important;
              }

             .fi-sidebar-item:not(.fi-active) .fi-icon {
                background-color: white !important;
                color: white !important;
                }
            
                    /* خلفية الـ sidebar - أخضر حشيشي فاتح أغمق قليلاً */
                    .fi-sidebar { 
                        background-color: #102A3B !important; /* أخضر فاتح طبيعي أغمق قليلاً */
                    }
    
                    
    
                    /* العناصر النشطة - أخضر متوسط */
                    .fi-sidebar-item.fi-active { 
                        background-color: #102A3B !important; /* أخضر متوسط */
                        color: #102A3B !important;
                        border-right: 3px solid #102A3B !important;
                    }
    
                    /* تأثير hover على العناصر - أخضر فاتح أغمق */
                    .fi-sidebar-item:hover:not(.fi-active) { 
                        background-color:  #102A3B !important; /* أخضر فاتح أغمق */
                        color: #1F2937 !important;
                    }
    
                    /* الأيقونات في الـ sidebar */
                    .fi-sidebar-item .fi-icon { 
                        color: #1F2937 !important; /* أيقونات داكنة لتمييزها */
                    }
    
                    .fi-sidebar-item.fi-active .fi-icon { 
                        color: #ffffff !important;
                    }
    
                    /* رأس الـ sidebar - أبيض */
                    .fi-sidebar-header {
                        background-color: #ffffff !important; /* رأس أبيض */
                        color: #1F2937 !important; /* نص داكن */
                        border-bottom: 1px solid #34D399 !important; /* أخضر متوسط */
                    }

                    /* نصوص رأس الـ sidebar */
                .fi-sidebar-header .fi-sidebar-header-title,
                .fi-sidebar-header .fi-sidebar-header-item {
                    color: #1F2937 !important;
                }
            </style>'
            )
           ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
           ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
            //    Widgets\AccountWidget::class,
             //  Widgets\FilamentInfoWidget::class,
             \App\Livewire\BusCountWidget::class,
             \App\Livewire\ActiveBusWidget::class,
             \App\Livewire\TripWidget::class,
             \App\Livewire\StopWidget::class,
             \App\Livewire\ImageWidget::class,
             \App\Livewire\LineChartBox::class,
             \App\Livewire\BusDraw::class,
             \App\Livewire\BusPerformanceChart::class,


            
            ])
            
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SetAdminLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

}
