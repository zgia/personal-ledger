<?php

namespace App\Support;

class CategoryCatalog
{
    public const ICONS = [
        'Bus', 'Cookie', 'Coffee', 'ShoppingBasket', 'Utensils', 'Pill',
        'House', 'Gamepad2', 'ShoppingBag', 'Ellipsis', 'Plane', 'Gift',
        'Dumbbell', 'BookOpen', 'Car', 'Smartphone', 'Heart', 'Shirt',
    ];

    public const COLORS = [
        '#718B75', '#C79060', '#7D8FA6', '#B77972', '#8C7AA8',
        '#4F9A8A', '#C4A24A', '#6F8299', '#9A7B68', '#7F8A7D',
    ];

    public static function defaults(): array
    {
        return [
            ['name' => '交通', 'icon' => 'Bus', 'color' => '#7D8FA6'],
            ['name' => '零食', 'icon' => 'Cookie', 'color' => '#C79060'],
            ['name' => '咖啡', 'icon' => 'Coffee', 'color' => '#9A7B68'],
            ['name' => '超市', 'icon' => 'ShoppingBasket', 'color' => '#718B75'],
            ['name' => '三餐', 'icon' => 'Utensils', 'color' => '#B77972'],
            ['name' => '药品', 'icon' => 'Pill', 'color' => '#8C7AA8'],
            ['name' => '生活用品', 'icon' => 'House', 'color' => '#4F9A8A'],
            ['name' => '娱乐', 'icon' => 'Gamepad2', 'color' => '#C4A24A'],
            ['name' => '购物', 'icon' => 'ShoppingBag', 'color' => '#6F8299'],
            ['name' => '其他', 'icon' => 'Ellipsis', 'color' => '#7F8A7D'],
        ];
    }
}
