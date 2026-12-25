<#
.SYNOPSIS
  HTTP client for the portfolio management API (local portofolio.test or production andrespinto.com).

.PARAMETER Target
  'local' or 'production'.

.PARAMETER Action
  ping | list-projects | get-project | list-skills | create-skill | create-project | update-project |
  upload-media | update-media | delete-media

.PARAMETER ProjectRoot
  Path to the Laravel project root (defaults to current working directory).
#>
param(
    [ValidateSet('local', 'production')]
    [string]$Target = 'local',

    [Parameter(Mandatory = $true)]
    [ValidateSet('ping', 'list-projects', 'get-project', 'list-skills', 'create-skill', 'create-project', 'update-project', 'upload-media', 'update-media', 'delete-media')]
    [string]$Action,

    [string]$Slug = '',
    [string]$Query = '',
    [string]$JsonFile = '',
    [string]$FilePath = '',
    [string]$AltEs = '',
    [string]$AltEn = '',
    [ValidateSet('cover', 'standard', 'square', 'free')]
    [string]$Preset = 'free',
    [int]$MaxWidth = 1600,
    [int]$Quality = 80,
    [int]$Id = 0,
    [switch]$SkipPrepare,
    [string]$ProjectRoot = (Get-Location).Path
)

$ErrorActionPreference = 'Stop'
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)

function Read-DotEnvFile {
    param([string]$Path)
    $map = @{}
    if (-not (Test-Path $Path)) { return $map }
    foreach ($line in (Get-Content $Path)) {
        if ($line -match '^\s*([^#\s=]+)\s*=\s*(.*)\s*$') {
            $map[$Matches[1]] = $Matches[2].Trim('"', "'")
        }
    }
    return $map
}

$envFile = Read-DotEnvFile (Join-Path $ProjectRoot '.env')
$coolifyEnv = Read-DotEnvFile (Join-Path $ProjectRoot '.env.coolify')

$token = $coolifyEnv['PORTFOLIO_API_TOKEN']
if ([string]::IsNullOrWhiteSpace($token)) { $token = $envFile['PORTFOLIO_API_TOKEN'] }
if ([string]::IsNullOrWhiteSpace($token)) {
    throw "PORTFOLIO_API_TOKEN is missing from .env.coolify and .env."
}

if ($Target -eq 'local') {
    $baseUrl = $coolifyEnv['PORTFOLIO_API_LOCAL_URL']
    if ([string]::IsNullOrWhiteSpace($baseUrl)) { $baseUrl = 'http://portofolio.test' }
} else {
    $baseUrl = $coolifyEnv['PORTFOLIO_API_PROD_URL']
    if ([string]::IsNullOrWhiteSpace($baseUrl)) { $baseUrl = 'https://andrespinto.com' }
}
$baseUrl = $baseUrl.TrimEnd('/') + '/api/v1/portfolio'

$tempFiles = New-Object System.Collections.Generic.List[string]

function Invoke-Api {
    param([string]$Method, [string]$Path, [string]$BodyFile = '', [hashtable]$Form = $null)

    $curlArgs = @(
        '-sS', '--max-time', '90',
        '-X', $Method,
        '-H', "Authorization: Bearer $token",
        '-H', 'Accept: application/json',
        '-w', "`n__HTTP_STATUS__:%{http_code}"
    )

    if ($BodyFile -ne '') {
        if (-not (Test-Path $BodyFile)) { throw "JsonFile not found: $BodyFile" }
        $curlArgs += @('-H', 'Content-Type: application/json; charset=utf-8', '--data-binary', "@$BodyFile")
    }

    if ($null -ne $Form) {
        foreach ($key in $Form.Keys) {
            $val = [string]$Form[$key]
            if ($key -eq 'file') {
                $curlArgs += @('-F', "file=@$val")
            } elseif ($val -ne '') {
                $curlArgs += @('-F', "${key}=$val")
            }
        }
    }

    $raw = (& curl.exe @curlArgs "$baseUrl$Path" 2>&1 | Out-String).TrimEnd()
    $status = 0
    $body = $raw
    if ($raw -match '__HTTP_STATUS__:(\d+)\s*$') {
        $status = [int]$Matches[1]
        $body = ($raw -replace '__HTTP_STATUS__:\d+\s*$', '').Trim()
    }

    $parsed = $null
    try { $parsed = $body | ConvertFrom-Json } catch { $parsed = $null }

    if ($status -ge 400 -or $status -eq 0) {
        throw "API error (HTTP $status) on $Method $Path : $body"
    }

    if ($null -ne $parsed) {
        return $parsed
    }
    return $body
}

