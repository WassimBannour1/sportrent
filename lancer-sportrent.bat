@echo off
setlocal EnableExtensions
title SportRent - Lancement
cd /d "%~dp0"

rem ============================================================
rem  Lance le projet SportRent : MySQL (XAMPP) + serveur PHP
rem  puis ouvre le site dans Microsoft Edge.
rem ============================================================

set "XAMPP=C:\xampp"
set "PHP=%XAMPP%\php\php.exe"
set "MYSQL=%XAMPP%\mysql\bin\mysql.exe"
set "DB=sportrent"
set "PORT="

echo.
echo  ==========================================
echo       SportRent - lancement du projet
echo  ==========================================
echo.

rem ---------- 1. Verifications ----------
if not exist "%PHP%" goto erreur_xampp
if not exist "vendor\autoload.php" goto erreur_vendor

rem ---------- 2. MySQL ----------
call :mysql_ok
if not errorlevel 1 (
    echo  [OK] MySQL est deja demarre.
    goto mysql_pret
)

echo  [..] Demarrage de MySQL...
start "SportRent-MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
for /l %%i in (1,1,15) do (
    timeout /t 1 /nobreak >nul
    call :mysql_ok
    if not errorlevel 1 goto mysql_demarre
)
goto mysql_manuel

:mysql_demarre
echo  [OK] MySQL demarre.
goto mysql_pret

:mysql_manuel
echo.
echo  [!] MySQL n'a pas pu demarrer tout seul.
echo      1. Le panneau XAMPP va s'ouvrir.
echo      2. Cliquez sur "Start" a cote de "MySQL" - il doit devenir vert.
echo      3. Revenez ici et tapez O.
echo.
if exist "%XAMPP%\xampp-control.exe" start "" "%XAMPP%\xampp-control.exe"

:attente_mysql
choice /C ON /M "  MySQL est demarre dans XAMPP ? O = oui, N = quitter"
if errorlevel 2 exit /b 1
call :mysql_ok
if not errorlevel 1 goto mysql_pret
echo  [!] MySQL ne repond toujours pas. Verifiez qu'il est vert dans XAMPP.
goto attente_mysql

:mysql_pret

rem ---------- 3. Fichier .env.local (secret + mode production) ----------
if exist ".env.local" goto env_ok
echo  [..] Creation du fichier .env.local...
"%PHP%" -r "echo 'APP_SECRET='.bin2hex(random_bytes(16)).PHP_EOL.'APP_ENV=prod'.PHP_EOL.'APP_DEBUG=0'.PHP_EOL;" > .env.local
:env_ok

rem ---------- 4. Base de donnees ----------
echo  [..] Verification de la base de donnees...
"%PHP%" bin\console doctrine:database:create --if-not-exists -q
if errorlevel 1 goto erreur_bdd
"%PHP%" bin\console doctrine:migrations:migrate --no-interaction --allow-no-migration -q
if errorlevel 1 goto erreur_bdd

rem Si la base est vide, on charge les donnees de demonstration
"%MYSQL%" -uroot -N -e "SELECT 1 FROM %DB%.user LIMIT 1" 2>nul | findstr "1" >nul
if not errorlevel 1 goto donnees_ok
echo  [..] Base vide : chargement des donnees de demonstration...
"%PHP%" bin\console doctrine:fixtures:load --env=dev --no-interaction -q
:donnees_ok
echo  [OK] Base de donnees prete.

rem ---------- 5. Cache ----------
echo  [..] Preparation du cache...
"%PHP%" bin\console cache:clear -q
echo  [OK] Cache pret.

rem ---------- 6. Serveur web PHP ----------
rem On arrete un ancien serveur SportRent s'il tourne encore
taskkill /FI "WINDOWTITLE eq SportRent-Serveur*" /F >nul 2>&1

rem On essaie plusieurs ports (Windows en bloque certains, ex : 8000 et 8080)
for %%p in (9600 9650 9700 5050 3030) do (
    netstat -ano | findstr /R /C:"127.0.0.1:%%p .*LISTENING" /C:"0.0.0.0:%%p .*LISTENING" >nul
    if errorlevel 1 (
        start "SportRent-Serveur" /min "%PHP%" -S 127.0.0.1:%%p -t public
        timeout /t 3 /nobreak >nul
        curl -s -f -o nul "http://127.0.0.1:%%p/"
        if not errorlevel 1 (
            set "PORT=%%p"
            goto serveur_ok
        )
        taskkill /FI "WINDOWTITLE eq SportRent-Serveur*" /F >nul 2>&1
    )
)
goto erreur_serveur

:serveur_ok
set "URL=http://127.0.0.1:%PORT%/"
echo  [OK] Serveur demarre sur %URL%

rem ---------- 7. Ouverture dans Microsoft Edge ----------
start "" msedge "%URL%"
if errorlevel 1 start "" "%URL%"

echo.
echo  ==========================================
echo   Le site est pret : %URL%
echo.
echo   Compte admin  : admin@gmail.com  / admin123
echo   Compte client : wissem@gmail.com / wissem123
echo   Compte client : ahmed@gmail.com  / ahmed123
echo  ==========================================
echo.
echo  Laissez cette fenetre ouverte pendant la demo.
echo  Appuyez sur une touche pour ARRETER le site...
pause >nul
taskkill /FI "WINDOWTITLE eq SportRent-Serveur*" /F >nul 2>&1
echo  Site arrete.
timeout /t 2 >nul
exit /b 0

rem ================= Fonctions et erreurs =================

:mysql_ok
"%MYSQL%" -uroot -e "SELECT 1" >nul 2>&1
exit /b %errorlevel%

:erreur_xampp
echo  [ERREUR] PHP introuvable dans %XAMPP%. Installez XAMPP dans C:\xampp.
pause
exit /b 1

:erreur_vendor
echo  [ERREUR] Le dossier "vendor" est manquant.
echo           Ouvrez un terminal dans ce dossier et tapez : composer install
pause
exit /b 1

:erreur_bdd
echo  [ERREUR] Impossible de preparer la base de donnees. Verifiez que MySQL est bien demarre.
pause
exit /b 1

:erreur_serveur
echo  [ERREUR] Impossible de demarrer le serveur PHP : aucun port libre.
pause
exit /b 1
