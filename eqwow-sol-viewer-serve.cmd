@echo off
rem EQWOW-SoL: start this workstream's aowow database viewer on http://127.0.0.1:8182
rem Reads the EQWOW-SoL env databases (config\config.php). The EQWOW-Live viewer is E:\Development\aowow on 8180.
rem Update after a SoL convert: powershell -File eqwow-viewer-update.ps1 -Exports C:\MWWork\eqwow-sol\Assets\WOWExports
title EQWOW-SoL Database Viewer
echo Starting the EQWOW-SoL database viewer at http://127.0.0.1:8182 ...
"%USERPROFILE%\.local\php-8.3\php.exe" -S 127.0.0.1:8182 -t "%~dp0." "%~dp0router.php"
