$ErrorActionPreference = 'Stop'
$repoRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$tempParent = (Resolve-Path -LiteralPath $env:TEMP).Path.TrimEnd('\', '/')
$fixtureRoot = Join-Path $tempParent ('package-script-test-' + [guid]::NewGuid().ToString('N'))
$configRoot = Join-Path $fixtureRoot 'reviewed-config'
$outputRoot = Join-Path $fixtureRoot 'output'
$packageScriptSource = [System.IO.File]::ReadAllText((Join-Path $PSScriptRoot 'package-release.ps1'))
if($packageScriptSource -notmatch 'trackedRuntimeConfig -contains .includes/config/webengine[.]json.') { throw 'El empaquetador debe bloquear la configuración runtime aún versionada.' }

try {
	[void](New-Item -ItemType Directory -Path $configRoot)
	$configPaths = @(& git -C $repoRoot ls-files includes/config | Where-Object {
		($_ -match '\.(xml|json)$' -and $_ -ne 'includes/config/webengine.json') -or $_ -eq 'includes/config/webengine.json.default'
	})
	if($LASTEXITCODE -ne 0) { throw 'No se pudo obtener el inventario de configuración para el fixture.' }
	foreach($trackedPath in $configPaths) {
		$relative = $trackedPath.Substring('includes/config/'.Length)
		$fixturePath = Join-Path $configRoot $relative.Replace('/', [System.IO.Path]::DirectorySeparatorChar)
		[void](New-Item -ItemType Directory -Path (Split-Path -Parent $fixturePath) -Force)
		$fixtureContent = if($relative -eq 'modules/usercp.mypassword.xml') { '<config><change_password_email_verification>1</change_password_email_verification><change_password_request_timeout>900</change_password_request_timeout></config>' } elseif([System.IO.Path]::GetExtension($relative) -eq '.xml') { '<template />' } elseif($relative -eq 'webengine.json.default') { '{"website_origin":"https://example.test","SQL_PASSWORD_ENCRYPTION":"none","password_min_len":6,"password_max_len":10}' } else { '{}' }
		[System.IO.File]::WriteAllText($fixturePath, $fixtureContent, [System.Text.UTF8Encoding]::new($false))
	}
	[System.IO.File]::WriteAllText((Join-Path $configRoot 'DISTRIBUTION_APPROVED.txt'), 'CONFIGURATION_TEMPLATES_REVIEWED_FOR_DISTRIBUTION', [System.Text.UTF8Encoding]::new($false))
	$releaseApprovalPath = Join-Path $configRoot 'RELEASE_GATES_APPROVED.txt'
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=wrong', [System.Text.UTF8Encoding]::new($false))
	$releaseGateRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'release-gate-rejected-output') -Version 'test'
	} catch {
		if($_.Exception.Message -notmatch 'no corresponde a esta version') { throw }
		$releaseGateRejected = $true
	}
	if(!$releaseGateRejected) { throw 'El empaquetador acepto una aprobacion para otra version.' }
	Remove-Item -LiteralPath (Join-Path $configRoot 'DISTRIBUTION_APPROVED.txt'), $releaseApprovalPath -Force
	$privatePreviewFixture = Join-Path $configRoot 'register.secrets.json'
	[System.IO.File]::WriteAllText($privatePreviewFixture, '{}', [System.Text.UTF8Encoding]::new($false))
	$previewOutputRoot = Join-Path $fixtureRoot 'preview-output'
	& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory $previewOutputRoot -Version '0.00-cpanel-preview' -Preview
	if($LASTEXITCODE -ne 0) { throw 'El empaquetador devolvio un error al generar el candidato de prueba.' }
	$previewInstallZip = Join-Path $previewOutputRoot 'Open-source-Restructuring-v0.00-cpanel-preview-install.zip'
	$previewUpdateZip = Join-Path $previewOutputRoot 'Open-source-Restructuring-v0.00-cpanel-preview-update.zip'
	$previewInstallExpanded = Join-Path $fixtureRoot 'expanded-preview-install'
	$previewUpdateExpanded = Join-Path $fixtureRoot 'expanded-preview-update'
	[System.IO.Compression.ZipFile]::ExtractToDirectory($previewInstallZip, $previewInstallExpanded)
	[System.IO.Compression.ZipFile]::ExtractToDirectory($previewUpdateZip, $previewUpdateExpanded)
	foreach($previewRoot in @($previewInstallExpanded, $previewUpdateExpanded)) {
		$previewMarkerPath = Join-Path $previewRoot 'CANDIDATO_PREVIEW.txt'
		if(!(Test-Path -LiteralPath $previewMarkerPath -PathType Leaf)) { throw 'Un ZIP candidato no indica que está pendiente de aprobación de distribución.' }
		$previewMarker = [System.IO.File]::ReadAllText($previewMarkerPath)
		if($previewMarker -notmatch 'NO APROBADO PARA DISTRIBUCION' -or $previewMarker -notmatch '0[.]00-cpanel-preview') { throw 'El marcador del candidato no identifica su estado de prueba y versión.' }
		if(Test-Path -LiteralPath (Join-Path $previewRoot 'includes/config/register.secrets.json')) { throw 'El candidato de prueba incluye una ruta de configuración privada.' }
	}
	Remove-Item -LiteralPath $privatePreviewFixture -Force
	$previewVersionRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'preview-version-rejected-output') -Version 'test' -Preview
	} catch {
		if($_.Exception.Message -notmatch 'versión marcada') { throw }
		$previewVersionRejected = $true
	}
	if(!$previewVersionRejected) { throw 'El empaquetador acepto un candidato sin etiqueta de preview.' }
	[System.IO.File]::WriteAllText((Join-Path $configRoot 'DISTRIBUTION_APPROVED.txt'), 'CONFIGURATION_TEMPLATES_REVIEWED_FOR_DISTRIBUTION', [System.Text.UTF8Encoding]::new($false))
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=test', [System.Text.UTF8Encoding]::new($false))
	$configOverlapRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $configRoot 'package-output') -Version 'test'
	} catch {
		if($_.Exception.Message -notmatch 'carpetas separadas') { throw }
		$configOverlapRejected = $true
	}
	if(!$configOverlapRejected) { throw 'El empaquetador acepto una salida dentro de la configuración revisada.' }

	& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory $outputRoot -Version 'test'
	if($LASTEXITCODE -ne 0) { throw 'El empaquetador devolvió un error.' }
	$installZip = Join-Path $outputRoot 'Open-source-Restructuring-vtest-install.zip'
	$updateZip = Join-Path $outputRoot 'Open-source-Restructuring-vtest-update.zip'
	$installExpanded = Join-Path $fixtureRoot 'expanded-install'
	$updateExpanded = Join-Path $fixtureRoot 'expanded-update'
	[System.IO.Compression.ZipFile]::ExtractToDirectory($installZip, $installExpanded)
	[System.IO.Compression.ZipFile]::ExtractToDirectory($updateZip, $updateExpanded)
	if((Test-Path -LiteralPath (Join-Path $installExpanded 'CANDIDATO_PREVIEW.txt')) -or (Test-Path -LiteralPath (Join-Path $updateExpanded 'CANDIDATO_PREVIEW.txt'))) { throw 'Un ZIP de release contiene el marcador de candidato de prueba.' }
	$expectedDistributionFiles = @(
		'Open-source-Restructuring-vtest-install.zip',
		'Open-source-Restructuring-vtest-update.zip',
		'MANIFEST-install.sha256',
		'MANIFEST-update.sha256'
	)
	$distributionSumsPath = Join-Path $outputRoot 'SHA256SUMS.txt'
	if(!(Test-Path -LiteralPath $distributionSumsPath -PathType Leaf)) { throw 'Falta SHA256SUMS.txt en la salida de distribucion.' }
	$distributionSumLines = @(Get-Content -LiteralPath $distributionSumsPath)
	if($distributionSumLines.Count -ne $expectedDistributionFiles.Count) { throw 'SHA256SUMS.txt no contiene exactamente los cuatro artefactos esperados.' }
	$verifiedDistributionFiles = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::Ordinal)
	foreach($line in $distributionSumLines) {
		$parts = $line -split '  ', 2
		if($parts.Count -ne 2 -or $parts[0] -notmatch '\A[a-f0-9]{64}\z' -or $parts[1] -notin $expectedDistributionFiles -or !$verifiedDistributionFiles.Add($parts[1])) {
			throw 'SHA256SUMS.txt contiene una entrada inválida, inesperada o duplicada.'
		}
		$artifactPath = Join-Path $outputRoot $parts[1]
		if(!(Test-Path -LiteralPath $artifactPath -PathType Leaf)) { throw ('Falta el artefacto enumerado en SHA256SUMS.txt: ' + $parts[1]) }
		$actualHash = (Get-FileHash -LiteralPath $artifactPath -Algorithm SHA256).Hash.ToLowerInvariant()
		if($actualHash -ne $parts[0]) { throw ('El hash de distribucion no coincide: ' + $parts[1]) }
	}
	if($verifiedDistributionFiles.Count -ne $expectedDistributionFiles.Count) { throw 'SHA256SUMS.txt omite uno o más artefactos.' }
	$manifestPairs = @(
		[pscustomobject]@{ Published = 'MANIFEST-install.sha256'; Embedded = (Join-Path $installExpanded 'MANIFEST.sha256') },
		[pscustomobject]@{ Published = 'MANIFEST-update.sha256'; Embedded = (Join-Path $updateExpanded 'MANIFEST.sha256') }
	)
	foreach($manifestPair in $manifestPairs) {
		$publishedManifest = Join-Path $outputRoot $manifestPair.Published
		$embeddedManifest = $manifestPair.Embedded
		$publishedHash = (Get-FileHash -LiteralPath $publishedManifest -Algorithm SHA256).Hash
		$embeddedHash = (Get-FileHash -LiteralPath $embeddedManifest -Algorithm SHA256).Hash
		if($publishedHash -ne $embeddedHash) { throw ('El manifiesto publicado no coincide con el incluido en el ZIP: ' + $manifestPair.Published) }
	}

	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		foreach($line in Get-Content -LiteralPath (Join-Path $expandedRoot 'MANIFEST.sha256')) {
			$parts = $line -split '  ', 2
			$actual = (Get-FileHash -LiteralPath (Join-Path $expandedRoot $parts[1]) -Algorithm SHA256).Hash.ToLowerInvariant()
			if($actual -ne $parts[0]) { throw 'El manifiesto interno no coincide.' }
		}
	}

	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/config/webengine.json'))) { throw 'Falta el seed de instalación.' }
	if(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/config/webengine.json')) { throw 'El ZIP de actualización incluye configuración runtime.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'api/mercadopago/vendor/autoload.php'))) { throw 'Falta vendor en el ZIP de instalación.' }
	$sourceComposerLock = Get-Content -LiteralPath (Join-Path $repoRoot 'api/mercadopago/composer.lock') -Raw | ConvertFrom-Json
	$sourceLockedMercadoPago = @($sourceComposerLock.packages | Where-Object { $_.name -eq 'mercadopago/dx-php' })
	if($sourceLockedMercadoPago.Count -ne 1) { throw 'El lockfile fuente no fija exactamente una versión del SDK Mercado Pago.' }
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'api/mercadopago/vendor/mercadopago/dx-php/src/MercadoPago/Client/Preference/PreferenceClient.php'))) { throw 'Falta PreferenceClient v3 en un ZIP de distribución.' }
		if(Test-Path -LiteralPath (Join-Path $expandedRoot 'api/mercadopago/vendor/doctrine')) { throw 'El ZIP incluye paquetes vendor que no están instalados según composer.lock.' }
		$installedPackagesPath = Join-Path $expandedRoot 'api/mercadopago/vendor/composer/installed.json'
		if(!(Test-Path -LiteralPath $installedPackagesPath)) { throw 'Falta el inventario de dependencias instaladas en un ZIP.' }
		$installedPackages = Get-Content -LiteralPath $installedPackagesPath -Raw | ConvertFrom-Json
		$installedMercadoPago = @($installedPackages.packages | Where-Object { $_.name -eq 'mercadopago/dx-php' })
		if($installedMercadoPago.Count -ne 1 -or $sourceLockedMercadoPago[0].version -ne $installedMercadoPago[0].version) { throw 'El SDK Mercado Pago empaquetado no coincide con la versión fijada en composer.lock.' }
	}
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'admincp/ajax/save_translation.php'))) { throw 'El ZIP de instalación no incluye save_translation.php.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'admincp/ajax/save_translation.php'))) { throw 'El ZIP de actualización no incluye save_translation.php.' }
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'api/guideimage.php'))) { throw 'Falta el endpoint seguro para imagenes de guias en un ZIP.' }
		$guideModule = Get-Content -LiteralPath (Join-Path $expandedRoot 'modules/guides.php') -Raw
		if($guideModule -notmatch 'guideimage[.]php[?]file=') { throw 'El modulo de guias no enruta las imagenes privadas al endpoint empaquetado.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.guidehtml.php')) -or $guideModule -notmatch 'GuideHtml::sanitize') { throw 'Falta el filtrado de HTML enriquecido de guias en un ZIP.' }
		$giftCodeClass = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.giftcode.php') -Raw
		if($giftCodeClass -notmatch 'beginTransaction\(' -or $giftCodeClass -notmatch 'UPDLOCK, HOLDLOCK' -or $giftCodeClass -notmatch 'rollBack\(' -or $giftCodeClass -notmatch 'commit\(') { throw 'El ZIP no incluye la reserva y transaccion atomica de canjes GiftCode.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.publiccontactlink.php'))) { throw 'Falta la validacion de enlaces de contacto en un ZIP.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.registrationverification.php'))) { throw 'Falta el validador de enlaces de registro en un ZIP.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.mercadopagosecrets.php'))) { throw 'Falta el almacén privado de Mercado Pago en un ZIP.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.installerpaths.php'))) { throw 'Falta la contención de rutas del instalador en un ZIP.' }
		$cpanelCronApi = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/classes/class.cpanelcronapi.php') -Raw
		if($cpanelCronApi -notmatch 'acquireSetupLock\(' -or $cpanelCronApi -notmatch 'LOCK_EX \| LOCK_NB') { throw 'El ZIP no serializa la configuración automática de Cron en cPanel.' }
		$paymentMigration = Get-Content -LiteralPath (Join-Path $expandedRoot 'admincp/modules/payment_migration.php') -Raw
		if($paymentMigration -notmatch 'hasPaymentLedgerSchema\(\$database\)' -or $paymentMigration -notmatch 'hasMercadoPagoTransactionColumns\(\$database\)' -or $paymentMigration -notmatch 'hasMercadoPagoTransactionsSchema\(\$database\)' -or $paymentMigration -notmatch '/install/sql/WEBENGINE_PAYMENT_CREDIT_LEDGER[.]sql' -or $paymentMigration -notmatch '/install/sql/WEBENGINE_MERCADOPAGO_TRANSACTIONS[.]sql') { throw 'El ZIP no valida los esquemas de pagos con el SQL de instalacion compartido.' }
	}
	$installerStep1 = Get-Content -LiteralPath (Join-Path $installExpanded 'install/install_step_1.php') -Raw
	$installerPathsClass = Get-Content -LiteralPath (Join-Path $installExpanded 'includes/classes/class.installerpaths.php') -Raw
	if($installerStep1 -notmatch 'hasSafePrivateDirectoryPermissions\(__PATH_CONFIGS__\)' -or $installerPathsClass -notmatch 'function hasSafePrivateDirectoryPermissions') { throw 'El ZIP de instalacion no comprueba permisos privados en el directorio de configuracion.' }
	if($installerStep1 -notmatch 'Verificar en servidor' -or $installerStep1 -notmatch 'el acceso HTTP efectivo no se confirma') { throw 'El ZIP presenta las reglas .htaccess como protección HTTP ya comprobada.' }
	$installerStep3 = Get-Content -LiteralPath (Join-Path $installExpanded 'install/install_step_3.php') -Raw
	if($installerStep3 -notmatch 'uniqueDatabaseNames\(' -or $installerStep3 -notmatch 'foreach\(\$ledgerDatabaseNames as \$ledgerDatabaseName\)' -or $installerStep3 -notmatch 'hasPaymentLedgerSchema\(\$ledgerDatabase\)' -or $installerStep3 -notmatch 'foreach\(\$ledgerDatabaseNames as \$paymentDatabaseName\)' -or $installerStep3 -notmatch 'hasMercadoPagoTransactionsSchema\(\$paymentDatabase\)') { throw 'El ZIP de instalacion no verifica ledger e historial de Mercado Pago en cada base configurada.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/classes/class.registersecrets.php'))) { throw 'El ZIP de instalación no incluye almacenamiento privado de reCAPTCHA.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/classes/class.registersecrets.php'))) { throw 'El ZIP de actualización no incluye almacenamiento privado de reCAPTCHA.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/classes/class.passwordrecovery.php'))) { throw 'El ZIP de instalación no incluye tokens privados de recuperación.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/classes/class.passwordrecovery.php'))) { throw 'El ZIP de actualización no incluye tokens privados de recuperación.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/config/trusted_proxies.json.example'))) { throw 'Falta la plantilla de proxies confiables en el ZIP de instalacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/config/trusted_proxies.json.example'))) { throw 'Falta la plantilla de proxies confiables en el ZIP de actualizacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/classes/class.installerstate.php'))) { throw 'Falta el control de estado del instalador en el ZIP de instalacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/classes/class.installerstate.php'))) { throw 'Falta el control de estado del instalador en el ZIP de actualizacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'includes/classes/class.installerdatabase.php'))) { throw 'Falta la validacion del driver SQL seleccionado en el ZIP de instalacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'includes/classes/class.installerdatabase.php'))) { throw 'Falta la validacion del driver SQL seleccionado en el ZIP de actualizacion.' }
	if(!(Test-Path -LiteralPath (Join-Path $installExpanded 'guides/.htaccess'))) { throw 'El ZIP de instalación no protege los JSON y temporales de guías.' }
	if(!(Test-Path -LiteralPath (Join-Path $updateExpanded 'guides/.htaccess'))) { throw 'El ZIP de actualización no protege los JSON y temporales de guías.' }
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		$includesAccessRules = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/.htaccess') -Raw
		if($includesAccessRules -notmatch 'Require all denied' -or $includesAccessRules -notmatch 'Deny from all') { throw 'Faltan reglas para bloquear HTTP a includes/ en Apache 2.2/2.4.' }
		$guideUploadAccessRules = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/uploads/guides/.htaccess') -Raw
		if($guideUploadAccessRules -match 'Require all granted' -or $guideUploadAccessRules -match 'Allow from all' -or $guideUploadAccessRules -notmatch 'Require all denied' -or $guideUploadAccessRules -notmatch 'Deny from all') { throw 'Las subidas privadas de guias deben permanecer bloqueadas por HTTP.' }
		$guideAccessRules = Get-Content -LiteralPath (Join-Path $expandedRoot 'guides/.htaccess') -Raw
		if($guideAccessRules -notmatch 'FilesMatch.*json' -or $guideAccessRules -notmatch 'Deny from all' -or $guideAccessRules -notmatch 'Require all denied') { throw 'Faltan reglas de Apache 2.2/2.4 para bloquear los datos de guías.' }
	}
	$privateConfigFixture = Join-Path $configRoot 'register.secrets.json'
	[System.IO.File]::WriteAllText($privateConfigFixture, '{}', [System.Text.UTF8Encoding]::new($false))
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=test-private', [System.Text.UTF8Encoding]::new($false))
	$privateConfigRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'private-rejected-output') -Version 'test-private'
	} catch {
		if($_.Exception.Message -notmatch 'archivo privado o temporal') { throw }
		$privateConfigRejected = $true
	} finally {
		if(Test-Path -LiteralPath $privateConfigFixture) { Remove-Item -LiteralPath $privateConfigFixture -Force }
	}
	if(!$privateConfigRejected) { throw 'El empaquetador acepto un JSON privado sintetico.' }
	$registerTemplateFixture = Join-Path $configRoot 'modules/register.xml'
	[System.IO.File]::WriteAllText($registerTemplateFixture, '<config><register_recaptcha_secret_key>synthetic-only</register_recaptcha_secret_key></config>', [System.Text.UTF8Encoding]::new($false))
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=test-xml-secret', [System.Text.UTF8Encoding]::new($false))
	$xmlSecretRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'xml-secret-rejected-output') -Version 'test-xml-secret'
	} catch {
		if($_.Exception.Message -notmatch 'valor privado') { throw }
		$xmlSecretRejected = $true
	} finally {
		[System.IO.File]::WriteAllText($registerTemplateFixture, '<template />', [System.Text.UTF8Encoding]::new($false))
	}
	if(!$xmlSecretRejected) { throw 'El empaquetador acepto un secreto XML sintetico.' }
	$jsonSecretFixture = Join-Path $configRoot 'modules/paypal.json'
	[System.IO.File]::WriteAllText($jsonSecretFixture, '{"paypal_client_secret":"synthetic-only"}', [System.Text.UTF8Encoding]::new($false))
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=test-json-secret', [System.Text.UTF8Encoding]::new($false))
	$jsonSecretRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'json-secret-rejected-output') -Version 'test-json-secret'
	} catch {
		if($_.Exception.Message -notmatch 'campo privado con valor') { throw }
		$jsonSecretRejected = $true
	} finally {
		if(Test-Path -LiteralPath $jsonSecretFixture) { Remove-Item -LiteralPath $jsonSecretFixture -Force }
	}
	if(!$jsonSecretRejected) { throw 'El empaquetador acepto un secreto JSON sintetico.' }
	$junctionTarget = Join-Path $fixtureRoot 'external-config-target'
	$junctionPath = Join-Path $configRoot 'linked-templates'
	[void](New-Item -ItemType Directory -Path $junctionTarget)
	[void](New-Item -ItemType Junction -Path $junctionPath -Target $junctionTarget)
	[System.IO.File]::WriteAllText($releaseApprovalPath, 'RELEASE_GATES_APPROVED_FOR_VERSION=test-junction', [System.Text.UTF8Encoding]::new($false))
	$junctionRejected = $false
	try {
		& (Join-Path $PSScriptRoot 'package-release.ps1') -ReviewedConfigDirectory $configRoot -OutputDirectory (Join-Path $fixtureRoot 'junction-rejected-output') -Version 'test-junction'
	} catch {
		if($_.Exception.Message -notmatch 'enlace o junction no permitido') { throw }
		$junctionRejected = $true
	} finally {
		if(Test-Path -LiteralPath $junctionPath) { Remove-Item -LiteralPath $junctionPath -Force }
	}
	if(!$junctionRejected) { throw 'El empaquetador acepto un junction en la copia de configuracion revisada.' }
	$packagedUploads = @(Get-ChildItem -LiteralPath (Join-Path $installExpanded 'includes/uploads') -File -Recurse -Force -ErrorAction SilentlyContinue | Where-Object { $_.Name -ne '.htaccess' })
	if($packagedUploads.Count -gt 0) { throw 'El ZIP incluye uploads del checkout.' }
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		if(Test-Path -LiteralPath (Join-Path $expandedRoot 'AGENTS.md')) { throw 'El ZIP incluye reglas internas de agentes.' }
		if((Test-Path -LiteralPath (Join-Path $expandedRoot 'GOAL_AVANCE_15H_2026-12-28.txt')) -or (Test-Path -LiteralPath (Join-Path $expandedRoot 'RESUMEN_TRABAJO_15H_2026-12-28.txt'))) { throw 'El ZIP incluye registros internos de avance.' }
		$paymentResourceRulesPath = Join-Path $expandedRoot 'api/mercadopago/resource/.htaccess'
		$paymentClassRulesPath = Join-Path $expandedRoot 'api/mercadopago/resource/class/.htaccess'
		if(!(Test-Path -LiteralPath $paymentResourceRulesPath) -or !(Test-Path -LiteralPath $paymentClassRulesPath)) { throw 'Faltan reglas HTTP para los logs o la biblioteca interna de Mercado Pago.' }
		$paymentResourceRules = Get-Content -LiteralPath $paymentResourceRulesPath -Raw
		$paymentClassRules = Get-Content -LiteralPath $paymentClassRulesPath -Raw
		if(!$paymentResourceRules.Contains('<FilesMatch "\.log$">') -or !$paymentResourceRules.Contains('Require all denied') -or !$paymentResourceRules.Contains('Deny from all')) { throw 'El ZIP no deniega logs heredados de Mercado Pago en Apache 2.4 y 2.2.' }
		if(!$paymentClassRules.Contains('Require all denied') -or !$paymentClassRules.Contains('Deny from all')) { throw 'El ZIP no deniega el acceso HTTP directo a la biblioteca de Mercado Pago.' }
		$readmeContent = Get-Content -LiteralPath (Join-Path $expandedRoot 'README.md') -Raw
		if($readmeContent -notmatch 'docs/INFORME_PRUEBAS[.]md') { throw 'El README debe enlazar el informe público de pruebas incluido.' }
		$testReportPath = Join-Path $expandedRoot 'docs/INFORME_PRUEBAS.md'
		if(!(Test-Path -LiteralPath $testReportPath)) { throw 'Falta el informe público de pruebas en un ZIP.' }
		$testReport = Get-Content -LiteralPath $testReportPath -Raw
		if($testReport -match '127\.0\.0\.1|localhost(:\d+)?|C:\\xampp|D:\\Webfullstack|artifacts/opensource-cms-local|runtime-php86|8086') { throw 'El informe público incluye detalles del entorno interno.' }
		$authFunctions = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/functions.php') -Raw
		if($authFunctions -notmatch 'function isAdmincpAuthenticated\(') { throw 'El ZIP no incluye el guard de sesión AdminCP.' }
		if($expandedRoot -eq $installExpanded) {
			$installerStep2 = Get-Content -LiteralPath (Join-Path $expandedRoot 'install/install_step_2.php') -Raw
			$installerLoader = Get-Content -LiteralPath (Join-Path $expandedRoot 'install/loader.php') -Raw
			$installerStep3 = Get-Content -LiteralPath (Join-Path $expandedRoot 'install/install_step_3.php') -Raw
			$installerStep5 = Get-Content -LiteralPath (Join-Path $expandedRoot 'install/install_step_5.php') -Raw
			if(
				$installerStep2 -notmatch 'install_step_2_qa_local_submit' -or
				$installerStep2 -notmatch 'webengineIsWindowsIntegratedAuthEnabled\(\$webengineInstallConfig\)' -or
				$installerLoader -notmatch 'WebEngineRuntimeConfig::selectedPath' -or
				$installerStep3 -notmatch 'install_sql_integrated_auth' -or
				$installerStep5 -notmatch 'SQL_WINDOWS_INTEGRATED_AUTH'
			) { throw 'El ZIP de instalación no conserva el flujo SQL de hosting y la ruta WIA QA aislada del instalador.' }
		}
		$compatibilityDocPath = Join-Path $expandedRoot 'docs/COMPATIBILIDAD_PHP.md'
		if(!(Test-Path -LiteralPath $compatibilityDocPath)) { throw 'Falta la guía pública de compatibilidad PHP en un ZIP.' }
		$compatibilityDoc = Get-Content -LiteralPath $compatibilityDocPath -Raw
		if($compatibilityDoc -match '127\.0\.0\.1:8086|C:\\xampp|INFORME_PRUEBAS') { throw 'La guía pública de compatibilidad incluye detalles del entorno interno.' }
	}
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		if(Test-Path -LiteralPath (Join-Path $expandedRoot 'docs/INCIDENTE_XAMPP_2026-12-27.md')) { throw 'El ZIP incluye el incidente interno.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'install/sql/WEBENGINE_PAYMENT_CREDIT_LEDGER.sql'))) { throw 'Falta SQL de ledger en un ZIP de distribucion.' }
		if(!(Test-Path -LiteralPath (Join-Path $expandedRoot 'install/sql/WEBENGINE_MERCADOPAGO_TRANSACTIONS.sql'))) { throw 'Falta SQL de historial de Mercado Pago en un ZIP de distribucion.' }
	}
	foreach($expandedRoot in @($installExpanded, $updateExpanded)) {
		$publicOriginClassPath = Join-Path $expandedRoot 'includes/classes/class.publicorigin.php'
		if(!(Test-Path -LiteralPath $publicOriginClassPath)) { throw 'Falta el validador del origen publico en un ZIP.' }
		$publicOriginClass = Get-Content -LiteralPath $publicOriginClassPath -Raw
		if($publicOriginClass -notmatch 'function fromConfigFile' -or $publicOriginClass -notmatch 'function configuredBaseUrl') { throw 'El ZIP no empaqueta la lectura y validacion del origen canonico.' }
		$webengineBootstrap = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/webengine.php') -Raw
		$ajaxBootstrap = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/ajax_bootstrap.php') -Raw
		if($webengineBootstrap -match 'SERVER_PROTOCOL\s*\.\s*HTTP_HOST' -or $ajaxBootstrap -match 'SERVER_PROTOCOL\s*\.\s*HTTP_HOST') { throw 'Un bootstrap reconstruye la URL publica desde HTTP_HOST.' }
		foreach($bootstrapSource in @($webengineBootstrap, $ajaxBootstrap)) {
			$transportPosition = $bootstrapSource.IndexOf('WebEnginePublicOrigin::requiresHttps(', [System.StringComparison]::Ordinal)
			$sessionStartPosition = $bootstrapSource.IndexOf('webengineStartSession();', [System.StringComparison]::Ordinal)
			if($transportPosition -lt 0 -or $sessionStartPosition -lt 0 -or $transportPosition -ge $sessionStartPosition) { throw 'Un ZIP no aplica la política HTTPS antes de iniciar la sesión.' }
		}
		$cronScript = Get-Content -LiteralPath (Join-Path $expandedRoot 'api/cron.php') -Raw
		if($cronScript.Contains('$_GET[''key'']')) { throw 'El ZIP todavía acepta la clave del cron en la URL.' }
		$legacyCronScript = Get-Content -LiteralPath (Join-Path $expandedRoot 'includes/cron/cron.php') -Raw
		$legacyCronGuard = $legacyCronScript.IndexOf("if(PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg')", [System.StringComparison]::Ordinal)
		$legacyCronLoad = $legacyCronScript.IndexOf("webengine.php", [System.StringComparison]::Ordinal)
		if($legacyCronGuard -lt 0 -or $legacyCronLoad -lt 0 -or $legacyCronGuard -ge $legacyCronLoad) { throw 'El cron heredado debe bloquear HTTP antes de cargar WebEngine.' }
		$emptyByDefaultTables = @('WEBENGINE_FLA', 'WEBENGINE_CREDITS_LOGS', 'WEBENGINE_GIFT_CODE', 'WEBENGINE_GIFT_CODE_LOGS')
		foreach($tableName in $emptyByDefaultTables) {
			$sqlPath = Join-Path $expandedRoot ('install/sql/' + $tableName + '.sql')
			$sqlScript = Get-Content -LiteralPath $sqlPath -Raw
			if($sqlScript -match ('(?im)^\s*INSERT\s+(?:INTO\s+)?\[dbo\]\.\[' + [regex]::Escape($tableName) + '\]')) { throw ('El ZIP incluye filas precargadas en una tabla de historial o códigos: ' + $tableName) }
		}
	}
	$installerFinalStep = Get-Content -LiteralPath (Join-Path $installExpanded 'install/install_step_5.php') -Raw
	if($installerFinalStep -notmatch 'install_website_origin' -or $installerFinalStep -notmatch '\[.website_origin.\]') { throw 'El instalador no solicita y guarda el origen canonico.' }
	$defaultConfigPath = Join-Path $installExpanded 'includes/config/webengine.json.default'
	if(!(Test-Path -LiteralPath $defaultConfigPath)) { throw 'Falta la configuracion predeterminada en el ZIP de instalacion.' }
	$defaultConfig = Get-Content -LiteralPath $defaultConfigPath -Raw
	if($defaultConfig -notmatch '"website_origin"') { throw 'La configuracion predeterminada no declara website_origin.' }
	if(Test-Path -LiteralPath (Join-Path $updateExpanded 'install/install.php')) { throw 'El ZIP de actualizacion incluye la interfaz de instalacion.' }
	Write-Output 'Fixture sintetico aprobado: ZIP, hashes, dependencias, SQL, exclusiones y secretos XML/JSON verificados.'
} finally {
	if(Test-Path -LiteralPath $fixtureRoot) {
		$resolvedFixture = (Resolve-Path -LiteralPath $fixtureRoot).Path
		$allowedPrefix = $tempParent + [System.IO.Path]::DirectorySeparatorChar
		if(!$resolvedFixture.StartsWith($allowedPrefix, [System.StringComparison]::OrdinalIgnoreCase) -or !(Split-Path -Leaf $resolvedFixture).StartsWith('package-script-test-')) { throw 'Cambió la ruta del fixture; no se elimina.' }
		[System.IO.Directory]::Delete($resolvedFixture, $true)
	}
}
