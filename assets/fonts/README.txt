Как подключить шрифт (без интернета)

1) Скачайте нужный шрифт и положите файлы сюда:
   assets/fonts/

   Рекомендуется формат .woff2 (лучше для веба), можно .ttf.

2) Пример структуры:
   assets/fonts/Inter-Regular.woff2
   assets/fonts/Inter-Bold.woff2

3) Откройте файл:
   css/style.css

   и включите блок @font-face (он уже добавлен).

4) Затем в :root поменяйте переменную:
   --app-font: "AppFont", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;

