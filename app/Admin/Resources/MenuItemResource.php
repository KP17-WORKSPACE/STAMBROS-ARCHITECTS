<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Model;

class MenuItemResource extends Resource
{
    public $model = MenuItem::class;
    public $label = 'Menu link';
    public $plural = 'Menus';
    public $permission = 'menus';
    public $search = ['label', 'url'];
    public $sort = ['position', 'asc'];
    public $with = ['menu'];

    public function columns(): array
    {
        return [
            'Menu' => function (MenuItem $i) {
                return $i->menu->name;
            },
            'Label' => 'label',
            'Link' => 'url',
            'Order' => 'position',
            'Active' => self::yesNo('is_active'),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Link' => [
                $this->field('menu_id', 'Menu', 'select', ['options' => $this->optionsOf(Menu::class), 'required' => true]),
                $this->field('label', 'Label', 'text', ['required' => true]),
                $this->field('url', 'Link', 'text', ['required' => true, 'max' => 500, 'help' => '#contact for a homepage section, /services for a page, or a full address.', 'rules' => ['regex:~^(#|/|https?://|mailto:|tel:)~']]),
                $this->field('style', 'Style', 'select', ['options' => ['link' => 'Link', 'button' => 'Button'], 'required' => true]),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
                $this->field('is_active', 'Active', 'toggle', ['default' => true]),
            ],
        ];
    }

    public function filters(): array
    {
        return ['menu_id' => ['Menu', $this->optionsOf(Menu::class)]];
    }
}
