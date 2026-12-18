import type { Component } from 'vue';
import {
    Bus,
    Cookie,
    Coffee,
    ShoppingBasket,
    Utensils,
    Pill,
    House,
    Gamepad2,
    ShoppingBag,
    Ellipsis,
    Plane,
    Gift,
    Dumbbell,
    BookOpen,
    Car,
    Smartphone,
    Heart,
    Shirt,
} from '@lucide/vue';

const icons: Record<string, Component> = {
    Bus,
    Cookie,
    Coffee,
    ShoppingBasket,
    Utensils,
    Pill,
    House,
    Gamepad2,
    ShoppingBag,
    Ellipsis,
    Plane,
    Gift,
    Dumbbell,
    BookOpen,
    Car,
    Smartphone,
    Heart,
    Shirt,
};

export function useCategoryIcon(icon: string): Component {
    return icons[icon] ?? Ellipsis;
}

export const categoryIconNames = Object.keys(icons);

export const categoryColors = [
    '#718B75',
    '#C79060',
    '#7D8FA6',
    '#B77972',
    '#8C7AA8',
    '#4F9A8A',
    '#C4A24A',
    '#6F8299',
    '#9A7B68',
    '#7F8A7D',
];
