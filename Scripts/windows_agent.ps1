$uuid = "agent-001"
$server = "http://your-server/api"
$cache = "$env:TEMP\.agent_$uuid.cache"
$version = "1.0"

function Register-Agent {
  Write-Host "[*] Registering agent..."
  $info = @{
    uuid = $uuid
    hostname = $env:COMPUTERNAME
    os = (Get-CimInstance Win32_OperatingSystem).Caption
    architecture = (Get-CimInstance Win32_OperatingSystem).OSArchitecture
    kernel_version = (Get-CimInstance Win32_OperatingSystem).Version
    ip_address = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notlike "*Loopback*" })[0].IPAddress
    agent_version = $version
  }

  $json = $info | ConvertTo-Json -Depth 2
  Invoke-RestMethod -Uri "$server/agents/register" -Method Post -Body $json -ContentType "application/json"
  New-Item -Path $cache -ItemType File -Force | Out-Null
}

if (-Not (Test-Path $cache)) {
  Register-Agent
}

while ($true) {
  $body = @{ uuid = $uuid } | ConvertTo-Json
  try {
    $response = Invoke-RestMethod -Uri "$server/agents/checkin" -Method Post -Body $body -ContentType "application/json"
    if ($response -and $response.command_text) {
      Write-Host "[*] Executing: $($response.command_text)"
      $output = Invoke-Expression $response.command_text 2>&1
      $result = @{
        uuid = $uuid
        command_id = $response.id
        output = $output
        status = "executed"
      } | ConvertTo-Json -Depth 3
      Invoke-RestMethod -Uri "$server/commands/result" -Method Post -Body $result -ContentType "application/json"
    }
  } catch {
    Write-Host "[!] Error: $_"
  }
  Start-Sleep -Seconds 10
}
