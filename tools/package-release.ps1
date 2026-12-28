[CmdletBinding()]
param(
	[Parameter(Mandatory = $true)]
	[string]$ReviewedConfigDirectory,
	[Parameter(Mandatory = $true)]
	[string]$OutputDirectory,
	[string]$Version = '1.0.0',
	[switch]$Preview
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$repoRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path.TrimEnd('\', '/')
$configRoot = (Resolve-Path -LiteralPath $ReviewedConfigDirectory).Path.TrimEnd('\', '/')
$outputRequested = [System.IO.Path]::GetFullPath($OutputDirectory)
$outputParentRequested = Split-Path -Parent $outputRequested
if(!(Test-Path -LiteralPath $outputParentRequested -PathType Container)) { throw 'El directorio padre de salida debe existir.' }
$outputParent = (Resolve-Path -LiteralPath $outputParentRequested).Path.TrimEnd('\', '/')
$outputPath = Join-Path $outputParent (Split-Path -Leaf $outputRequested)
$sourceConfigRoot = [System.IO.Path]::GetFullPath((Join-Path $repoRoot 'includes/config')).TrimEnd('\', '/')
$trackedRuntimeConfig = @(& git -C $repoRoot ls-files -- includes/config/webengine.json)
if($LASTEXITCODE -ne 0) { throw 'No se pudo verificar que la configuración runtime no esté versionada.' }
if($trackedRuntimeConfig -contains 'includes/config/webengine.json') { throw 'Retira includes/config/webengine.json del índice antes de empaquetar; la configuración runtime se conserva localmente.' }

if($configRoot -eq $sourceConfigRoot) {
	if(!$Preview) { throw 'Usa una copia de configuraciones revisada fuera del checkout.' }
} elseif($configRoot -eq $repoRoot -or $configRoot.StartsWith($repoRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) {
	throw 'La copia de configuración revisada debe quedar fuera del checkout.'
}
if($outputPath.StartsWith($repoRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'El directorio de distribución debe quedar fuera del checkout.' }
if($outputPath -eq $configRoot -or $outputPath.StartsWith($configRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase) -or $configRoot.StartsWith($outputPath + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'La salida y la configuración revisada deben quedar en carpetas separadas.' }
if(Test-Path -LiteralPath $outputPath) { throw 'El directorio de salida ya existe; no se sobrescriben artefactos.' }
if($Version -notmatch '\A[A-Za-z0-9._-]{1,64}\z') { throw 'La versión contiene caracteres no admitidos.' }

$approvalPath = Join-Path $configRoot 'DISTRIBUTION_APPROVED.txt'
if(!$Preview) {
	if(!(Test-Path -LiteralPath $approvalPath -PathType Leaf)) { throw 'Falta DISTRIBUTION_APPROVED.txt en la copia revisada de configuración.' }
	$approval = [System.IO.File]::ReadAllText($approvalPath).Trim()
	if($approval -cne 'CONFIGURATION_TEMPLATES_REVIEWED_FOR_DISTRIBUTION') { throw 'La copia de configuración no está marcada como revisada.' }
}
$releaseApprovalPath = Join-Path $configRoot 'RELEASE_GATES_APPROVED.txt'
$expectedReleaseApproval = 'RELEASE_GATES_APPROVED_FOR_VERSION=' + $Version
if($Preview) {
	if($Version -notmatch '(?i)(?:preview|pre|rc|beta|alpha|qa)') { throw 'Un candidato de prueba debe usar una versión marcada como preview, pre, rc, beta, alpha o qa.' }
} else {
	if(!(Test-Path -LiteralPath $releaseApprovalPath -PathType Leaf)) { throw 'Falta RELEASE_GATES_APPROVED.txt tras completar las puertas de seguridad y pruebas.' }
	$releaseApproval = [System.IO.File]::ReadAllText($releaseApprovalPath).Trim()
	if($releaseApproval -cne $expectedReleaseApproval) { throw 'La aprobacion de release no corresponde a esta version.' }
}
if(!(Test-Path -LiteralPath (Join-Path $configRoot 'webengine.json.default') -PathType Leaf)) { throw 'Falta la plantilla webengine.json.default revisada.' }
if(!(Test-Path -LiteralPath (Join-Path $configRoot 'modules') -PathType Container)) { throw 'Falta el directorio modules de configuración revisada.' }

function Get-RelativePath([string]$basePath, [string]$fullPath) {
	$absoluteBase = [System.IO.Path]::GetFullPath($basePath).TrimEnd('\', '/') + [System.IO.Path]::DirectorySeparatorChar
	$absoluteFile = [System.IO.Path]::GetFullPath($fullPath)
	if(!$absoluteFile.StartsWith($absoluteBase, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'Una ruta de paquete sale de su raíz.' }
	return $absoluteFile.Substring($absoluteBase.Length).Replace('\', '/')
}

function Assert-NoReparsePath([string]$basePath, [string]$fullPath) {
	$absoluteBase = [System.IO.Path]::GetFullPath($basePath).TrimEnd('\', '/')
	$absoluteTarget = [System.IO.Path]::GetFullPath($fullPath)
	$baseItem = Get-Item -LiteralPath $absoluteBase -Force -ErrorAction Stop
	if(($baseItem.Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0) { throw 'La raíz contiene un enlace o junction no permitido.' }
	if($absoluteTarget -eq $absoluteBase) { return }
	$basePrefix = $absoluteBase + [System.IO.Path]::DirectorySeparatorChar
	if(!$absoluteTarget.StartsWith($basePrefix, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'Una ruta de paquete sale de su raíz.' }
	$relativeTarget = $absoluteTarget.Substring($basePrefix.Length)
	$currentPath = $absoluteBase
	$segments = $relativeTarget.Split([char[]]@('\', '/'), [System.StringSplitOptions]::RemoveEmptyEntries)
	foreach($segment in $segments) {
		$currentPath = Join-Path $currentPath $segment
		$item = Get-Item -LiteralPath $currentPath -Force -ErrorAction Stop
		if(($item.Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0) { throw 'La ruta contiene un enlace o junction no permitido.' }
	}
}

function Test-PrivateFieldName([string]$name) {
	$normalized = [regex]::Replace($name, '([a-z0-9])([A-Z])', '${1}_${2}').ToLowerInvariant()
	if($normalized -in @('change_password_email_verification', 'change_password_request_timeout', 'sql_password_encryption', 'password_min_len', 'password_max_len')) { return $false }
	$segments = @($normalized -split '[^a-z0-9]+' | Where-Object { $_ -ne '' })
	foreach($segment in $segments) {
		if($segment -in @('password', 'passwd', 'pass', 'secret', 'token', 'credential', 'credentials')) { return $true }
	}
	for($index = 0; $index -lt ($segments.Count - 1); $index++) {
		if($segments[$index] -in @('api', 'private', 'secret', 'client') -and $segments[$index + 1] -eq 'key') { return $true }
	}
	return $false
}

function Test-PrivateValue([object]$value) {
	if($null -eq $value) { return $false }
	if($value -is [string]) { return ![string]::IsNullOrWhiteSpace($value) }
	if($value -is [bool]) { return $value }
	if($value -is [ValueType]) { return $value -ne 0 }
	if($value -is [System.Array]) { return $value.Length -gt 0 }
	if($value -is [System.Collections.IDictionary]) { return $value.Count -gt 0 }
	return @($value.PSObject.Properties).Count -gt 0
}

function Test-PrivateJsonFields([object]$value, [int]$depth = 0) {
	if($depth -gt 64) { return $true }
	if($null -eq $value) { return $false }
	if($value -is [string] -or $value -is [ValueType]) { return $false }
	if($value -is [System.Array]) {
		foreach($item in $value) { if(Test-PrivateJsonFields $item ($depth + 1)) { return $true } }
		return $false
	}
	if($value -is [System.Collections.IDictionary]) {
		foreach($name in $value.Keys) {
			$item = $value[$name]
			if((Test-PrivateFieldName ([string]$name)) -and (Test-PrivateValue $item)) { return $true }
			if(Test-PrivateJsonFields $item ($depth + 1)) { return $true }
		}
		return $false
	}
	foreach($property in $value.PSObject.Properties) {
		if((Test-PrivateFieldName $property.Name) -and (Test-PrivateValue $property.Value)) { return $true }
		if(Test-PrivateJsonFields $property.Value ($depth + 1)) { return $true }
	}
	return $false
}

function Test-ReleasePath([string]$relativePath, [string]$packageKind) {
	$path = $relativePath.Replace('\', '/')
	if($path -in @('AGENTS.md', 'GOAL_AVANCE_15H_2026-12-28.txt', 'RESUMEN_TRABAJO_15H_2026-12-28.txt')) { return $false }
	if($path -match '(^|/)\.git(/|$)|(^|/)\.vscode(/|$)|(^|/)(cache|backups|sessions|tmp)(/|$)') { return $false }
	if($path -match '\.(zip|7z|rar)$') { return $false }
	if($path -match '^tools/') { return $false }
	if($path -match '^api/mercadopago/vendor/') { return $false }
	if($path -match '(^|/)\.env(?:\..*)?$|(^|/)error_log$|\.log$|\.tmp(?:\.|$)|\.lock$|\.bak$|\.old$') { return $false }
	if($path -match '^includes/config/') { return $false }
	if($path -match '^includes/uploads/' -and $path -ne 'includes/uploads/.htaccess' -and $path -ne 'includes/uploads/guides/.htaccess') { return $false }
	if($path -eq 'includes/logs/.htaccess') { return $true }
	if($path -eq 'docs/MIGRATION_PLAN.md' -or $path -eq 'docs/CONFIGURACION_DISTRIBUCION.md' -or $path -match '^docs/INCIDENTE_XAMPP_') { return $false }
	if($packageKind -eq 'update' -and $path -match '^install/' -and $path -notmatch '^install/sql/') { return $false }
	return $true
}

$sourcePaths = @(& git -C $repoRoot ls-files --cached --others --exclude-standard)
if($LASTEXITCODE -ne 0) { throw 'No se pudo obtener el inventario Git del checkout.' }
$sourceFiles = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
foreach($sourcePath in $sourcePaths) {
	if([string]::IsNullOrWhiteSpace($sourcePath)) { continue }
	$normalized = $sourcePath.Replace('\', '/')
	$fullPath = Join-Path $repoRoot $normalized.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
	if((Test-Path -LiteralPath $fullPath -PathType Leaf) -and (Test-ReleasePath $normalized 'install')) { [void]$sourceFiles.Add($normalized) }
}

$vendorRoot = Join-Path $repoRoot 'api/mercadopago/vendor'
if(!(Test-Path -LiteralPath (Join-Path $vendorRoot 'autoload.php') -PathType Leaf)) { throw 'Falta api/mercadopago/vendor/autoload.php; no se ejecuta Composer durante el empaquetado.' }
$composerLockPath = Join-Path $repoRoot 'api/mercadopago/composer.lock'
$installedPackagesPath = Join-Path $vendorRoot 'composer/installed.json'
if(!(Test-Path -LiteralPath $composerLockPath -PathType Leaf) -or !(Test-Path -LiteralPath $installedPackagesPath -PathType Leaf)) { throw 'Falta el lockfile o el inventario instalado de Mercado Pago.' }
try {
	$composerLock = Get-Content -LiteralPath $composerLockPath -Raw | ConvertFrom-Json -ErrorAction Stop
	$installedPackages = Get-Content -LiteralPath $installedPackagesPath -Raw | ConvertFrom-Json -ErrorAction Stop
} catch {
	throw 'No se pudo validar el lockfile o el inventario instalado de Mercado Pago.'
}
$lockedPackages = @()
if($null -ne $composerLock.packages) { $lockedPackages += @($composerLock.packages) }
if($null -ne $composerLock.'packages-dev') { $lockedPackages += @($composerLock.'packages-dev') }
$installedPackageList = @($installedPackages.packages)
if($lockedPackages.Count -lt 1 -or $lockedPackages.Count -ne $installedPackageList.Count) { throw 'El número de paquetes instalados no coincide con composer.lock.' }
$lockedVersions = @{}
foreach($lockedPackage in $lockedPackages) {
	if([string]::IsNullOrWhiteSpace($lockedPackage.name) -or [string]::IsNullOrWhiteSpace($lockedPackage.version) -or $lockedVersions.ContainsKey($lockedPackage.name)) { throw 'composer.lock contiene paquetes repetidos o incompletos.' }
	$lockedVersions[$lockedPackage.name] = $lockedPackage.version
}
$installedPackagePaths = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
$activeVendorPaths = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
foreach($installedPackage in $installedPackageList) {
	if([string]::IsNullOrWhiteSpace($installedPackage.name) -or !$lockedVersions.ContainsKey($installedPackage.name) -or $lockedVersions[$installedPackage.name] -ne $installedPackage.version) { throw 'Vendor contiene un paquete o una versión que no coincide con composer.lock.' }
	if([string]::IsNullOrWhiteSpace($installedPackage.'install-path')) { throw 'Vendor no declara la ruta de un paquete instalado.' }
	$installedPackagePath = [System.IO.Path]::GetFullPath((Join-Path (Join-Path $vendorRoot 'composer') $installedPackage.'install-path'))
	$vendorPrefix = [System.IO.Path]::GetFullPath($vendorRoot).TrimEnd('\', '/') + [System.IO.Path]::DirectorySeparatorChar
	if(!$installedPackagePath.StartsWith($vendorPrefix, [System.StringComparison]::OrdinalIgnoreCase) -or !(Test-Path -LiteralPath $installedPackagePath -PathType Container)) { throw 'La ruta de un paquete instalado sale de vendor o no existe.' }
	Assert-NoReparsePath $vendorRoot $installedPackagePath
	[void]$installedPackagePaths.Add((Get-RelativePath $vendorRoot $installedPackagePath).TrimEnd('/', '\'))
}
if(!$lockedVersions.ContainsKey('mercadopago/dx-php')) { throw 'composer.lock no fija el SDK Mercado Pago.' }
foreach($vendorFile in Get-ChildItem -LiteralPath $vendorRoot -File -Recurse -Force) {
	if(($vendorFile.Attributes -band [System.IO.FileAttributes]::ReparsePoint) -ne 0) { throw 'El vendor contiene un enlace; revisa la dependencia local.' }
	$vendorRelativePath = Get-RelativePath $vendorRoot $vendorFile.FullName
	$activeVendorFile = $vendorRelativePath -eq 'autoload.php' -or $vendorRelativePath.StartsWith('composer/', [System.StringComparison]::OrdinalIgnoreCase)
	if(!$activeVendorFile) {
		foreach($packagePath in $installedPackagePaths) {
			if($vendorRelativePath.StartsWith($packagePath + '/', [System.StringComparison]::OrdinalIgnoreCase)) { $activeVendorFile = $true; break }
		}
	}
	if($activeVendorFile) {
		$activeVendorPath = 'api/mercadopago/vendor/' + $vendorRelativePath
		[void]$activeVendorPaths.Add($activeVendorPath)
		[void]$sourceFiles.Add($activeVendorPath)
	}
}

$configCodeFiles = @('includes/config/.htaccess', 'includes/config/trusted_proxies.json.example')
$configCodeFiles += @(Get-ChildItem -LiteralPath $sourceConfigRoot -File -Filter '*.php' | ForEach-Object { Get-RelativePath $repoRoot $_.FullName })
foreach($relativePath in $configCodeFiles) {
	$sourceFile = Join-Path $repoRoot $relativePath.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
	if(Test-Path -LiteralPath $sourceFile -PathType Leaf) { [void]$sourceFiles.Add($relativePath) }
}

$reviewedConfigEntries = @(Get-ChildItem -LiteralPath $configRoot -Recurse -Force)
foreach($entry in $reviewedConfigEntries) { Assert-NoReparsePath $configRoot $entry.FullName }
$reviewedTemplates = @($reviewedConfigEntries | Where-Object { !$_.PSIsContainer } | Where-Object {
	$relative = Get-RelativePath $configRoot $_.FullName
	$privateOrTransient = $relative -match '(^|/)(webengine(?:\.qa\.local)?|admincp_auth|mercadopago\.secrets|register\.secrets|password_recovery)\.json$|\.lock$|\.tmp(?:\.|$)|\.log$|(^|/)\.env(?:\..*)?$'
	if($Preview -and $privateOrTransient) { return $false }
	$relative -eq 'webengine.json.default' -or ($relative -ne 'DISTRIBUTION_APPROVED.txt' -and $_.Extension -in @('.xml', '.json'))
})
if($reviewedTemplates.Count -lt 2) { throw 'La copia revisada no contiene suficientes plantillas XML/JSON.' }
foreach($template in $reviewedTemplates) {
	$relative = Get-RelativePath $configRoot $template.FullName
	Assert-NoReparsePath $configRoot $template.FullName
	if($relative -match '(^|/)(webengine(?:\.qa\.local)?|admincp_auth|mercadopago\.secrets|register\.secrets|password_recovery)\.json$|\.lock$|\.tmp(?:\.|$)|\.log$|(^|/)\.env') { throw 'La copia revisada contiene un archivo privado o temporal; no se empaqueta.' }
	if($template.Length -gt 1048576) { throw ('La plantilla revisada supera el límite de tamaño: ' + $relative) }
	if($template.Extension -eq '.xml') {
		$xmlSettings = [System.Xml.XmlReaderSettings]::new()
		$xmlSettings.DtdProcessing = [System.Xml.DtdProcessing]::Prohibit
		$xmlSettings.XmlResolver = $null
		$xmlDocument = [System.Xml.XmlDocument]::new()
		$xmlDocument.XmlResolver = $null
		$xmlReader = [System.Xml.XmlReader]::Create($template.FullName, $xmlSettings)
		try { $xmlDocument.Load($xmlReader) } finally { $xmlReader.Dispose() }
		$privateNodes = $xmlDocument.SelectNodes('//*')
		foreach($privateNode in $privateNodes) {
			if((Test-PrivateFieldName $privateNode.LocalName) -and ![string]::IsNullOrWhiteSpace($privateNode.InnerText)) { throw ('La plantilla XML revisada contiene un valor privado: ' + $relative) }
			foreach($attribute in $privateNode.Attributes) {
				if((Test-PrivateFieldName $attribute.LocalName) -and ![string]::IsNullOrWhiteSpace($attribute.Value)) { throw ('La plantilla XML revisada contiene un valor privado: ' + $relative) }
			}
		}
	} elseif($template.Extension -eq '.json') {
		try { $jsonDocument = Get-Content -LiteralPath $template.FullName -Raw | ConvertFrom-Json -ErrorAction Stop } catch { throw ('La plantilla JSON revisada no es válida: ' + $relative) }
		if($null -eq $jsonDocument -or $jsonDocument -is [string] -or $jsonDocument -is [ValueType]) { throw ('La plantilla JSON revisada debe contener un objeto o lista: ' + $relative) }
		if(Test-PrivateJsonFields $jsonDocument) { throw ('La plantilla JSON revisada contiene un campo privado con valor: ' + $relative) }
	}
}
$requiredConfigTemplates = @(& git -C $repoRoot ls-files includes/config | Where-Object {
	$_ -match '\.(xml|json)$' -and $_ -ne 'includes/config/webengine.json'
})
if($LASTEXITCODE -ne 0) { throw 'No se pudo verificar el inventario de plantillas de configuración.' }
$reviewedRelativePaths = @($reviewedTemplates | ForEach-Object { Get-RelativePath $configRoot $_.FullName })
foreach($trackedConfigPath in $requiredConfigTemplates) {
	$relative = $trackedConfigPath.Substring('includes/config/'.Length)
	if($reviewedRelativePaths -notcontains $relative) { throw ('Falta una plantilla de configuración revisada: ' + $relative) }
}
if($reviewedRelativePaths -notcontains 'webengine.json.default') { throw 'Falta webengine.json.default en la copia revisada.' }

$tempParent = (Resolve-Path -LiteralPath $env:TEMP).Path.TrimEnd('\', '/')
$tempRoot = [System.IO.Path]::GetFullPath((Join-Path $tempParent ('cms-release-' + [guid]::NewGuid().ToString('N'))))
if(!$tempRoot.StartsWith($tempParent + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'La ruta temporal queda fuera de su raíz autorizada.' }
$installStage = Join-Path $tempRoot 'install'
$updateStage = Join-Path $tempRoot 'update'
$utf8NoBom = [System.Text.UTF8Encoding]::new($false)

function Copy-PackageFile([string]$sourcePath, [string]$destinationRoot, [string]$relativePath) {
	if($sourcePath.StartsWith($repoRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) {
		Assert-NoReparsePath $repoRoot $sourcePath
	} elseif($sourcePath.StartsWith($configRoot + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) {
		Assert-NoReparsePath $configRoot $sourcePath
	} else {
		throw 'La fuente de paquete queda fuera de las raíces aprobadas.'
	}
	$destinationPath = Join-Path $destinationRoot $relativePath.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
	$destinationParent = Split-Path -Parent $destinationPath
	[void](New-Item -ItemType Directory -Path $destinationParent -Force)
	Copy-Item -LiteralPath $sourcePath -Destination $destinationPath -Force
}

function New-PackageManifest([string]$stagePath) {
	$lines = [System.Collections.Generic.List[string]]::new()
	$files = @(Get-ChildItem -LiteralPath $stagePath -File -Recurse -Force | Where-Object { $_.Name -ne 'MANIFEST.sha256' } | Sort-Object FullName)
	foreach($file in $files) {
		$relative = Get-RelativePath $stagePath $file.FullName
		$hash = (Get-FileHash -LiteralPath $file.FullName -Algorithm SHA256).Hash.ToLowerInvariant()
		$lines.Add($hash + '  ' + $relative)
	}
	[System.IO.File]::WriteAllLines((Join-Path $stagePath 'MANIFEST.sha256'), $lines, $utf8NoBom)
}

function New-DeterministicZip([string]$stagePath, [string]$zipPath) {
	$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
	try {
		$files = @(Get-ChildItem -LiteralPath $stagePath -File -Recurse -Force | Sort-Object FullName)
		foreach($file in $files) {
			$relative = Get-RelativePath $stagePath $file.FullName
			$entry = $zip.CreateEntry($relative, [System.IO.Compression.CompressionLevel]::Optimal)
			$entry.LastWriteTime = [DateTimeOffset]::new(1980, 1, 1, 0, 0, 0, [TimeSpan]::Zero)
			$inputStream = [System.IO.File]::OpenRead($file.FullName)
			$outputStream = $entry.Open()
			try { $inputStream.CopyTo($outputStream) } finally { $outputStream.Dispose(); $inputStream.Dispose() }
		}
	} finally { $zip.Dispose() }
}

try {
	[void](New-Item -ItemType Directory -Path $tempRoot)
	foreach($packageKind in @('install', 'update')) {
		$stagePath = if($packageKind -eq 'install') { $installStage } else { $updateStage }
		[void](New-Item -ItemType Directory -Path $stagePath)
		foreach($relativePath in ($sourceFiles | Sort-Object)) {
			if(!(Test-ReleasePath $relativePath $packageKind) -and !$activeVendorPaths.Contains($relativePath)) { continue }
			$sourceFile = Join-Path $repoRoot $relativePath.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
			Copy-PackageFile $sourceFile $stagePath $relativePath
		}
		foreach($relativePath in ($configCodeFiles | Sort-Object -Unique)) {
			$sourceFile = Join-Path $repoRoot $relativePath.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
			if(Test-Path -LiteralPath $sourceFile -PathType Leaf) { Copy-PackageFile $sourceFile $stagePath $relativePath }
		}
		if($packageKind -eq 'install') {
			foreach($template in $reviewedTemplates) {
				$relative = Get-RelativePath $configRoot $template.FullName
				Copy-PackageFile $template.FullName $stagePath ('includes/config/' + $relative)
			}
			$seedPath = Join-Path $stagePath 'includes/config/webengine.json'
			[System.IO.File]::WriteAllText($seedPath, "{`"webengine_cms_installed`":false}`n", $utf8NoBom)
		}
		if($Preview) {
			$previewNote = 'CANDIDATO PREVIEW - NO APROBADO PARA DISTRIBUCION' + [Environment]::NewLine + 'Version: ' + $Version + [Environment]::NewLine + 'Validar instalacion y actualizacion en un cPanel de pruebas antes de preparar la release.' + [Environment]::NewLine
			[System.IO.File]::WriteAllText((Join-Path $stagePath 'CANDIDATO_PREVIEW.txt'), $previewNote, $utf8NoBom)
		}
		New-PackageManifest $stagePath
	}

	[void](New-Item -ItemType Directory -Path $outputPath)
	$installZip = Join-Path $outputPath ('Open-source-Restructuring-v' + $Version + '-install.zip')
	$updateZip = Join-Path $outputPath ('Open-source-Restructuring-v' + $Version + '-update.zip')
	New-DeterministicZip $installStage $installZip
	New-DeterministicZip $updateStage $updateZip
	Copy-Item -LiteralPath (Join-Path $installStage 'MANIFEST.sha256') -Destination (Join-Path $outputPath 'MANIFEST-install.sha256')
	Copy-Item -LiteralPath (Join-Path $updateStage 'MANIFEST.sha256') -Destination (Join-Path $outputPath 'MANIFEST-update.sha256')
	$sumLines = @(
		((Get-FileHash -LiteralPath $installZip -Algorithm SHA256).Hash.ToLowerInvariant() + '  ' + (Split-Path -Leaf $installZip)),
		((Get-FileHash -LiteralPath $updateZip -Algorithm SHA256).Hash.ToLowerInvariant() + '  ' + (Split-Path -Leaf $updateZip)),
		((Get-FileHash -LiteralPath (Join-Path $outputPath 'MANIFEST-install.sha256') -Algorithm SHA256).Hash.ToLowerInvariant() + '  MANIFEST-install.sha256'),
		((Get-FileHash -LiteralPath (Join-Path $outputPath 'MANIFEST-update.sha256') -Algorithm SHA256).Hash.ToLowerInvariant() + '  MANIFEST-update.sha256')
	)
	[System.IO.File]::WriteAllLines((Join-Path $outputPath 'SHA256SUMS.txt'), $sumLines, $utf8NoBom)
	if($Preview) {
		Write-Output 'Candidato cPanel de prueba generado; no está aprobado para distribución.'
	} else {
		Write-Output 'Paquetes y manifiestos generados tras aprobar los gates de publicación.'
	}
} finally {
	if(Test-Path -LiteralPath $tempRoot) {
		$resolvedTempRoot = (Resolve-Path -LiteralPath $tempRoot).Path
		if($resolvedTempRoot -ne $tempRoot -or !$resolvedTempRoot.StartsWith($tempParent + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)) { throw 'La ruta temporal cambió; no se eliminará.' }
		Remove-Item -LiteralPath $resolvedTempRoot -Recurse -Force
	}
}
