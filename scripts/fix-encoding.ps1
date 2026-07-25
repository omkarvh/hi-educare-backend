$filePath = 'd:\Projectworlds-Premium\projectworlds-multi-school-v2x-clode-code\backend-web\resources\views\school\onboarding.blade.php'

$bytes = [System.IO.File]::ReadAllBytes($filePath)
$content = [System.Text.Encoding]::UTF8.GetString($bytes)

# The corrupted sequence is: â€" (U+00E2, U+20AC, U+201C) which is an em-dash
# that was double-encoded (UTF-8 bytes read as Windows-1252, then saved as UTF-8).
# Replace with an ASCII-safe en-dash or just a regular dash.
$badSeq = [string][char]0x00E2 + [string][char]0x20AC + [string][char]0x201C
$goodSeq = [string][char]0x2014  # proper em-dash

$originalLen = $content.Length
$fixed = $content.Replace($badSeq, $goodSeq)
$newLen = $fixed.Length

$replacements = ($originalLen - $newLen) / 2
Write-Output "Found and replaced $replacements occurrences of corrupted em-dash"

# Also check for corrupted en-dash: â€" could also be â€" (U+00E2, U+20AC, U+0093)
$badSeq2 = [string][char]0x00E2 + [string][char]0x20AC + [string][char]0x0093
$fixed2 = $fixed.Replace($badSeq2, $goodSeq)

# Also try: â€™ (corrupted apostrophe - right single quote)
$badApos = [string][char]0x00E2 + [string][char]0x20AC + [string][char]0x2122
$goodApos = [string][char]0x2019  # proper right single quote
$fixed3 = $fixed2.Replace($badApos, $goodApos)

# Also try â€˜ (corrupted left single quote)
$badApos2 = [string][char]0x00E2 + [string][char]0x20AC + [string][char]0x02DC
$goodApos2 = [string][char]0x2018  # proper left single quote
$fixed4 = $fixed3.Replace($badApos2, $goodApos2)

# Write back as UTF-8 without BOM
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($filePath, $fixed4, $utf8NoBom)

Write-Output "File encoding fixed successfully."

# Verify
$verifyContent = [System.IO.File]::ReadAllText($filePath, $utf8NoBom)
$remaining = ([regex]::Matches($verifyContent, [string][char]0x00E2)).Count
Write-Output "Remaining corrupted sequences: $remaining"
