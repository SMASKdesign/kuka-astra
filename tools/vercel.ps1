# Runs the Vercel CLI with an ASCII host name (this PC's name is Japanese and breaks the CLI).
# Usage (from the project folder):  & .\tools\vercel.ps1 login   /   & .\tools\vercel.ps1 deploy --prod
# NODE_OPTIONS cannot take a path with Japanese characters, so the hook is copied to TEMP first.
$hook = Join-Path $env:TEMP "ot-ascii-hostname.cjs"
Copy-Item -LiteralPath (Join-Path $PSScriptRoot "ascii-hostname.cjs") -Destination $hook -Force
$env:NODE_OPTIONS = "--require $hook"
$env:COMPUTERNAME = "DORA-PC"
$env:USERDOMAIN = "DORA-PC"
$env:USERDOMAIN_ROAMINGPROFILE = "DORA-PC"
# npx.cmd (not the npx.ps1 shim): splatting @args into the .ps1 shim drops the arguments
& npx.cmd --yes vercel@50.44.0 @args
