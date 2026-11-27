@echo off
set "folder_path=C:\xampp\htdocs\telegram\MagickNequi"

REM Solo los .png en esa carpeta (no subcarpetas)
del /Q "%folder_path%\*.json"

echo Archivos .json eliminados exitosamente.
pause

