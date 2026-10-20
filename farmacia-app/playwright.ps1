$env:PLAYWRIGHT_BROWSERS_PATH=(Resolve-Path (Join-Path $PSScriptRoot '..\.playwright\browsers')).Path
$cli=Join-Path $PSScriptRoot 'node_modules/.bin/playwright-cli.cmd'
& $cli @args
exit $LASTEXITCODE
