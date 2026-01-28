<?php
echo "<pre>";
echo "СТРУКТУРА ARTPLATFORM:\n";
echo "=====================\n\n";

function listDir($dir, $indent = 0) {
    $items = scandir($dir);
    $spaces = str_repeat(' ', $indent * 4);
    
    foreach ($items as $item) {
        if ($item == '.' || $item == '..') continue;
        
        $path = $dir . '/' . $item;
        $icon = is_dir($path) ? '📁' : '📄';
        
        echo $spaces . $icon . ' ' . $item . "\n";
        
        if (is_dir($path) && $indent < 3) { // Ограничиваем глубину
            listDir($path, $indent + 1);
        }
    }
}

listDir(__DIR__);
echo "</pre>";
?>