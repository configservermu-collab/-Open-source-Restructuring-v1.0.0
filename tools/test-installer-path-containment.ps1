param(
	[Parameter(Mandatory = $true)]
	[string]$PhpExecutable
)

$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$phpPath = (Resolve-Path -LiteralPath $PhpExecutable).Path
$tempParent = (Resolve-Path -LiteralPath $env:TEMP).Path.TrimEnd('\', '/')
$fixtureRoot = Join-Path $tempParent ('webengine-installer-path-junction-' + [guid]::NewGuid().ToString('N'))
$includesRoot = Join-Path $fixtureRoot 'includes'
$outsideRoot = Join-Path $fixtureRoot 'outside'
$junctionPath = Join-Path $includesRoot 'linked'

try {
	[void](New-Item -ItemType Directory -Path $includesRoot -Force)
	[void](New-Item -ItemType Directory -Path $outsideRoot -Force)
	[void](New-Item -ItemType Junction -Path $junctionPath -Target $outsideRoot)
	$testScript = Join-Path $repoRoot 'tools/test-installer-path-containment.php'
	& $phpPath -n $testScript --reject-escape $includesRoot (Join-Path $junctionPath 'pending.json')
	if($LASTEXITCODE -ne 0) { throw 'El instalador aceptó un destino por junction fuera de includes/.' }
	Write-Output 'Junction del instalador rechazado correctamente.'
} finally {
	if(Test-Path -LiteralPath $fixtureRoot) {
		$resolvedFixture = (Resolve-Path -LiteralPath $fixtureRoot).Path
		$allowedPrefix = $tempParent + [System.IO.Path]::DirectorySeparatorChar
		$expectedName = (Split-Path -Leaf $resolvedFixture).StartsWith('webengine-installer-path-junction-')
		if(!$resolvedFixture.StartsWith($allowedPrefix, [System.StringComparison]::OrdinalIgnoreCase) -or !$expectedName) {
			throw 'Cambió la ruta del fixture; no se elimina.'
		}
		if(Test-Path -LiteralPath $junctionPath) { [System.IO.Directory]::Delete($junctionPath) }
		[System.IO.Directory]::Delete($resolvedFixture, $true)
	}
}
