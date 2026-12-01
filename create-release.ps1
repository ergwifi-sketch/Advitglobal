$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$themeRoot = Join-Path $repoRoot 'advit-theme'
$pluginRoot = Join-Path $repoRoot 'advit-education-management'
$stageRoot = Join-Path ([IO.Path]::GetTempPath()) ('advit-release-' + [guid]::NewGuid().ToString('N'))

function Get-RequiredVersion {
	param(
		[string] $Path,
		[string] $Pattern,
		[string] $Label
	)

	$content = Get-Content -LiteralPath $Path -Raw
	if ($content -notmatch $Pattern) {
		throw "Could not read the $Label version from $Path."
	}
	return $Matches[1]
}

function Assert-ZipEntries {
	param(
		[string] $Path,
		[string[]] $RequiredEntries
	)

	$archive = [System.IO.Compression.ZipFile]::OpenRead($Path)
	try {
		$entries = @($archive.Entries | ForEach-Object { $_.FullName.Replace('\', '/') })
		foreach ($requiredEntry in $RequiredEntries) {
			if ($entries -notcontains $requiredEntry) {
				throw "Archive '$Path' is missing required entry '$requiredEntry'."
			}
		}
	}
	finally {
		$archive.Dispose()
	}
}

$themeHeaderVersion = Get-RequiredVersion (Join-Path $themeRoot 'style.css') '(?m)^Version:\s*(\S+)' 'theme header'
$themeCodeVersion = Get-RequiredVersion (Join-Path $themeRoot 'functions.php') "define\(\s*'ADVIT_THEME_VERSION',\s*'([^']+)'" 'theme constant'
$pluginHeaderVersion = Get-RequiredVersion (Join-Path $pluginRoot 'advit-education-management.php') '(?m)^\s*\*\s*Version:\s*(\S+)' 'plugin header'
$pluginCodeVersion = Get-RequiredVersion (Join-Path $pluginRoot 'advit-education-management.php') "define\(\s*'ADVIT_EMS_VERSION',\s*'([^']+)'" 'plugin constant'

if ($themeHeaderVersion -ne $themeCodeVersion) {
	throw "Theme header version ($themeHeaderVersion) does not match its code version ($themeCodeVersion)."
}
if ($pluginHeaderVersion -ne $pluginCodeVersion) {
	throw "Plugin header version ($pluginHeaderVersion) does not match its code version ($pluginCodeVersion)."
}

$themeZipName = "advit-theme-$themeHeaderVersion.zip"
$pluginZipName = "advit-education-management-$pluginHeaderVersion.zip"
$sourceZipName = "advit-global-education-source-$themeHeaderVersion.zip"
$themeZipStage = Join-Path $stageRoot $themeZipName
$pluginZipStage = Join-Path $stageRoot $pluginZipName
$sourceZipStage = Join-Path $stageRoot $sourceZipName

$sourcePaths = @(
	$themeRoot,
	$pluginRoot,
	(Join-Path $repoRoot 'README.md'),
	(Join-Path $repoRoot 'ARCHITECTURE.md')
)
foreach ($sourcePath in $sourcePaths) {
	if (-not (Test-Path -LiteralPath $sourcePath)) {
		throw "Required source path is missing: $sourcePath"
	}
}

New-Item -ItemType Directory -Path $stageRoot | Out-Null
try {
	Add-Type -AssemblyName System.IO.Compression.FileSystem

	Compress-Archive -Path $themeRoot -DestinationPath $themeZipStage -CompressionLevel Optimal
	Compress-Archive -Path $pluginRoot -DestinationPath $pluginZipStage -CompressionLevel Optimal
	Compress-Archive -Path $sourcePaths -DestinationPath $sourceZipStage -CompressionLevel Optimal

	Assert-ZipEntries $themeZipStage @('advit-theme/style.css', 'advit-theme/functions.php')
	Assert-ZipEntries $pluginZipStage @('advit-education-management/advit-education-management.php')
	Assert-ZipEntries $sourceZipStage @(
		'advit-theme/style.css',
		'advit-education-management/advit-education-management.php',
		'README.md',
		'ARCHITECTURE.md'
	)

	$archivesToPublish = @(
		@{ Source = $themeZipStage; Name = $themeZipName },
		@{ Source = $pluginZipStage; Name = $pluginZipName },
		@{ Source = $sourceZipStage; Name = $sourceZipName }
	)
	foreach ($archive in $archivesToPublish) {
		Copy-Item -LiteralPath $archive.Source -Destination (Join-Path $repoRoot $archive.Name) -Force
	}

	$managedArchivePattern = '^advit-(education-management|theme|global-education-source)-\d+\.\d+\.\d+\.zip$'
	$keepNames = @($archivesToPublish | ForEach-Object { $_.Name })
	$archiveDirectories = @($repoRoot, (Join-Path $repoRoot 'dist'))
	foreach ($directory in $archiveDirectories) {
		if (-not (Test-Path -LiteralPath $directory -PathType Container)) {
			continue
		}

		Get-ChildItem -LiteralPath $directory -File |
			Where-Object { $_.Name -match $managedArchivePattern -and $keepNames -notcontains $_.Name } |
			ForEach-Object { Remove-Item -LiteralPath $_.FullName -Force }
	}

	Write-Host 'Release archives created and verified:'
	foreach ($archive in $archivesToPublish) {
		Write-Host ('  ' + (Join-Path $repoRoot $archive.Name))
	}
}
finally {
	if (Test-Path -LiteralPath $stageRoot -PathType Container) {
		Remove-Item -LiteralPath $stageRoot -Recurse -Force
	}
}
