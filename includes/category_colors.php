<?php
// Функция для получения цвета категории
function getCategoryColor($categoryId) {
    // Цвета в общей гамме (оттенки розового, красного, темно-красного)
    $colors = [
        1 => ['bg' => '#C3073F', 'text' => '#FFFFFF'], // Электроника - красный
        2 => ['bg' => '#950740', 'text' => '#FFFFFF'], // Бытовая техника - темно-красный
        3 => ['bg' => '#F6F282', 'text' => '#1A1A1D'], // Одежда и обувь - розовый
        4 => ['bg' => '#D44D5C', 'text' => '#FFFFFF'], // Книги - розово-красный
        5 => ['bg' => '#B81D3A', 'text' => '#FFFFFF'], // Спорт и отдых - темный красный
    ];
    
    // Если категория не найдена, используем серый
    if (!isset($colors[$categoryId])) {
        // Генерируем цвет на основе ID
        $hue = ($categoryId * 137.508) % 360; // Золотое сечение для распределения
        $saturation = 60 + ($categoryId % 20);
        $lightness = 40 + ($categoryId % 15);
        return [
            'bg' => "hsl($hue, $saturation%, $lightness%)",
            'text' => '#FFFFFF'
        ];
    }
    
    return $colors[$categoryId] ?? ['bg' => '#4E4E50', 'text' => '#FFFFFF'];
}

// Функция для получения класса категории
function getCategoryBadgeClass($categoryId) {
    $classes = [
        1 => 'badge-category-1', // Электроника
        2 => 'badge-category-2', // Бытовая техника
        3 => 'badge-category-3', // Одежда и обувь
        4 => 'badge-category-4', // Книги
        5 => 'badge-category-5', // Спорт и отдых
    ];
    
    return $classes[$categoryId] ?? 'badge-secondary';
}
?>

