<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TripResource\Pages;
use App\Filament\Resources\TripResource\RelationManagers;
use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Columns\TextColumn ; 
use Filament\Forms\Components\TextInput; 
use Filament\Forms\Components\Select;
use App\Models\Route ;
use App\Models\Bus ;
use Filament\Forms\Components\TimePicker ;
use Filament\Forms\Components\DatePicker ;



class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup =' التقارير' ;
    protected static ?string $navigationLabel = 'الرحلات'; 

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //

                Select::make('bus_id')->label('الباص')
                ->options(Bus::all()->pluck('busNumber', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                Select::make('route_id')->label('اسم المسار')
                ->options(Route::all()->pluck('RouteName', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                DatePicker::make('DayDate')->required()->label('تاريخ اليوم')    
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                          ->required() ,

                TimePicker::make('startTime')->required()->label('بداية الرحلة')    
                    ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                                     ->required() ,

                TimePicker::make('endTime')->required()->label('نهاية الرحلة')    
                     ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])
                         ->required() ,

                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('bus.busNumber')
                ->label('رقم الباص')->searchable()
                ,
                TextColumn::make('route.RouteName')
                ->label('اسم المسار')
                ,
                TextColumn::make('startTime')
                ->label('بداية الرحلة')
                ,
                TextColumn::make('endTime')
                ->label('نهاية الرحلة')
                ,

                TextColumn::make('DayDate')
                ->label('تاريخ اليوم')->searchable()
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
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrips::route('/'),
            'create' => Pages\CreateTrip::route('/create'),
            'edit' => Pages\EditTrip::route('/{record}/edit'),
        ];
    }    
}
