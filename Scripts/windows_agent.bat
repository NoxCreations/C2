@echo off
setlocal enabledelayedexpansion

set UUID=agent-001
set SERVER=http://your-server/api
set CACHE=%TEMP%\.agent_%UUID%.cache

if not exist %CACHE% (
  echo Registering agent...
  curl -s -X POST %SERVER%/agents/register -H "Content-Type: application/json" ^
    -d "{\"uuid\":\"%UUID%\",\"hostname\":\"%COMPUTERNAME%\",\"os\":\"Windows\",\"architecture\":\"x64\",\"kernel_version\":\"N/A\",\"ip_address\":\"%COMPUTERNAME%\",\"agent_version\":\"1.0\"}" >nul
  echo reg > %CACHE%
)

:loop
curl -s -X POST %SERVER%/agents/checkin -H "Content-Type: application/json" ^
  -d "{\"uuid\":\"%UUID%\"}" > agent_response.json

for /f "tokens=2 delims=:" %%A in ('findstr "command_text" agent_response.json') do set CMD=%%~A
for /f "tokens=2 delims=:" %%A in ('findstr "\"id\"" agent_response.json') do set ID=%%~A

if not "%CMD%"=="" (
  set CMD=%CMD:"=%
  set ID=%ID:,=%
  echo Executing: %CMD%
  cmd /c "%CMD%" > result.txt 2>&1
  set /p RESULT=<result.txt

  curl -s -X POST %SERVER%/commands/result -H "Content-Type: application/json" ^
    -d "{\"uuid\":\"%UUID%\",\"command_id\":%ID%,\"output\":\"%RESULT%\",\"status\":\"executed\"}" >nul
)

timeout /t 10 >nul
goto loop
