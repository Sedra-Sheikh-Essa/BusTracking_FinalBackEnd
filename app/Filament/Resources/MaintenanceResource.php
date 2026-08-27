<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceResource\Pages;
use App\Filament\Resources\MaintenanceResource\RelationManagers;
use App\Models\Maintenance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn ; 
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput; 
use Filament\Forms\Components\DatePicker;
use App\Models\Bus;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaintenanceResource extends Resource
{
    protected static ?string $model = Maintenance::class;

     protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
     protected static ?string $navigationGroup =' التقارير' ;
     protected static ?string $navigationLabel = 'الصيانة'; 

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                 Select::make('bus_id')->label('الباص')
                ->options(Bus::all()->pluck('busNumber', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


                Select::make('maintenanceType')
                 ->label('نوع الصيانة')
                ->options([
                  'periodic' => 'صيانة دورية',
                  'daily' => 'صيانة يومية ',
                  'heavy'=>'اصلاحات ثقيلة',
                         ])
              ->required()
             ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),


                TextInput::make('description')->required()->label('الوصف')    
                      ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

               DatePicker::make('lastMaintanceDate')->required()->label('تاريخ اخر صيانة ')  
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                          ->required() ,

               DatePicker::make('NextMaintanceDate')->required()->label('  تاريخ الصيانةالتالية')  
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                          ->required() ,
            
                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                 TextColumn::make('bus.busNumber')
                ->label('رقم الباص')->searchable()
                ,
                 TextColumn::make('maintenanceType')
                 ->label('نوع الصيانة'),

                 TextColumn::make('description')
                ->label(' الوصف')
                ,
                 TextColumn::make('lastMaintanceDate')
                ->label('تاريخ اخر صيانة ')
                ,
                  TextColumn::make('NextMaintanceDate')
                ->label('تاريخ الصيانة التالية ')
                ,
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
   public static function getEloquentQuery(): Builder 
    { return parent::getEloquentQuery() ->when(request('bus_id'),
     function ($query) { $query->where('bus_id', request('bus_id')); }); }
     public static function getPages(): array
     {
         return [
             'index' => Pages\ListMaintenances::route('/'),
             'create' => Pages\CreateMaintenance::route('/create'),
             'edit' => Pages\EditMaintenance::route('/{record}/edit'),
         ];
     }    
 }