' Smart Dustbin USB bridge — starts hidden (no window).
' Double-click to start. Log: bridge.log in this folder.
' To start it automatically with Windows, put a shortcut to this file in the
' Startup folder (Win + R  ->  shell:startup).
Set fso = CreateObject("Scripting.FileSystemObject")
dir = fso.GetParentFolderName(WScript.ScriptFullName)
cmd = "powershell -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -Command " & _
      """& '" & dir & "\smart_dustbin_bridge.ps1' *>&1 | Out-File -Encoding utf8 '" & dir & "\bridge.log'"""
CreateObject("WScript.Shell").Run cmd, 0, False
