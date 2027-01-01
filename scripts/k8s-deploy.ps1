# Versi PowerShell dari k8s-deploy.sh untuk laptop.
$ErrorActionPreference = "Stop"
function Invoke-Kubectl { kubectl @args; if ($LASTEXITCODE -ne 0) { throw "kubectl gagal: $args" } }
function New-Acak([int]$n) {
    $b = New-Object byte[] $n
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b)
    [Convert]::ToBase64String($b)
}

Invoke-Kubectl apply -f k8s/namespace.yaml
# Rahasia dibuat sekali saja, tidak pernah masuk repo.
$ada = kubectl -n lelangsisa get secret lelangsisa-secret --ignore-not-found -o name
if ($LASTEXITCODE -ne 0) { throw "Tidak bisa menghubungi cluster. Kubernetes sudah aktif?" }
if (-not $ada) {
    $appKey = "base64:" + (New-Acak 32)
    $dbPass = (New-Acak 32) -replace '[/+=]', ''
    Invoke-Kubectl -n lelangsisa create secret generic lelangsisa-secret "--from-literal=APP_KEY=$appKey" "--from-literal=DB_PASSWORD=$dbPass"
}
Invoke-Kubectl apply -f k8s/
Invoke-Kubectl -n lelangsisa rollout status deployment/db --timeout=180s
Invoke-Kubectl -n lelangsisa rollout status deployment/redis --timeout=120s
Invoke-Kubectl -n lelangsisa rollout status deployment/web --timeout=240s
