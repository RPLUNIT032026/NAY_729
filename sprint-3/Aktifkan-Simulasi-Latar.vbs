Option Explicit
Dim fso, shell, root, laragon, phpRoot, subfolder, candidate, php, startup, link, args, quiet
Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")
root = fso.GetParentFolderName(WScript.ScriptFullName)
laragon = root
Do While laragon <> ""
  phpRoot = fso.BuildPath(laragon, "bin\php")
  If fso.FolderExists(phpRoot) Then Exit Do
  laragon = fso.GetParentFolderName(laragon)
Loop
quiet = WScript.Arguments.Named.Exists("auto")
php = ""
If fso.FolderExists(phpRoot) Then
  For Each subfolder In fso.GetFolder(phpRoot).SubFolders
    candidate = subfolder.Path & "\php.exe"
    If fso.FileExists(candidate) Then
      If php = "" Or StrComp(candidate, php, 1) > 0 Then php = candidate
    End If
  Next
End If
If php = "" Then
  If Not quiet Then MsgBox "Letakkan folder smart-parking di folder www Laragon terlebih dahulu."
  WScript.Quit 1
End If
If Not quiet Then
  startup = shell.SpecialFolders("Startup") & "\Smart Parking Worker.lnk"
  Set link = shell.CreateShortcut(startup)
  link.TargetPath = WScript.FullName
  link.Arguments = Chr(34) & WScript.ScriptFullName & Chr(34) & " /auto"
  link.WorkingDirectory = root
  link.Save
End If
args = Chr(34) & php & Chr(34) & " " & Chr(34) & root & "\bin\worker.php" & Chr(34)
shell.Run args, 0, False
If Not quiet Then MsgBox "Simulasi latar diaktifkan untuk login Windows ini dan berikutnya. Buka dashboard admin untuk memulai simulasi."
