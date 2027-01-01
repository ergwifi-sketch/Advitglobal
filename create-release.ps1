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

function Update-PatchVersion {
	param(
		[string] $Path,
		[string] $Pattern,
		[string] $Label
	)

	$content = Get-Content -LiteralPath $Path -Raw
	$match = [regex]::Match($content, $Pattern)
	if (-not $match.Success) {
		throw "Could not read the $Label version from $Path."
	}

	$currentVersion = [version] $match.Groups[1].Value
	$versionParts = $currentVersion.ToString(3).Split('.')
	$versionParts[2] = ([int] $versionParts[2] + 1).ToString()
	$newVersion = $versionParts -join '.'
	$updatedText = $match.Value.Replace($match.Groups[1].Value, $newVersion)
	$content = $content.Remove($match.Index, $match.Length).Insert($match.Index, $updatedText)
	Set-Content -LiteralPath $Path -Value $content -NoNewline

	Write-Host ("Bumped $Label version: $($currentVersion.ToString(3)) -> $newVersion")
}

function Assert-ZipEntries {
	param(
		[string] $Path,
		[string[]] $RequiredEntries
	)

	$archive = [System.IO.Compression.ZipFile]::OpenRead($Path)
	try {
		$entries = @($archive.Entries | ForEach-Object { $_.FullName })
		if ($entries | Where-Object { $_.Contains('\') }) {
			throw "Archive '$Path' contains Windows-style path separators."
		}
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

function New-InstallZip {
	param(
		[string] $SourceDirectory,
		[string] $DestinationPath
	)

	$archive = [System.IO.Compression.ZipFile]::Open(
		$DestinationPath,
		[System.IO.Compression.ZipArchiveMode]::Create
	)
	try {
		$rootName = Split-Path -Leaf $SourceDirectory
		Get-ChildItem -LiteralPath $SourceDirectory -File -Recurse | ForEach-Object {
			$relativePath = $_.FullName.Substring($SourceDirectory.Length).TrimStart([char[]]@([char]92, [char]47))
			$entryName = $rootName + '/' + $relativePath.Replace('\', '/')
			[System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
				$archive,
				$_.FullName,
				$entryName,
				[System.IO.Compression.CompressionLevel]::Optimal
			) | Out-Null
		}
	}
	finally {
		$archive.Dispose()
	}
}

Update-PatchVersion (Join-Path $themeRoot 'style.css') '(?m)^Version:\s*(\S+)' 'theme header'
Update-PatchVersion (Join-Path $themeRoot 'functions.php') "define\(\s*'ADVIT_THEME_VERSION',\s*'([^']+)'" 'theme constant'
Update-PatchVersion (Join-Path $pluginRoot 'advit-education-management.php') '(?m)^\s*\*\s*Version:\s*(\S+)' 'plugin header'
Update-PatchVersion (Join-Path $pluginRoot 'advit-education-management.php') "define\(\s*'ADVIT_EMS_VERSION',\s*'([^']+)'" 'plugin constant'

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
$pluginZipName = "advit-core-$pluginHeaderVersion.zip"
$themeZipStage = Join-Path $stageRoot $themeZipName
$pluginZipStage = Join-Path $stageRoot $pluginZipName

New-Item -ItemType Directory -Path $stageRoot | Out-Null
try {
	Add-Type -AssemblyName System.IO.Compression
	Add-Type -AssemblyName System.IO.Compression.FileSystem

	New-InstallZip $themeRoot $themeZipStage
	New-InstallZip $pluginRoot $pluginZipStage
	Assert-ZipEntries $themeZipStage @('advit-theme/style.css', 'advit-theme/functions.php')
	Assert-ZipEntries $pluginZipStage @('advit-education-management/advit-education-management.php')

	$archivesToPublish = @(
		@{ Source = $themeZipStage; Name = $themeZipName },
		@{ Source = $pluginZipStage; Name = $pluginZipName }
	)
	foreach ($archive in $archivesToPublish) {
		Copy-Item -LiteralPath $archive.Source -Destination (Join-Path $repoRoot $archive.Name) -Force
	}

	$managedArchivePattern = '^advit-(core|education-management|theme|global-education-source)-\d+\.\d+\.\d+\.zip$'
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