function Read-JsonPayloadFromFile {
    param([string]$Path)
    if ([string]::IsNullOrWhiteSpace($Path) -or -not (Test-Path $Path)) {
        throw "A valid -JsonFile path is required for action '$Action'."
    }
    # Strip any BOM and write raw JSON untouched (no PS5.1 reserialization type drift)
    $rawContent = [System.IO.File]::ReadAllText($Path).TrimStart([char]0xFEFF)
    $tmp = Join-Path $env:TEMP ('portfolio_api_' + [guid]::NewGuid().ToString('N') + '.json')
    [System.IO.File]::WriteAllText($tmp, $rawContent, $utf8NoBom)
    $tempFiles.Add($tmp)
    return $tmp
}

try {
    switch ($Action) {
        'ping' {
            $res = Invoke-Api -Method GET -Path '/projects'
            $count = 0
            if ($null -ne $res.data) { $count = @($res.data).Count }
            [pscustomobject]@{ ok = $true; target = $Target; base_url = $baseUrl; projects_count = $count } |
                ConvertTo-Json -Depth 5
            break
        }
        'list-projects' {
            $path = '/projects'
            if (-not [string]::IsNullOrWhiteSpace($Query)) {
                $path += '?q=' + [System.Uri]::EscapeDataString($Query)
            }
            Invoke-Api -Method GET -Path $path | ConvertTo-Json -Depth 20
            break
        }
        'get-project' {
            if ([string]::IsNullOrWhiteSpace($Slug)) { throw '-Slug is required for get-project.' }
            Invoke-Api -Method GET -Path "/projects/$Slug" | ConvertTo-Json -Depth 20
            break
        }
        'list-skills' {
            Invoke-Api -Method GET -Path '/skills' | ConvertTo-Json -Depth 10
            break
        }
        'create-skill' {
            $bodyFile = Read-JsonPayloadFromFile $JsonFile
            Invoke-Api -Method POST -Path '/skills' -BodyFile $bodyFile | ConvertTo-Json -Depth 10
            break
        }
        'create-project' {
            $bodyFile = Read-JsonPayloadFromFile $JsonFile
            Invoke-Api -Method POST -Path '/projects' -BodyFile $bodyFile | ConvertTo-Json -Depth 20
            break
        }
        'update-project' {
            if ([string]::IsNullOrWhiteSpace($Slug)) { throw '-Slug is required for update-project.' }
            $bodyFile = Read-JsonPayloadFromFile $JsonFile
            Invoke-Api -Method PATCH -Path "/projects/$Slug" -BodyFile $bodyFile | ConvertTo-Json -Depth 20
            break
        }
        'upload-media' {
            if ([string]::IsNullOrWhiteSpace($FilePath) -or -not (Test-Path $FilePath)) {
                throw "Image file not found: $FilePath"
            }

            $uploadPath = $FilePath
            $apiPreset = $Preset
            $isGif = [IO.Path]::GetExtension($FilePath).ToLowerInvariant() -eq '.gif'

            if (-not $SkipPrepare -and -not $isGif) {
                $phpBin = 'C:\Users\Andres\.config\herd\bin\php83\php.exe'
                if (-not (Test-Path $phpBin)) { $phpBin = 'php' }

                $prepScript = Join-Path $PSScriptRoot 'prepare-image.php'
                $tmpWebp = Join-Path $env:TEMP ('portfolio_prep_' + [guid]::NewGuid().ToString('N') + '.webp')
                $tempFiles.Add($tmpWebp)

                $prepOut = (& $phpBin $prepScript $FilePath $tmpWebp $Preset $MaxWidth $Quality 2>&1 | Out-String).Trim()
                if ($LASTEXITCODE -ne 0) {
                    throw "Local image preparation failed for $FilePath : $prepOut"
                }

                $uploadPath = $tmpWebp
                # Image was already cropped/resized locally; avoid double-cropping on the server
                $apiPreset = 'free'
            }

            $form = @{
                file        = $uploadPath
                preset      = $apiPreset
                max_width   = [string]$MaxWidth
                quality     = [string]$Quality
                convert_webp = '1'
            }
            if ($isGif) { $form['convert_webp'] = '0' }
            if ($AltEs -ne '') { $form['alt_es'] = $AltEs }
            if ($AltEn -ne '') { $form['alt_en'] = $AltEn }

            Invoke-Api -Method POST -Path '/media' -Form $form | ConvertTo-Json -Depth 10
            break
        }
        'update-media' {
            if ($Id -le 0) { throw '-Id is required for update-media.' }
            $bodyFile = Read-JsonPayloadFromFile $JsonFile
            Invoke-Api -Method PATCH -Path "/media/$Id" -BodyFile $bodyFile | ConvertTo-Json -Depth 10
            break
        }
        'delete-media' {
            if ($Id -le 0) { throw '-Id is required for delete-media.' }
            Invoke-Api -Method DELETE -Path "/media/$Id" | ConvertTo-Json -Depth 10
            break
        }
    }
} catch {
    Write-Output ([pscustomobject]@{
        ok     = $false
        target = $Target
        error  = $_.Exception.Message
    } | ConvertTo-Json -Depth 5)
    exit 1
} finally {
    foreach ($f in $tempFiles) {
        Remove-Item $f -Force -ErrorAction SilentlyContinue
    }
}
