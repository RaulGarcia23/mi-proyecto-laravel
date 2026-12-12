param(
    [string]$Origen = (Join-Path $PSScriptRoot '..\Resucitado.accdb'),
    [string]$Destino = (Join-Path $PSScriptRoot 'datos')
)

$ErrorActionPreference = 'Stop'

$tablas = [ordered]@{
    "A$([char]0xF1)o Cofrade" = 'anios.json'
    'Tronos' = 'tronos.json'
    'Causa Baja' = 'causas_baja.json'
    'Cargos Junta Directiva' = 'cargos.json'
    'Domicilio de Pago' = 'domicilios_pago.json'
    'Importe Cuotas' = 'importe_cuotas.json'
    'Hermanos' = 'hermanos.json'
    'Junta Directiva' = 'junta.json'
    'Reuniones Fechas' = 'reuniones.json'
    'Reuniones Asistentes' = 'asistentes.json'
}

$Origen = (Resolve-Path $Origen).Path
New-Item -ItemType Directory -Force -Path $Destino | Out-Null

$proveedor = @('Microsoft.ACE.OLEDB.16.0', 'Microsoft.ACE.OLEDB.12.0') |
    Where-Object { (New-Object System.Data.OleDb.OleDbEnumerator).GetElements().SOURCES_NAME -contains $_ } |
    Select-Object -First 1
if (-not $proveedor) {
    throw 'No se encuentra el proveedor Microsoft ACE OLEDB. Instala "Microsoft Access Database Engine" (64 bits).'
}

$conexion = New-Object System.Data.OleDb.OleDbConnection("Provider=$proveedor;Data Source=$Origen;Persist Security Info=False;")
$conexion.Open()
$utf8 = New-Object System.Text.UTF8Encoding $false

try {
    foreach ($tabla in $tablas.Keys) {
        $adaptador = New-Object System.Data.OleDb.OleDbDataAdapter("SELECT * FROM [$tabla]", $conexion)
        $datos = New-Object System.Data.DataTable
        [void]$adaptador.Fill($datos)

        $filas = foreach ($fila in $datos.Rows) {
            $objeto = [ordered]@{}
            foreach ($columna in $datos.Columns) {
                $valor = $fila[$columna.ColumnName]
                if ($valor -is [DBNull]) {
                    $valor = $null
                } elseif ($valor -is [DateTime]) {
                    $valor = $valor.ToString('yyyy-MM-dd')
                } elseif ($valor -is [byte[]]) {
                    $valor = $null
                } elseif ($valor -is [string]) {
                    $valor = $valor.Trim()
                }
                $objeto[$columna.ColumnName] = $valor
            }
            [pscustomobject]$objeto
        }

        $json = ConvertTo-Json -InputObject @($filas) -Depth 4
        if (-not $json) { $json = '[]' }
        $ruta = Join-Path $Destino $tablas[$tabla]
        [System.IO.File]::WriteAllText($ruta, $json, $utf8)
        Write-Host ("{0,-25} -> {1,-22} {2,5} filas" -f $tabla, $tablas[$tabla], $datos.Rows.Count)
    }
} finally {
    $conexion.Close()
}

Write-Host "Exportacion terminada en $Destino"
