param([string]$In, [string]$Out)
$w = New-Object -ComObject KWps.Application
$w.Visible = $false
try {
  $d = $w.Documents.Open($In, $false, $true)
  $d.Fields.Update() | Out-Null
  $d.ExportAsFixedFormat($Out, 17)
  $d.Close($false)
} finally { $w.Quit() }
"exported $Out"
