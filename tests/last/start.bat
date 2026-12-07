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

rem Java suchen, falls JAVA_HOME nicht gesetzt ist (JMeter 5.6 braucht Java 8 bis 21)
if "%JAVA_HOME%"=="" if exist "%ProgramFiles%\Eclipse Adoptium" for /d %%J in ("%ProgramFiles%\Eclipse Adoptium\jre-*" "%ProgramFiles%\Eclipse Adoptium\jdk-*") do set "JAVA_HOME=%%~J"
if "%JAVA_HOME%"=="" if exist "%ProgramFiles%\Visual Paradigm 18.1\jre\bin\java.exe" set "JAVA_HOME=%ProgramFiles%\Visual Paradigm 18.1\jre"
if "%JAVA_HOME%"=="" if exist "%ProgramFiles%\Android\Android Studio\jbr\bin\java.exe" set "JAVA_HOME=%ProgramFiles%\Android\Android Studio\jbr"
if "%JAVA_HOME%"=="" (
  where java >nul 2>nul || (
    echo Kein Java gefunden. Bitte Java 17 oder 21 installieren oder JAVA_HOME setzen.
    exit /b 1
  )
)
if not "%JAVA_HOME%"=="" echo Java: %JAVA_HOME%

if "%TICKO_TEST_PASSWORT%"=="" set /p TICKO_TEST_PASSWORT=Passwort der Testkonten (siehe Kommentar in install.php):

rem Mehr Arbeitsspeicher für JMeter bei 1000 Nutzern
if "%PROFIL%"=="1000" set HEAP=-Xms1g -Xmx2g -XX:MaxMetaspaceSize=256m

set ZIEL=%ORDNER%ergebnisse
if not exist "%ZIEL%" mkdir "%ZIEL%"
rem Bericht-Ordner muss leer sein – alten Bericht dieses Profils entfernen
if exist "%ZIEL%\bericht-%PROFIL%" rmdir /s /q "%ZIEL%\bericht-%PROFIL%"
if exist "%ZIEL%\lauf-%PROFIL%.jtl" del /q "%ZIEL%\lauf-%PROFIL%.jtl"

rem jmeter.bat kommt mit Leerzeichen in JAVA_HOME (C:\Program Files\...) nicht zurecht:
rem Java stattdessen vorn in den PATH setzen und JAVA_HOME für JMeter leeren
if not "%JAVA_HOME%"=="" (
  set "PATH=%JAVA_HOME%\bin;%PATH%"
  set "JAVA_HOME="
)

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
