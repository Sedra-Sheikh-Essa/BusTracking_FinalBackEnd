<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BusResource\Pages;
use App\Filament\Resources\BusResource\RelationManagers;
use App\Models\Bus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Models\Agency ;
use App\Models\Driver ;
use App\Models\Route ;
use Filament\Tables\Columns\TextColumn ; 
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput; 
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;



class BusResource extends Resource
{
    protected static ?string $model = Bus::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup ='إدارة الموقع' ;
    
    protected static ?string $navigationLabel = 'الباصات';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                Select::make('agency_id')->label('الوكالة')
                ->options(Agency::all()->pluck('name', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700  ; background-color: rgba(0,0 ,255.1,0.1);']),

 
                Select::make('driver_id')->label('السائق')
                ->options(Driver::all()->pluck('DriverName', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                Select::make('route_id')->label('المسار')
                ->options(Route::all()->pluck('RouteName', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


                TextInput::make('busNumber')->required()->label('رقم الباص') 
                ->integer()  
                ->minValue(0)   
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                    ,

                    TextInput::make('capacity')->required()->label('عدد الركاب') 
                     ->integer()
                     ->minValue(0)  
                     ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                        ,

                    Select::make('status')
                    ->label('حالة الباص')
                    ->options([
                        'active' => 'نشط',
                        'inactive' => 'غير نشط',
                        'maintance'=>'صيانة',
                    ])
                    ->required()
                    ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


                    Select::make('is_insured')
                    ->label('هل الباص مأمن')
                    ->options([
                        '1' => 'مأمن',
                        '0' => 'غير مأمن',
                
                    ])
                    ->required()
                    ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


                   
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('agency.name')
                ->label('الوكالة')
                ,
            TextColumn::make('route.RouteName')
                ->label('المسار')
                ,
            TextColumn::make('driver.DriverName')
                ->label('السائق')->searchable()
                ,
                TextColumn::make('status')->label('الحالة'),
                TextColumn::make('capacity')->label('السعة'),
                TextColumn::make('is_insured')->label('مأمن او لا'),

               //

              

            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()->extraAttributes([
                'style' => 'margin-left:40px;',
                 ]),
                

            Action::make('maintenance')
                ->label('الصيانة')
                ->icon('heroicon-o-wrench-screwdriver')
                 ->tooltip('عرض بيانات الصيانة')
                ->url(fn ($record) => route('filament.admin.resources.maintenances.index', [
                    'bus_id' => $record->id
                ]))
                ->extraAttributes([
                'style' => 'margin-left:40px;',
                 ]),
                 
                 Action::make('insurance')
                 ->label('التأمين')
                 ->icon('heroicon-o-shield-check')
             
             
             
                 // Tooltip يوضّح السبب
                 ->tooltip(fn ($record) =>
                     $record->is_insured
                         ? 'عرض بيانات التأمين'
                         : '
                          ⚠️ لا يمكن فتح صفحةالتأمين لأن هذا الباص غير مؤمَّن' 
                 )

             
                 // تنفيذ الفعل فقط إذا كان مؤمَّن
                 ->action(fn ($record) =>
                 $record->is_insured ?
                     redirect()->route(
                         'filament.admin.resources.insurances.index',
                         ['bus_id' => $record->id]
                     )
                     :''
                 )
             
                 // مظهر الزر عند التعطيل
                 ->extraAttributes(fn ($record) => [
                     'class' => $record->is_insured
                         ? ''
                         : 'opacity-50 cursor-not-allowed',
                 ])
                
                          
            ]) 
           
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBuses::route('/'),
            'create' => Pages\CreateBus::route('/create'),
            'edit' => Pages\EditBus::route('/{record}/edit'),
        ];
    }    
}
