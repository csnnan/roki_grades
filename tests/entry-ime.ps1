# 以無頭 Edge 的真實組字流程測試登錄鍵盤操作。用法：powershell -File tests/entry-ime.ps1 <entry.js 路徑>
param([string]$Js)
$ErrorActionPreference = 'Stop'
$dir = Join-Path $env:TEMP ('rg-ime-' + [guid]::NewGuid().ToString('N')); New-Item -ItemType Directory $dir | Out-Null
$rows = ''; foreach ($i in 1..6) { $rows += "<tr><td>$i</td><td><input class=score name='s[$i][1]' value='6$i'></td><td><input class=score name='s[$i][2]' value='7$i'></td></tr>" }
$code = [IO.File]::ReadAllText((Resolve-Path $Js), [Text.Encoding]::UTF8)
[IO.File]::WriteAllText("$dir\t.html", "<!DOCTYPE html><meta charset=utf-8><div class=rg><table><tbody>$rows</tbody></table></div><script>$code</script>", (New-Object Text.UTF8Encoding $false))
$edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Google\Chrome\Application\chrome.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
$p = Start-Process $edge -PassThru -ArgumentList '--headless=new', '--remote-debugging-port=0', '--no-first-run', "--user-data-dir=$dir\u", "file:///$($dir.Replace('\','/'))/t.html"
$script:bad = 0
try {
  $f = "$dir\u\DevToolsActivePort"; foreach ($k in 1..80) { if (Test-Path $f) { break }; Start-Sleep -Milliseconds 250 }
  $port = (Get-Content $f)[0]; $t = $null
  foreach ($k in 1..40) { $t = @(Invoke-RestMethod "http://127.0.0.1:$port/json") | ForEach-Object { $_ } | Where-Object { $_.type -eq 'page' -and $_.url -like '*t.html' } | Select-Object -First 1; if ($t) { break }; Start-Sleep -Milliseconds 250 }
  $ws = New-Object Net.WebSockets.ClientWebSocket; $n = [Threading.CancellationToken]::None
  $ws.ConnectAsync([Uri]$t.webSocketDebuggerUrl, $n).Wait(); $script:id = 0
  function Send-Cdp($m, $a) {
    $script:id++; $b = [Text.Encoding]::UTF8.GetBytes((@{ id = $script:id; method = $m; params = $a } | ConvertTo-Json -Depth 6 -Compress))
    $ws.SendAsync((New-Object ArraySegment[byte] (, $b)), 'Text', $true, $n).Wait()
    while ($true) {
      $s = ''; $buf = New-Object byte[] 65536
      do { $r = $ws.ReceiveAsync((New-Object ArraySegment[byte] (, $buf)), $n).Result; $s += [Text.Encoding]::UTF8.GetString($buf, 0, $r.Count) } until ($r.EndOfMessage)
      $o = $s | ConvertFrom-Json; if ($o.id -eq $script:id) { return $o.result }
    }
  }
  function Get-Js($e) { (Send-Cdp 'Runtime.evaluate' @{ expression = $e; returnByValue = $true }).result.value }
  function Reset-Page { [void](Get-Js "document.querySelectorAll('input').forEach(i=>i.value=i.defaultValue);document.activeElement.blur();document.querySelectorAll('input')[0].focus()"); Start-Sleep -Milliseconds 60 }
  function Send-Key($c) { $v = [int][char]$c; if ($c -eq '*') { $v = 106 }; [void](Send-Cdp 'Input.dispatchKeyEvent' @{ type = 'keyDown'; key = "$c"; text = "$c"; windowsVirtualKeyCode = $v }); [void](Send-Cdp 'Input.dispatchKeyEvent' @{ type = 'keyUp'; key = "$c"; windowsVirtualKeyCode = $v }) }
  function Send-Ime($compose, $commit) {
    [void](Send-Cdp 'Input.dispatchKeyEvent' @{ type = 'rawKeyDown'; key = 'Process'; windowsVirtualKeyCode = 229 })
    if ($compose) { [void](Send-Cdp 'Input.imeSetComposition' @{ text = $compose; selectionStart = $compose.Length; selectionEnd = $compose.Length }) }
    if ($commit) { [void](Send-Cdp 'Input.insertText' @{ text = $commit }) }
    [void](Send-Cdp 'Input.dispatchKeyEvent' @{ type = 'keyUp'; key = 'Process'; windowsVirtualKeyCode = 229 }); Start-Sleep -Milliseconds 70
  }
  function Test-State($name, $want) {
    Start-Sleep -Milliseconds 60
    $got = Get-Js "(()=>{const q=[...document.querySelectorAll('input')],a=document.activeElement;return q.filter((_,i)=>i%2==0).map(i=>i.value).join(' ')+' @'+(a.closest('tr')?a.closest('tr').rowIndex+1:0)+' '+(a.value!==undefined&&a.selectionStart===0&&a.selectionEnd===a.value.length?'sel':'nosel')+(q.filter((_,i)=>i%2).map(i=>i.value).join('')==='717273747576'?'':' OTHER-COLUMN')})()"
    if ($got -ne $want) { $script:bad++; "FAIL $name`n  got  $got`n  want $want" } else { "ok   $name" }
  }
  $star = [string][char]0xFF0A; $w8 = [string][char]0xFF18; $w5 = [string][char]0xFF15
  Reset-Page; foreach ($c in '8', '5', '0', '5', '*') { Send-Key $c }; Test-State 'plain keys' '85 05 100 64 65 66 @4 sel'
  Reset-Page; foreach ($c in '8', '5', '0', '5') { Send-Ime $c $c }; Test-State 'ime commits each digit' '85 05 63 64 65 66 @3 sel'
  Reset-Page; Send-Ime '8' $null; Send-Ime '85' $null; Test-State 'ime keeps composing' '85 62 63 64 65 66 @2 sel'
  Reset-Page; Send-Ime '8' $null; Send-Ime '85' '85'; Test-State 'ime commits both late' '85 62 63 64 65 66 @2 sel'
  Reset-Page; Send-Ime $w8 $w8; Send-Ime $w5 $w5; Test-State 'full width' '85 62 63 64 65 66 @2 sel'
  Reset-Page; Send-Ime $star $star; Send-Ime '*' '*'; Test-State 'star by ime' '100 100 63 64 65 66 @3 sel'
  Reset-Page; Send-Ime $null '8'; Send-Ime $null '5'; Test-State 'ime insert without composition' '85 62 63 64 65 66 @2 sel'
  Reset-Page; foreach ($c in '1', '1', '2', '2', '3', '3', '4', '4', '5', '5', '6', '7') { Send-Ime $c $c }; Test-State 'stops at last' '11 22 33 44 55 67 @6 nosel'
} finally { if ($ws) { try { [void](Send-Cdp 'Browser.close' @{}) } catch {} }; if (-not $p.WaitForExit(5000)) { taskkill /PID $p.Id /T /F | Out-Null }; Start-Sleep -Milliseconds 400; Remove-Item -Recurse -Force $dir -ErrorAction SilentlyContinue }
"$script:bad failed"; exit $script:bad
