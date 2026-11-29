@echo off
set DB_CONNECTION=sqlite
set DB_DATABASE=%TEMP%\traway_test.sqlite
if exist %DB_DATABASE% del %DB_DATABASE%
php artisan route:list --json > storage/app/routes.json 2> err.txt
if %ERRORLEVEL%==0 (echo route:list OK) else (echo route:list FAILED && type err.txt)
php -r "$routes=json_decode(file_get_contents('storage/app/routes.json'),true); $api=array_filter($routes, fn(\$r)=>str_starts_with(\$r['uri'],'api/')); echo 'API routes: '.count(count($api)??0).PHP_EOL;"
