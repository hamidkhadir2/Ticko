@echo off
rem =====================================================================
rem  Ticko – Lasttest starten (Apache JMeter, ohne Oberfläche)
rem  Aufruf:  start.bat 10   |   start.bat 50   |   start.bat 100   |   start.bat 1000
rem  Passwort der Testkonten: Umgebungsvariable TICKO_TEST_PASSWORT oder Eingabe
rem  JMeter-Pfad: Umgebungsvariable JMETER_HOME (Standard C:\tools\apache-jmeter-5.6.3)
rem =====================================================================
setlocal
set PROFIL=%~1
if "%PROFIL%"=="" (
  echo Aufruf: start.bat 10 ^| 50 ^| 100 ^| 1000
  exit /b 1
)
set ORDNER=%~dp0
if not exist "%ORDNER%profil-%PROFIL%.properties" (
  echo Profil "%PROFIL%" gibt es nicht. Erlaubt: 10, 50, 100, 1000
  exit /b 1
)

if "%JMETER_HOME%"=="" set JMETER_HOME=C:\tools\apache-jmeter-5.6.3
if not exist "%JMETER_HOME%\bin\jmeter.bat" (
  echo JMeter nicht gefunden: %JMETER_HOME%\bin\jmeter.bat
  echo Bitte JMETER_HOME setzen oder JMeter dorthin entpacken.
  exit /b 1
)

if "%TICKO_TEST_PASSWORT%"=="" set /p TICKO_TEST_PASSWORT=Passwort der Testkonten (siehe Kommentar in install.php):

rem Mehr Arbeitsspeicher für JMeter bei 1000 Nutzern
if "%PROFIL%"=="1000" set HEAP=-Xms1g -Xmx2g -XX:MaxMetaspaceSize=256m

set ZIEL=%ORDNER%ergebnisse
if not exist "%ZIEL%" mkdir "%ZIEL%"
rem Bericht-Ordner muss leer sein – alten Bericht dieses Profils entfernen
if exist "%ZIEL%\bericht-%PROFIL%" rmdir /s /q "%ZIEL%\bericht-%PROFIL%"
if exist "%ZIEL%\lauf-%PROFIL%.jtl" del /q "%ZIEL%\lauf-%PROFIL%.jtl"

echo Starte Profil %PROFIL% ...
call "%JMETER_HOME%\bin\jmeter.bat" -n ^
  -t "%ORDNER%ticko-last.jmx" ^
  -q "%ORDNER%einstellungen.properties" ^
  -q "%ORDNER%profil-%PROFIL%.properties" ^
  -Jpasswort="%TICKO_TEST_PASSWORT%" ^
  -l "%ZIEL%\lauf-%PROFIL%.jtl" ^
  -e -o "%ZIEL%\bericht-%PROFIL%"

echo.
echo Fertig. Bericht: %ZIEL%\bericht-%PROFIL%\index.html
endlocal
