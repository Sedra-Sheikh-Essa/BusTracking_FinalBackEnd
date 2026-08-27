<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RouteStationResource\Pages;
use App\Filament\Resources\RouteStationResource\RelationManagers;
use App\Models\RouteStation;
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
use App\Models\Station ;
use App\Models\Route ;


class RouteStationResource extends Resource
{
    protected static ?string $model = RouteStation::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static ?string $navigationGroup ='الخطوط و المحطات';
    protected static ?string $navigationLabel = ' تتابع المحطات'; 



    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                Select::make('station_id')->label('اسم المحطة')
                ->options(Station::all()->pluck('StationName', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                Select::make('route_id')->label('اسم المسار')
                ->options(Route::all()->pluck('RouteName', 'id')->toArray()) // استخدم toArray() هنا
                ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);']),

                TextInput::make('stopOrder')->required()->label('ترتيب المحطة في المسار')    
                        ->extraAttributes(['style'=>'color : #FFD700 ; background-color: rgba(0,0 ,255.1,0.1);'])          
                        ->integer()
                    ->minValue(1),
                                          
                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('route.RouteName')
                ->label('المسار')->searchable()
                ,
                TextColumn::make('station.StationName')
                ->label('المحطة')
                ,
                TextColumn::make('stopOrder')
                ->numeric()
                ->label('ترتيب المحطة في المسار')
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
            'index' => Pages\ListRouteStations::route('/'),
            'create' => Pages\CreateRouteStation::route('/create'),
            'edit' => Pages\EditRouteStation::route('/{record}/edit'),
        ];
    }    
}
